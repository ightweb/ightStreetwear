<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\CartService;
use App\Services\ShopException;

/**
 * Warenkorb-API (A15, A16, A19): GET = Inhalt; POST action=add|update|remove.
 * Es werden nur variant_id und quantity angenommen – Preise/Rabatte aus dem Browser werden ignoriert.
 */
$user = Auth::requireLogin();
$uid = (int)$user['id'];

if (is_post()) {
    $action = (string)($_POST['action'] ?? '');
    $variantId = filter_var($_POST['variant_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($variantId === false || $variantId === null) {
        json_response(['ok' => false, 'error' => 'Bitte eine Variante wählen.'] + CartService::payload($uid), 422);
    }
    try {
        match ($action) {
            'add'    => CartService::add($uid, $variantId, $_POST['quantity'] ?? null),
            'update' => CartService::update($uid, $variantId, $_POST['quantity'] ?? null),
            'remove' => CartService::remove($uid, $variantId),
            default  => throw new ShopException('Unbekannte Aktion.'),
        };
    } catch (ShopException $e) {
        json_response(array_merge(CartService::payload($uid), ['ok' => false, 'error' => $e->getMessage()]), 422);
    }
    $msg = match ($action) { 'add' => 'Zum Warenkorb hinzugefügt.', 'update' => 'Menge aktualisiert.', default => 'Artikel entfernt.' };
    json_response(CartService::payload($uid) + ['message' => $msg]);
}

json_response(CartService::payload($uid));
