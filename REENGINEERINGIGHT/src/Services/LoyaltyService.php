<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Bonus: Treuepunkte – 550 Registrierung, 5 je Login, 50 je Kauf.
 * Einmalige Vergabe über UNIQUE(user_id, reason, reference) + INSERT IGNORE; Kauf-Punkte in derselben
 * Transaktion wie die Bestellung (transaktionssicher).
 */
final class LoyaltyService
{
    public const POINTS = ['registrierung' => 550, 'login' => 5, 'kauf' => 50];

    public static function award(int $userId, string $reason, string $reference): bool
    {
        $stmt = Database::run(
            'INSERT IGNORE INTO loyalty_points (user_id, points, reason, reference) VALUES (?,?,?,?)',
            [$userId, self::POINTS[$reason], $reason, $reference]
        );
        return $stmt->rowCount() === 1;
    }

    public static function balance(int $userId): int
    {
        return (int)Database::run('SELECT COALESCE(SUM(points),0) FROM loyalty_points WHERE user_id = ?', [$userId])->fetchColumn();
    }

    public static function history(int $userId): array
    {
        return Database::run('SELECT * FROM loyalty_points WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$userId])->fetchAll();
    }
}
