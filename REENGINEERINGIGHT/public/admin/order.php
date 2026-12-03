<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\OrderService;
use App\Services\ReturnService;
use App\Services\ShopException;

// Bestellung bearbeiten (A31 Status, A32 Storno, A32a Retouren)
$admin = Auth::requireAdmin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$order = OrderService::find($id);
if (!$order) {
    abort(404, 'Bestellung nicht gefunden.');
}
if (is_post()) {
    try {
        switch ($_POST['action'] ?? '') {
            case 'status':
                OrderService::changeStatus($id, (string)($_POST['status'] ?? ''), $admin);
                flash('success', 'Status geändert.');
                break;
            case 'cancel':
                OrderService::cancel($id, $admin);
                flash('success', 'Bestellung storniert, Bestand zurückgebucht.');
                break;
            case 'return':
                ReturnService::create((int)($_POST['order_item_id'] ?? 0), $_POST['quantity'] ?? null, (string)($_POST['return_status'] ?? 'angefragt'),
                    (string)($_POST['reason'] ?? ''), (string)($_POST['request_token'] ?? ''), $admin);
                flash('success', ($_POST['return_status'] ?? '') === 'bestaetigt' ? 'Retoure bestätigt, Bestand zurückgebucht.' : 'Retoure angelegt (angefragt).');
                break;
            case 'return_confirm':
                ReturnService::confirm((int)($_POST['return_id'] ?? 0), $admin);
                flash('success', 'Retoure bestätigt, Bestand zurückgebucht.');
                break;
            case 'return_reject':
                ReturnService::reject((int)($_POST['return_id'] ?? 0), $admin);
                flash('success', 'Retoure abgelehnt.');
                break;
        }
    } catch (ShopException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/admin/order.php?id=' . $id);
}
$items = OrderService::items($id);
$returns = ReturnService::forOrder($id);
$allowed = OrderService::TRANSITIONS[$order['status']];
$pageTitle = 'Bestellung ' . $order['order_number'];
require BASE_PATH . '/templates/header.php';
?>
<section class="container admin">
  <nav class="breadcrumb" aria-label="Brotkrumen"><a href="<?= url('/admin/orders.php') ?>">Bestellungen</a> / <?= e($order['order_number']) ?></nav>
  <h1 class="page-title"><?= e($order['order_number']) ?></h1>
  <?php require BASE_PATH . '/templates/admin-nav.php'; ?>

  <div class="cart-layout">
    <div>
      <div class="panel">
        <h2 class="panel__title">Status: <span class="status status--<?= e($order['status']) ?>"><?= e(OrderService::STATUS_LABELS[$order['status']]) ?></span></h2>
        <p class="small muted">Ablauf: Neu → In Bearbeitung → Versendet. Stornierung nur vor „Versendet“.</p>
        <form method="post" action="<?= url('/admin/order.php') ?>" class="inline-form">
          <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $id ?>">
          <div class="field"><label for="st">Neuer Status</label>
            <select id="st" name="status">
              <?php foreach (OrderService::STATUS_LABELS as $k => $l): if ($k === $order['status']) { continue; } ?>
                <option value="<?= e($k) ?>"<?= in_array($k, $allowed, true) ? '' : ' class="muted"' ?>><?= e($l) ?><?= in_array($k, $allowed, true) ? '' : ' (nicht erlaubt)' ?></option>
              <?php endforeach; ?>
            </select></div>
          <button class="btn btn--dark" type="submit"<?= $order['status'] === 'storniert' ? '' : '' ?>>Status setzen</button>
        </form>
        <form method="post" action="<?= url('/admin/order.php') ?>" data-confirm="Bestellung wirklich stornieren? Der Bestand wird zurückgebucht.">
          <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= $id ?>">
          <button class="btn btn--ghost" type="submit">Stornieren</button>
        </form>
        <?php if ($order['cancelled_at']): ?><p class="small">Storniert am <?= format_date($order['cancelled_at']) ?> · Bestand zurückgebucht: <?= (int)$order['stock_restored'] ? 'ja (einmalig)' : 'nein' ?></p><?php endif; ?>
      </div>

      <div class="panel">
        <h2 class="panel__title">Positionen &amp; Retouren</h2>
        <table class="table table--compact">
          <thead><tr><th>Artikel</th><th>Menge</th><th>Retourniert</th><th>Summe</th><th>Retoure buchen</th></tr></thead>
          <tbody>
          <?php foreach ($items as $it): $open = (int)$it['quantity'] - (int)$it['returned_qty']; ?>
            <tr>
              <td data-label="Artikel"><?= e($it['product_name']) ?> <span class="muted small">(<?= e($it['variant_label']) ?>, <?= e($it['sku']) ?>)</span></td>
              <td data-label="Menge"><?= (int)$it['quantity'] ?></td>
              <td data-label="Retourniert"><?= (int)$it['returned_qty'] ?></td>
              <td data-label="Summe"><?= money((int)$it['final_cents']) ?></td>
              <td>
                <?php if ($order['status'] === 'versendet' && $open > 0): ?>
                  <form method="post" action="<?= url('/admin/order.php') ?>" class="return-form">
                    <?= csrf_field() ?><input type="hidden" name="action" value="return"><input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="order_item_id" value="<?= (int)$it['id'] ?>">
                    <input type="hidden" name="request_token" value="<?= ReturnService::newToken() ?>">
                    <label class="visually-hidden" for="rq<?= (int)$it['id'] ?>">Menge</label>
                    <input id="rq<?= (int)$it['id'] ?>" class="input-sm" name="quantity" type="number" min="1" max="<?= $open ?>" value="1">
                    <label class="visually-hidden" for="rs<?= (int)$it['id'] ?>">Status</label>
                    <select id="rs<?= (int)$it['id'] ?>" name="return_status"><option value="bestaetigt">bestätigt</option><option value="angefragt">angefragt</option></select>
                    <label class="visually-hidden" for="rr<?= (int)$it['id'] ?>">Grund</label>
                    <input id="rr<?= (int)$it['id'] ?>" class="input-sm" name="reason" placeholder="Grund" maxlength="255">
                    <button class="btn btn--small btn--dark" type="submit">Buchen</button>
                  </form>
                <?php elseif ($order['status'] !== 'versendet'): ?><span class="muted small">erst nach Versand</span>
                <?php else: ?><span class="muted small">vollständig retourniert</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php if ($returns): ?>
          <h3 class="panel__title">Retouren</h3>
          <table class="table table--compact">
            <thead><tr><th>#</th><th>Artikel</th><th>Menge</th><th>Status</th><th>Erstattung</th><th>Aktion</th></tr></thead>
            <tbody><?php foreach ($returns as $r): ?>
              <tr><td><?= (int)$r['id'] ?></td><td><?= e($r['product_name'] . ' (' . $r['variant_label'] . ')') ?></td><td><?= (int)$r['quantity'] ?></td>
                <td><?= e(ReturnService::STATUS_LABELS[$r['status']]) ?><?= (int)$r['restocked'] ? ' · Bestand gebucht' : '' ?></td>
                <td><?= (int)$r['refund_cents'] ? money((int)$r['refund_cents']) : '–' ?></td>
                <td>
                  <form method="post" action="<?= url('/admin/order.php') ?>" class="btn-row">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="return_id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn--small btn--dark" name="action" value="return_confirm" type="submit">Bestätigen</button>
                    <button class="btn btn--small btn--ghost" name="action" value="return_reject" type="submit">Ablehnen</button>
                  </form>
                </td></tr>
            <?php endforeach; ?></tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>

    <aside class="summary">
      <h2 class="summary__title">Kunde</h2>
      <p><?= e($order['customer_name']) ?><br><span class="small"><?= e($order['email']) ?></span></p>
      <p class="small"><?= e($order['ship_name']) ?><br><?= e($order['ship_street']) ?><br><?= e($order['ship_zip'] . ' ' . $order['ship_city']) ?></p>
      <dl class="sum-list">
        <div><dt>Warenwert</dt><dd><?= money((int)$order['goods_cents']) ?></dd></div>
        <div><dt>Mengenrabatt</dt><dd>−<?= money((int)$order['item_discount_cents']) ?></dd></div>
        <div><dt>Zwischensumme</dt><dd><?= money((int)$order['subtotal_cents']) ?></dd></div>
        <?php if ($order['coupon_code']): ?><div><dt><?= e($order['coupon_code']) ?></dt><dd>−<?= money((int)$order['coupon_discount_cents']) ?></dd></div><?php endif; ?>
        <div><dt>Versand (<?= e($order['shipping_label']) ?>)</dt><dd><?= money((int)$order['shipping_cents']) ?></dd></div>
        <div class="sum-list__total"><dt>Endbetrag</dt><dd><?= money((int)$order['total_cents']) ?></dd></div>
      </dl>
    </aside>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
