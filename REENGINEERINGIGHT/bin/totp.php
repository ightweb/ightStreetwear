<?php
declare(strict_types=1);

/**
 * NUR ENTWICKLUNG: zeigt den aktuellen 6-stelligen Code eines Demo-Kontos an –
 * praktisch für Tests ohne Smartphone. Funktioniert nur bei app.env = dev.
 *   php bin/totp.php kunde@ight.test
 */

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Config;
use App\Core\Database;
use App\Security\SecretBox;
use App\Security\Totp;

if (!Config::isDev()) {
    fwrite(STDERR, "Nur im Entwicklungsmodus verfügbar.\n");
    exit(1);
}
$email = $argv[1] ?? '';
$row = Database::run('SELECT totp_secret_enc FROM users WHERE email = ? AND totp_enabled = 1', [$email])->fetch();
if (!$row) {
    fwrite(STDERR, "Kein Konto mit eingerichteter 2FA: {$email}\n");
    exit(1);
}
$secret = SecretBox::decrypt($row['totp_secret_enc']);
$remaining = Totp::PERIOD - (time() % Totp::PERIOD);
echo Totp::now($secret) . "   (noch {$remaining} s gültig)\n";
