<?php
declare(strict_types=1);

/**
 * Wird von jeder Seite eingebunden: Konfiguration, Autoloader, Sicherheits-Header, HTTPS-Pflicht,
 * sichere Session-Cookies (A35, A36).
 */

use App\Core\Config;
use App\Security\Auth;
use App\Security\Csrf;
use App\Services\OnlineService;

define('BASE_PATH', dirname(__DIR__));

$autoload = BASE_PATH . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Abhängigkeiten fehlen: Bitte im Projektordner "composer install" ausführen (siehe README).');
}
require $autoload;
require __DIR__ . '/helpers.php';

// A06: Die PHP-Installation muss Argon2id unterstützen (XAMPP-PHP 8.2 auf macOS tut das nicht).
if (!in_array('argon2id', password_algos(), true) || !extension_loaded('sodium')) {
    http_response_code(500);
    exit('Diese PHP-Installation (' . PHP_VERSION . ') unterstützt Argon2id oder Sodium nicht (A06). '
        . 'Windows: in php.ini "extension=sodium" aktivieren und Apache neu starten. '
        . 'Mac: Homebrew-PHP verwenden und im Projektordner die Datei .php-server anlegen. Details in der README.');
}

$configFile = BASE_PATH . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('config/config.php fehlt: Bitte "php bin/init-config.php" ausführen (siehe README).');
}
Config::load(require $configFile);
// Automatisierte Tests starten Skripte/Server mit IGHT_DB=test -> separate Testdatenbank
if (getenv('IGHT_DB') === 'test') {
    Config::set('db', Config::get('db_test'));
}
if ($mailDir = getenv('IGHT_MAIL_DIR')) {
    Config::set('mail.dir', $mailDir);
}
date_default_timezone_set((string)Config::get('app.timezone', 'Europe/Berlin'));
mb_internal_encoding('UTF-8');

if (PHP_SAPI === 'cli') {
    return; // Skripte/Tests: keine Session, keine Header
}

// ---------------------------------------------------------------- Aufruf über XAMPP-Apache
// Variante A (Windows): Apache liefert public/ direkt aus. Das Pfad-Präfix steht dann im Skriptpfad,
// z. B. "/REENGINEERINGIGHT/public/shop.php" -> Links beginnen mit "/REENGINEERINGIGHT".
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$publicPos = strrpos($script, '/public/');
if (Config::get('app.base_url', '') === '' && $publicPos !== false) {
    Config::set('app.base_url', substr($script, 0, $publicPos));
}

// Variante B (Mac): Die .htaccess reicht http://localhost/REENGINEERINGIGHT/... an "php -S" weiter
// und sendet das Pfad-Präfix im Header X-Ight-Prefix mit.
$prefix = $_SERVER['HTTP_X_IGHT_PREFIX'] ?? '';
$fromLocalProxy = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if ($fromLocalProxy && preg_match('#^/[A-Za-z0-9_-]+$#', $prefix)) {
    Config::set('app.base_url', $prefix);
    if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        // Host, den der Browser sieht (z. B. "localhost" statt "localhost:8000")
        $_SERVER['HTTP_HOST'] = explode(',', $_SERVER['HTTP_X_FORWARDED_HOST'])[0];
    }
}

// ---------------------------------------------------------------- Fehlerausgabe
ini_set('display_errors', Config::isDev() ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

// ---------------------------------------------------------------- HTTPS-Pflicht (A36)
// Über Netzwerk/Internet nur HTTPS; localhost darf zur Entwicklung HTTP nutzen.
if (!is_https() && (Config::get('app.force_https') || !is_localhost())) {
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST'] ?? '');
    // Bei Variante B fehlt das Präfix in REQUEST_URI, bei Variante A ist es schon enthalten
    $path = $_SERVER['REQUEST_URI'] ?? '/';
    $base = rtrim((string)Config::get('app.base_url', ''), '/');
    if ($base !== '' && !str_starts_with($path, $base . '/')) {
        $path = $base . $path;
    }
    header('Location: https://' . $host . $path, true, 301);
    exit;
}

// ---------------------------------------------------------------- Sicherheits-Header
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
if (is_https()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// ---------------------------------------------------------------- Session (HttpOnly, SameSite, Secure unter HTTPS)
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.gc_maxlifetime', '7200');
session_name('IGHTSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Inaktive Sessions nach 2 Stunden beenden
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 7200) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

// CSRF für alle POST-Anfragen (A35)
Csrf::verifyRequest();

// Bonus: Online-Anzeige (höchstens alle 30 s schreiben)
if (empty($_SESSION['online_touch']) || time() - $_SESSION['online_touch'] > 30) {
    $_SESSION['online_touch'] = time();
    try {
        OnlineService::touch(session_id(), Auth::user()['id'] ?? null);
    } catch (\Throwable) {
        // Anzeige ist optional – Shop funktioniert weiter
    }
}
