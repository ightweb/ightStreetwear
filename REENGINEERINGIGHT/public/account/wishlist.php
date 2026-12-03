<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\Catalog;
use App\Services\WishlistService;

// Bonus: Merkliste – bleibt nach Login erhalten, Produkte können direkt in den Warenkorb gelegt werden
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
    <p class="muted">Variante wählen und direkt in den Warenkorb legen.</p>
    <div class="grid">
      <?php foreach ($products as $p): $variants = Catalog::variants((int)$p['id']); ?>
        <div>
          <?php require BASE_PATH . '/templates/product-card.php'; ?>
          <?php if ((int)$p['total_stock'] > 0): ?>
            <form class="wish-add" method="post" action="<?= url('/cart-action.php') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="quantity" value="1">
              <div class="field">
                <label for="wv-<?= (int)$p['id'] ?>">Variante</label>
                <select id="wv-<?= (int)$p['id'] ?>" name="variant_id" required>
                  <?php foreach ($variants as $v): ?>
                    <option value="<?= (int)$v['id'] ?>"<?= (int)$v['stock'] < 1 ? ' disabled' : '' ?>>
                      <?= e($v['label']) ?> – <?= money((int)$v['price_cents']) ?><?= (int)$v['stock'] < 1 ? ' (ausverkauft)' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button class="btn btn--dark btn--block btn--small" type="submit">In den Warenkorb</button>
            </form>
          <?php else: ?>
            <a class="btn btn--ghost btn--block btn--small" href="<?= url('/product.php?slug=' . rawurlencode($p['slug'])) ?>">Ansehen (ausverkauft)</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
