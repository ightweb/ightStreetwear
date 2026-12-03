<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\WishlistService;

// Bonus: Merkliste
$user = Auth::requireLogin();
$products = WishlistService::products((int)$user['id']);
$wishIds = array_map(fn($p) => (int)$p['id'], $products);
$pageTitle = 'Merkliste';
require BASE_PATH . '/templates/header.php';
?>
<section class="container account">
  <h1 class="page-title">Merkliste</h1>
  <?php require BASE_PATH . '/templates/account-nav.php'; ?>
  <?php if (!$products): ?>
    <div class="empty"><p>Deine Merkliste ist leer. Tippe auf das Herz bei einem Produkt.</p><a class="btn btn--dark" href="<?= url('/shop.php') ?>">Zum Shop</a></div>
  <?php else: ?>
    <p class="muted">Wähle auf der Produktseite Größe und Menge, um einen Artikel in den Warenkorb zu legen.</p>
    <div class="grid">
      <?php foreach ($products as $p): ?>
        <div>
          <?php require BASE_PATH . '/templates/product-card.php'; ?>
          <a class="btn btn--dark btn--block btn--small" href="<?= url('/product.php?slug=' . rawurlencode($p['slug'])) ?>"><?= (int)$p['total_stock'] > 0 ? 'In den Warenkorb' : 'Ansehen (ausverkauft)' ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
