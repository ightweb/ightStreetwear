<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\AuditLog;
use App\Services\OrderService;
use App\Services\ShopException;

// Bestelldetails (A28) + "Noch einmal kaufen" (A29). Fremde Bestellung => 404 (A09, T10)
$user = Auth::requireLogin();
$orderId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$order = OrderService::findForUser($orderId, (int)$user['id']);
if (!$order) {
    AuditLog::log('security.order_denied', 'order', $orderId > 0 ? $orderId : null, []);
    abort(404, 'Diese Bestellung existiert nicht oder gehört nicht zu deinem Konto.');
}
if (is_post() && ($_POST['action'] ?? '') === 'reorder') {
    try {
        $r = OrderService::reorder($orderId, (int)$user['id']);
        if ($r['added'] > 0) {
            flash('success', $r['added'] . ' Artikel zu aktuellen Preisen in den Warenkorb gelegt.');
        } else {
            flash('error', 'Es konnten keine Artikel in den Warenkorb gelegt werden.');
        }
        foreach ($r['notes'] as $n) {
            flash('info', $n);
        }
        redirect('/cart.php');
    } catch (ShopException $e) {
        flash('error', $e->getMessage());
        redirect('/account/order.php?id=' . $orderId);
    }
}
$items = OrderService::items($orderId);
$pageTitle = 'Bestellung ' . $order['order_number'];
require BASE_PATH . '/templates/header.php';
?>
<section class="container account">
  <nav class="breadcrumb" aria-label="Brotkrumen"><a href="<?= url('/account/index.php') ?>">Mein Konto</a> / Bestellung</nav>
  <h1 class="page-title">Bestellung <?= e($order['order_number']) ?></h1>
  <p>Bestellt am <?= format_date($order['created_at']) ?> · Status: <span class="status status--<?= e($order['status']) ?>"><?= e(OrderService::STATUS_LABELS[$order['status']]) ?></span></p>

  <div class="cart-layout">
    <div class="panel">
      <table class="table">
        <caption class="visually-hidden">Positionen (Preise zum Bestellzeitpunkt)</caption>
        <thead><tr><th scope="col">Artikel</th><th scope="col">Einzelpreis</th><th scope="col">Menge</th><th scope="col">Rabatt</th><th scope="col">Summe</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td data-label="Artikel"><strong><?= e($it['product_name']) ?></strong><div class="muted small"><?= e($it['variant_label']) ?> · Art.-Nr. <?= e($it['sku']) ?></div>
              <?php if ((int)$it['returned_qty'] > 0): ?><div class="small">Retoure: <?= (int)$it['returned_qty'] ?> Stück</div><?php endif; ?></td>
            <td data-label="Einzelpreis"><?= money((int)$it['unit_price_cents']) ?></td>
            <td data-label="Menge"><?= (int)$it['quantity'] ?></td>
            <td data-label="Rabatt"><?= $it['discount_percent'] ? (int)$it['discount_percent'] . ' % (−' . money((int)$it['discount_cents']) . ')' : '–' ?></td>
            <td data-label="Summe"><?= money((int)$it['final_cents']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="muted small">Preise sind unveränderliche Snapshots vom Bestellzeitpunkt.</p>
      <form method="post" action="<?= url('/account/order.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="reorder"><input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
        <button class="btn btn--dark" type="submit">Noch einmal kaufen</button>
        <span class="muted small">Zu aktuellen Preisen, mit erneuter Bestandsprüfung.</span>
      </form>
    </div>
    <aside class="summary">
      <h2 class="summary__title">Summen</h2>
      <dl class="sum-list">
        <div><dt>Warenwert</dt><dd><?= money((int)$order['goods_cents']) ?></dd></div>
        <div><dt>Mengenrabatt</dt><dd>−<?= money((int)$order['item_discount_cents']) ?></dd></div>
        <div class="sum-list__strong"><dt>Zwischensumme</dt><dd><?= money((int)$order['subtotal_cents']) ?></dd></div>
        <?php if ($order['coupon_code']): ?><div><dt>Gutschein <?= e($order['coupon_code']) ?></dt><dd>−<?= money((int)$order['coupon_discount_cents']) ?></dd></div><?php endif; ?>
        <div><dt>Versand (<?= e($order['shipping_label']) ?>)</dt><dd><?= money((int)$order['shipping_cents']) ?></dd></div>
        <div class="sum-list__total"><dt>Endbetrag</dt><dd><?= money((int)$order['total_cents']) ?></dd></div>
      </dl>
      <h3 class="panel__title">Lieferanschrift</h3>
      <p class="small"><?= e($order['ship_name']) ?><br><?= e($order['ship_street']) ?><br><?= e($order['ship_zip'] . ' ' . $order['ship_city']) ?><br><?= e($order['ship_country']) ?></p>
    </aside>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
