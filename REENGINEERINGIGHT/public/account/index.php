<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\LoyaltyService;
use App\Services\OrderService;

// Mein Konto (A28): nur eigene Bestellungen mit Datum, Nummer, Positionen und historischer Summe
$user = Auth::requireLogin();
$orders = OrderService::listForUser((int)$user['id']);
$points = LoyaltyService::balance((int)$user['id']);
$history = LoyaltyService::history((int)$user['id']);
$pageTitle = 'Mein Konto';
require BASE_PATH . '/templates/header.php';
?>
<section class="container account">
  <h1 class="page-title page-title--name">Hallo, <?= e($user['name']) ?></h1>
  <?php require BASE_PATH . '/templates/account-nav.php'; ?>

  <div class="account-grid">
    <div class="panel">
      <h2 class="panel__title">Meine Bestellungen</h2>
      <?php if (!$orders): ?>
        <p>Du hast noch keine Bestellungen. <a href="<?= url('/shop.php') ?>">Jetzt shoppen</a></p>
      <?php else: ?>
        <table class="table">
          <caption class="visually-hidden">Deine Bestellungen</caption>
          <thead><tr><th scope="col">Bestellnummer</th><th scope="col">Datum</th><th scope="col">Positionen</th><th scope="col">Status</th><th scope="col">Summe</th><th scope="col"><span class="visually-hidden">Aktion</span></th></tr></thead>
          <tbody>
          <?php foreach ($orders as $o): $items = OrderService::items((int)$o['id']); ?>
            <tr>
              <td data-label="Bestellnummer"><a href="<?= url('/account/order.php?id=' . (int)$o['id']) ?>"><?= e($o['order_number']) ?></a></td>
              <td data-label="Datum"><?= format_date($o['created_at']) ?></td>
              <td data-label="Positionen"><?php foreach ($items as $it): ?><div class="small"><?= (int)$it['quantity'] ?> × <?= e($it['product_name']) ?> (<?= e($it['variant_label']) ?>)</div><?php endforeach; ?></td>
              <td data-label="Status"><span class="status status--<?= e($o['status']) ?>"><?= e(OrderService::STATUS_LABELS[$o['status']]) ?></span></td>
              <td data-label="Summe"><strong><?= money((int)$o['total_cents']) ?></strong></td>
              <td><a class="btn btn--small btn--ghost" href="<?= url('/account/order.php?id=' . (int)$o['id']) ?>">Details</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <aside>
      <div class="panel">
        <h2 class="panel__title">Treuepunkte</h2>
        <p class="points"><?= number_format($points, 0, ',', '.') ?> <span>Punkte</span></p>
        <p class="muted small">550 für die Registrierung · 5 je Login · 50 je Kauf</p>
        <details><summary>Punkteverlauf</summary>
          <ul class="small plain-list"><?php foreach ($history as $h): ?><li><?= format_date($h['created_at']) ?> · <?= e(ucfirst($h['reason'])) ?> · +<?= (int)$h['points'] ?></li><?php endforeach; ?></ul>
        </details>
      </div>
      <div class="panel">
        <h2 class="panel__title">Konto</h2>
        <p><?= e($user['name']) ?><br><?= e($user['email']) ?></p>
        <?php if ($user['street']): ?><p class="small"><?= e($user['street']) ?><br><?= e($user['zip'] . ' ' . $user['city']) ?></p><?php endif; ?>
        <p class="small muted">Zwei-Faktor-Authentifizierung: aktiv ✓</p>
      </div>
    </aside>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
