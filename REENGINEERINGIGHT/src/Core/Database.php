<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * PDO-Verbindung (A35): Exceptions, echte Prepared Statements (keine Emulation), utf8mb4 für Umlaute (A13).
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $cfg, bool $withDb = true): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], (int)$cfg['port']);
        if ($withDb) {
            $dsn .= ';dbname=' . $cfg['name'];
        }
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
        $pdo->exec("SET time_zone = '" . (new \DateTime())->format('P') . "'");
        $pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
        return $pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect(Config::get('db'));
        }
        return self::$pdo;
    }

    /** Für Tests: andere Verbindung setzen */
    public static function setPdo(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    /** Kurzform: vorbereitete Anweisung ausführen */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Führt $fn in einer Transaktion aus. Bei Exception wird zurückgerollt (keine Teilbestellung, A24).
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
