<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Services\CartService;
use App\Services\Pricing;

// Warenkorb (A15–A19): Warenwert, Rabatt je Position und Zwischensumme einzeln
$user = Auth::requireLogin();
$summary = CartService::summary((int)$user['id']);
$pageTitle = 'Warenkorb';
require BASE_PATH . '/templates/header.php';
?>
<section class="container cart-page" data-cart-page>
  <h1 class="page-title">Warenkorb</h1>

  <?php if (!$summary['lines']): ?>
    <div class="empty">
      <p>Dein Warenkorb ist leer.</p>
      <a class="btn btn--dark" href="<?= url('/shop.php') ?>">Weiter shoppen</a>
    </div>
  <?php else: ?>
    <div class="alert alert--error" data-cart-issues role="alert"<?= $summary['issues'] ? '' : ' hidden' ?>>
      <?php foreach ($summary['issues'] as $i): ?><p><?= e($i) ?></p><?php endforeach; ?>
    </div>

    <div class="cart-layout">
      <div class="cart-lines">
        <table class="table cart-table">
          <caption class="visually-hidden">Artikel im Warenkorb mit Menge, Rabatt und Summe</caption>
          <thead>
            <tr><th scope="col">Artikel</th><th scope="col">Einzelpreis</th><th scope="col">Menge</th><th scope="col">Warenwert</th><th scope="col">Mengenrabatt</th><th scope="col">Summe</th><th scope="col"><span class="visually-hidden">Entfernen</span></th></tr>
          </thead>
          <tbody>
          <?php foreach ($summary['lines'] as $l): $vid = (int)$l['variant_id']; ?>
            <tr data-line="<?= $vid ?>" class="<?= $l['orderable'] ? '' : 'is-problem' ?>">
              <td data-label="Artikel">
                <div class="line-item">
                  <img src="<?= product_image($l['image']) ?>" alt="" class="line-item__img<?= product_has_back($l['image']) ? ' is-duo' : '' ?>">
                  <div>
                    <a href="<?= url('/product.php?slug=' . rawurlencode($l['slug'])) ?>"><strong><?= e($l['product_name']) ?></strong></a>
                    <div class="muted small">Variante: <?= e($l['variant_label']) ?> · Art.-Nr. <?= e($l['sku']) ?></div>
                    <div class="muted small">Bestand: <?= (int)$l['stock'] ?></div>
                  </div>
                </div>
              </td>
              <td data-label="Einzelpreis"><?= money((int)$l['unit_price_cents']) ?></td>
              <td data-label="Menge">
                <form method="post" action="<?= url('/cart-action.php') ?>" class="qty-form" data-cart-update>
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="variant_id" value="<?= $vid ?>">
                  <label class="visually-hidden" for="q-<?= $vid ?>">Menge für <?= e($l['product_name'] . ' ' . $l['variant_label']) ?></label>
                  <input id="q-<?= $vid ?>" class="qty-input" type="number" name="quantity" min="1" max="<?= min(Pricing::MAX_QTY, max(1, (int)$l['stock'])) ?>" step="1" value="<?= (int)$l['quantity'] ?>" inputmode="numeric">
                  <button class="btn btn--small btn--ghost" type="submit">OK</button>
                </form>
              </td>
              <td data-label="Warenwert" data-f="line_total"><?= money($l['line_total_cents']) ?></td>
              <td data-label="Mengenrabatt" data-f="discount"><?= $l['discount_percent'] ? $l['discount_percent'] . ' % (−' . money($l['discount_cents']) . ')' : '–' ?></td>
              <td data-label="Summe" data-f="final"><strong><?= money($l['final_cents']) ?></strong></td>
              <td>
                <form method="post" action="<?= url('/cart-action.php') ?>" data-cart-remove>
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="variant_id" value="<?= $vid ?>">
                  <button class="icon-btn" type="submit" aria-label="<?= e($l['product_name'] . ' ' . $l['variant_label']) ?> entfernen">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="field-error" data-cart-error role="alert" hidden></p>
        <p class="muted small">Mengenrabatt je Position: 1–3 Stück 0 %, 4–7 Stück 4 %, ab 8 Stück 8 % (kaufmännisch auf Cent gerundet).</p>
      </div>

      <aside class="summary" aria-labelledby="sum-title">
        <h2 class="summary__title" id="sum-title">Zusammenfassung</h2>
        <dl class="sum-list">
          <div><dt>Warenwert</dt><dd data-sum="goods"><?= money($summary['goods_cents']) ?></dd></div>
          <div><dt>Mengenrabatt</dt><dd data-sum="item_discount">−<?= money($summary['item_discount_cents']) ?></dd></div>
          <div class="sum-list__strong"><dt>Zwischensumme</dt><dd data-sum="subtotal"><?= money($summary['subtotal_cents']) ?></dd></div>
        </dl>
        <p class="muted small">Gutschein und Versand wählst du an der Kasse.</p>
        <a class="btn btn--dark btn--block btn--lg" href="<?= url('/checkout.php') ?>">Zur Kasse</a>
        <a class="btn btn--ghost btn--block" href="<?= url('/shop.php') ?>">Weiter shoppen</a>
      </aside>
    </div>
  <?php endif; ?>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
