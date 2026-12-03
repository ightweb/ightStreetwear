<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\AdminProductService;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\ShopException;

/** Gutschein, Mengenprüfung, Doppelbestellung, Lagerkonflikt, Varianten, Historie, Storno (A16, A22, A24–A26, A14a, A32) */
final class CheckoutTest extends TestCase
{
    /** T06: abgelaufener Code und NEU10 nach Einlösung */
    public function testGutscheinRegelnGueltigAbgelaufenEingeloestMindestwert(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $this->assertTrue(CouponService::validate('NEU10', $uid, 7676)['ok'], 'NEU10 gültig');
        $this->assertFalse(CouponService::validate('NEU10', $uid, 4999)['ok'], 'unter 50 € ungültig');
        $expired = CouponService::validate('WINTER20', $uid, 9000);
        $this->assertFalse($expired['ok']);
        $this->assertTrue(str_contains($expired['message'], 'abgelaufen'), 'Meldung nennt Ablauf');
        $this->assertFalse(CouponService::validate('INAKTIV5', $uid, 9000)['ok'], 'inaktiv');

        $this->addToCart('kunde@ight.test', 'IGHT-AC-007-ONESIZE', 4);
        OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', 'NEU10', $this->address());
        $again = CouponService::validate('NEU10', $uid, 9000);
        $this->assertFalse($again['ok'], 'nach Einlösung ungültig');
        $this->assertTrue(str_contains($again['message'], 'bereits eingelöst'));

        // und serverseitig beim Bestellen erneut abgewiesen
        $this->addToCart('kunde@ight.test', 'IGHT-AC-007-ONESIZE', 4);
        $this->assertThrows(ShopException::class, fn() => OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', 'NEU10', $this->address()));
        // Gutschein ist pro Kunde: anderer Kunde darf ihn noch nutzen
        $this->assertTrue(CouponService::validate('NEU10', $this->userId('kundin@ight.test'), 9000)['ok']);
    }

    /** T03: −1, 0, 2,5, 100 und > Bestand werden abgelehnt, Korb bleibt konsistent */
    public function testUngueltigeMengenWerdenAbgelehnt(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $vid = (int)$this->variant('IGHT-AC-007-ONESIZE')['id'];
        foreach (['-1', '0', '2,5', '2.5', '100', 'abc', '', '1e1'] as $bad) {
            $this->assertThrows(ShopException::class, fn() => CartService::add($uid, $vid, $bad), "Menge „{$bad}“");
        }
        $this->setStock('IGHT-AC-007-ONESIZE', 3);
        $this->assertThrows(ShopException::class, fn() => CartService::add($uid, $vid, '4'), 'mehr als Bestand');
        CartService::add($uid, $vid, '3');
        $this->assertThrows(ShopException::class, fn() => CartService::add($uid, $vid, '1'), 'Summe über Bestand');
        $this->assertSame(3, CartService::count($uid), 'Korb konsistent');
    }

    /** A14/T: Bestand 0 – über UI-Logik und manipulierten Request nicht bestellbar */
    public function testAusverkauftNichtBestellbarAuchBeiManipuliertemKorb(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $vid = (int)$this->variant('IGHT-AC-008-ONESIZE')['id']; // Ash Beanie, Bestand 0
        $this->assertThrows(ShopException::class, fn() => CartService::add($uid, $vid, 1));
        // Manipulation: Position direkt in DB, dann bestellen
        Database::run('INSERT INTO cart_items (cart_id, variant_id, quantity) VALUES (?,?,1)', [CartService::cartId($uid), $vid]);
        $this->assertThrows(ShopException::class, fn() => OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', null, $this->address()));
        $this->assertSame(0, $this->countRows('orders', 'user_id = ? AND order_number IS NOT NULL AND created_at > NOW() - INTERVAL 1 MINUTE', [$uid]));
    }

    /** T08: derselbe Bestellversuch zweimal -> eine Bestellung, eine Nummer, eine E-Mail */
    public function testDoppelklickErzeugtNurEineBestellung(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $this->addToCart('kunde@ight.test', 'IGHT-CR-001-M', 1);
        $token = OrderService::newCheckoutToken();
        $before = $this->countRows('orders');
        $a = OrderService::placeOrder($uid, $token, 'dhl', null, $this->address());
        $b = OrderService::placeOrder($uid, $token, 'dhl', null, $this->address());
        $this->assertTrue($a['created']);
        $this->assertFalse($b['created']);
        $this->assertSame($a['order']['order_number'], $b['order']['order_number']);
        $this->assertSame($before + 1, $this->countRows('orders'));
        $this->assertSame(1, $this->mailCount(), 'genau eine Bestätigung');
    }

    /** T07: Bestand 1, zwei Kunden bestellen gleichzeitig (zwei echte PHP-Prozesse) */
    public function testParallelbestellungLetzterArtikelNurEinmal(): void
    {
        $sku = 'IGHT-JO-007-S';
        $this->setStock($sku, 1);
        $u1 = $this->userId('kunde@ight.test');
        $u2 = $this->userId('kundin@ight.test');
        $this->addToCart('kunde@ight.test', $sku, 1);
        $this->addToCart('kundin@ight.test', $sku, 1);
        $start = microtime(true) + 1.0;
        $procs = [];
        foreach ([$u1, $u2] as $uid) {
            $cmd = [PHP_BINARY, __DIR__ . '/worker_order.php', (string)$uid, OrderService::newCheckoutToken(), (string)$start, self::$mailDir];
            $procs[] = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['IGHT_DB' => 'test'] + getenv());
            $pipesList[] = $pipes;
        }
        $results = [];
        foreach ($procs as $i => $p) {
            $out = stream_get_contents($pipesList[$i][1]);
            $err = stream_get_contents($pipesList[$i][2]);
            proc_close($p);
            $results[] = json_decode((string)$out, true) ?? ['ok' => false, 'error' => $out . $err];
        }
        $ok = array_filter($results, fn($r) => $r['ok']);
        $this->assertSame(1, count($ok), 'genau eine erfolgreiche Bestellung: ' . json_encode($results, JSON_UNESCAPED_UNICODE));
        $this->assertSame(0, $this->stock($sku), 'Bestand nie negativ');
    }

    /** T15: zwei Varianten mit eigenem Preis/Bestand; nur die gekaufte Variante sinkt */
    public function testProduktvarianteMitEigenemPreisUndBestand(): void
    {
        $coal = $this->variant('IGHT-AC-009-COAL');
        $ash = $this->variant('IGHT-AC-009-ASH');
        $this->assertTrue((int)$coal['price_cents'] !== (int)$ash['price_cents'], 'unterschiedliche Preise');
        $uid = $this->userId('kunde@ight.test');
        $this->addToCart('kunde@ight.test', 'IGHT-AC-009-ASH', 2);
        $r = OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', null, $this->address());
        $items = OrderService::items((int)$r['order']['id']);
        $this->assertSame('Ash', $items[0]['variant_label']);
        $this->assertSame((int)$ash['price_cents'], (int)$items[0]['unit_price_cents']);
        $this->assertSame((int)$ash['stock'] - 2, $this->stock('IGHT-AC-009-ASH'));
        $this->assertSame((int)$coal['stock'], $this->stock('IGHT-AC-009-COAL'), 'andere Variante unverändert');
    }

    /** T09: Preisänderung nach Kauf ändert alte Bestellung nicht (Snapshot) */
    public function testHistorischerPreisBleibtNachPreisaenderung(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $this->addToCart('kunde@ight.test', 'IGHT-AC-007-ONESIZE', 1);
        $r = OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', null, $this->address());
        AdminProductService::updateVariant((int)$this->variant('IGHT-AC-007-ONESIZE')['id'], '99,00', '50');
        $order = OrderService::find((int)$r['order']['id']);
        $items = OrderService::items((int)$r['order']['id']);
        $this->assertSame(1999 + 733, (int)$order['total_cents']);
        $this->assertSame(1999, (int)$items[0]['unit_price_cents']);
        $this->assertSame(1, $this->countRows('event_log', "action = 'product.price_changed'"), 'Preisänderung protokolliert');
    }

    /** T11: Storno vor Versand, Storno wiederholen -> Bestand genau einmal zurück */
    public function testStornoBuchtBestandGenauEinmalZurueck(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $sku = 'IGHT-CR-002-L';
        $start = $this->stock($sku);
        $this->addToCart('kunde@ight.test', $sku, 2);
        $r = OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', null, $this->address());
        $this->assertSame($start - 2, $this->stock($sku));
        OrderService::cancel((int)$r['order']['id']);
        $this->assertSame($start, $this->stock($sku));
        $this->assertThrows(ShopException::class, fn() => OrderService::cancel((int)$r['order']['id']));
        $this->assertSame($start, $this->stock($sku), 'kein zweites Mal');
        // ungültige Statussprünge (A31)
        $this->assertThrows(ShopException::class, fn() => OrderService::changeStatus((int)$r['order']['id'], 'versendet'));
    }

    public function testStatuswechselNurErlaubteUebergaenge(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $this->addToCart('kunde@ight.test', 'IGHT-CR-002-L', 1);
        $id = (int)OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', null, $this->address())['order']['id'];
        $this->assertThrows(ShopException::class, fn() => OrderService::changeStatus($id, 'versendet'), 'Neu -> Versendet übersprungen');
        OrderService::changeStatus($id, 'in_bearbeitung');
        OrderService::changeStatus($id, 'versendet');
        $this->assertThrows(ShopException::class, fn() => OrderService::cancel($id), 'kein Storno nach Versand');
    }
}
