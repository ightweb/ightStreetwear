<?php
declare(strict_types=1);

/**
 * Datenbank leeren, neu aufbauen und Testdaten einspielen (A01, A03).
 *
 *   php bin/setup.php          -> Entwicklungsdatenbank (config: db)
 *   php bin/setup.php --test   -> Testdatenbank (config: db_test)
 */

require_once __DIR__ . '/../src/bootstrap.php';

use App\Core\Config;
use App\Core\Database;

$useTest = in_array('--test', $argv ?? [], true);
$cfg = Config::get($useTest ? 'db_test' : 'db');

function ight_setup_database(array $cfg, bool $quiet = false): array
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $cfg['name'])) {
        throw new RuntimeException('Ungültiger Datenbankname');
    }
    $server = Database::connect($cfg, false);
    $server->exec('DROP DATABASE IF EXISTS `' . $cfg['name'] . '`');
    $server->exec('CREATE DATABASE `' . $cfg['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $pdo = Database::connect($cfg);
    Database::setPdo($pdo);

    // Schema ausführen: Kommentare entfernen, an ";" am Zeilenende trennen
    $sql = (string)file_get_contents(BASE_PATH . '/database/schema.sql');
    $sql = preg_replace('/--[^\n]*/', '', $sql) ?? '';
    foreach (preg_split('/;\s*(\n|$)/', $sql) ?: [] as $stmt) {
        if (trim($stmt) !== '') {
            $pdo->exec($stmt);
        }
    }
    $seed = require BASE_PATH . '/database/seed.php';
    $stats = $seed($pdo);
    if (!$quiet) {
        echo "Datenbank `{$cfg['name']}` neu aufgebaut.\n";
        foreach ($stats as $k => $v) {
            echo "  - {$k}: {$v}\n";
        }
    }
    return $stats;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    try {
        ight_setup_database($cfg);
        echo "\nFertig. Demo-Logins stehen in der README (Abschnitt „Demo-Zugänge“).\n";
    } catch (PDOException $e) {
        fwrite(STDERR, "Datenbankfehler: " . $e->getMessage() . "\n");
        fwrite(STDERR, "Läuft MySQL/MariaDB? (z. B. bin/dev-db.sh start) Stimmen Host/Port/Benutzer in config/config.php?\n");
        exit(1);
    }
}
