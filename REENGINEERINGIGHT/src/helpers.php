<?php
declare(strict_types=1);

use App\Core\Config;
use App\Security\Csrf;

/** HTML-Ausgabe immer escapen (XSS-Schutz, A35) */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Cent-Betrag als "1.234,56 €" – ohne Fließkommazahlen */
function money(int $cents): string
{
    $sign = $cents < 0 ? '−' : '';
    $cents = abs($cents);
    return $sign . number_format(intdiv($cents, 100), 0, ',', '.') . ',' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT) . ' €';
}

function url(string $path = '/'): string
{
    return rtrim((string)Config::get('app.base_url', ''), '/') . $path;
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string)filemtime($file), -6) : '1';
    return url('/assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function product_image(string $image): string
{
    return url('/assets/img/products/' . rawurlencode($image));
}

/** true, wenn das Bild Vorder- und Rückansicht nebeneinander zeigt (Seitenverhältnis > 1,3) */
function product_has_back(string $image): bool
{
    static $cache = [];
    if (!isset($cache[$image])) {
        $file = BASE_PATH . '/public/assets/img/products/' . basename($image);
        if (str_ends_with($image, '.svg')) {
            $cache[$image] = $image !== 'placeholder.svg';
        } else {
            $size = is_file($file) ? @getimagesize($file) : false;
            $cache[$image] = $size && $size[1] > 0 && $size[0] / $size[1] > 1.3;
        }
    }
    return $cache[$image];
}

function csrf_field(): string
{
    return Csrf::field();
}

function redirect(string $path, int $code = 303): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target, true, $code);
    exit;
}

/** Nur relative, eigene Pfade als Rücksprungziel erlauben (kein Open Redirect) */
function safe_next(?string $next, string $default = '/account/index.php'): string
{
    if ($next && preg_match('#^/[^/\\\\]#', $next) && !str_contains($next, "\n")) {
        $base = rtrim((string)Config::get('app.base_url', ''), '/');
        return $base !== '' && str_starts_with($next, $base) ? substr($next, strlen($base)) : $next;
    }
    return $default;
}

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        json_response(['ok' => false, 'error' => $message ?: 'Fehler'], $code);
    }
    $title = match ($code) { 403 => 'Kein Zugriff', 404 => 'Nicht gefunden', default => 'Fehler' };
    $pageTitle = $code . ' – ' . $title;
    $errorMessage = $message ?: ($code === 404 ? 'Die angeforderte Seite existiert nicht.' : 'Es ist ein Fehler aufgetreten.');
    $errorCode = $code;
    require BASE_PATH . '/templates/error.php';
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Vorbelegung nach Fehlern */
function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (Config::get('app.trust_proxy') && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        return true;
    }
    return false;
}

function is_localhost(): bool
{
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') ?? '');
    return in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) || str_ends_with($host, '.localhost');
}

function base_url_absolute(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    return (is_https() ? 'https://' : 'http://') . $host;
}

function format_date(?string $dt, bool $withTime = true): string
{
    return $dt ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', strtotime($dt)) : '–';
}

function price_range(array $p): string
{
    $min = (int)$p['min_price'];
    $max = (int)($p['max_price'] ?? $min);
    return $min === $max ? money($min) : 'ab ' . money($min);
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<p class="field-error" id="err-' . e($key) . '" role="alert">' . e($errors[$key]) . '</p>'
        : '';
}

function aria_invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
}
