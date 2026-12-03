<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Services\OrderService;

// Dankeseite (A26) – nur für die eigene Bestellung
$user = Auth::requireLogin();
$order = OrderService::findForUser((int)($_GET['id'] ?? 0), (int)$user['id']);
if (!$order) {
    abort(404, 'Bestellung nicht gefunden.');
}
$pageTitle = 'Danke für deine Bestellung';
require BASE_PATH . '/templates/header.php';
?>
<section class="container page-narrow thanks">
  <p class="overline">Bestellung erfolgreich</p>
  <h1 class="page-title page-title--name">Danke, <?= e($order['ship_name']) ?>!</h1>
  <p>Deine Bestellnummer lautet</p>
  <p class="order-number" data-order-number><?= e($order['order_number']) ?></p>
  <p>Endbetrag: <strong><?= money((int)$order['total_cents']) ?></strong> · Versand mit <?= e($order['shipping_label']) ?></p>
  <p class="muted">Eine Bestätigung wurde an <?= e($user['email']) ?> gesendet (Test-Mailbox). Es wurde kein Geld abgebucht – Zahlungssimulation.</p>
  <p>
    <a class="btn btn--dark" href="<?= url('/account/order.php?id=' . (int)$order['id']) ?>">Bestellung ansehen</a>
    <a class="btn btn--ghost" href="<?= url('/shop.php') ?>">Weiter shoppen</a>
  </p>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
