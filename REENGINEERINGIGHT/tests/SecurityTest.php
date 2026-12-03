<?php
declare(strict_types=1);

use App\Core\Database;
use App\Security\Auth;
use App\Security\SecretBox;
use App\Security\Totp;
use App\Services\OrderService;

/** TOTP (A07/A09a, T13), Argon2id (A06), Registrierung (A05/T01), Reset (A08), Zugriffsschutz (A09/A35, T10) */
final class SecurityTest extends TestCase
{
    private function secretOf(string $email): string
    {
        return SecretBox::decrypt((string)Database::run('SELECT totp_secret_enc FROM users WHERE email = ?', [$email])->fetchColumn());
    }

    public function testTotpGueltigNachRfc6238Testvektor(): void
    {
        // RFC 6238, Anhang B: Secret "12345678901234567890", T=59 -> 94287082 (8 Ziffern) => 6 Ziffern "287082"
        $secret = \App\Security\Base32::encode('12345678901234567890');
        $this->assertSame('287082', Totp::now($secret, 59));
        $this->assertSame('081804', Totp::now($secret, 1111111109));
        $this->assertTrue(Totp::verify($secret, '287082', null, 59) !== null);

        // echter Login: Passwort + gültiger Code => vollständige Session
        $code = Totp::now($this->secretOf('kunde@ight.test'));
        $r = Auth::attemptLogin('kunde@ight.test', 'IghtKunde2026!', $code);
        $this->assertSame('ok', $r['status']);
        $this->assertTrue(Auth::check(), 'Login-Session vorhanden');
    }

    public function testTotpUngueltigFehlendAbgelaufenUndReplay(): void
    {
        $secret = $this->secretOf('kunde@ight.test');
        $now = time();
        $wrong = str_pad((string)(((int)Totp::now($secret, $now) + 1) % 1000000), 6, '0', STR_PAD_LEFT);
        $this->assertSame('error', Auth::attemptLogin('kunde@ight.test', 'IghtKunde2026!', $wrong, $now)['status'], 'falscher Code');
        $this->assertSame('error', Auth::attemptLogin('kunde@ight.test', 'IghtKunde2026!', '', $now)['status'], 'fehlender Code');
        $expired = Totp::codeAt($secret, Totp::timeStep($now) - 4); // 2 Minuten alt
        $this->assertSame('error', Auth::attemptLogin('kunde@ight.test', 'IghtKunde2026!', $expired, $now)['status'], 'abgelaufener Code');
        $this->assertFalse(Auth::check(), 'kein Login ohne gültigen zweiten Faktor');

        $ok = Totp::now($secret, $now);
        $this->assertSame('ok', Auth::attemptLogin('kunde@ight.test', 'IghtKunde2026!', $ok, $now)['status']);
        Auth::logout();
        $this->assertSame('error', Auth::attemptLogin('kunde@ight.test', 'IghtKunde2026!', $ok, $now)['status'], 'Replay desselben Codes');
    }

    public function testTotpVersuchslimitSperrtNachFuenfFehlversuchen(): void
    {
        $secret = $this->secretOf('kundin@ight.test');
        for ($i = 0; $i < Auth::MAX_TOTP_ATTEMPTS; $i++) {
            Auth::attemptLogin('kundin@ight.test', 'IghtKunde2026!', '000000');
        }
        $r = Auth::attemptLogin('kundin@ight.test', 'IghtKunde2026!', Totp::now($secret));
        $this->assertSame('error', $r['status'], 'auch gültiger Code während Sperre abgewiesen');
        $this->assertTrue(str_contains($r['message'], 'warte'), 'verständliche Meldung');
    }

    public function testRegistrierungArgon2idUndDoppelteEmail(): void
    {
        $r = Auth::register('Ömer Çelik-Weiß', 'oemer@ight.test', 'Sicher12345!', 'Sicher12345!');
        $this->assertTrue($r['ok'], 'Registrierung mit Umlauten');
        $row = Database::run('SELECT * FROM users WHERE email = ?', ['oemer@ight.test'])->fetch();
        $this->assertSame('Ömer Çelik-Weiß', $row['name']);
        $this->assertTrue(str_starts_with($row['password_hash'], '$argon2id$'), 'Argon2id-Hash');
        $this->assertFalse(str_contains($row['password_hash'], 'Sicher12345!'), 'kein Klartext');
        $this->assertSame(0, (int)$row['totp_enabled'], '2FA noch nicht aktiv');
        $this->assertFalse(Auth::check(), 'nach Registrierung noch kein vollständiger Login');

        $dup = Auth::register('Anderer Name', 'OEMER@ight.test', 'Sicher12345!', 'Sicher12345!');
        $this->assertFalse($dup['ok']);
        $this->assertTrue(isset($dup['errors']['email']), 'Fehlermeldung am E-Mail-Feld');
        $this->assertSame(1, $this->countRows('users', 'email = ?', ['oemer@ight.test']));
    }

    public function testZweiFaktorEinrichtungIstPflicht(): void
    {
        // neu@ight.test hat noch keine 2FA: Passwort korrekt => nur Einrichtung, kein Zugriff
        $r = Auth::attemptLogin('neu@ight.test', 'IghtKunde2026!', '');
        $this->assertSame('setup', $r['status']);
        $this->assertFalse(Auth::check());
        $secret = Auth::setupSecret();
        $this->assertFalse(Auth::confirmSetup('123456' === Totp::now($secret) ? '654321' : '123456')['ok'], 'falscher Code bei Einrichtung');
        $this->assertTrue(Auth::confirmSetup(Totp::now($secret))['ok']);
        $this->assertTrue(Auth::check(), 'nach Einrichtung angemeldet');
    }

