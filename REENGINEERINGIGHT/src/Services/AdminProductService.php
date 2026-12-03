<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Produktverwaltung für Admins (A30): aktivieren/deaktivieren, Preis und Bestand je Variante ändern.
 * Jede Änderung wird mit altem/neuem Wert protokolliert (A33). Wirkt sofort im Katalog.
 */
final class AdminProductService
{
    public static function all(): array
    {
        $products = Database::run(
            'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY c.sort, p.name'
        )->fetchAll();
        $variants = Database::run('SELECT * FROM product_variants ORDER BY product_id, sort, id')->fetchAll();
        $byProduct = [];
        foreach ($variants as $v) {
            $byProduct[$v['product_id']][] = $v;
        }
        foreach ($products as &$p) {
            $p['variants'] = $byProduct[$p['id']] ?? [];
        }
        return $products;
    }

    public static function setActive(int $productId, bool $active, ?array $actor = null): void
    {
        $p = Database::run('SELECT id, sku, active FROM products WHERE id = ?', [$productId])->fetch();
        if (!$p) {
            throw new ShopException('Produkt nicht gefunden.');
        }
        Database::run('UPDATE products SET active = ? WHERE id = ?', [$active ? 1 : 0, $productId]);
        AuditLog::log($active ? 'product.activated' : 'product.deactivated', 'product', $productId, ['sku' => $p['sku']], $actor);
    }

    /** @return array<string> Liste der Änderungen */
    public static function updateVariant(int $variantId, string $priceInput, string $stockInput, ?array $actor = null): array
    {
        $price = Pricing::parseEuro($priceInput);
        if ($price === null || $price <= 0) {
            throw new ShopException('Ungültiger Preis „' . $priceInput . '“. Beispiel: 19,99');
        }
        if (!preg_match('/^\d{1,6}$/', trim($stockInput))) {
            throw new ShopException('Ungültiger Bestand „' . $stockInput . '“. Erlaubt: ganze Zahl ≥ 0.');
        }
        $stock = (int)trim($stockInput);

        return Database::transaction(function () use ($variantId, $price, $stock, $actor) {
            $v = Database::run('SELECT * FROM product_variants WHERE id = ? FOR UPDATE', [$variantId])->fetch();
            if (!$v) {
                throw new ShopException('Variante nicht gefunden.');
            }
            $changes = [];
            if ((int)$v['price_cents'] !== $price) {
                Database::run('UPDATE product_variants SET price_cents = ? WHERE id = ?', [$price, $variantId]);
                AuditLog::log('product.price_changed', 'variant', $variantId, ['sku' => $v['sku'], 'old_cents' => (int)$v['price_cents'], 'new_cents' => $price], $actor);
                $changes[] = 'Preis ' . money((int)$v['price_cents']) . ' → ' . money($price);
            }
            if ((int)$v['stock'] !== $stock) {
                Database::run('UPDATE product_variants SET stock = ? WHERE id = ?', [$stock, $variantId]);
                AuditLog::log('product.stock_changed', 'variant', $variantId, ['sku' => $v['sku'], 'old' => (int)$v['stock'], 'new' => $stock], $actor);
                $changes[] = 'Bestand ' . (int)$v['stock'] . ' → ' . $stock;
            }
            return $changes;
        });
    }
}
