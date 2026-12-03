<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Services\Catalog;
use App\Services\WishlistService;

// Suche + Kategorie + Sortierung + Verfügbarkeit, kombinierbar (A12, T02)
$q    = trim((string)($_GET['q'] ?? ''));
$cat  = (string)($_GET['kategorie'] ?? '');
$sort = (string)($_GET['sort'] ?? 'relevanz');
$avail = !empty($_GET['verfuegbar']);
$new  = !empty($_GET['neu']);
if (!isset(Catalog::SORTS[$sort])) {
    $sort = 'relevanz';
}
$category = $cat !== '' ? Catalog::category($cat) : null;
if ($cat !== '' && !$category) {
    $cat = '';
}
$products = Catalog::search(['q' => $q, 'cat' => $cat, 'sort' => $sort, 'available' => $avail, 'new' => $new]);
$categories = Catalog::categories();
$wishIds = Auth::user() ? WishlistService::productIds((int)Auth::user()['id']) : [];

$title = $category['name'] ?? ($new ? 'New in' : ($q !== '' ? 'Suche' : 'Alle Produkte'));
$pageTitle = $title;
$qs = fn(array $over) => url('/shop.php') . '?' . http_build_query(array_filter(array_merge(
    ['q' => $q, 'kategorie' => $cat, 'sort' => $sort !== 'relevanz' ? $sort : '', 'verfuegbar' => $avail ? 1 : '', 'neu' => $new ? 1 : ''], $over
), fn($v) => $v !== '' && $v !== null));

require BASE_PATH . '/templates/header.php';
?>
<section class="container collection">
  <nav class="breadcrumb" aria-label="Brotkrumen"><a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/shop.php') ?>">Shop</a><?= $category ? ' / ' . e($category['name']) : '' ?></nav>
  <h1 class="page-title"><?= e($title) ?><?= $q !== '' ? ': „' . e($q) . '“' : '' ?></h1>

  <nav class="chips" aria-label="Kategorien">
    <a class="chip<?= $cat === '' ? ' is-active' : '' ?>" href="<?= e($qs(['kategorie' => ''])) ?>"<?= $cat === '' ? ' aria-current="page"' : '' ?>>Alle</a>
    <?php foreach ($categories as $c): ?>
      <a class="chip<?= $cat === $c['slug'] ? ' is-active' : '' ?>" href="<?= e($qs(['kategorie' => $c['slug']])) ?>"<?= $cat === $c['slug'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?> <span class="chip__count"><?= (int)$c['product_count'] ?></span></a>
    <?php endforeach; ?>
  </nav>

  <form class="toolbar" method="get" action="<?= url('/shop.php') ?>" role="search" aria-label="Produkte filtern">
    <div class="field field--inline">
      <label for="f-q">Suche</label>
      <input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Name oder Beschreibung" maxlength="100">
    </div>
    <div class="field field--inline">
      <label for="f-cat">Kategorie</label>
      <select id="f-cat" name="kategorie">
        <option value="">Alle Kategorien</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c['slug']) ?>"<?= $cat === $c['slug'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field--inline">
      <label for="f-sort">Sortieren nach</label>
      <select id="f-sort" name="sort">
        <?php foreach (Catalog::SORTS as $k => $label): ?>
          <option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <label class="check"><input type="checkbox" name="verfuegbar" value="1"<?= $avail ? ' checked' : '' ?>> Nur verfügbare</label>
    <?php if ($new): ?><input type="hidden" name="neu" value="1"><?php endif; ?>
    <button class="btn btn--dark" type="submit">Filtern</button>
    <?php if ($q !== '' || $cat !== '' || $avail || $new || $sort !== 'relevanz'): ?>
      <a class="link-underline" href="<?= url('/shop.php') ?>">Alle entfernen</a>
    <?php endif; ?>
  </form>

  <p class="result-count" role="status"><?= count($products) ?> Produkt<?= count($products) === 1 ? '' : 'e' ?></p>

  <?php if (!$products): ?>
    <div class="empty">
      <p>Keine Produkte gefunden. Versuche einen anderen Suchbegriff oder entferne Filter.</p>
      <a class="btn btn--dark" href="<?= url('/shop.php') ?>">Alle Produkte anzeigen</a>
    </div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($products as $p) { require BASE_PATH . '/templates/product-card.php'; } ?>
    </div>
    <p class="result-count"><?= count($products) ?> Produkt<?= count($products) === 1 ? '' : 'e' ?></p>
  <?php endif; ?>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
