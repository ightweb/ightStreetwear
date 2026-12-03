<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\AdminProductService;
use App\Services\ShopException;

// Produktverwaltung (A30): aktivieren/deaktivieren, Preis & Bestand je Variante – nur Admin
$admin = Auth::requireAdmin();
if (is_post()) {
    try {
        if (($_POST['action'] ?? '') === 'toggle') {
            AdminProductService::setActive((int)$_POST['product_id'], ($_POST['active'] ?? '') === '1', $admin);
            flash('success', ($_POST['active'] ?? '') === '1' ? 'Produkt aktiviert.' : 'Produkt deaktiviert (im Katalog nicht mehr sichtbar).');
        } elseif (($_POST['action'] ?? '') === 'variant') {
            $changes = AdminProductService::updateVariant((int)$_POST['variant_id'], (string)($_POST['price'] ?? ''), (string)($_POST['stock'] ?? ''), $admin);
            flash('success', $changes ? 'Gespeichert: ' . implode(', ', $changes) : 'Keine Änderung.');
        }
    } catch (ShopException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/admin/products.php' . (isset($_POST['product_id']) ? '#p' . (int)$_POST['product_id'] : ''));
}
$products = AdminProductService::all();
$pageTitle = 'Produkte verwalten';
$euro = fn(int $c) => intdiv($c, 100) . ',' . str_pad((string)($c % 100), 2, '0', STR_PAD_LEFT);
require BASE_PATH . '/templates/header.php';
?>
<section class="container admin">
  <h1 class="page-title">Produkte</h1>
  <?php require BASE_PATH . '/templates/admin-nav.php'; ?>
  <p class="muted">Änderungen wirken sofort im Katalog und werden protokolliert. Bestehende Bestellungen behalten ihre Preise (Snapshots).</p>
  <?php foreach ($products as $p): ?>
    <article class="panel admin-product<?= (int)$p['active'] ? '' : ' is-inactive' ?>" id="p<?= (int)$p['id'] ?>">
      <header class="admin-product__head">
        <img src="<?= product_image($p['image']) ?>" alt="" class="line-item__img<?= product_has_back($p['image']) ? ' is-duo' : '' ?>">
        <div>
          <h2 class="admin-product__title"><a href="<?= url('/product.php?slug=' . rawurlencode($p['slug'])) ?>"><?= e($p['name']) ?></a></h2>
          <p class="muted small"><?= e($p['sku']) ?> · <?= e($p['category_name']) ?> · <?= (int)$p['active'] ? 'aktiv' : 'deaktiviert' ?></p>
        </div>
        <form method="post" action="<?= url('/admin/products.php') ?>">
          <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <input type="hidden" name="active" value="<?= (int)$p['active'] ? '0' : '1' ?>">
          <button class="btn btn--small <?= (int)$p['active'] ? 'btn--ghost' : 'btn--dark' ?>" type="submit"><?= (int)$p['active'] ? 'Deaktivieren' : 'Aktivieren' ?></button>
        </form>
      </header>
      <table class="table table--compact">
        <caption class="visually-hidden">Varianten von <?= e($p['name']) ?></caption>
        <thead><tr><th scope="col">Variante</th><th scope="col">Art.-Nr.</th><th scope="col">Preis (€)</th><th scope="col">Bestand</th><th scope="col"><span class="visually-hidden">Speichern</span></th></tr></thead>
        <tbody>
        <?php foreach ($p['variants'] as $v): $fid = 'v' . (int)$v['id']; ?>
          <tr>
            <td data-label="Variante"><?= e($v['label']) ?></td>
            <td data-label="Art.-Nr." class="small"><?= e($v['sku']) ?></td>
            <td data-label="Preis"><label class="visually-hidden" for="<?= $fid ?>-price">Preis <?= e($v['sku']) ?></label>
              <input form="<?= $fid ?>" id="<?= $fid ?>-price" class="input-sm" name="price" value="<?= e($euro((int)$v['price_cents'])) ?>" inputmode="decimal" required></td>
            <td data-label="Bestand"><label class="visually-hidden" for="<?= $fid ?>-stock">Bestand <?= e($v['sku']) ?></label>
              <input form="<?= $fid ?>" id="<?= $fid ?>-stock" class="input-sm" name="stock" value="<?= (int)$v['stock'] ?>" inputmode="numeric" required></td>
            <td>
              <form method="post" action="<?= url('/admin/products.php') ?>" id="<?= $fid ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="variant"><input type="hidden" name="variant_id" value="<?= (int)$v['id'] ?>"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn--small btn--dark" type="submit">Speichern</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </article>
  <?php endforeach; ?>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
