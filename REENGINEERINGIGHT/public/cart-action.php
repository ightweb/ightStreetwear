<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Services\CartService;
use App\Services\ShopException;

// Formular-Fallback ohne JavaScript (gleiche Regeln wie api/cart.php)
$user = Auth::requireLogin();
if (!is_post()) {
    redirect('/cart.php');
}
$variantId = (int)($_POST['variant_id'] ?? 0);
try {
    if ($variantId < 1) {
        throw new ShopException('Bitte eine Variante wählen.');
    }
    switch ($_POST['action'] ?? '') {
        case 'add':
            CartService::add((int)$user['id'], $variantId, $_POST['quantity'] ?? null);
            flash('success', 'Zum Warenkorb hinzugefügt.');
            break;
        case 'update':
            CartService::update((int)$user['id'], $variantId, $_POST['quantity'] ?? null);
            flash('success', 'Menge aktualisiert.');
            break;
        case 'remove':
            CartService::remove((int)$user['id'], $variantId);
            flash('success', 'Artikel entfernt.');
            break;
        default:
            throw new ShopException('Unbekannte Aktion.');
    }
} catch (ShopException $e) {
    flash('error', $e->getMessage());
}
redirect('/cart.php');
