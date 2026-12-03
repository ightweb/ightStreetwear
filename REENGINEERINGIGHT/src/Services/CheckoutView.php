<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Berechnet die Kassen-Zusammenfassung für Anzeige und API (A21–A23).
 * Gutschein aus der Session wird bei jeder Berechnung neu geprüft.
 */
final class CheckoutView
{
    public static function quote(int $userId, string $shipping): array
    {
        if (!isset(Pricing::SHIPPING[$shipping])) {
            $shipping = 'dhl';
        }
        $base = CartService::summary($userId, 0, $shipping);
        $coupon = null;
        $couponMessage = null;
        $code = $_SESSION['coupon_code'] ?? null;
        if ($code) {
            $check = CouponService::validate($code, $userId, $base['subtotal_cents']);
            if ($check['ok']) {
                $coupon = $check['coupon'];
            } else {
                $couponMessage = $check['message'];
            }
        }
        $s = $coupon ? CartService::summary($userId, (int)$coupon['percent'], $shipping) : $base;
        $s['coupon'] = $coupon;
        $s['coupon_code'] = $code;
        $s['coupon_message'] = $couponMessage;
        return $s;
    }

    public static function json(array $s): array
    {
        return [
            'ok'              => true,
            'goods'           => money($s['goods_cents']),
            'item_discount'   => '−' . money($s['item_discount_cents']),
            'subtotal'        => money($s['subtotal_cents']),
            'coupon_discount' => '−' . money($s['coupon_discount_cents']),
            'shipping'        => money($s['shipping_cents']),
            'shipping_label'  => Pricing::SHIPPING[$s['shipping_method']]['label'],
            'total'           => money($s['total_cents']),
        ];
    }
}