    public function testPasswortResetLinkNurEinmalNutzbar(): void
    {
        $token = Auth::requestPasswordReset('kunde@ight.test', 'http://localhost:8000');
        $this->assertTrue(is_string($token));
        $this->assertSame(1, $this->mailCount(), 'Mail in Test-Mailbox');
        $this->assertTrue(Auth::resetPassword($token, 'NeuesPasswort9', 'NeuesPasswort9')['ok']);
        $this->assertFalse(Auth::resetPassword($token, 'NochEinPasswort9', 'NochEinPasswort9')['ok'], 'zweiter Einsatz abgelehnt');
        $hash = (string)Database::run('SELECT password_hash FROM users WHERE email = ?', ['kunde@ight.test'])->fetchColumn();
        $this->assertTrue(password_verify('NeuesPasswort9', $hash));
        // abgelaufenes Token
        $t2 = Auth::requestPasswordReset('kunde@ight.test', 'http://localhost:8000');
        Database::run('UPDATE password_resets SET expires_at = NOW() - INTERVAL 1 MINUTE WHERE used_at IS NULL');
        $this->assertFalse(Auth::resetPassword($t2, 'NeuesPasswort9', 'NeuesPasswort9')['ok'], 'abgelaufen');
        // Protokoll enthält keine Tokens
        $this->assertSame(0, $this->countRows('event_log', 'details LIKE ?', ['%' . $token . '%']));
    }

    /** T10 auf Service-Ebene: Kunde B bekommt Bestellung von Kunde A nicht */
    public function testZugriffsschutzFremdeBestellung(): void
    {
        $a = $this->userId('kunde@ight.test');
        $b = $this->userId('kundin@ight.test');
        $orderOfA = (int)Database::run('SELECT id FROM orders WHERE user_id = ? LIMIT 1', [$a])->fetchColumn();
        $this->assertTrue($orderOfA > 0);
        $this->assertTrue(OrderService::findForUser($orderOfA, $a) !== null);
        $this->assertSame(null, OrderService::findForUser($orderOfA, $b), 'fremde Bestellung unsichtbar');
        $ids = array_column(OrderService::listForUser($b), 'user_id');
        $this->assertSame([], array_values(array_filter($ids, fn($id) => (int)$id !== $b)), 'Liste enthält nur eigene');
    }

    /** T10 über HTTP: echter Server, Login mit 2FA, fremde Bestellung -> 404, Admin-URL -> 403, Gast -> Login */
    public function testZugriffsschutzUeberHttp(): void
    {
        if (!function_exists('curl_init')) {
            throw new AssertionError('PHP-Erweiterung curl fehlt');
        }
        $port = random_int(18100, 18900);
        $proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', BASE_PATH . '/public'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, null, ['IGHT_DB' => 'test', 'IGHT_MAIL_DIR' => self::$mailDir] + getenv());
        try {
            $base = "http://127.0.0.1:{$port}";
            for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
                usleep(100000);
            }
            $jar = tempnam(sys_get_temp_dir(), 'ight-cookie');
            $req = function (string $path, ?array $post = null) use ($base, $jar): array {
                $ch = curl_init($base . $path);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_FOLLOWLOCATION => false]);
                if ($post !== null) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
                }
                $body = (string)curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                return [$code, $body];
            };
            // Gast: privater Bereich -> Weiterleitung zum Login
            [$code] = $req('/account/index.php');
            $this->assertSame(303, $code, 'Gast wird umgeleitet');

            // Login Kundin B (Passwort + TOTP)
            [, $html] = $req('/login.php');
            preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m);
            [$code] = $req('/login.php', ['_csrf' => $m[1], 'email' => 'kundin@ight.test', 'password' => 'IghtKunde2026!',
                'totp' => Totp::now($this->secretOf('kundin@ight.test')), 'next' => '/account/index.php']);
            $this->assertSame(303, $code, 'Login erfolgreich');
            [$code, $html] = $req('/account/index.php');
            $this->assertSame(200, $code);
            $this->assertTrue(str_contains($html, 'Ayşe'), 'eigener Bereich sichtbar');

            $orderOfA = (int)Database::run('SELECT id FROM orders WHERE user_id = ? LIMIT 1', [$this->userId('kunde@ight.test')])->fetchColumn();
            [$code] = $req('/account/order.php?id=' . $orderOfA);
            $this->assertSame(404, $code, 'fremde Bestellung -> 404');
            [$code] = $req('/admin/index.php');
            $this->assertSame(403, $code, 'Admin-URL -> 403');
            [$code] = $req('/admin/products.php', ['action' => 'variant', 'variant_id' => 1, 'price' => '0,01', 'stock' => '0']);
            $this->assertSame(419, $code, 'POST ohne CSRF-Token abgewiesen');
            $this->assertSame(1999, (int)$this->variant('IGHT-AC-007-ONESIZE')['price_cents'], 'Preis unverändert');
            @unlink($jar);
        } finally {
            proc_terminate($proc);
            proc_close($proc);
        }
    }
}
