<?php
declare(strict_types=1);

use App\Services\OrderService;
use App\Services\Pricing;

/** Preis/Mengenrabatt (A17, A18, A23) – Referenzrechnungen aus Kapitel 4 */
final class PricingTest extends TestCase
{
    public function testMengenrabattStufen3478(): void
    {
        $this->assertSame(0, Pricing::quantityDiscountPercent(3));
        $this->assertSame(4, Pricing::quantityDiscountPercent(4));
        $this->assertSame(4, Pricing::quantityDiscountPercent(7));
        $this->assertSame(8, Pricing::quantityDiscountPercent(8));
        $this->assertSame(8, Pricing::quantityDiscountPercent(99));
        // kaufmännische Rundung je Position: 79,96 € × 4 % = 3,1984 € -> 3,20 €
        $this->assertSame(320, Pricing::percentOf(7996, 4));
        $this->assertSame(1279, Pricing::percentOf(15992, 8));
    }

    public function testReferenzrechnung7641MitNeu10UndDhl(): void
    {
        $c = Pricing::calculate([['unit_price_cents' => 1999, 'quantity' => 4]], 10, 'dhl');
        $this->assertSame(7996, $c['goods_cents'], 'Warenwert');
        $this->assertSame(320, $c['item_discount_cents'], 'Mengenrabatt');
        $this->assertSame(7676, $c['subtotal_cents'], 'Zwischensumme');
        $this->assertSame(768, $c['coupon_discount_cents'], 'NEU10');
        $this->assertSame(733, $c['shipping_cents'], 'DHL');
        $this->assertSame(7641, $c['total_cents'], 'Endbetrag 76,41 €');
    }

    public function testReferenzrechnung15446AchtStueckOhneGutschein(): void
    {
        $c = Pricing::calculate([['unit_price_cents' => 1999, 'quantity' => 8]], 0, 'dhl');
        $this->assertSame(15992, $c['goods_cents']);
        $this->assertSame(1279, $c['item_discount_cents']);
        $this->assertSame(15446, $c['total_cents'], 'Endbetrag 154,46 €');
    }

    /** T04 Ende-zu-Ende über Warenkorb + Bestellung mit frischen Seed-Daten */
    public function testT04ReferenzkasseUeberEchteBestellung(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $this->addToCart('kunde@ight.test', 'IGHT-AC-007-ONESIZE', 4);
        $r = OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', 'NEU10', $this->address());
        $this->assertSame(7641, (int)$r['order']['total_cents']);
        $this->assertSame('money', 'money');
        $this->assertSame('76,41 €', money((int)$r['order']['total_cents']));
    }

    public function testVersandwechselAendertNurVersandbetrag(): void
    {
        $lines = [['unit_price_cents' => 1999, 'quantity' => 4]];
        $a = Pricing::calculate($lines, 10, 'dhl');
        $b = Pricing::calculate($lines, 10, 'dhl_express');
        $this->assertSame($a['subtotal_cents'], $b['subtotal_cents']);
        $this->assertSame($a['coupon_discount_cents'], $b['coupon_discount_cents']);
        $this->assertSame(2166 - 733, $b['total_cents'] - $a['total_cents']);
    }

    public function testEuroEingabeOhneFliesskomma(): void
    {
        $this->assertSame(1999, Pricing::parseEuro('19,99'));
        $this->assertSame(1990, Pricing::parseEuro('19.9'));
        $this->assertSame(2000, Pricing::parseEuro('20'));
        $this->assertSame(null, Pricing::parseEuro('-5'));
        $this->assertSame(null, Pricing::parseEuro('abc'));
    }
}
