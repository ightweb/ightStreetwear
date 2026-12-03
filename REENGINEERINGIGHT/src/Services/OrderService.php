<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDOException;

/**
 * Checkout und Bestellverwaltung (A20–A29, A31, A32).
 *
 * Ablauf placeOrder():
 *   1. Bestellkopf mit eindeutigem checkout_token anlegen  -> zweiter identischer Request scheitert am
 *      UNIQUE-Index und bekommt die bereits bestehende Bestellung zurück (Idempotenz, A25/T08).
 *   2. Warenkorb-Varianten mit SELECT … FOR UPDATE sperren  -> parallele Käufe warten (A24/T07).
 *   3. Bestand/Aktiv-Status aller Positionen prüfen          -> eine fehlende Position = keine Bestellung.
 *   4. Preise serverseitig neu berechnen (A19), Gutschein prüfen (A22), Versand addieren (A21/A23).
 *   5. Positions-Snapshots speichern (A26), Bestand abziehen, Gutschein-Einlösung speichern, Korb leeren.
 *   6. COMMIT – erst danach Bestätigungs-E-Mail (A27), damit bei Fehlern keine Mail entsteht.
 */
final class OrderService
{
    public const STATUS_LABELS = [
        'neu'            => 'Neu',
        'in_bearbeitung' => 'In Bearbeitung',
        'versendet'      => 'Versendet',
        'storniert'      => 'Storniert',
    ];

    /** Erlaubte Statuswechsel (A31). Stornierung nur vor „Versendet“. */
    public const TRANSITIONS = [
        'neu'            => ['in_bearbeitung', 'storniert'],
        'in_bearbeitung' => ['versendet', 'storniert'],
        'versendet'      => [],
        'storniert'      => [],
    ];

    public static function newCheckoutToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function validateAddress(array $a): array
    {
        $errors = [];
        $name = trim((string)($a['name'] ?? ''));
        $street = trim((string)($a['street'] ?? ''));
        $zip = trim((string)($a['zip'] ?? ''));
        $city = trim((string)($a['city'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'Bitte gib den vollständigen Namen an.';
        }
        if (mb_strlen($street) < 3 || mb_strlen($street) > 150 || !preg_match('/\d/', $street)) {
            $errors['street'] = 'Bitte Straße und Hausnummer angeben.';
        }
        if (!preg_match('/^\d{5}$/', $zip)) {
            $errors['zip'] = 'Bitte eine 5-stellige Postleitzahl angeben.';
        }
        if (mb_strlen($city) < 2 || mb_strlen($city) > 100) {
            $errors['city'] = 'Bitte den Ort angeben.';
        }
        return $errors;
    }

    /**
     * @return array{order: array, created: bool}
     * @throws ShopException bei fachlichen Fehlern (kein Bestand, Korb leer, Gutschein ungültig …)
     */
    public static function placeOrder(int $userId, string $checkoutToken, string $shippingMethod, ?string $couponCode, array $address): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $checkoutToken)) {
            throw new ShopException('Ungültiger Bestellversuch. Bitte lade die Kasse neu.');
        }
        if (!isset(Pricing::SHIPPING[$shippingMethod])) {
            throw new ShopException('Bitte eine gültige Versandart wählen.');
        }
        if ($errs = self::validateAddress($address)) {
            throw new ShopException(implode(' ', $errs));
        }

