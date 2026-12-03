<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Produktkatalog aus der Datenbank (A10–A14a). Suche, Kategorie-Filter und Sortierung sind kombinierbar.
 */
final class Catalog
{
    public const SORTS = [
        'relevanz'   => 'Relevanz',
        'neu'        => 'Neueste zuerst',
        'preis_auf'  => 'Preis: aufsteigend',
        'preis_ab'   => 'Preis: absteigend',
        'name'       => 'Name A–Z',
    ];

    public static function categories(): array
    {
        return Database::run(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.active = 1) AS product_count
               FROM categories c ORDER BY c.sort, c.name'
        )->fetchAll();
    }

    public static function category(string $slug): ?array
    {
        return Database::run('SELECT * FROM categories WHERE slug = ?', [$slug])->fetch() ?: null;
    }

    /** Für LIKE-Suche: Platzhalterzeichen des Nutzers maskieren */
    public static function likeEscape(string $s): string
    {
        return '%' . addcslashes($s, '\\%_') . '%';
    }

    /**
     * @param array{q?:string, cat?:string, sort?:string, available?:bool, new?:bool, limit?:int, include_inactive?:bool} $f
     */
    public static function search(array $f = []): array
    {
        $where  = [];
        $params = [];
        if (empty($f['include_inactive'])) {
            $where[] = 'p.active = 1';
        }
        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)';
            $like = self::likeEscape(mb_substr($q, 0, 100));
            array_push($params, $like, $like, $like);
        }
        if (!empty($f['cat'])) {
            $where[] = 'c.slug = ?';
            $params[] = $f['cat'];
        }
        if (!empty($f['new'])) {
            $where[] = 'p.is_new = 1';
        }
        $having = !empty($f['available']) ? 'HAVING total_stock > 0' : '';

        $order = match ($f['sort'] ?? 'relevanz') {
            'preis_auf' => 'min_price ASC, p.name ASC',
            'preis_ab'  => 'min_price DESC, p.name ASC',
            'neu'       => 'p.created_at DESC, p.id DESC',
            'name'      => 'p.name ASC',
            default     => 'p.is_new DESC, (total_stock > 0) DESC, p.id ASC',
        };
        $limit = isset($f['limit']) ? ' LIMIT ' . max(1, (int)$f['limit']) : '';

        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       MIN(v.price_cents) AS min_price, MAX(v.price_cents) AS max_price,
                       COALESCE(SUM(v.stock),0) AS total_stock, COUNT(v.id) AS variant_count
                  FROM products p
                  JOIN categories c ON c.id = p.category_id
                  JOIN product_variants v ON v.product_id = p.id
                 ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
                 GROUP BY p.id ' . $having . '
                 ORDER BY ' . $order . $limit;
        return Database::run($sql, $params)->fetchAll();
    }

    public static function productBySlug(string $slug, bool $includeInactive = false): ?array
    {
        $p = Database::run(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.slug = ?' . ($includeInactive ? '' : ' AND p.active = 1'),
            [$slug]
        )->fetch();
        if (!$p) {
            return null;
        }
        $p['variants'] = self::variants((int)$p['id']);
        return $p;
    }

    public static function variants(int $productId): array
    {
        return Database::run('SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort, id', [$productId])->fetchAll();
    }

    /** Variante inkl. Produktstatus – Preis und Bestand kommen immer vom Server (A14, A19) */
    public static function variant(int $variantId): ?array
    {
        return Database::run(
            'SELECT v.*, p.name AS product_name, p.active AS product_active, p.slug, p.image
               FROM product_variants v JOIN products p ON p.id = v.product_id WHERE v.id = ?',
            [$variantId]
        )->fetch() ?: null;
    }

    public static function related(array $product, int $limit = 4): array
    {
        return Database::run(
            'SELECT p.*, MIN(v.price_cents) AS min_price, MAX(v.price_cents) AS max_price, SUM(v.stock) AS total_stock
               FROM products p JOIN product_variants v ON v.product_id = p.id
              WHERE p.active = 1 AND p.id <> ? GROUP BY p.id
              ORDER BY (p.category_id = ?) DESC, p.is_new DESC, p.id LIMIT ' . (int)$limit,
            [$product['id'], $product['category_id']]
        )->fetchAll();
    }
}
