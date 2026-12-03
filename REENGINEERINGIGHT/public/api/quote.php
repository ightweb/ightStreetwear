<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\CheckoutView;

// Live-Neuberechnung beim Wechsel der Versandart (A21) – nur Versand und Endbetrag ändern sich
$user = Auth::requireLogin();
json_response(CheckoutView::json(CheckoutView::quote((int)$user['id'], (string)($_GET['versand'] ?? 'dhl'))));
