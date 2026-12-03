<?php
declare(strict_types=1);

/**
 * Hilfsprozess für den Parallel-Test (T07): bestellt zu einem festen Startzeitpunkt.
 * Aufruf: IGHT_DB=test php tests/worker_order.php <userId> <checkoutToken> <startMicrotime> <mailDir>
 */
require __DIR__ . '/../src/bootstrap.php';

use App\Core\Config;
use App\Services\OrderService;

[$_, $userId, $token, $startAt, $mailDir] = $argv;
Config::set('mail.dir', $mailDir);
$_SESSION = [];
while (microtime(true) < (float)$startAt) {
    usleep(500);
}
try {
    $r = OrderService::placeOrder((int)$userId, $token, 'dhl', null,
        ['name' => 'Parallel Test', 'street' => 'Teststraße 1', 'zip' => '70173', 'city' => 'Stuttgart']);
    echo json_encode(['ok' => true, 'order' => $r['order']['order_number'], 'created' => $r['created']]);
} catch (\Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage(), 'type' => get_class($e)]);
}
