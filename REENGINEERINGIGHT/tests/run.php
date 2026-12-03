<?php
declare(strict_types=1);

/**
 * Testbefehl (A38):   php tests/run.php            (oder: composer test)
 * Optional filtern:   php tests/run.php Pricing
 *
 * Nutzt die Testdatenbank aus config.php (db_test), die bei jedem Test neu aufgebaut wird.
 * Exit-Code 0 = alle Tests grün, 1 = mindestens ein Fehler.
 */

putenv('IGHT_DB=test');
require_once __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../bin/setup.php';
require __DIR__ . '/TestCase.php';

use App\Core\Config;
use App\Core\Database;

Database::setPdo(null);
TestCase::init();

$filter = $argv[1] ?? '';
$files = glob(__DIR__ . '/*Test.php') ?: [];
sort($files);
$passed = 0;
$failed = [];
$start = microtime(true);
$green = fn($s) => "\033[32m{$s}\033[0m";
$red = fn($s) => "\033[31m{$s}\033[0m";

echo "IGHT Webshop – automatisierte Tests (DB: " . Config::get('db_test.name') . ")\n\n";

foreach ($files as $file) {
    require_once $file;
    $class = basename($file, '.php');
    if ($filter && stripos($class, $filter) === false) {
        continue;
    }
    echo $class . "\n";
    foreach (get_class_methods($class) as $method) {
        if (!str_starts_with($method, 'test')) {
            continue;
        }
        $t = new $class();
        $label = trim(preg_replace('/(?<!^)[A-Z]/', ' $0', substr($method, 4)) ?? $method);
        try {
            $t->setUp();
            $t->$method();
            $passed++;
            echo '  ' . $green('✔') . ' ' . $label . "\n";
        } catch (\Throwable $e) {
            $failed[] = "{$class}::{$method}";
            echo '  ' . $red('✘') . ' ' . $label . "\n      " . $red(get_class($e) . ': ' . $e->getMessage()) . "\n";
            if (!$e instanceof AssertionError) {
                echo '      ' . $e->getFile() . ':' . $e->getLine() . "\n";
            }
        }
    }
}

$total = $passed + count($failed);
printf("\n%s Tests, %s bestanden, %s fehlgeschlagen (%.1f s)\n", $total, $green((string)$passed),
    $failed ? $red((string)count($failed)) : '0', microtime(true) - $start);
if ($failed) {
    echo $red("FEHLGESCHLAGEN: " . implode(', ', $failed)) . "\n";
    exit(1);
}
echo $green("ALLE TESTS GRÜN") . "\n";
exit(0);
