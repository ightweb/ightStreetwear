<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Security\Auth;

/**
 * Ereignisprotokoll (A33): Zeitpunkt, Akteur, Aktion. Sensible Felder werden vor dem Speichern entfernt.
 */
final class AuditLog
{
    private const FORBIDDEN_KEYS = ['password', 'pass', 'password_hash', 'token', 'secret', 'totp', 'code', 'csrf', '_csrf'];

    public static function log(string $action, string $entityType, ?int $entityId = null, array $details = [], ?array $actor = null): void
    {
        $actor ??= Auth::user();
        Database::run(
            'INSERT INTO event_log (actor_user_id, actor_label, action, entity_type, entity_id, details) VALUES (?,?,?,?,?,?)',
            [
                $actor['id'] ?? null,
                $actor['email'] ?? 'System',
                $action,
                $entityType,
                $entityId,
                $details ? json_encode(self::scrub($details), JSON_UNESCAPED_UNICODE) : null,
            ]
        );
    }

    private static function scrub(array $details): array
    {
        foreach ($details as $key => $value) {
            foreach (self::FORBIDDEN_KEYS as $bad) {
                if (is_string($key) && stripos($key, $bad) !== false) {
                    unset($details[$key]);
                    continue 2;
                }
            }
            if (is_array($value)) {
                $details[$key] = self::scrub($value);
            }
        }
        return $details;
    }

    public static function latest(int $limit = 200, ?string $actionPrefix = null): array
    {
        if ($actionPrefix) {
            return Database::run(
                'SELECT * FROM event_log WHERE action LIKE ? ORDER BY id DESC LIMIT ' . (int)$limit,
                [$actionPrefix . '%']
            )->fetchAll();
        }
        return Database::run('SELECT * FROM event_log ORDER BY id DESC LIMIT ' . (int)$limit)->fetchAll();
    }
}
