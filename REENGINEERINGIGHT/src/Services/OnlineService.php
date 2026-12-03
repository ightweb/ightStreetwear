<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Bonus: Online-Anzeige. Jede Session meldet sich beim Seitenaufruf bzw. per asynchronem Heartbeat.
 * Als "online" zählt, wer in den letzten TIMEOUT Sekunden aktiv war – ohne Annahme, dass sich Nutzer ausloggen.
 * Gespeichert wird nur ein SHA-256-Hash der Session-ID.
 */
final class OnlineService
{
    public const TIMEOUT = 300;

    public static function touch(string $sessionId, ?int $userId): void
    {
        if ($sessionId === '') {
            return;
        }
        Database::run(
            'INSERT INTO online_sessions (session_hash, user_id, last_seen) VALUES (?,?,NOW())
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), last_seen = NOW()',
            [hash('sha256', $sessionId), $userId]
        );
        if (random_int(1, 50) === 1) { // gelegentlich aufräumen
            Database::run('DELETE FROM online_sessions WHERE last_seen < NOW() - INTERVAL 1 DAY');
        }
    }

    public static function count(): int
    {
        return (int)Database::run('SELECT COUNT(*) FROM online_sessions WHERE last_seen >= NOW() - INTERVAL ' . self::TIMEOUT . ' SECOND')->fetchColumn();
    }
}
