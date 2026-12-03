<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Database;
use App\Services\AuditLog;
use App\Services\LoyaltyService;
use App\Services\Mailer;

/**
 * Registrierung, Login mit Passwort + TOTP, 2FA-Einrichtung, Logout, Passwort-Reset und Rollen
 * (A05–A09a, A36a). Passwörter: password_hash(..., PASSWORD_ARGON2ID) / password_verify().
 * Eine vollständige Login-Session entsteht erst nach Passwort UND gültigem TOTP-Code.
 */
final class Auth
{
    public const ROLE_CUSTOMER = 1;
    public const ROLE_ADMIN    = 2;

    public const MAX_LOGIN_ATTEMPTS = 5;
    public const LOGIN_LOCK_MINUTES = 15;
    public const MAX_TOTP_ATTEMPTS  = 5;
    public const TOTP_LOCK_MINUTES  = 5;
    public const RESET_TTL_MINUTES  = 30;

    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    // ------------------------------------------------------------------ Status

    /** Aktuell vollständig angemeldeter Benutzer oder null (Gast) */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }
        self::$loaded = true;
        $id = $_SESSION['user_id'] ?? null;
        if (!$id || empty($_SESSION['auth_complete'])) {
            return self::$cachedUser = null;
        }
        $user = Database::run(
            'SELECT u.id, u.email, u.name, u.role_id, r.name AS role, u.street, u.zip, u.city, u.country
               FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
            [$id]
        )->fetch() ?: null;
        return self::$cachedUser = $user;
    }

    public static function forgetCache(): void
    {
        self::$loaded = false;
        self::$cachedUser = null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (int)(self::user()['role_id'] ?? 0) === self::ROLE_ADMIN;
    }

    /** Privater Bereich: Gäste werden zum Login geleitet (A07, A09) */
    public static function requireLogin(): array
    {
        $user = self::user();
        if (!$user) {
            if (self::wantsJson()) {
                json_response(['ok' => false, 'error' => 'Bitte melde dich an.', 'login' => url('/login.php')], 401);
            }
            redirect('/login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/'));
        }
        return $user;
    }

    /** Admin-Bereich: Kunden erhalten 403 (A09, T10) */
    public static function requireAdmin(): array
    {
        $user = self::requireLogin();
        if ((int)$user['role_id'] !== self::ROLE_ADMIN) {
            AuditLog::log('security.admin_denied', 'url', null, ['uri' => $_SERVER['REQUEST_URI'] ?? '']);
            abort(403, 'Kein Zugriff. Dieser Bereich ist nur für Administratoren.');
        }
        return $user;
    }

    private static function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    // ------------------------------------------------------------------ Registrierung (A05)

    /** @return array{ok:bool, errors:array<string,string>, user_id?:int} */
    public static function register(string $name, string $email, string $password, string $password2, array $address = []): array
    {
        $name  = trim($name);
        $email = mb_strtolower(trim($email));
        $errors = [];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || !preg_match('/^[\p{L}\p{M}][\p{L}\p{M} .\'\-]*$/u', $name)) {
            $errors['name'] = 'Bitte gib deinen Namen an (2–120 Zeichen, Buchstaben inkl. Umlaute).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Bitte gib eine gültige E-Mail-Adresse an.';
        }
        if ($msg = self::passwordPolicy($password)) {
            $errors['password'] = $msg;
        }
        if ($password !== $password2) {
            $errors['password2'] = 'Die Passwörter stimmen nicht überein.';
        }
        if (!$errors && Database::run('SELECT 1 FROM users WHERE email = ?', [$email])->fetchColumn()) {
            $errors['email'] = 'Diese E-Mail-Adresse ist bereits registriert. Melde dich an oder setze dein Passwort zurück.';
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        try {
            Database::run(
                'INSERT INTO users (role_id, email, name, password_hash, street, zip, city) VALUES (?,?,?,?,?,?,?)',
                [self::ROLE_CUSTOMER, $email, $name, password_hash($password, PASSWORD_ARGON2ID),
                 $address['street'] ?? null, $address['zip'] ?? null, $address['city'] ?? null]
            );
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') { // UNIQUE-Verletzung bei gleichzeitiger Registrierung
                return ['ok' => false, 'errors' => ['email' => 'Diese E-Mail-Adresse ist bereits registriert.']];
            }
            throw $e;
        }
        $userId = (int)Database::pdo()->lastInsertId();
        LoyaltyService::award($userId, 'registrierung', 'reg');
        AuditLog::log('user.registered', 'user', $userId, ['email' => $email], ['id' => $userId, 'email' => $email]);

        // Noch kein vollständiger Login: zuerst 2FA einrichten (A09a)
        self::beginPendingSetup($userId);
        return ['ok' => true, 'errors' => [], 'user_id' => $userId];
    }

    public static function passwordPolicy(string $pw): ?string
    {
        if (mb_strlen($pw) < 10) {
            return 'Das Passwort muss mindestens 10 Zeichen lang sein.';
        }
        if (mb_strlen($pw) > 200) {
            return 'Das Passwort ist zu lang (max. 200 Zeichen).';
        }
        if (!preg_match('/\p{L}/u', $pw) || !preg_match('/\d/', $pw)) {
            return 'Das Passwort muss mindestens einen Buchstaben und eine Ziffer enthalten.';
        }
        return null;
    }

    // ------------------------------------------------------------------ Login (A07, A09a, T13)

    /**
     * @return array{status:'ok'|'setup'|'error', message?:string}
     */
    public static function attemptLogin(string $email, string $password, string $code, ?int $now = null): array
    {
        $now ??= time();
        $email = mb_strtolower(trim($email));
        $code  = preg_replace('/\s+/', '', $code) ?? '';
        $generic = 'E-Mail, Passwort oder Authenticator-Code ist falsch.';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return ['status' => 'error', 'message' => 'Bitte E-Mail und Passwort eingeben.'];
        }

        $user = Database::run('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        if (!$user) {
            // Gleiche Rechenzeit wie bei existierendem Konto (kein Konto-Enumeration über Timing)
            password_verify($password, '$argon2id$v=19$m=65536,t=4,p=1$akg0MDdiZUl5RWpGb2c5TQ$bQWhEnd7vSRnAcsYGuWOZUspT2buyuW+Vt8TlZExN1M');
            return ['status' => 'error', 'message' => $generic];
        }
        $uid = (int)$user['id'];

        if ($user['login_locked_until'] && strtotime($user['login_locked_until']) > $now) {
            return ['status' => 'error', 'message' => 'Zu viele Fehlversuche. Das Konto ist vorübergehend gesperrt – bitte später erneut versuchen.'];
        }

        if (!password_verify($password, $user['password_hash'])) {
            $attempts = (int)$user['login_failed_attempts'] + 1;
            if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
                Database::run('UPDATE users SET login_failed_attempts = 0, login_locked_until = ? WHERE id = ?',
                    [date('Y-m-d H:i:s', $now + self::LOGIN_LOCK_MINUTES * 60), $uid]);
            } else {
                Database::run('UPDATE users SET login_failed_attempts = ? WHERE id = ?', [$attempts, $uid]);
            }
            AuditLog::log('auth.login_failed', 'user', $uid, ['reason' => 'password'], ['id' => $uid, 'email' => $email]);
            return ['status' => 'error', 'message' => $generic];
        }

        // Passwort korrekt
        Database::run('UPDATE users SET login_failed_attempts = 0, login_locked_until = NULL WHERE id = ?', [$uid]);
        if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID)) {
            Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_ARGON2ID), $uid]);
        }

        // 2FA noch nicht eingerichtet -> Einrichtung erzwingen, kein Zugriff aufs Konto
        if (!(int)$user['totp_enabled'] || !$user['totp_secret_enc']) {
            self::beginPendingSetup($uid);
            return ['status' => 'setup'];
        }

        if ($user['totp_locked_until'] && strtotime($user['totp_locked_until']) > $now) {
            return ['status' => 'error', 'message' => 'Zu viele falsche Authenticator-Codes. Bitte warte einige Minuten.'];
        }

        if (!preg_match('/^\d{6}$/', $code)) {
            return ['status' => 'error', 'message' => 'Bitte den 6-stelligen Authenticator-Code eingeben.'];
        }

        $secret = SecretBox::decrypt($user['totp_secret_enc']);
        $step = Totp::verify($secret, $code, $user['totp_last_step'] !== null ? (int)$user['totp_last_step'] : null, $now);
        if ($step === null) {
            $attempts = (int)$user['totp_failed_attempts'] + 1;
            if ($attempts >= self::MAX_TOTP_ATTEMPTS) {
                Database::run('UPDATE users SET totp_failed_attempts = 0, totp_locked_until = ? WHERE id = ?',
                    [date('Y-m-d H:i:s', $now + self::TOTP_LOCK_MINUTES * 60), $uid]);
            } else {
                Database::run('UPDATE users SET totp_failed_attempts = ? WHERE id = ?', [$attempts, $uid]);
            }
            AuditLog::log('auth.login_failed', 'user', $uid, ['reason' => 'totp'], ['id' => $uid, 'email' => $email]);
            return ['status' => 'error', 'message' => $generic];
        }

        Database::run('UPDATE users SET totp_last_step = ?, totp_failed_attempts = 0, totp_locked_until = NULL WHERE id = ?', [$step, $uid]);
        self::completeLogin($uid, $email);
        return ['status' => 'ok'];
    }

    private static function completeLogin(int $userId, string $email): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true); // Session-Fixation verhindern
        }
        $_SESSION = [
            'user_id'       => $userId,
            'auth_complete' => true,
            'login_at'      => time(),
            'csrf'          => bin2hex(random_bytes(32)),
        ];
        self::forgetCache();
        LoyaltyService::award($userId, 'login', bin2hex(random_bytes(8)));
        AuditLog::log('auth.login', 'user', $userId, [], ['id' => $userId, 'email' => $email]);
    }

    // ------------------------------------------------------------------ 2FA-Einrichtung (A09a)

    private static function beginPendingSetup(int $userId): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION = [
            'pending_setup_user' => $userId,
            'csrf'               => bin2hex(random_bytes(32)),
        ];
        self::forgetCache();
    }

    public static function pendingSetupUser(): ?array
    {
        $id = $_SESSION['pending_setup_user'] ?? null;
        if (!$id) {
            return null;
        }
        return Database::run('SELECT id, email, name, totp_enabled FROM users WHERE id = ?', [$id])->fetch() ?: null;
    }

    /** Secret wird nur serverseitig erzeugt und bis zur Bestätigung in der Session gehalten */
    public static function setupSecret(): string
    {
        if (empty($_SESSION['pending_setup_secret'])) {
            $_SESSION['pending_setup_secret'] = Totp::generateSecret();
        }
        return $_SESSION['pending_setup_secret'];
    }

    public static function confirmSetup(string $code, ?int $now = null): array
    {
        $user = self::pendingSetupUser();
        if (!$user) {
            return ['ok' => false, 'message' => 'Keine 2FA-Einrichtung aktiv. Bitte erneut anmelden.'];
        }
        $_SESSION['setup_attempts'] = ($_SESSION['setup_attempts'] ?? 0) + 1;
        if ($_SESSION['setup_attempts'] > self::MAX_TOTP_ATTEMPTS * 2) {
            unset($_SESSION['pending_setup_user'], $_SESSION['pending_setup_secret']);
            return ['ok' => false, 'message' => 'Zu viele Fehlversuche. Bitte melde dich erneut an.'];
        }
        $code = preg_replace('/\s+/', '', $code) ?? '';
        $secret = self::setupSecret();
        $step = Totp::verify($secret, $code, null, $now);
        if ($step === null) {
            return ['ok' => false, 'message' => 'Der Code ist ungültig oder abgelaufen. Bitte den aktuellen 6-stelligen Code eingeben.'];
        }
        Database::run(
            'UPDATE users SET totp_secret_enc = ?, totp_enabled = 1, totp_last_step = ?, totp_failed_attempts = 0 WHERE id = ?',
            [SecretBox::encrypt($secret), $step, $user['id']]
        );
        AuditLog::log('auth.2fa_enabled', 'user', (int)$user['id'], [], $user);
        self::completeLogin((int)$user['id'], $user['email']);
        return ['ok' => true];
    }

    // ------------------------------------------------------------------ Logout

    public static function logout(): void
    {
        if ($u = self::user()) {
            AuditLog::log('auth.logout', 'user', (int)$u['id']);
        }
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => $p['samesite']]);
            session_destroy();
        }
        self::forgetCache();
    }

    // ------------------------------------------------------------------ Passwort zurücksetzen (A08)

    /** Erzeugt einen kurzlebigen, einmaligen Link. Antwort ist immer gleich (keine Konto-Enumeration). */
    public static function requestPasswordReset(string $email, string $baseUrl): ?string
    {
        $email = mb_strtolower(trim($email));
        $user = Database::run('SELECT id, email, name FROM users WHERE email = ?', [$email])->fetch();
        if (!$user) {
            return null;
        }
        // Alte, unbenutzte Tokens entwerten
        Database::run('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
        $token = bin2hex(random_bytes(32));
        Database::run(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,?)',
            [$user['id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + self::RESET_TTL_MINUTES * 60)]
        );
        $link = rtrim($baseUrl, '/') . url('/reset.php') . '?token=' . $token;
        Mailer::send($user['email'], 'IGHT – Passwort zurücksetzen',
            "Hallo {$user['name']},\n\nüber den folgenden Link kannst du innerhalb von " . self::RESET_TTL_MINUTES .
            " Minuten ein neues Passwort festlegen. Der Link funktioniert nur einmal.\n\n{$link}\n\n" .
            "Wenn du das nicht angefordert hast, ignoriere diese E-Mail.\n\nIGHT");
        AuditLog::log('auth.reset_requested', 'user', (int)$user['id'], [], $user);
        return $token; // nur für Tests verwendet, wird nie angezeigt oder protokolliert
    }

    public static function findValidReset(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::run(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [hash('sha256', $token)]
        )->fetch() ?: null;
    }

    public static function resetPassword(string $token, string $password, string $password2): array
    {
        if ($msg = self::passwordPolicy($password)) {
            return ['ok' => false, 'message' => $msg];
        }
        if ($password !== $password2) {
            return ['ok' => false, 'message' => 'Die Passwörter stimmen nicht überein.'];
        }
        $reset = self::findValidReset($token);
        if (!$reset) {
            return ['ok' => false, 'message' => 'Dieser Link ist ungültig, abgelaufen oder wurde bereits verwendet.'];
        }
        return Database::transaction(function () use ($reset, $password) {
            // Einmalig: nur die erste Anfrage kann used_at setzen
            $stmt = Database::run('UPDATE password_resets SET used_at = NOW() WHERE id = ? AND used_at IS NULL', [$reset['id']]);
            if ($stmt->rowCount() !== 1) {
                return ['ok' => false, 'message' => 'Dieser Link wurde bereits verwendet.'];
            }
            Database::run('UPDATE users SET password_hash = ?, login_failed_attempts = 0, login_locked_until = NULL WHERE id = ?',
                [password_hash($password, PASSWORD_ARGON2ID), $reset['user_id']]);
            $email = (string)Database::run('SELECT email FROM users WHERE id = ?', [$reset['user_id']])->fetchColumn();
            AuditLog::log('auth.password_reset', 'user', (int)$reset['user_id'], [], ['id' => (int)$reset['user_id'], 'email' => $email]);
            return ['ok' => true, 'message' => 'Passwort geändert. Du kannst dich jetzt mit Passwort und Authenticator-Code anmelden.'];
        });
    }
}
