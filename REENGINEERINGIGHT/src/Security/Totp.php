<?php
declare(strict_types=1);

namespace App\Security;

/**
 * TOTP nach RFC 6238 (HMAC-SHA1, 30 Sekunden, 6 Ziffern) – serverseitige Prüfung (A07, A09a).
 *
 * - Zeitfenster: aktueller Schritt ± 1 (max. 30 s Uhrabweichung); ältere Codes gelten als abgelaufen.
 * - Replay-Schutz: Ein bereits verwendeter Zeitschritt wird nicht erneut akzeptiert.
 * - Versuchslimit: wird in AuthService über users.totp_failed_attempts umgesetzt.
 */
final class Totp
{
    public const PERIOD = 30;
    public const DIGITS = 6;
    public const WINDOW = 1;

    /** 160-Bit-Secret, Base32-kodiert (32 Zeichen) */
    public static function generateSecret(): string
    {
        return Base32::encode(random_bytes(20));
    }

    public static function timeStep(?int $timestamp = null): int
    {
        return intdiv($timestamp ?? time(), self::PERIOD);
    }

    /** Berechnet den Code für einen Zeitschritt (RFC 4226 dynamic truncation) */
    public static function codeAt(string $base32Secret, int $step, string $algo = 'sha1', int $digits = self::DIGITS): string
    {
        $key = Base32::decode($base32Secret);
        $counter = pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF); // 8 Byte Big Endian
        $hash = hash_hmac($algo, $counter, $key, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
                | ((ord($hash[$offset + 1]) & 0xFF) << 16)
                | ((ord($hash[$offset + 2]) & 0xFF) << 8)
                | (ord($hash[$offset + 3]) & 0xFF);
        return str_pad((string)($binary % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    public static function now(string $base32Secret, ?int $timestamp = null): string
    {
        return self::codeAt($base32Secret, self::timeStep($timestamp));
    }

    /**
     * Prüft einen Code. Gibt den passenden Zeitschritt zurück oder null.
     * $lastUsedStep verhindert, dass derselbe Code zweimal funktioniert.
     */
    public static function verify(string $base32Secret, string $code, ?int $lastUsedStep = null, ?int $timestamp = null): ?int
    {
        if (!preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $current = self::timeStep($timestamp);
        for ($i = -self::WINDOW; $i <= self::WINDOW; $i++) {
            $step = $current + $i;
            if ($lastUsedStep !== null && $step <= $lastUsedStep) {
                continue;
            }
            if (hash_equals(self::codeAt($base32Secret, $step), $code)) {
                return $step;
            }
        }
        return null;
    }

    public static function provisioningUri(string $issuer, string $account, string $secret): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            rawurlencode($issuer), rawurlencode($account), $secret, rawurlencode($issuer), self::DIGITS, self::PERIOD
        );
    }
}