        // Bereits abgeschlossen? -> dieselbe Bestellung zurückgeben (Doppelklick nach Abschluss)
        if ($existing = self::findByToken($userId, $checkoutToken)) {
            return ['order' => $existing, 'created' => false];
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            // 1. Bestellkopf reservieren (UNIQUE user_id + checkout_token)
            try {
                Database::run(
                    'INSERT INTO orders (user_id, checkout_token, goods_cents, item_discount_cents, subtotal_cents,
                        shipping_method, shipping_label, shipping_cents, total_cents, ship_name, ship_street, ship_zip, ship_city, ship_country)
                     VALUES (?,?,0,0,0,?,?,0,0,?,?,?,?,?)',
                    [$userId, $checkoutToken, $shippingMethod, Pricing::SHIPPING[$shippingMethod]['label'],
                     trim($address['name']), trim($address['street']), trim($address['zip']), trim($address['city']),
                     trim($address['country'] ?? 'Deutschland') ?: 'Deutschland']
                );
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $pdo->rollBack();
                    $existing = self::findByToken($userId, $checkoutToken);
                    if ($existing) {
                        return ['order' => $existing, 'created' => false];
                    }
                    throw new ShopException('Dieser Bestellversuch wird bereits verarbeitet.');
                }
                throw $e;
            }
            $orderId = (int)$pdo->lastInsertId();

            // 2. Positionen laden und Varianten sperren (feste Reihenfolge nach ID gegen Deadlocks)
            $cartItems = Database::run(
                'SELECT ci.variant_id, ci.quantity FROM carts c JOIN cart_items ci ON ci.cart_id = c.id
                  WHERE c.user_id = ? ORDER BY ci.variant_id FOR UPDATE',
                [$userId]
            )->fetchAll();
            if (!$cartItems) {
                throw new ShopException('Dein Warenkorb ist leer.');
            }
            $ids = array_map(fn($r) => (int)$r['variant_id'], $cartItems);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $variants = Database::run(
                "SELECT v.id, v.sku, v.label, v.price_cents, v.stock, p.id AS product_id, p.name, p.active
                   FROM product_variants v JOIN products p ON p.id = v.product_id
                  WHERE v.id IN ($placeholders) ORDER BY v.id FOR UPDATE",
                $ids
            )->fetchAll();
            $byId = array_column($variants, null, 'id');

            // 3. Verfügbarkeit ALLER Positionen prüfen – keine Teilbestellung
            $lines = [];
            foreach ($cartItems as $ci) {
                $v = $byId[(int)$ci['variant_id']] ?? null;
                $qty = (int)$ci['quantity'];
                if (!$v || !(int)$v['active']) {
                    throw new ShopException('Ein Artikel in deinem Warenkorb ist nicht mehr verfügbar. Es wurde nichts bestellt.');
                }
                if ($qty < 1 || $qty > Pricing::MAX_QTY) {
                    throw new ShopException('Ungültige Menge im Warenkorb.');
                }
                if ((int)$v['stock'] < $qty) {
                    throw new ShopException('„' . $v['name'] . ' – ' . $v['label'] . '“ ist nicht mehr in der gewünschten Menge verfügbar (Bestand: '
                        . (int)$v['stock'] . '). Es wurde nichts bestellt.');
                }
                $lines[] = [
                    'variant_id' => (int)$v['id'], 'product_id' => (int)$v['product_id'], 'sku' => $v['sku'],
                    'product_name' => $v['name'], 'variant_label' => $v['label'],
                    'unit_price_cents' => (int)$v['price_cents'], 'quantity' => $qty,
                ];
            }

            // 4. Preise serverseitig berechnen, Gutschein auf rabattierte Zwischensumme
            $pre = Pricing::calculate($lines, 0, $shippingMethod);
            $coupon = null;
            $couponCode = $couponCode !== null ? strtoupper(trim($couponCode)) : null;
            if ($couponCode) {
                $check = CouponService::validate($couponCode, $userId, $pre['subtotal_cents'], true);
                if (!$check['ok']) {
                    throw new ShopException($check['message']);
                }
                $coupon = $check['coupon'];
            }
            $calc = Pricing::calculate($lines, $coupon ? (int)$coupon['percent'] : 0, $shippingMethod);

            // 5. Snapshots + Bestand
            $orderNumber = 'IGHT-' . date('Y') . '-' . str_pad((string)$orderId, 6, '0', STR_PAD_LEFT);
            Database::run(
                'UPDATE orders SET order_number = ?, goods_cents = ?, item_discount_cents = ?, subtotal_cents = ?,
                        coupon_code = ?, coupon_discount_cents = ?, shipping_cents = ?, total_cents = ?
                  WHERE id = ?',
                [$orderNumber, $calc['goods_cents'], $calc['item_discount_cents'], $calc['subtotal_cents'],
                 $coupon['code'] ?? null, $calc['coupon_discount_cents'], $calc['shipping_cents'], $calc['total_cents'], $orderId]
            );
            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, variant_id, product_id, sku, product_name, variant_label, unit_price_cents,
                        quantity, line_total_cents, discount_percent, discount_cents, final_cents)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $decStock = $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($calc['lines'] as $l) {
                $insItem->execute([$orderId, $l['variant_id'], $l['product_id'], $l['sku'], $l['product_name'], $l['variant_label'],
                    $l['unit_price_cents'], $l['quantity'], $l['line_total_cents'], $l['discount_percent'], $l['discount_cents'], $l['final_cents']]);
                $decStock->execute([$l['quantity'], $l['variant_id'], $l['quantity']]);
                if ($decStock->rowCount() !== 1) { // zweite Sicherung, Bestand nie negativ
                    throw new ShopException('Bestand für „' . $l['product_name'] . '“ hat sich geändert. Es wurde nichts bestellt.');
                }
            }
            if ($coupon) {
                try {
                    Database::run('INSERT INTO coupon_redemptions (coupon_id, user_id, order_id) VALUES (?,?,?)', [$coupon['id'], $userId, $orderId]);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        throw new ShopException('Der Gutschein wurde bereits eingelöst.');
                    }
                    throw $e;
                }
            }
            CartService::clear($userId);
            LoyaltyService::award($userId, 'kauf', 'order-' . $orderId);
            AuditLog::log('order.created', 'order', $orderId, [
                'order_number' => $orderNumber, 'total_cents' => $calc['total_cents'],
                'items' => array_map(fn($l) => $l['sku'] . ' x' . $l['quantity'], $calc['lines']),
            ], self::actor($userId));

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $order = self::find($orderId);
        self::sendConfirmation($order);   // 6. erst nach erfolgreichem Commit
        return ['order' => $order, 'created' => true];
    }

    private static function actor(int $userId): array
    {
        return Database::run('SELECT id, email FROM users WHERE id = ?', [$userId])->fetch() ?: ['id' => $userId, 'email' => 'Kunde'];
    }

    public static function findByToken(int $userId, string $token): ?array
    {
        return Database::run('SELECT * FROM orders WHERE user_id = ? AND checkout_token = ? AND order_number IS NOT NULL', [$userId, $token])->fetch() ?: null;
    }

    public static function find(int $orderId): ?array
    {
        return Database::run('SELECT o.*, u.email, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND o.order_number IS NOT NULL', [$orderId])->fetch() ?: null;
    }

    /** Kunde sieht nur eigene Bestellungen – fremde IDs liefern null (=> 404, A09/T10) */
    public static function findForUser(int $orderId, int $userId): ?array
    {
        return Database::run('SELECT * FROM orders WHERE id = ? AND user_id = ? AND order_number IS NOT NULL', [$orderId, $userId])->fetch() ?: null;
    }

    public static function listForUser(int $userId): array
    {
        return Database::run('SELECT * FROM orders WHERE user_id = ? AND order_number IS NOT NULL ORDER BY created_at DESC, id DESC', [$userId])->fetchAll();
    }

    public static function items(int $orderId): array
    {
        return Database::run(
            'SELECT oi.*, p.slug, p.image,
                    COALESCE((SELECT SUM(r.quantity) FROM returns r WHERE r.order_item_id = oi.id AND r.status <> \'abgelehnt\'),0) AS returned_qty
               FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.id',
            [$orderId]
        )->fetchAll();
    }

    public static function listAll(?string $status = null): array
    {
        $sql = 'SELECT o.*, u.email, u.name AS customer_name FROM orders o JOIN users u ON u.id = o.user_id WHERE o.order_number IS NOT NULL';
        $params = [];
        if ($status && isset(self::STATUS_LABELS[$status])) {
            $sql .= ' AND o.status = ?';
            $params[] = $status;
        }
        return Database::run($sql . ' ORDER BY o.id DESC LIMIT 300', $params)->fetchAll();
    }

    // ------------------------------------------------------------------ Status & Storno (A31, A32)

    public static function changeStatus(int $orderId, string $newStatus, ?array $actor = null): void
    {
        if (!isset(self::STATUS_LABELS[$newStatus])) {
            throw new ShopException('Unbekannter Status.');
        }
        if ($newStatus === 'storniert') {
            self::cancel($orderId, $actor);
            return;
        }
        Database::transaction(function () use ($orderId, $newStatus, $actor) {
            $order = Database::run('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->fetch();
            if (!$order) {
                throw new ShopException('Bestellung nicht gefunden.');
            }
            if (!in_array($newStatus, self::TRANSITIONS[$order['status']], true)) {
                throw new ShopException('Statuswechsel von „' . self::STATUS_LABELS[$order['status']] . '“ nach „'
                    . self::STATUS_LABELS[$newStatus] . '“ ist nicht erlaubt.');
            }
            Database::run('UPDATE orders SET status = ?, status_changed_at = NOW() WHERE id = ?', [$newStatus, $orderId]);
            AuditLog::log('order.status_changed', 'order', $orderId, ['from' => $order['status'], 'to' => $newStatus, 'order_number' => $order['order_number']], $actor);
        });
    }

    /** Storno: Bestand wird exakt einmal zurückgebucht (bedingtes UPDATE + Sperre). */
    public static function cancel(int $orderId, ?array $actor = null): void
    {
        Database::transaction(function () use ($orderId, $actor) {
            $order = Database::run('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->fetch();
            if (!$order) {
                throw new ShopException('Bestellung nicht gefunden.');
            }
            if ($order['status'] === 'storniert') {
                throw new ShopException('Die Bestellung ist bereits storniert. Der Bestand wurde nicht erneut gebucht.');
            }
            if (!in_array('storniert', self::TRANSITIONS[$order['status']], true)) {
                throw new ShopException('Eine bereits versendete Bestellung kann nicht storniert werden (bitte Retoure nutzen).');
            }
            $upd = Database::run(
                "UPDATE orders SET status = 'storniert', cancelled_at = NOW(), status_changed_at = NOW(), stock_restored = 1
                  WHERE id = ? AND status IN ('neu','in_bearbeitung') AND stock_restored = 0",
                [$orderId]
            );
            if ($upd->rowCount() !== 1) {
                throw new ShopException('Storno bereits durchgeführt.');
            }
            foreach (self::items($orderId) as $it) {
                if ($it['variant_id']) {
                    Database::run('UPDATE product_variants SET stock = stock + ? WHERE id = ?', [$it['quantity'], $it['variant_id']]);
                }
            }
            AuditLog::log('order.cancelled', 'order', $orderId, ['order_number' => $order['order_number'], 'total_cents' => (int)$order['total_cents']], $actor);
        });
    }

    // ------------------------------------------------------------------ Noch einmal kaufen (A29)

    /** Legt verfügbare Positionen zu aktuellen Preisen erneut in den Korb; gibt Hinweise zurück. */
    public static function reorder(int $orderId, int $userId): array
    {
        $order = self::findForUser($orderId, $userId);
        if (!$order) {
            throw new ShopException('Bestellung nicht gefunden.');
        }
        $added = 0;
        $notes = [];
        foreach (self::items($orderId) as $it) {
            if (!$it['variant_id']) {
                $notes[] = '„' . $it['product_name'] . '“ wird nicht mehr angeboten.';
                continue;
            }
            $v = Catalog::variant((int)$it['variant_id']);
            if (!$v || !(int)$v['product_active'] || (int)$v['stock'] < 1) {
                $notes[] = '„' . $it['product_name'] . ' – ' . $it['variant_label'] . '“ ist derzeit nicht verfügbar.';
                continue;
            }
            $cartQty = (int)Database::run('SELECT quantity FROM cart_items WHERE cart_id = ? AND variant_id = ?',
                [CartService::cartId($userId), $it['variant_id']])->fetchColumn();
            $want = (int)$it['quantity'];
            $possible = min($want, (int)$v['stock'] - $cartQty, Pricing::MAX_QTY - $cartQty);
            if ($possible < 1) {
                $notes[] = '„' . $it['product_name'] . ' – ' . $it['variant_label'] . '“: keine weitere Menge verfügbar.';
                continue;
            }
            CartService::add($userId, (int)$it['variant_id'], $possible);
            $added += $possible;
            if ($possible < $want) {
                $notes[] = '„' . $it['product_name'] . ' – ' . $it['variant_label'] . '“: nur ' . $possible . ' statt ' . $want . ' Stück verfügbar.';
            }
            if ((int)$v['price_cents'] !== (int)$it['unit_price_cents']) {
                $notes[] = '„' . $it['product_name'] . '“ kostet jetzt ' . money((int)$v['price_cents']) . ' (damals ' . money((int)$it['unit_price_cents']) . ').';
            }
        }
        return ['added' => $added, 'notes' => $notes];
    }

    // ------------------------------------------------------------------ Bestätigungs-E-Mail (A27)

    public static function sendConfirmation(array $order): void
    {
        $lines = [];
        foreach (self::items((int)$order['id']) as $it) {
            $lines[] = sprintf("%2d × %s (%s, Art.-Nr. %s) à %s%s = %s",
                $it['quantity'], $it['product_name'], $it['variant_label'], $it['sku'], money((int)$it['unit_price_cents']),
                $it['discount_percent'] ? ' − ' . $it['discount_percent'] . ' % Mengenrabatt' : '', money((int)$it['final_cents']));
        }
        $body = "Hallo {$order['ship_name']},\n\nvielen Dank für deine Bestellung bei IGHT!\n\n"
            . "Bestellnummer: {$order['order_number']}\nDatum: " . date('d.m.Y H:i', strtotime($order['created_at'])) . "\n\n"
            . "Artikel:\n" . implode("\n", $lines) . "\n\n"
            . 'Warenwert:              ' . money((int)$order['goods_cents']) . "\n"
            . 'Mengenrabatt:          −' . money((int)$order['item_discount_cents']) . "\n"
            . 'Zwischensumme:          ' . money((int)$order['subtotal_cents']) . "\n"
            . ($order['coupon_code'] ? 'Gutschein ' . $order['coupon_code'] . ':        −' . money((int)$order['coupon_discount_cents']) . "\n" : '')
            . 'Versand (' . $order['shipping_label'] . '):        ' . money((int)$order['shipping_cents']) . "\n"
            . 'Endbetrag (inkl. MwSt.): ' . money((int)$order['total_cents']) . "\n\n"
            . "Lieferanschrift:\n{$order['ship_name']}\n{$order['ship_street']}\n{$order['ship_zip']} {$order['ship_city']}\n{$order['ship_country']}\n\n"
            . "Hinweis: Dies ist eine Zahlungssimulation – es wurde kein Geld abgebucht.\n\nIGHT";
        $email = $order['email'] ?? Database::run('SELECT email FROM users WHERE id = ?', [$order['user_id']])->fetchColumn();
        Mailer::send((string)$email, 'IGHT – Bestellbestätigung ' . $order['order_number'], $body);
    }
}
