<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * CSV-Produktimport (A30a, T16).
 *
 * Format (UTF-8, Trennzeichen ; oder ,; Kopfzeile Pflicht):
 *   product_sku;name;category;description;variant_sku;variant_label;price;stock;active;image
 * Eine Zeile = eine Variante. Mehrere Zeilen mit gleicher product_sku = mehrere Varianten eines Produkts.
 *
 * 1. parse()  -> Vorschau + konkrete Fehler je Zeile (nichts wird geschrieben)
 * 2. import() -> nur wenn fehlerfrei; alles in EINER Transaktion (keine Teilimporte)
 */
final class CsvImportService
{
    public const COLUMNS = ['product_sku', 'name', 'category', 'description', 'variant_sku', 'variant_label', 'price', 'stock', 'active'];
    public const OPTIONAL = ['image'];
    public const MAX_ROWS = 2000;

    public static function parse(string $content): array
    {
        $errors = [];
        $rows = [];
        if (!mb_check_encoding($content, 'UTF-8')) {
            return ['rows' => [], 'errors' => [0 => ['Die Datei ist nicht UTF-8-kodiert. Bitte als „CSV UTF-8“ speichern.']], 'summary' => []];
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? ''; // BOM entfernen
        $lines = preg_split('/\r\n|\n|\r/', trim($content)) ?: [];
        if (count($lines) < 2) {
            return ['rows' => [], 'errors' => [0 => ['Die Datei enthält keine Datenzeilen.']], 'summary' => []];
        }
        if (count($lines) - 1 > self::MAX_ROWS) {
            return ['rows' => [], 'errors' => [0 => ['Zu viele Zeilen (max. ' . self::MAX_ROWS . ').']], 'summary' => []];
        }
        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn($h) => strtolower(trim($h)), str_getcsv($lines[0], $delimiter, '"', ''));
        $missing = array_diff(self::COLUMNS, $header);
        if ($missing) {
            return ['rows' => [], 'errors' => [1 => ['Fehlende Spalten in der Kopfzeile: ' . implode(', ', $missing)]], 'summary' => []];
        }

        $categories = array_column(Database::run('SELECT id, slug FROM categories')->fetchAll(), 'id', 'slug');
        $dbVariants = array_column(Database::run('SELECT v.sku, p.sku AS product_sku FROM product_variants v JOIN products p ON p.id = v.product_id')->fetchAll(), 'product_sku', 'sku');
        $dbProducts = array_flip(array_column(Database::run('SELECT sku FROM products')->fetchAll(), 'sku'));
        $seenVariants = [];
        $productData = [];

        for ($i = 1; $i < count($lines); $i++) {
            $lineNo = $i + 1;
            if (trim($lines[$i]) === '') {
                continue;
            }
            $cells = str_getcsv($lines[$i], $delimiter, '"', '');
            if (count($cells) !== count($header)) {
                $errors[$lineNo][] = 'Spaltenanzahl stimmt nicht (' . count($cells) . ' statt ' . count($header) . ').';
                continue;
            }
            $r = array_map('trim', array_combine($header, $cells));
            $r['product_sku'] = strtoupper($r['product_sku']);
            $r['variant_sku'] = strtoupper($r['variant_sku']);
            $e = [];
            if (!preg_match('/^[A-Za-z0-9\-]{3,40}$/', $r['product_sku'])) {
                $e[] = 'product_sku ungültig (3–40 Zeichen: A–Z, 0–9, -).';
            }
            if (mb_strlen($r['name']) < 2 || mb_strlen($r['name']) > 150) {
                $e[] = 'name fehlt oder ist zu lang.';
            }
            if (!isset($categories[$r['category']])) {
                $e[] = 'Kategorie „' . $r['category'] . '“ existiert nicht (erlaubt: ' . implode(', ', array_keys($categories)) . ').';
            }
            if (mb_strlen($r['description']) < 5) {
                $e[] = 'description ist zu kurz (min. 5 Zeichen).';
            }
            if (!preg_match('/^[A-Za-z0-9\-]{3,50}$/', $r['variant_sku'])) {
                $e[] = 'variant_sku ungültig.';
            } elseif (isset($seenVariants[$r['variant_sku']])) {
                $e[] = 'variant_sku „' . $r['variant_sku'] . '“ kommt doppelt vor (Zeile ' . $seenVariants[$r['variant_sku']] . ').';
            } elseif (isset($dbVariants[$r['variant_sku']]) && $dbVariants[$r['variant_sku']] !== $r['product_sku']) {
                $e[] = 'variant_sku „' . $r['variant_sku'] . '“ gehört bereits zu Produkt ' . $dbVariants[$r['variant_sku']] . '.';
            }
            if ($r['variant_label'] === '' || mb_strlen($r['variant_label']) > 40) {
                $e[] = 'variant_label fehlt.';
            }
            $price = Pricing::parseEuro($r['price']);
            if ($price === null || $price <= 0) {
                $e[] = 'price „' . $r['price'] . '“ ist kein gültiger Preis (z. B. 19,99).';
            }
            if (!preg_match('/^\d{1,6}$/', $r['stock'])) {
                $e[] = 'stock „' . $r['stock'] . '“ muss eine ganze Zahl ≥ 0 sein.';
            }
            $active = strtolower($r['active']);
            if (!in_array($active, ['1', '0', 'ja', 'nein', 'true', 'false'], true)) {
                $e[] = 'active muss 1/0 bzw. ja/nein sein.';
            }
            $image = $r['image'] ?? '';
            if ($image !== '' && !preg_match('#^[a-z0-9\-_]+\.(jpg|jpeg|png|webp|svg)$#i', $image)) {
                $e[] = 'image muss ein Dateiname in public/assets/img/products sein.';
            } elseif ($image !== '' && !is_file(BASE_PATH . '/public/assets/img/products/' . $image)) {
                $e[] = 'Bilddatei „' . $image . '“ nicht gefunden.';
            }
            // Produktdaten müssen innerhalb der Datei konsistent sein
            if (isset($productData[$r['product_sku']])) {
                $p = $productData[$r['product_sku']];
                if ($p['name'] !== $r['name'] || $p['category'] !== $r['category']) {
                    $e[] = 'Name/Kategorie weichen von früherer Zeile desselben Produkts ab.';
                }
            }
            if ($e) {
                $errors[$lineNo] = $e;
                continue;
            }
            $seenVariants[$r['variant_sku']] = $lineNo;
            $productData[$r['product_sku']] = $r;
            $rows[] = [
                'line' => $lineNo, 'product_sku' => strtoupper($r['product_sku']), 'name' => $r['name'],
                'category' => $r['category'], 'category_id' => (int)$categories[$r['category']],
                'description' => $r['description'], 'variant_sku' => strtoupper($r['variant_sku']),
                'variant_label' => $r['variant_label'], 'price_cents' => $price, 'stock' => (int)$r['stock'],
                'active' => in_array($active, ['1', 'ja', 'true'], true) ? 1 : 0,
                'image' => $image, 'is_update' => isset($dbVariants[$r['variant_sku']]),
                'product_exists' => isset($dbProducts[$r['product_sku']]),
            ];
        }

        $summary = [
            'rows'          => count($rows),
            'products'      => count(array_unique(array_column($rows, 'product_sku'))),
            'new_variants'  => count(array_filter($rows, fn($r) => !$r['is_update'])),
            'upd_variants'  => count(array_filter($rows, fn($r) => $r['is_update'])),
        ];
        return ['rows' => $rows, 'errors' => $errors, 'summary' => $summary];
    }

