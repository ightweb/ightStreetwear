<?php
declare(strict_types=1);

/** Erzeugt config/config.php aus der Beispieldatei mit zufälligem APP-Key (A01). Überschreibt nichts. */

$target  = __DIR__ . '/../config/config.php';
$example = __DIR__ . '/../config/config.example.php';

if (is_file($target)) {
    echo "config/config.php existiert bereits – nichts geändert.\n";
    exit(0);
}
$key = base64_encode(random_bytes(32));
$content = str_replace("'key'         => 'CHANGE_ME'", "'key'         => '" . $key . "'", (string)file_get_contents($example));
// Windows: Datenbank ist die MariaDB aus dem XAMPP-Panel (Port 3306). Mac: eigene Instanz auf 3307 (bin/dev-db.sh)
if (PHP_OS_FAMILY === 'Windows') {
    $content = str_replace("'port'    => 3307,", "'port'    => 3306,", $content);
}
file_put_contents($target, $content);
chmod($target, 0600);
echo "config/config.php angelegt (APP-Key erzeugt, Datenbank-Port " . (PHP_OS_FAMILY === 'Windows' ? 3306 : 3307) . "). Zugang bei Bedarf darin anpassen.\n";
