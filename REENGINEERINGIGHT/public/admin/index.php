<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Core\Database;
use App\Security\Auth;
use App\Services\AuditLog;
use App\Services\OnlineService;

// Admin-Dashboard (A09: nur Admin, Kunden erhalten 403)
Auth::requireAdmin();
$stats = Database::run(
    "SELECT (SELECT COUNT(*) FROM orders WHERE order_number IS NOT NULL) AS orders,
            (SELECT COUNT(*) FROM orders WHERE status = 'neu') AS new_orders,
            (SELECT COUNT(*) FROM products WHERE active = 1) AS active_products,
            (SELECT COUNT(*) FROM product_variants WHERE stock = 0) AS soldout_variants,
            (SELECT COUNT(*) FROM users WHERE role_id = 1) AS customers,
            (SELECT COUNT(*) FROM returns WHERE status = 'angefragt') AS open_returns"
)->fetch();
$log = AuditLog::latest(8);
$pageTitle = 'Admin';
require BASE_PATH . '/templates/header.php';
?>
<section class="container admin">
  <h1 class="page-title">Admin-Bereich</h1>
  <?php require BASE_PATH . '/templates/admin-nav.php'; ?>
  <div class="kpis">
    <a class="kpi" href="<?= url('/admin/orders.php') ?>"><span class="kpi__value"><?= (int)$stats['orders'] ?></span><span class="kpi__label">Bestellungen gesamt</span></a>
    <a class="kpi" href="<?= url('/admin/orders.php?status=neu') ?>"><span class="kpi__value"><?= (int)$stats['new_orders'] ?></span><span class="kpi__label">Neue Bestellungen</span></a>
    <a class="kpi" href="<?= url('/admin/products.php') ?>"><span class="kpi__value"><?= (int)$stats['active_products'] ?></span><span class="kpi__label">Aktive Produkte</span></a>
    <a class="kpi" href="<?= url('/admin/products.php') ?>"><span class="kpi__value"><?= (int)$stats['soldout_variants'] ?></span><span class="kpi__label">Ausverkaufte Varianten</span></a>
    <div class="kpi"><span class="kpi__value"><?= (int)$stats['customers'] ?></span><span class="kpi__label">Kunden</span></div>
    <div class="kpi"><span class="kpi__value"><?= OnlineService::count() ?></span><span class="kpi__label">Aktive Sessions (5 Min.)</span></div>
  </div>
  <div class="panel">
    <h2 class="panel__title">Letzte Ereignisse</h2>
    <ul class="plain-list small">
      <?php foreach ($log as $l): ?><li><?= format_date($l['created_at']) ?> · <strong><?= e($l['action']) ?></strong> · <?= e($l['actor_label']) ?></li><?php endforeach; ?>
    </ul>
    <a class="link-arrow" href="<?= url('/admin/log.php') ?>">Ganzes Protokoll</a>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
