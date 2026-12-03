<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Database;

// Newsletter-Anmeldung (wird nur gespeichert, kein Versand)
$back = safe_next($_POST['back'] ?? null, '/');
if (is_post()) {
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        flash('error', 'Newsletter: Bitte eine gültige E-Mail-Adresse eingeben.');
    } else {
        Database::run('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)', [$email]);
        flash('success', 'Danke! Du bist für den Newsletter angemeldet.');
    }
}
redirect($back);
