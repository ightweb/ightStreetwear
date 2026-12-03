<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Gutscheine (A22): Prozent auf rabattierte Zwischensumme, Mindestwert, Verfallsdatum, einmal je Kunde
 * (nach erfolgreicher Bestellung – Einlösung wird erst im Bestell-Commit gespeichert).
 */
final class CouponService
{
    /** @return array{ok:bool, message:string, coupon?:array} */
    public static function validate(string $code, int $userId, int $subtotalCents, bool $forUpdate = false): array
    {
        $code = strtoupper(trim($code));
        if ($code === '' || !preg_match('/^[A-Z0-9\-]{2,40}$/', $code)) {
            return ['ok' => false, 'message' => 'Bitte einen gültigen Gutscheincode eingeben.'];
        }
        $coupon = Database::run('SELECT * FROM coupons WHERE code = ?' . ($forUpdate ? ' FOR UPDATE' : ''), [$code])->fetch();
        if (!$coupon || !(int)$coupon['active']) {
            return ['ok' => false, 'message' => 'Der Gutscheincode „' . $code . '“ ist ungültig.'];
        }
        if (strtotime($coupon['valid_until']) < time()) {
            return ['ok' => false, 'message' => 'Der Gutschein „' . $code . '“ ist am ' . date('d.m.Y', strtotime($coupon['valid_until'])) . ' abgelaufen.'];
        }
        $used = Database::run('SELECT 1 FROM coupon_redemptions WHERE coupon_id = ? AND user_id = ?', [$coupon['id'], $userId])->fetchColumn();
        if ($used) {
            return ['ok' => false, 'message' => 'Du hast den Gutschein „' . $code . '“ bereits eingelöst. Er gilt nur einmal pro Kunde.'];
        }
        if ($subtotalCents < (int)$coupon['min_subtotal_cents']) {
            return ['ok' => false, 'message' => 'Der Gutschein „' . $code . '“ gilt erst ab ' . money((int)$coupon['min_subtotal_cents'])
                . ' rabattierter Zwischensumme (aktuell ' . money($subtotalCents) . ').'];
        }
        return ['ok' => true, 'message' => 'Gutschein „' . $code . '“ angewendet: ' . (int)$coupon['percent'] . ' % Rabatt.', 'coupon' => $coupon];
    }
}
