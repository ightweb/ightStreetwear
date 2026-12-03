<?php
declare(strict_types=1);

namespace App\Security;

/**
 * CSRF-Schutz (A35): ein Token pro Session, Prüfung bei jedem POST (Formularfeld oder Header X-CSRF-Token).
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::token() . '">';
    }

    public static function isValid(?string $given): bool
    {
        return is_string($given) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $given);
    }

    /** Bricht mit 419 ab, wenn ein POST kein gültiges Token enthält */
    public static function verifyRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        $given = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::isValid($given)) {
            http_response_code(419);
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Sitzung abgelaufen. Bitte Seite neu laden.']);
            } else {
                echo 'Sicherheits-Token ungültig oder Sitzung abgelaufen. Bitte gehe zurück und lade die Seite neu.';
            }
            exit;
        }
    }
}
