<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Verbindliche Preisregeln aus Kapitel 4 (A17, A18, A21, A23) – ausschließlich mit ganzzahligen Cent-Werten.
 *
 *  1. Positionswert   = Einzelpreis × Menge
 *  2. Mengenrabatt    = 0 % (1–3), 4 % (4–7), 8 % (ab 8) je Position, kaufmännisch auf Cent gerundet
 *  3. Gutschein       = % auf die rabattierte Zwischensumme, kaufmännisch gerundet
 *  4. Versand         = wird zuletzt addiert
 *  5. Endsumme        = Zwischensumme − Gutschein + Versand, nie negativ
 *
 * Referenz: 4 × 19,99 € + NEU10 + DHL = 76,41 €; 8 × 19,99 € + DHL = 154,46 €.
 */
final class Pricing
{
    public const SHIPPING = [
        'dhl'         => ['label' => 'DHL',         'cents' => 733],
        'dpd'         => ['label' => 'DPD',         'cents' => 1233],
        'dhl_express' => ['label' => 'DHL Express', 'cents' => 2166],
    ];

    public const MIN_QTY = 1;
    public const MAX_QTY = 99;

    public static function quantityDiscountPercent(int $qty): int
    {
        return match (true) {
            $qty >= 8 => 8,
            $qty >= 4 => 4,
            default   => 0,
        };
    }

    /** Kaufmännische Rundung von (cents × percent / 100) ohne Fließkommazahlen */
    public static function percentOf(int $cents, int $percent): int
    {
        if ($cents < 0 || $percent < 0) {
            throw new \InvalidArgumentException('Nur nicht-negative Werte erlaubt');
        }
        return intdiv($cents * $percent + 50, 100);
    }

    public static function shippingCents(string $method): int
    {
        if (!isset(self::SHIPPING[$method])) {
            throw new \InvalidArgumentException('Unbekannte Versandart');
        }
        return self::SHIPPING[$method]['cents'];
    }

    /**
     * @param array<int, array{unit_price_cents:int, quantity:int}> $lines  (weitere Schlüssel bleiben erhalten)
     * @param int  $couponPercent  0 = kein Gutschein
     * @param ?string $shippingMethod null = Versand noch nicht gewählt
     */
    public static function calculate(array $lines, int $couponPercent = 0, ?string $shippingMethod = null): array
    {
        $goods = 0;
        $itemDiscount = 0;
        $out = [];
        foreach ($lines as $line) {
            $qty   = (int)$line['quantity'];
            $unit  = (int)$line['unit_price_cents'];
            $total = $unit * $qty;                           // 1. Positionswert
            $pct   = self::quantityDiscountPercent($qty);    // 2. Mengenrabatt je Position
            $disc  = self::percentOf($total, $pct);
            $line['line_total_cents'] = $total;
            $line['discount_percent'] = $pct;
            $line['discount_cents']   = $disc;
            $line['final_cents']      = $total - $disc;
            $goods        += $total;
            $itemDiscount += $disc;
            $out[] = $line;
        }
        $subtotal       = $goods - $itemDiscount;
        $couponDiscount = $couponPercent > 0 ? self::percentOf($subtotal, $couponPercent) : 0;   // 3.
        $couponDiscount = min($couponDiscount, $subtotal);
        $shipping       = $shippingMethod !== null ? self::shippingCents($shippingMethod) : 0;    // 4.
        $total          = max(0, $subtotal - $couponDiscount + $shipping);                         // 5.

        return [
            'lines'                 => $out,
            'goods_cents'           => $goods,
            'item_discount_cents'   => $itemDiscount,
            'subtotal_cents'        => $subtotal,
            'coupon_percent'        => $couponPercent,
            'coupon_discount_cents' => $couponDiscount,
            'shipping_method'       => $shippingMethod,
            'shipping_cents'        => $shipping,
            'total_cents'           => $total,
        ];
    }

    /** Euro-Eingabe ("19,99", "19.99", "20") in Cent umwandeln – ohne float */
    public static function parseEuro(string $input): ?int
    {
        $input = trim(str_replace(['€', ' '], '', $input));
        if (!preg_match('/^(\d{1,6})(?:[.,](\d{1,2}))?$/', $input, $m)) {
            return null;
        }
        $cents = (int)$m[1] * 100;
        if (isset($m[2])) {
            $cents += (int)str_pad($m[2], 2, '0');
        }
        return $cents;
    }

    /** Strikte Mengenprüfung (A16): nur ganze Zahlen 1..99 als String/Int */
    public static function parseQuantity(mixed $raw): ?int
    {
        if (is_int($raw)) {
            $raw = (string)$raw;
        }
        if (!is_string($raw) || !preg_match('/^\d{1,3}$/', trim($raw))) {
            return null;
        }
        $q = (int)trim($raw);
        return ($q >= self::MIN_QTY && $q <= self::MAX_QTY) ? $q : null;
    }
}
