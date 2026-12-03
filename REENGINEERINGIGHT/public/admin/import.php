<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\CsvImportService;
use App\Services\ShopException;

// CSV-Import (A30a, T16): 1. Hochladen -> Vorschau + Fehler, 2. Bestätigen -> Import in einer Transaktion
$admin = Auth::requireAdmin();
$preview = null;

if (is_post() && ($_POST['action'] ?? '') === 'upload') {
    $f = $_FILES['csv'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Bitte eine CSV-Datei auswählen.');
        redirect('/admin/import.php');
    }
    if ($f['size'] > 1024 * 1024 || !preg_match('/\.csv$/i', (string)$f['name'])) {
        flash('error', 'Nur .csv-Dateien bis 1 MB.');
        redirect('/admin/import.php');
    }
    $content = (string)file_get_contents($f['tmp_name']);
    $_SESSION['csv_import'] = ['content' => $content, 'name' => basename((string)$f['name']), 'hash' => hash('sha256', $content)];
    redirect('/admin/import.php?vorschau=1');
}
if (is_post() && ($_POST['action'] ?? '') === 'confirm') {
    $pending = $_SESSION['csv_import'] ?? null;
    if (!$pending || !hash_equals($pending['hash'], (string)($_POST['hash'] ?? ''))) {
        flash('error', 'Keine passende Vorschau gefunden. Bitte Datei erneut hochladen.');
        redirect('/admin/import.php');
    }
    try {
        $s = CsvImportService::import($pending['content'], $admin);
        unset($_SESSION['csv_import']);
        flash('success', "Import erfolgreich: {$s['rows']} Zeilen, {$s['products']} Produkte, {$s['new_variants']} neue und {$s['upd_variants']} aktualisierte Varianten.");
    } catch (ShopException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/admin/import.php');
}
if (is_post() && ($_POST['action'] ?? '') === 'cancel') {
    unset($_SESSION['csv_import']);
    redirect('/admin/import.php');
}
if (!empty($_GET['vorschau']) && !empty($_SESSION['csv_import'])) {
    $preview = CsvImportService::parse($_SESSION['csv_import']['content']);
}
$pageTitle = 'CSV-Import';
require BASE_PATH . '/templates/header.php';
?>
<section class="container admin">
  <h1 class="page-title">CSV-Produktimport</h1>
  <?php require BASE_PATH . '/templates/admin-nav.php'; ?>

  <?php if (!$preview): ?>
    <div class="panel">
      <form method="post" action="<?= url('/admin/import.php') ?>" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <div class="field"><label for="csv">CSV-Datei (UTF-8, Trennzeichen ; oder ,)</label><input id="csv" type="file" name="csv" accept=".csv,text/csv" required></div>
        <button class="btn btn--dark" type="submit">Vorschau anzeigen</button>
      </form>
      <h2 class="panel__title">Format</h2>
      <pre class="code">product_sku;name;category;description;variant_sku;variant_label;price;stock;active;image
IGHT-CA-001;Logo Cap;accessoires;Six-Panel-Cap mit gesticktem Logo.;IGHT-CA-001-BLK;Schwarz;29,99;20;1;
IGHT-CA-001;Logo Cap;accessoires;Six-Panel-Cap mit gesticktem Logo.;IGHT-CA-001-SND;Sand;31,99;8;1;</pre>
      <p class="small muted">Kategorien: crewnecks, joggers, longsleeves, sets, tees, accessoires. Bestehende variant_sku werden aktualisiert.
        Beispieldateien: <code>database/import-beispiel-gueltig.csv</code> und <code>database/import-beispiel-fehlerhaft.csv</code>.</p>
    </div>
  <?php else: ?>
    <div class="panel">
      <h2 class="panel__title">Vorschau: <?= e($_SESSION['csv_import']['name']) ?></h2>
      <?php if ($preview['errors']): ?>
        <div class="alert alert--error" role="alert">
          <p><strong>Import gesperrt:</strong> <?= count($preview['errors']) ?> fehlerhafte Zeile(n). Es wird nichts importiert, bis die Datei korrigiert ist.</p>
          <ul><?php foreach ($preview['errors'] as $line => $msgs): ?><li>Zeile <?= (int)$line ?>: <?= e(implode(' ', $msgs)) ?></li><?php endforeach; ?></ul>
        </div>
      <?php else: ?>
        <div class="alert alert--success">Datei fehlerfrei: <?= (int)$preview['summary']['rows'] ?> Zeilen, <?= (int)$preview['summary']['products'] ?> Produkte
          (<?= (int)$preview['summary']['new_variants'] ?> neue, <?= (int)$preview['summary']['upd_variants'] ?> aktualisierte Varianten).</div>
      <?php endif; ?>
      <?php if ($preview['rows']): ?>
      <table class="table table--compact">
        <caption>Gültige Zeilen</caption>
        <thead><tr><th>Zeile</th><th>Produkt</th><th>Kategorie</th><th>Variante</th><th>Preis</th><th>Bestand</th><th>Aktiv</th><th>Aktion</th></tr></thead>
        <tbody><?php foreach ($preview['rows'] as $r): ?>
          <tr><td><?= (int)$r['line'] ?></td><td><?= e($r['product_sku'] . ' – ' . $r['name']) ?></td><td><?= e($r['category']) ?></td>
            <td><?= e($r['variant_sku'] . ' (' . $r['variant_label'] . ')') ?></td><td><?= money($r['price_cents']) ?></td><td><?= (int)$r['stock'] ?></td>
            <td><?= $r['active'] ? 'ja' : 'nein' ?></td><td><?= $r['is_update'] ? 'Update' : 'Neu' ?></td></tr>
        <?php endforeach; ?></tbody>
      </table>
      <?php endif; ?>
      <div class="btn-row">
        <?php if (!$preview['errors']): ?>
          <form method="post" action="<?= url('/admin/import.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="confirm">
            <input type="hidden" name="hash" value="<?= e($_SESSION['csv_import']['hash']) ?>"><button class="btn btn--dark" type="submit">Import bestätigen</button></form>
        <?php endif; ?>
        <form method="post" action="<?= url('/admin/import.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn--ghost" type="submit">Abbrechen / andere Datei</button></form>
      </div>
    </div>
  <?php endif; ?>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
