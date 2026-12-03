<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\OrderService;

// Bestellübersicht für Admins (A31)
Auth::requireAdmin();
$status = (string)($_GET['status'] ?? '');
$orders = OrderService::listAll($status ?: null);
$pageTitle = 'Bestellungen';
require BASE_PATH . '/templates/header.php';
?>
<section class="container admin">
  <h1 class="page-title">Bestellungen</h1>
  <?php require BASE_PATH . '/templates/admin-nav.php'; ?>
  <nav class="chips" aria-label="Nach Status filtern">
    <a class="chip<?= $status === '' ? ' is-active' : '' ?>" href="<?= url('/admin/orders.php') ?>">Alle</a>
    <?php foreach (OrderService::STATUS_LABELS as $k => $l): ?>
      <a class="chip<?= $status === $k ? ' is-active' : '' ?>" href="<?= url('/admin/orders.php?status=' . $k) ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </nav>
  <table class="table">
    <caption class="visually-hidden">Bestellungen</caption>
    <thead><tr><th scope="col">Nr.</th><th scope="col">Datum</th><th scope="col">Kunde</th><th scope="col">Status</th><th scope="col">Endbetrag</th><th scope="col"><span class="visually-hidden">Aktion</span></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td data-label="Nr."><a href="<?= url('/admin/order.php?id=' . (int)$o['id']) ?>"><?= e($o['order_number']) ?></a></td>
        <td data-label="Datum"><?= format_date($o['created_at']) ?></td>
        <td data-label="Kunde"><?= e($o['customer_name']) ?><div class="muted small"><?= e($o['email']) ?></div></td>
        <td data-label="Status"><span class="status status--<?= e($o['status']) ?>"><?= e(OrderService::STATUS_LABELS[$o['status']]) ?></span></td>
        <td data-label="Endbetrag"><?= money((int)$o['total_cents']) ?></td>
        <td><a class="btn btn--small btn--ghost" href="<?= url('/admin/order.php?id=' . (int)$o['id']) ?>">Bearbeiten</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="6">Keine Bestellungen.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
