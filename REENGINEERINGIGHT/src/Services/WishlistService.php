<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Bonus: Merkliste – serverseitig gespeichert, bleibt nach Login erhalten */
final class WishlistService
{
    /** @return bool true = jetzt auf der Merkliste */
    public static function toggle(int $userId, int $productId): bool
    {
        if (!Database::run('SELECT 1 FROM products WHERE id = ?', [$productId])->fetchColumn()) {
            throw new ShopException('Produkt nicht gefunden.');
        }
        $del = Database::run('DELETE FROM wishlist_items WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
        if ($del->rowCount() > 0) {
            return false;
        }
        Database::run('INSERT IGNORE INTO wishlist_items (user_id, product_id) VALUES (?,?)', [$userId, $productId]);
        return true;
    }

    public static function productIds(int $userId): array
    {
        return array_map('intval', array_column(Database::run('SELECT product_id FROM wishlist_items WHERE user_id = ?', [$userId])->fetchAll(), 'product_id'));
    }

    public static function products(int $userId): array
    {
        return Database::run(
            'SELECT p.*, MIN(v.price_cents) AS min_price, MAX(v.price_cents) AS max_price, SUM(v.stock) AS total_stock
               FROM wishlist_items w JOIN products p ON p.id = w.product_id JOIN product_variants v ON v.product_id = p.id
              WHERE w.user_id = ? GROUP BY p.id ORDER BY MAX(w.created_at) DESC',
            [$userId]
        )->fetchAll();
    }
}
