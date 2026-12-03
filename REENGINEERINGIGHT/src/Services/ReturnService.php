<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Retouren (A32a, T17): Admin retourniert Positionen mit Menge und Status.
 * - Menge: ganze Zahl, höchstens bestellte Menge minus bereits retournierte (nicht abgelehnte) Menge
 * - Doppelte Anfrage: request_token ist UNIQUE -> gleiches Formular zweimal = abgewiesen
 * - Bestand wird bei Bestätigung genau einmal zurückgebucht (bedingtes UPDATE status='angefragt')
 */
final class ReturnService
{
    public const STATUS_LABELS = ['angefragt' => 'Angefragt', 'bestaetigt' => 'Bestätigt', 'abgelehnt' => 'Abgelehnt'];

    public static function newToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** @return int ID der Retoure */
    public static function create(int $orderItemId, mixed $rawQty, string $status, string $reason, string $requestToken, ?array $actor = null): int
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $requestToken)) {
            throw new ShopException('Ungültige Retourenanfrage. Bitte Seite neu laden.');
        }
        if (!in_array($status, ['angefragt', 'bestaetigt'], true)) {
            throw new ShopException('Ungültiger Retourenstatus.');
        }
        $qty = Pricing::parseQuantity($rawQty);
        if ($qty === null) {
            throw new ShopException('Ungültige Retourenmenge. Erlaubt sind ganze Zahlen ab 1.');
        }

        return Database::transaction(function () use ($orderItemId, $qty, $status, $reason, $requestToken, $actor) {
            $item = Database::run(
                'SELECT oi.*, o.status AS order_status, o.order_number FROM order_items oi JOIN orders o ON o.id = oi.order_id
                  WHERE oi.id = ? FOR UPDATE',
                [$orderItemId]
            )->fetch();
            if (!$item) {
                throw new ShopException('Bestellposition nicht gefunden.');
            }
            if ($item['order_status'] !== 'versendet') {
                throw new ShopException('Retouren sind nur für versendete Bestellungen möglich (Vorher bitte stornieren).');
            }
            if (Database::run('SELECT 1 FROM returns WHERE request_token = ?', [$requestToken])->fetchColumn()) {
                throw new ShopException('Diese Retourenanfrage wurde bereits erfasst (doppelte Anfrage abgewiesen).');
            }
            $already = (int)Database::run(
                "SELECT COALESCE(SUM(quantity),0) FROM returns WHERE order_item_id = ? AND status <> 'abgelehnt'",
                [$orderItemId]
            )->fetchColumn();
            $open = (int)$item['quantity'] - $already;
            if ($qty > $open) {
                throw new ShopException('Retourenmenge zu hoch: bestellt ' . (int)$item['quantity'] . ', bereits retourniert ' . $already
                    . ', möglich noch ' . max(0, $open) . '.');
            }
            Database::run(
                'INSERT INTO returns (order_item_id, quantity, status, reason, request_token, created_by) VALUES (?,?,?,?,?,?)',
                [$orderItemId, $qty, 'angefragt', mb_substr(trim($reason), 0, 255) ?: null, $requestToken, $actor['id'] ?? null]
            );
            $id = (int)Database::pdo()->lastInsertId();
            AuditLog::log('return.created', 'return', $id, ['order_number' => $item['order_number'], 'sku' => $item['sku'], 'quantity' => $qty], $actor);
            if ($status === 'bestaetigt') {
                self::confirmInTx($id, $actor);
            }
            return $id;
        });
    }

    public static function confirm(int $returnId, ?array $actor = null): void
    {
        Database::transaction(fn() => self::confirmInTx($returnId, $actor));
    }

    private static function confirmInTx(int $returnId, ?array $actor): void
    {
        $ret = Database::run(
            'SELECT r.*, oi.variant_id, oi.quantity AS ordered_qty, oi.final_cents, oi.sku, o.order_number
               FROM returns r JOIN order_items oi ON oi.id = r.order_item_id JOIN orders o ON o.id = oi.order_id
              WHERE r.id = ? FOR UPDATE',
            [$returnId]
        )->fetch();
        if (!$ret) {
            throw new ShopException('Retoure nicht gefunden.');
        }
        // anteiliger Erstattungsbetrag der Position (kaufmännisch gerundet, ganzzahlig)
        $refund = intdiv((int)$ret['final_cents'] * (int)$ret['quantity'] * 2 + (int)$ret['ordered_qty'], 2 * (int)$ret['ordered_qty']);
        $upd = Database::run(
            "UPDATE returns SET status = 'bestaetigt', restocked = 1, refund_cents = ?, processed_at = NOW()
              WHERE id = ? AND status = 'angefragt' AND restocked = 0",
            [$refund, $returnId]
        );
        if ($upd->rowCount() !== 1) {
            throw new ShopException('Diese Retoure wurde bereits bearbeitet – keine zweite Rückbuchung.');
        }
        if ($ret['variant_id']) {
            Database::run('UPDATE product_variants SET stock = stock + ? WHERE id = ?', [$ret['quantity'], $ret['variant_id']]);
        }
        AuditLog::log('return.confirmed', 'return', $returnId, [
            'order_number' => $ret['order_number'], 'sku' => $ret['sku'], 'quantity' => (int)$ret['quantity'], 'refund_cents' => $refund,
        ], $actor);
    }

    public static function reject(int $returnId, ?array $actor = null): void
    {
        $upd = Database::run("UPDATE returns SET status = 'abgelehnt', processed_at = NOW() WHERE id = ? AND status = 'angefragt'", [$returnId]);
        if ($upd->rowCount() !== 1) {
            throw new ShopException('Diese Retoure wurde bereits bearbeitet.');
        }
        AuditLog::log('return.rejected', 'return', $returnId, [], $actor);
    }

    public static function forOrder(int $orderId): array
    {
        return Database::run(
            'SELECT r.*, oi.product_name, oi.variant_label, oi.sku FROM returns r JOIN order_items oi ON oi.id = r.order_item_id
              WHERE oi.order_id = ? ORDER BY r.id',
            [$orderId]
        )->fetchAll();
    }
}
