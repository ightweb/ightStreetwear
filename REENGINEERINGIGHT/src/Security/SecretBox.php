<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Config;

/**
 * Verschlüsselt TOTP-Secrets mit libsodium (XSalsa20-Poly1305) und dem APP-Key aus config.php.
 * Ein Datenbank-Dump allein verrät damit keine Secrets (A36).
 */
final class SecretBox
{
    private static function key(): string
    {
        $key = base64_decode((string)Config::get('app.key'), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException('app.key in config/config.php fehlt oder ist ungültig – php bin/init-config.php ausführen.');
        }
        return $key;
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    public static function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new \RuntimeException('Secret beschädigt');
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key());
        if ($plain === false) {
            throw new \RuntimeException('Secret konnte nicht entschlüsselt werden (APP-Key geändert?)');
        }
        return $plain;
    }
}
