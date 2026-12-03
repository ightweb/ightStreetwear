<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\AuditLog;

// Ereignisprotokoll (A33): Zeitpunkt, Akteur, Aktion – ohne Passwörter/Tokens
Auth::requireAdmin();
$filter = (string)($_GET['typ'] ?? '');
$prefixes = ['' => 'Alle', 'order.' => 'Bestellungen', 'product.' => 'Produkte', 'return.' => 'Retouren', 'auth.' => 'Anmeldungen', 'security.' => 'Sicherheit'];
if (!isset($prefixes[$filter])) {
    $filter = '';
}
$entries = AuditLog::latest(300, $filter ?: null);
$pageTitle = 'Ereignisprotokoll';
require BASE_PATH . '/templates/header.php';
?>
<section class="container admin">
  <h1 class="page-title">Ereignisprotokoll</h1>
  <?php require BASE_PATH . '/templates/admin-nav.php'; ?>
  <nav class="chips" aria-label="Filter">
    <?php foreach ($prefixes as $k => $l): ?><a class="chip<?= $filter === $k ? ' is-active' : '' ?>" href="<?= url('/admin/log.php' . ($k ? '?typ=' . $k : '')) ?>"><?= e($l) ?></a><?php endforeach; ?>
  </nav>
  <table class="table table--compact">
    <thead><tr><th>Zeitpunkt</th><th>Akteur</th><th>Aktion</th><th>Objekt</th><th>Details</th></tr></thead>
    <tbody>
    <?php foreach ($entries as $l): ?>
      <tr><td class="nowrap"><?= e(date('d.m.Y H:i:s', strtotime($l['created_at']))) ?></td><td><?= e($l['actor_label']) ?></td><td><strong><?= e($l['action']) ?></strong></td>
        <td><?= e($l['entity_type']) ?><?= $l['entity_id'] ? ' #' . (int)$l['entity_id'] : '' ?></td><td class="small code-cell"><?= e($l['details'] ?? '') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
