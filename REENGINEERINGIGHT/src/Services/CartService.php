<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Persistenter Warenkorb in der Datenbank (A15) – bleibt nach Neuladen und erneutem Login erhalten.
 * Mengen: ganze Zahlen 1..99 und höchstens verfügbarer Bestand (A16). Preise kommen nur vom Server (A19).
 */
final class CartService
{
    public static function cartId(int $userId): int
    {
        Database::run('INSERT IGNORE INTO carts (user_id) VALUES (?)', [$userId]);
        return (int)Database::run('SELECT id FROM carts WHERE user_id = ?', [$userId])->fetchColumn();
    }

    /** Positionen mit aktuellen Preisen/Beständen */
    public static function items(int $userId): array
    {
        return Database::run(
            'SELECT ci.variant_id, ci.quantity, v.sku, v.label AS variant_label, v.price_cents AS unit_price_cents,
                    v.stock, p.id AS product_id, p.name AS product_name, p.slug, p.image, p.image_alt, p.active AS product_active,
                    (SELECT COUNT(*) FROM product_variants v2 WHERE v2.product_id = p.id) AS variant_count
               FROM carts c
               JOIN cart_items ci ON ci.cart_id = c.id
               JOIN product_variants v ON v.id = ci.variant_id
               JOIN products p ON p.id = v.product_id
              WHERE c.user_id = ?
              ORDER BY ci.added_at, ci.id',
            [$userId]
        )->fetchAll();
    }

    public static function count(int $userId): int
    {
        return (int)Database::run(
            'SELECT COALESCE(SUM(ci.quantity),0) FROM carts c JOIN cart_items ci ON ci.cart_id = c.id WHERE c.user_id = ?',
            [$userId]
        )->fetchColumn();
    }

    private static function orderableVariant(int $variantId): array
    {
        $v = Catalog::variant($variantId);
        if (!$v || !(int)$v['product_active']) {
            throw new ShopException('Dieser Artikel ist nicht verfügbar.');
        }
        if ((int)$v['stock'] < 1) {
            throw new ShopException('„' . $v['product_name'] . ' – ' . $v['label'] . '“ ist leider ausverkauft.');
        }
        return $v;
    }

    private static function currentQty(int $cartId, int $variantId): int
    {
        return (int)Database::run('SELECT quantity FROM cart_items WHERE cart_id = ? AND variant_id = ?', [$cartId, $variantId])->fetchColumn();
    }

    private static function checkQty(int $qty, array $v): void
    {
        if ($qty > Pricing::MAX_QTY) {
            throw new ShopException('Maximal ' . Pricing::MAX_QTY . ' Stück pro Artikel möglich.');
        }
        if ($qty > (int)$v['stock']) {
            throw new ShopException('Nur noch ' . (int)$v['stock'] . ' Stück von „' . $v['product_name'] . ' – ' . $v['label'] . '“ verfügbar.');
        }
    }

    public static function add(int $userId, int $variantId, mixed $rawQty): void
    {
        $qty = Pricing::parseQuantity($rawQty);
        if ($qty === null) {
            throw new ShopException('Ungültige Menge. Erlaubt sind ganze Zahlen von 1 bis 99.');
        }
        $v = self::orderableVariant($variantId);
        $cartId = self::cartId($userId);
        $newQty = self::currentQty($cartId, $variantId) + $qty;
        self::checkQty($newQty, $v);
        Database::run(
            'INSERT INTO cart_items (cart_id, variant_id, quantity) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)',
            [$cartId, $variantId, $newQty]
        );
        Database::run('UPDATE carts SET updated_at = NOW() WHERE id = ?', [$cartId]);
    }

    public static function update(int $userId, int $variantId, mixed $rawQty): void
    {
        $qty = Pricing::parseQuantity($rawQty);
        if ($qty === null) {
            throw new ShopException('Ungültige Menge. Erlaubt sind ganze Zahlen von 1 bis 99.');
        }
        $cartId = self::cartId($userId);
        if (self::currentQty($cartId, $variantId) === 0) {
            throw new ShopException('Dieser Artikel ist nicht in deinem Warenkorb.');
        }
        $v = self::orderableVariant($variantId);
        self::checkQty($qty, $v);
        Database::run('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND variant_id = ?', [$qty, $cartId, $variantId]);
    }

    public static function remove(int $userId, int $variantId): void
    {
        Database::run('DELETE FROM cart_items WHERE cart_id = ? AND variant_id = ?', [self::cartId($userId), $variantId]);
    }

    public static function clear(int $userId): void
    {
        Database::run('DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?', [$userId]);
    }

    /** JSON-Darstellung für Drawer/Warenkorbseite – alle Beträge serverseitig berechnet und formatiert */
    public static function payload(int $userId): array
    {
        $s = self::summary($userId);
        return [
            'ok'    => true,
            'count' => $s['count'],
            'lines' => array_map(fn($l) => [
                'variant_id' => (int)$l['variant_id'], 'name' => $l['product_name'], 'label' => $l['variant_label'],
                'show_label' => (int)$l['variant_count'] > 1 || $l['variant_label'] !== 'One Size',
                'url' => url('/product.php?slug=' . rawurlencode($l['slug'])), 'image' => product_image($l['image']),
                'quantity' => (int)$l['quantity'], 'stock' => (int)$l['stock'], 'orderable' => $l['orderable'],
                'unit' => money((int)$l['unit_price_cents']), 'line_total' => money($l['line_total_cents']),
                'discount_percent' => $l['discount_percent'], 'discount' => money($l['discount_cents']), 'final' => money($l['final_cents']),
            ], $s['lines']),
            'goods'         => money($s['goods_cents']),
            'item_discount' => money($s['item_discount_cents']),
            'subtotal'      => money($s['subtotal_cents']),
            'issues'        => $s['issues'],
        ];
    }

    /**
     * Server-seitige Zusammenfassung: Positionen mit Rabatt, Hinweise zu nicht (mehr) bestellbaren Positionen.
     */
    public static function summary(int $userId, int $couponPercent = 0, ?string $shipping = null): array
    {
        $items = self::items($userId);
        $issues = [];
        foreach ($items as &$it) {
            $it['orderable'] = (int)$it['product_active'] === 1 && (int)$it['stock'] >= (int)$it['quantity'];
            if (!(int)$it['product_active'] || (int)$it['stock'] === 0) {
                $issues[] = '„' . $it['product_name'] . ' – ' . $it['variant_label'] . '“ ist nicht mehr verfügbar. Bitte entfernen.';
            } elseif ((int)$it['stock'] < (int)$it['quantity']) {
                $issues[] = 'Von „' . $it['product_name'] . ' – ' . $it['variant_label'] . '“ sind nur noch ' . (int)$it['stock'] . ' Stück verfügbar. Bitte Menge anpassen.';
            }
        }
        unset($it);
        $calc = Pricing::calculate($items, $couponPercent, $shipping);
        $calc['issues'] = $issues;
        $calc['count'] = array_sum(array_column($items, 'quantity'));
        return $calc;
    }
}
