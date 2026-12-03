<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\CsvImportService;
use App\Services\OrderService;
use App\Services\ReportService;
use App\Services\ReturnService;
use App\Services\ShopException;

/** CSV-Import (A30a/T16), Retouren (A32a/T17), Reporting (A33a/T18), Wiederkauf (A29) */
final class AdminTest extends TestCase
{
    private function csv(string $file): string
    {
        return (string)file_get_contents(BASE_PATH . '/database/' . $file);
    }

    public function testCsvImportGueltigeDatei(): void
    {
        $before = $this->countRows('products');
        $preview = CsvImportService::parse($this->csv('import-beispiel-gueltig.csv'));
        $this->assertSame([], $preview['errors'], 'keine Fehler');
        $this->assertTrue($preview['summary']['rows'] >= 3);
        $s = CsvImportService::import($this->csv('import-beispiel-gueltig.csv'));
        $this->assertSame(2, $s['products'], 'zwei Produkte in der Datei');
        $this->assertSame($before + 2, $this->countRows('products'), 'beide Produkte neu angelegt');
        $this->assertSame(2999, (int)$this->variant('IGHT-CA-001-BLK')['price_cents']);
        $this->assertSame(1, $this->countRows('event_log', "action = 'product.csv_import'"));
    }

    public function testCsvImportFehlerhafteDateiKeinTeilimport(): void
    {
        $products = $this->countRows('products');
        $variants = $this->countRows('product_variants');
        $preview = CsvImportService::parse($this->csv('import-beispiel-fehlerhaft.csv'));
        $this->assertTrue(count($preview['errors']) >= 3, 'konkrete Fehler je Zeile');
        $this->assertTrue(count($preview['rows']) >= 1, 'gültige Zeilen werden trotzdem in der Vorschau gezeigt');
        $this->assertThrows(ShopException::class, fn() => CsvImportService::import($this->csv('import-beispiel-fehlerhaft.csv')));
        $this->assertSame($products, $this->countRows('products'), 'keine Produkte importiert');
        $this->assertSame($variants, $this->countRows('product_variants'), 'keine Varianten importiert');
    }

    public function testRetoureBuchtBestandGenauEinmal(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $sku = 'IGHT-LS-011-M';
        $this->addToCart('kunde@ight.test', $sku, 3);
        $order = OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', null, $this->address())['order'];
        $afterOrder = $this->stock($sku);
        $item = OrderService::items((int)$order['id'])[0];

        // Retoure vor Versand nicht möglich
        $this->assertThrows(ShopException::class, fn() => ReturnService::create((int)$item['id'], '1', 'bestaetigt', '', ReturnService::newToken()));
        OrderService::changeStatus((int)$order['id'], 'in_bearbeitung');
        OrderService::changeStatus((int)$order['id'], 'versendet');

        $token = ReturnService::newToken();
        $rid = ReturnService::create((int)$item['id'], '2', 'bestaetigt', 'passt nicht', $token);  // Teilretoure
        $this->assertSame($afterOrder + 2, $this->stock($sku));
        // gleiche Anfrage erneut
        $this->assertThrows(ShopException::class, fn() => ReturnService::create((int)$item['id'], '2', 'bestaetigt', '', $token), 'doppelte Anfrage');
        // gleiche Retoure erneut bestätigen
        $this->assertThrows(ShopException::class, fn() => ReturnService::confirm($rid), 'doppelte Bestätigung');
        $this->assertSame($afterOrder + 2, $this->stock($sku), 'Bestand nur einmal erhöht');
        // ungültige Mengen
        $this->assertThrows(ShopException::class, fn() => ReturnService::create((int)$item['id'], '2', 'bestaetigt', '', ReturnService::newToken()), 'mehr als offen (1)');
        $this->assertThrows(ShopException::class, fn() => ReturnService::create((int)$item['id'], '0', 'bestaetigt', '', ReturnService::newToken()));
        $this->assertThrows(ShopException::class, fn() => ReturnService::create((int)$item['id'], '-1', 'bestaetigt', '', ReturnService::newToken()));
        $ret = Database::run('SELECT * FROM returns WHERE id = ?', [$rid])->fetch();
        $this->assertSame('bestaetigt', $ret['status']);
        // Erstattung anteilig: 3 × 49,99 = 149,97 (0 % Rabatt), 2/3 davon = 99,98
        $this->assertSame(9998, (int)$ret['refund_cents']);
    }

    public function testReportingZweiZeitraeumeMitStorno(): void
    {
        Database::run('DELETE FROM orders'); // nur Testbestellungen zählen
        $uid = $this->userId('kunde@ight.test');
        $mk = function (int $qty) use ($uid): array {
            $this->addToCart('kunde@ight.test', 'IGHT-AC-007-ONESIZE', $qty);
            return OrderService::placeOrder($uid, OrderService::newCheckoutToken(), 'dhl', null, $this->address())['order'];
        };
        $o1 = $mk(1); // 19,99 + 7,33 = 27,32
        $o2 = $mk(2); // 39,98 + 7,33 = 47,31
        $o3 = $mk(1); // 27,32 -> storniert
        OrderService::cancel((int)$o3['id']);
        // o1 in Zeitraum 1 (Oktober) verschieben, o2/o3 bleiben heute
        Database::run("UPDATE orders SET created_at = '2026-10-10 12:00:00' WHERE id = ?", [$o1['id']]);

        $oct = ReportService::report('2026-10-01', '2026-10-31');
        $this->assertSame(1, $oct['orders_count']);
        $this->assertSame(2732, $oct['revenue_cents']);
        $this->assertSame(0, $oct['cancel_count']);

        $today = ReportService::report(date('Y-m-d'), date('Y-m-d'));
        $this->assertSame(2, $today['orders_count'], 'inkl. stornierter');
        $this->assertSame(4731, $today['revenue_cents'], 'Storno zählt nicht zum Umsatz');
        $this->assertSame(1, $today['cancel_count']);
        $this->assertSame(2732, $today['cancel_cents']);
    }

    public function testNochEinmalKaufenZuAktuellenPreisenMitBestandspruefung(): void
    {
        $uid = $this->userId('kunde@ight.test');
        $old = (int)Database::run('SELECT id FROM orders WHERE user_id = ? AND status = "versendet" LIMIT 1', [$uid])->fetchColumn();
        Database::run('UPDATE product_variants SET price_cents = 2222 WHERE sku = "IGHT-AC-007-ONESIZE"');
        $this->setStock('IGHT-CR-002-M', 0);
        $r = OrderService::reorder($old, $uid);
        $this->assertSame(2, $r['added'], 'nur verfügbare Position (2 Beanies)');
        $this->assertTrue(count($r['notes']) >= 2, 'Hinweise zu Bestand und Preis');
        $cart = \App\Services\CartService::items($uid);
        $this->assertSame(1, count($cart));
        $this->assertSame(2222, (int)$cart[0]['unit_price_cents'], 'aktueller Preis');
        $this->assertThrows(ShopException::class, fn() => OrderService::reorder($old, $this->userId('kundin@ight.test')), 'fremde Bestellung');
    }
}
