<?php
declare(strict_types=1);

/**
 * Seed-Skript (A03): Demo-Kunden, Admin, Kategorien, 19 Produkte mit Varianten,
 * gültige/ungültige Gutscheine und zwei historische Bestellungen.
 * Aufruf über: php bin/setup.php   (baut die Datenbank komplett neu auf)
 *
 * Alle Personen und Daten sind fiktiv. Passwörter werden mit Argon2id gehasht,
 * TOTP-Secrets mit dem APP-Key verschlüsselt gespeichert.
 */

use App\Core\Database;
use App\Security\SecretBox;
use App\Services\Pricing;

return function (PDO $pdo): array {
    $q = fn(string $sql, array $p = []) => $pdo->prepare($sql)->execute($p);

    // ------------------------------------------------------------ Rollen
    $q('INSERT INTO roles (id, name) VALUES (1, "kunde"), (2, "admin")');

    // ------------------------------------------------------------ Benutzer (Demo-Logins, siehe README)
    $users = [
        // email, name, passwort, rolle, totp-secret (Demo, fiktiv), adresse
        ['admin@ight.test',  'Admin IGHT',     'IghtAdmin2026!', 2, 'IGHTADMINDEMO2FA7KQ3XWZ5LRNVBYTE', ['Königstraße 1', '70173', 'Stuttgart']],
        ['kunde@ight.test',  'Jürgen Müßig',   'IghtKunde2026!', 1, 'IGHTKUNDEDEMO2FA4PQ6RSTUVWXYZ2AB', ['Hauptstätter Straße 12', '70178', 'Stuttgart']],
        ['kundin@ight.test', 'Ayşe Öztürk',    'IghtKunde2026!', 1, 'IGHTKUNDINZWEI2F3MNOPQRS4TUVWXYZ', ['Calwer Straße 7', '70173', 'Stuttgart']],
        ['neu@ight.test',    'Zoë Neumann',    'IghtKunde2026!', 1, null, ['Marienplatz 3', '70178', 'Stuttgart']], // 2FA noch nicht eingerichtet
    ];
    $userIds = [];
    foreach ($users as [$email, $name, $pw, $role, $secret, $addr]) {
        $q('INSERT INTO users (role_id, email, name, password_hash, totp_secret_enc, totp_enabled, street, zip, city) VALUES (?,?,?,?,?,?,?,?,?)', [
            $role, $email, $name, password_hash($pw, PASSWORD_ARGON2ID),
            $secret ? SecretBox::encrypt($secret) : null, $secret ? 1 : 0, $addr[0], $addr[1], $addr[2],
        ]);
        $userIds[$email] = (int)$pdo->lastInsertId();
        $q('INSERT INTO loyalty_points (user_id, points, reason, reference) VALUES (?,550,"registrierung","reg")', [$userIds[$email]]);
    }

    // ------------------------------------------------------------ Kategorien
    $cats = [
        ['crewnecks', 'Crewnecks', 1], ['joggers', 'Joggers', 2], ['longsleeves', 'Longsleeves', 3],
        ['sets', 'Tracksuits & Sets', 4], ['tees', 'T-Shirts', 5], ['accessoires', 'Accessoires', 6],
    ];
    $catIds = [];
    foreach ($cats as [$slug, $name, $sort]) {
        $q('INSERT INTO categories (slug, name, sort) VALUES (?,?,?)', [$slug, $name, $sort]);
        $catIds[$slug] = (int)$pdo->lastInsertId();
    }

    // ------------------------------------------------------------ Produkte + Varianten
    $sizes = fn(int $base, array $stock, int $xxlExtra = 500) => [
        ['S', $base, $stock[0]], ['M', $base, $stock[1]], ['L', $base, $stock[2]],
        ['XL', $base, $stock[3]], ['XXL', $base + $xxlExtra, $stock[4]],
    ];
    $products = [
        // sku, name, kategorie, bild, neu, tags, beschreibung, varianten [label, cents, stock]
        ['IGHT-CR-001', 'Coal Crew', 'crewnecks', 'coal-crew.jpg', 1, '100% Baumwolle|Oversize',
            'Schwerer Crewneck aus 420 g/m² French Terry in verwaschenem Coal-Schwarz. Dezentes IGHT-Logo auf der Brust, überschnittene Schultern, gerippte Bündchen. Fällt oversized – für einen normalen Fit eine Größe kleiner wählen.',
            $sizes(7999, [12, 20, 15, 0, 4])],
        ['IGHT-CR-002', 'Late Round Crew', 'crewnecks', 'late-round-crew.jpg', 0, '100% Baumwolle|Boxy Fit',
            'Boxy geschnittener Crewneck mit „Late Round“-Grafik. Garment-dyed für den typischen Vintage-Look, weicher angerauter Innenseite und robusten Doppelnähten.',
            $sizes(8499, [8, 14, 10, 6, 2])],
        ['IGHT-CR-003', 'My Word Crew', 'crewnecks', 'my-word-crew.jpg', 1, '100% Baumwolle|Oversize',
            'Statement-Crewneck mit „My Word“-Backprint. Schweres Fleece, tiefe Schulternaht, breite Rippbündchen. Ein Teil aus Drop 01.',
            $sizes(8499, [10, 12, 9, 7, 3])],
        ['IGHT-CR-013', 'Graphite Knit Crew', 'crewnecks', 'graphite-knit-crew.jpg', 0, 'Strick|Regular Fit',
            'Grobstrick-Pullover in Graphite mit eingestricktem IGHT-Schriftzug. Warm, formstabil und perfekt für kalte Tage in der Stadt.',
            $sizes(9999, [5, 9, 9, 4, 2], 1000)],
        ['IGHT-JO-004', 'Coal Jogger', 'joggers', 'coal-jogger.jpg', 0, '100% Baumwolle|Wide Fit',
            'Weite Jogginghose in verwaschenem Coal mit geschwungenen Teilungsnähten, elastischem Bund mit Kordelzug und Gesäßtasche mit Paspel.',
            $sizes(7499, [10, 16, 14, 8, 3])],
        ['IGHT-JO-005', 'Contour Jogger', 'joggers', 'contour-jogger.jpg', 1, '100% Baumwolle|Wide Fit',
            'Contour Jogger mit markanten Kontur-Nähten. Schwerer Fleece, lockere Passform und gerade geschnittenes Bein.',
            $sizes(7999, [9, 12, 11, 5, 2])],
        ['IGHT-JO-006', 'Uncounted Jogger', 'joggers', 'uncounted-jogger.jpg', 0, '100% Baumwolle|Relaxed Fit',
            'Relaxed Jogger mit „Uncounted“-Print. Weicher Griff, seitliche Eingrifftaschen, elastischer Bund.',
            $sizes(7999, [7, 10, 10, 6, 1])],
        ['IGHT-JO-007', 'Rent Due Jogger', 'joggers', 'rent-due-jogger.jpg', 0, '100% Baumwolle|Wide Fit',
            'Limitierter „Rent Due“-Jogger. Nur noch wenige Teile verfügbar – wenn weg, dann weg.',
            $sizes(7999, [1, 2, 1, 0, 0])],
        ['IGHT-SE-010', 'Vertical Tracksuit', 'sets', 'vertical-tracksuit.jpg', 1, 'Set|Jacke + Hose',
            'Zweiteiliger Tracksuit: Zip-Jacke mit großem vertikalem IGHT-Backprint und passende weite Hose mit Kontur-Nähten. Das Set wird zusammen geliefert.',
            $sizes(14999, [4, 8, 8, 4, 2], 1000)],
        ['IGHT-LS-011', 'Line Jersey Longsleeve', 'longsleeves', 'line-jersey-longsleeve.jpg', 0, 'Mesh-Jersey|Oversize',
            'Longsleeve im Fußball-Jersey-Look mit Streifen-Details und Rückennummer. Leichtes, atmungsaktives Material.',
            $sizes(4999, [10, 15, 12, 8, 4])],
        ['IGHT-LS-012', 'Line Jersey „0711 Stuttgart“', 'longsleeves', 'line-jersey-0711-stuttgart.jpg', 1, 'Mesh-Jersey|Stuttgart Edition',
            'Stuttgart-Edition des Line Jerseys mit „0711“ auf dem Rücken – für alle, die wissen, wo sie herkommen.',
            $sizes(5499, [6, 10, 10, 6, 3])],
        ['IGHT-LS-013', 'Line Longsleeve Sweatshirt', 'longsleeves', 'line-longsleeve-sweatshirt.jpg', 0, 'Baumwolle|Regular Fit',
            'Sweatshirt-Variante der Line-Serie mit Kontraststreifen an den Ärmeln.',
            $sizes(6999, [5, 9, 9, 5, 2])],
        ['IGHT-LS-014', 'Curb Jersey Longsleeve', 'longsleeves', 'curb-jersey-longsleeve.jpg', 0, 'Mesh-Jersey|Oversize',
            'Curb Jersey mit grafischen Panels und großem Rückenprint.',
            $sizes(4999, [8, 12, 10, 6, 3])],
        ['IGHT-LS-015', 'Curb Longsleeve Sweatshirt', 'longsleeves', 'curb-longsleeve-sweatshirt.jpg', 0, 'Baumwolle|Regular Fit',
            'Curb Sweatshirt aus weichem Loopback mit Curb-Grafik.',
            $sizes(6999, [6, 9, 8, 5, 2])],
        // Pflicht-Rechenbeispiel (Kapitel 4): Preis 19,99 €, Bestand >= 10
        ['IGHT-AC-007', 'Coal Knit Beanie', 'accessoires', 'coal-knit-beanie.jpg', 0, 'Strick|One Size',
            'Klassische Strickmütze in Coal mit eingestricktem IGHT-Logo. Doppellagig, weich und warm.',
            [['One Size', 1999, 50]]],
        ['IGHT-AC-008', 'Ash Knit Beanie', 'accessoires', 'ash-knit-beanie.jpg', 0, 'Strick|One Size',
            'Strickmütze in Ash-Grau mit großem IGHT-Schriftzug. Aktuell ausverkauft – sichtbar, aber nicht bestellbar (A14).',
            [['One Size', 2499, 0]]],
        ['IGHT-AC-009', 'Double Knit Beanie', 'accessoires', 'double-knit-beanie.jpg', 1, 'Strick|Zwei Farben',
            'Doppelt gestrickte Beanie, erhältlich in zwei Farben. Jede Farbe ist eine eigene Variante mit eigenem Preis und Bestand.',
            [['Coal', 2999, 15], ['Ash', 3299, 6]]],
        ['IGHT-TE-001', 'Käse & Öl Tee', 'tees', 'kaese-oel-tee.svg', 1, '100% Baumwolle|Regular Fit',
            'Schweres T-Shirt mit „Käse & Öl“-Backprint – eine Hommage an die schwäbische Küche. Sonderzeichen-Test: ä ö ü ß & „Anführungszeichen“.',
            $sizes(3499, [10, 15, 15, 10, 5])],
        ['IGHT-AC-010', 'Logo Socken (3er-Pack)', 'accessoires', 'logo-socken.svg', 0, 'Baumwollmix|3 Paar',
            'Drei Paar schwarze Sportsocken mit IGHT-Logo am Schaft. Verstärkte Ferse und Spitze.',
            [['39–42', 1499, 30], ['43–46', 1599, 25]]],
    ];

    $variantIds = [];
    foreach ($products as [$sku, $name, $cat, $img, $isNew, $tags, $desc, $variants]) {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', strtr($name, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', '&' => 'und'])), '-'));
        $q('INSERT INTO products (category_id, sku, name, slug, description, image, image_alt, tags, is_new, active, created_at) VALUES (?,?,?,?,?,?,?,?,?,1, NOW() - INTERVAL ? DAY)', [
            $catIds[$cat], $sku, $name, $slug, $desc, $img, $name . ' – Vorder- und Rückansicht', $tags, $isNew, $isNew ? 1 : 30,
        ]);
        $pid = (int)$pdo->lastInsertId();
        foreach ($variants as $i => [$label, $cents, $stock]) {
            $vsku = $sku . '-' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', $label));
            $q('INSERT INTO product_variants (product_id, sku, label, price_cents, stock, sort) VALUES (?,?,?,?,?,?)', [$pid, $vsku, $label, $cents, $stock, $i]);
            $variantIds[$vsku] = ['id' => (int)$pdo->lastInsertId(), 'pid' => $pid, 'name' => $name, 'label' => $label, 'cents' => $cents];
        }
    }

    // ------------------------------------------------------------ Gutscheine (gültig / abgelaufen / inaktiv)
    $q('INSERT INTO coupons (code, percent, min_subtotal_cents, valid_until, active) VALUES
        ("NEU10", 10, 5000, "2027-12-31 23:59:59", 1),
        ("WINTER20", 20, 5000, "2025-12-31 23:59:59", 1),
        ("INAKTIV5", 5, 0, "2027-12-31 23:59:59", 0)');

    // ------------------------------------------------------------ Historische Bestellungen (für Verlauf & Reporting)
    $history = [
        ['kunde@ight.test', '2026-10-14 18:22:00', 'versendet', 'dhl', [['IGHT-CR-002-M', 1], ['IGHT-AC-007-ONESIZE', 2]]],
        ['kunde@ight.test', '2026-11-20 11:05:00', 'storniert', 'dpd', [['IGHT-JO-004-L', 1]]],
        ['kundin@ight.test', '2026-11-28 09:41:00', 'in_bearbeitung', 'dhl_express', [['IGHT-LS-012-S', 4]]],
    ];
    $n = 0;
    foreach ($history as [$email, $date, $status, $ship, $items]) {
        $lines = [];
        foreach ($items as [$vsku, $qty]) {
            $v = $variantIds[$vsku];
            $lines[] = ['variant_id' => $v['id'], 'product_id' => $v['pid'], 'sku' => $vsku, 'product_name' => $v['name'],
                        'variant_label' => $v['label'], 'unit_price_cents' => $v['cents'], 'quantity' => $qty];
        }
        $c = Pricing::calculate($lines, 0, $ship);
        $u = $users[array_search($email, array_column($users, 0), true)];
        $q('INSERT INTO orders (user_id, checkout_token, status, goods_cents, item_discount_cents, subtotal_cents, coupon_discount_cents,
                shipping_method, shipping_label, shipping_cents, total_cents, ship_name, ship_street, ship_zip, ship_city, ship_country,
                created_at, status_changed_at, cancelled_at, stock_restored)
            VALUES (?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,"Deutschland",?,?,?,?)', [
            $userIds[$email], bin2hex(random_bytes(32)), $status, $c['goods_cents'], $c['item_discount_cents'], $c['subtotal_cents'],
            $ship, Pricing::SHIPPING[$ship]['label'], $c['shipping_cents'], $c['total_cents'], $u[1], $u[5][0], $u[5][1], $u[5][2],
            $date, $date, $status === 'storniert' ? date('Y-m-d H:i:s', strtotime($date . ' +2 hours')) : null, $status === 'storniert' ? 1 : 0,
        ]);
        $oid = (int)$pdo->lastInsertId();
        $q('UPDATE orders SET order_number = ? WHERE id = ?', ['IGHT-' . substr($date, 0, 4) . '-' . str_pad((string)$oid, 6, '0', STR_PAD_LEFT), $oid]);
        foreach ($c['lines'] as $l) {
            $q('INSERT INTO order_items (order_id, variant_id, product_id, sku, product_name, variant_label, unit_price_cents, quantity,
                    line_total_cents, discount_percent, discount_cents, final_cents) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', [
                $oid, $l['variant_id'], $l['product_id'], $l['sku'], $l['product_name'], $l['variant_label'], $l['unit_price_cents'],
                $l['quantity'], $l['line_total_cents'], $l['discount_percent'], $l['discount_cents'], $l['final_cents'],
            ]);
        }
        $n++;
    }

    $q('INSERT INTO event_log (actor_label, action, entity_type, details) VALUES ("System", "system.seeded", "database", ?)',
        [json_encode(['products' => count($products), 'users' => count($users)])]);

    return ['users' => count($users), 'categories' => count($cats), 'products' => count($products), 'variants' => count($variantIds), 'orders' => $n];
};
