<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\ShopException;
use App\Services\WishlistService;

// Bonus: Merkliste umschalten (POST, CSRF über Header)
$user = Auth::requireLogin();
if (!is_post()) {
    json_response(['ok' => true, 'ids' => WishlistService::productIds((int)$user['id'])]);
}
try {
    $active = WishlistService::toggle((int)$user['id'], (int)($_POST['product_id'] ?? 0));
    json_response(['ok' => true, 'active' => $active, 'message' => $active ? 'Zur Merkliste hinzugefügt.' : 'Von der Merkliste entfernt.']);
} catch (ShopException $e) {
    json_response(['ok' => false, 'error' => $e->getMessage()], 422);
}