    /** Importiert nur fehlerfreie Daten – alles oder nichts. */
    public static function import(string $content, ?array $actor = null): array
    {
        $parsed = self::parse($content);
        if ($parsed['errors']) {
            throw new ShopException('Import abgebrochen: Die Datei enthält ' . count($parsed['errors']) . ' fehlerhafte Zeile(n). Es wurde nichts importiert.');
        }
        return Database::transaction(function () use ($parsed, $actor) {
            $productIds = [];
            foreach ($parsed['rows'] as $r) {
                $sku = $r['product_sku'];
                if (!isset($productIds[$sku])) {
                    $existing = Database::run('SELECT id FROM products WHERE sku = ?', [$sku])->fetchColumn();
                    if ($existing) {
                        Database::run('UPDATE products SET name = ?, category_id = ?, description = ?, active = ?' . ($r['image'] ? ', image = ?' : '') . ' WHERE id = ?',
                            array_merge([$r['name'], $r['category_id'], $r['description'], $r['active']], $r['image'] ? [$r['image']] : [], [$existing]));
                        $productIds[$sku] = (int)$existing;
                    } else {
                        $slug = self::uniqueSlug($r['name']);
                        Database::run(
                            'INSERT INTO products (category_id, sku, name, slug, description, image, image_alt, is_new, active) VALUES (?,?,?,?,?,?,?,1,?)',
                            [$r['category_id'], $sku, $r['name'], $slug, $r['description'], $r['image'] ?: 'placeholder.svg', $r['name'] . ' – Produktbild', $r['active']]
                        );
                        $productIds[$sku] = (int)Database::pdo()->lastInsertId();
                    }
                }
                Database::run(
                    'INSERT INTO product_variants (product_id, sku, label, price_cents, stock) VALUES (?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE label = VALUES(label), price_cents = VALUES(price_cents), stock = VALUES(stock)',
                    [$productIds[$sku], $r['variant_sku'], $r['variant_label'], $r['price_cents'], $r['stock']]
                );
            }
            AuditLog::log('product.csv_import', 'product', null, $parsed['summary'], $actor);
            return $parsed['summary'];
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', strtr($name, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue'])) ?? '', '-')) ?: 'produkt';
        $slug = $base;
        $n = 2;
        while (Database::run('SELECT 1 FROM products WHERE slug = ?', [$slug])->fetchColumn()) {
            $slug = $base . '-' . $n++;
        }
        return $slug;
    }
}
