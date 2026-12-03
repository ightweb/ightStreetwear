<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\OrderService;
use App\Services\ReportService;

// Reporting (A33a, T18): frei wählbarer Zeitraum, Kennzahlen aus gespeicherten Bestellungen
Auth::requireAdmin();
$from = ReportService::parseDate($_GET['von'] ?? null) ?? date('Y-m-01', strtotime('-2 months'));
$to   = ReportService::parseDate($_GET['bis'] ?? null) ?? date('Y-m-d');
$error = null;
if ($from > $to) {
    $error = 'Das Startdatum liegt nach dem Enddatum – Zeitraum wurde getauscht.';
    [$from, $to] = [$to, $from];
}
$r = ReportService::report($from, $to);
$pageTitle = 'Reporting';
require BASE_PATH . '/templates/header.php';
?>
<section class="container admin">
  <h1 class="page-title">Reporting</h1>
  <?php require BASE_PATH . '/templates/admin-nav.php'; ?>
  <form class="toolbar" method="get" action="<?= url('/admin/report.php') ?>">
    <div class="field field--inline"><label for="von">Von</label><input id="von" type="date" name="von" value="<?= e($from) ?>" required></div>
    <div class="field field--inline"><label for="bis">Bis</label><input id="bis" type="date" name="bis" value="<?= e($to) ?>" required></div>
    <button class="btn btn--dark" type="submit">Anwenden</button>
    <a class="link-underline" href="<?= url('/admin/report.php?von=' . date('Y-m-d') . '&bis=' . date('Y-m-d')) ?>">Heute</a>
    <a class="link-underline" href="<?= url('/admin/report.php?von=' . date('Y-m-01') . '&bis=' . date('Y-m-d')) ?>">Dieser Monat</a>
  </form>
  <?php if ($error): ?><div class="alert alert--info"><?= e($error) ?></div><?php endif; ?>

  <div class="kpis">
    <div class="kpi"><span class="kpi__value"><?= money($r['revenue_cents']) ?></span><span class="kpi__label">Umsatz brutto (ohne Stornos)</span></div>
    <div class="kpi"><span class="kpi__value"><?= $r['orders_count'] ?></span><span class="kpi__label">Bestellungen (davon <?= $r['valid_count'] ?> gültig)</span></div>
    <div class="kpi"><span class="kpi__value"><?= $r['cancel_count'] ?></span><span class="kpi__label">Stornierungen (<?= money($r['cancel_cents']) ?>)</span></div>
    <div class="kpi"><span class="kpi__value"><?= $r['return_count'] ?></span><span class="kpi__label">Retouren (<?= $r['return_qty'] ?> Stk., <?= money($r['return_cents']) ?>)</span></div>
    <div class="kpi"><span class="kpi__value"><?= money($r['net_cents']) ?></span><span class="kpi__label">Netto-Umsatz (Umsatz − Retouren)</span></div>
    <div class="kpi"><span class="kpi__value"><?= money($r['avg_cents']) ?></span><span class="kpi__label">Ø Bestellwert</span></div>
  </div>
  <p class="muted small">Zeitraum <?= format_date($from, false) ?> bis <?= format_date($to, false) ?> (inklusive). Umsatz nach Bestelldatum, Stornos nach Stornodatum, Retouren nach Bestätigungsdatum.</p>

  <div class="panel">
    <h2 class="panel__title">Bestellungen im Zeitraum</h2>
    <table class="table table--compact">
      <thead><tr><th>Nr.</th><th>Bestellt</th><th>Storniert</th><th>Status</th><th>Kunde</th><th>Endbetrag</th></tr></thead>
      <tbody>
      <?php foreach ($r['orders'] as $o): ?>
        <tr><td><a href="<?= url('/admin/order.php?id=' . (int)$o['id']) ?>"><?= e($o['order_number']) ?></a></td><td><?= format_date($o['created_at']) ?></td>
          <td><?= format_date($o['cancelled_at']) ?></td><td><?= e(OrderService::STATUS_LABELS[$o['status']]) ?></td><td class="small"><?= e($o['email']) ?></td><td><?= money((int)$o['total_cents']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$r['orders']): ?><tr><td colspan="6">Keine Bestellungen im Zeitraum.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
