<?php
declare(strict_types=1);

/**
 * Minimales Test-Framework (keine externen Abhängigkeiten).
 * Jede Testklasse erbt von TestCase; Methoden, die mit "test" beginnen, werden ausgeführt.
 * Vor jedem Test wird die Testdatenbank (config: db_test) mit Schema + Seed neu aufgebaut.
 */

use App\Core\Config;
use App\Core\Database;
use App\Services\CartService;

abstract class TestCase
{
    protected static string $mailDir;

    public function setUp(): void
    {
        ight_setup_database(Config::get('db_test'), true);
        $_SESSION = [];
        \App\Security\Auth::forgetCache();
        foreach (glob(self::$mailDir . '/*.eml') ?: [] as $f) {
            unlink($f);
        }
    }

    public static function init(): void
    {
        self::$mailDir = sys_get_temp_dir() . '/ight-test-mail-' . getmypid();
        @mkdir(self::$mailDir, 0777, true);
        Config::set('mail.dir', self::$mailDir);
    }

    // ------------------------------------------------------------ Assertions
    protected function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            throw new AssertionError(($msg ? $msg . ' – ' : '') . 'erwartet ' . var_export($expected, true) . ', erhalten ' . var_export($actual, true));
        }
    }

    protected function assertTrue(bool $cond, string $msg = 'Bedingung nicht erfüllt'): void
    {
        if (!$cond) {
            throw new AssertionError($msg);
        }
    }

    protected function assertFalse(bool $cond, string $msg = 'Bedingung sollte falsch sein'): void
    {
        $this->assertTrue(!$cond, $msg);
    }

    /** Erwartet, dass $fn eine Exception der Klasse $class wirft; gibt die Meldung zurück */
    protected function assertThrows(string $class, callable $fn, string $msg = ''): string
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            if ($e instanceof $class) {
                return $e->getMessage();
            }
            throw new AssertionError(($msg ? $msg . ' – ' : '') . "falsche Exception: " . get_class($e) . ': ' . $e->getMessage());
        }
        throw new AssertionError(($msg ? $msg . ' – ' : '') . "keine {$class} geworfen");
    }

    // ------------------------------------------------------------ Hilfsfunktionen
    protected function userId(string $email): int
    {
        return (int)Database::run('SELECT id FROM users WHERE email = ?', [$email])->fetchColumn();
    }

    protected function variant(string $sku): array
    {
        return Database::run('SELECT * FROM product_variants WHERE sku = ?', [$sku])->fetch();
    }

    protected function stock(string $sku): int
    {
        return (int)$this->variant($sku)['stock'];
    }

    protected function setStock(string $sku, int $stock): void
    {
        Database::run('UPDATE product_variants SET stock = ? WHERE sku = ?', [$stock, $sku]);
    }

    protected function addToCart(string $email, string $sku, int $qty): void
    {
        CartService::add($this->userId($email), (int)$this->variant($sku)['id'], $qty);
    }

    protected function address(): array
    {
        return ['name' => 'Jürgen Müßig', 'street' => 'Königstraße 1', 'zip' => '70173', 'city' => 'Stuttgart'];
    }

    protected function countRows(string $table, string $where = '1=1', array $params = []): int
    {
        return (int)Database::run("SELECT COUNT(*) FROM {$table} WHERE {$where}", $params)->fetchColumn();
    }

    protected function mailCount(): int
    {
        return count(glob(self::$mailDir . '/*.eml') ?: []);
    }
}
