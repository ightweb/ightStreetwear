<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Services\Catalog;
use App\Services\Pricing;
use App\Services\WishlistService;

// Produktdetailseite (A11, A14, A14a): Bilder, Preis je Variante, Beschreibung, Verfügbarkeit, Menge
$product = Catalog::productBySlug((string)($_GET['slug'] ?? ''));
if (!$product) {
    abort(404, 'Dieses Produkt gibt es nicht (mehr).');
}
$user = Auth::user();
$wishIds = $user ? WishlistService::productIds((int)$user['id']) : [];
$variants = $product['variants'];
$available = array_values(array_filter($variants, fn($v) => (int)$v['stock'] > 0));
$selected = $available[0] ?? $variants[0];
$totalStock = array_sum(array_column($variants, 'stock'));
$wide = product_has_back($product['image']);
$related = Catalog::related($product);
$pageTitle = $product['name'];
$metaDescription = mb_substr($product['description'], 0, 150);

$availabilityText = function (int $stock): string {
    return match (true) {
        $stock === 0 => 'Ausverkauft',
        $stock <= 5  => 'Nur noch ' . $stock . ' verfügbar',
        default      => 'Auf Lager – Lieferung in 2–4 Werktagen',
    };
};

require BASE_PATH . '/templates/header.php';
?>
<div class="container product">
  <nav class="breadcrumb" aria-label="Brotkrumen">
    <a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/shop.php?kategorie=' . rawurlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> / <?= e($product['name']) ?>
  </nav>

  <div class="product__layout">
    <div class="gallery">
      <?php if ($wide): ?>
        <figure class="gallery__item gallery__item--front"><img src="<?= product_image($product['image']) ?>" alt="<?= e($product['name']) ?> – Vorderseite"><figcaption>Vorderseite</figcaption></figure>
        <figure class="gallery__item gallery__item--back"><img src="<?= product_image($product['image']) ?>" alt="<?= e($product['name']) ?> – Rückseite" loading="lazy"><figcaption>Rückseite</figcaption></figure>
        <figure class="gallery__item gallery__item--full"><img src="<?= product_image($product['image']) ?>" alt="<?= e($product['image_alt']) ?>" loading="lazy"></figure>
      <?php else: ?>
        <figure class="gallery__item gallery__item--single"><img src="<?= product_image($product['image']) ?>" alt="<?= e($product['image_alt']) ?>"></figure>
      <?php endif; ?>
      <p class="muted small">Das Model ist 180 cm groß und trägt Größe M.</p>
    </div>

    <div class="buybox">
      <p class="overline"><a href="<?= url('/shop.php?kategorie=' . rawurlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a></p>
      <h1 class="buybox__title"><?= e($product['name']) ?></h1>
      <p class="buybox__sku">Art.-Nr. <span data-variant-sku><?= e($selected['sku']) ?></span></p>
      <p class="buybox__price"><span class="visually-hidden">Preis:</span><strong data-variant-price><?= money((int)$selected['price_cents']) ?></strong> <span class="muted small">inkl. MwSt., zzgl. Versand</span></p>
      <?php if (!empty($product['tags'])): ?>
        <p class="card__tags"><?php foreach (explode('|', $product['tags']) as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></p>
      <?php endif; ?>

      <form class="buy-form" method="post" action="<?= url('/cart-action.php') ?>" data-add-to-cart novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <fieldset class="variants">
          <legend><?= count($variants) > 1 ? 'Variante wählen' : 'Variante' ?>: <span data-variant-label><?= e($selected['label']) ?></span></legend>
          <div class="variants__list">
            <?php foreach ($variants as $v): $soldOut = (int)$v['stock'] === 0; ?>
              <label class="pill<?= $soldOut ? ' is-soldout' : '' ?>">
                <input type="radio" name="variant_id" value="<?= (int)$v['id'] ?>"
                       data-price="<?= e(money((int)$v['price_cents'])) ?>" data-stock="<?= (int)$v['stock'] ?>"
                       data-label="<?= e($v['label']) ?>" data-sku="<?= e($v['sku']) ?>" data-availability="<?= e($availabilityText((int)$v['stock'])) ?>"
                       <?= (int)$v['id'] === (int)$selected['id'] ? 'checked' : '' ?> <?= $soldOut ? 'disabled' : '' ?>>
                <span><?= e($v['label']) ?><?php if ($soldOut): ?><span class="visually-hidden"> (ausverkauft)</span><?php endif; ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <p class="availability<?= $totalStock === 0 ? ' is-out' : ((int)$selected['stock'] <= 5 ? ' is-low' : '') ?>" data-availability aria-live="polite">
          <span class="dot" aria-hidden="true"></span> <span data-availability-text><?= e($availabilityText((int)$selected['stock'])) ?></span>
        </p>

        <?php if ($totalStock > 0): ?>
          <div class="qty-row">
            <label for="qty">Menge</label>
            <div class="qty">
              <button type="button" class="qty__btn" data-qty-step="-1" aria-label="Menge verringern">−</button>
              <input id="qty" name="quantity" type="number" inputmode="numeric" min="1" max="<?= min(Pricing::MAX_QTY, (int)$selected['stock']) ?>" step="1" value="1" required data-qty-input aria-describedby="qty-hint">
              <button type="button" class="qty__btn" data-qty-step="1" aria-label="Menge erhöhen">+</button>
            </div>
          </div>
          <p id="qty-hint" class="muted small">1–99 Stück. Mengenrabatt: ab 4 Stück 4 %, ab 8 Stück 8 %.</p>
          <p class="field-error" data-form-error role="alert" hidden></p>
          <div class="buy-actions">
            <?php if ($user): ?>
              <button class="btn btn--dark btn--block btn--lg" type="submit" data-submit>In den Warenkorb</button>
            <?php else: ?>
              <a class="btn btn--dark btn--block btn--lg" href="<?= url('/login.php?next=' . rawurlencode('/product.php?slug=' . $product['slug'])) ?>">Anmelden, um zu bestellen</a>
            <?php endif; ?>
            <button class="wish-btn wish-btn--inline<?= in_array((int)$product['id'], $wishIds, true) ? ' is-active' : '' ?>" type="button" data-wish="<?= (int)$product['id'] ?>"
                    aria-pressed="<?= in_array((int)$product['id'], $wishIds, true) ? 'true' : 'false' ?>" aria-label="Auf die Merkliste">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z"/></svg>
            </button>
          </div>
        <?php else: ?>
          <button class="btn btn--block btn--lg" type="button" disabled>Ausverkauft – nicht bestellbar</button>
        <?php endif; ?>
      </form>

      <div class="accordion">
        <details open>
          <summary>Beschreibung</summary>
          <p><?= nl2br(e($product['description'])) ?></p>
        </details>
        <details>
          <summary>Pflegehinweise</summary>
          <ul><li>Auf links waschen, max. 30 °C</li><li>Nicht im Trockner trocknen</li><li>Nicht direkt auf dem Print bügeln</li></ul>
        </details>
        <details>
          <summary>Größe &amp; Passform</summary>
          <p>Für einen Oversize-Fit deine normale Größe wählen. Jede Größe ist eine eigene Variante mit eigenem Preis und Bestand.</p>
          <table class="table table--compact">
            <caption class="visually-hidden">Größentabelle in cm</caption>
            <thead><tr><th scope="col">Größe</th><th scope="col">Brustweite</th><th scope="col">Länge</th></tr></thead>
            <tbody><tr><td>S</td><td>60</td><td>68</td></tr><tr><td>M</td><td>63</td><td>70</td></tr><tr><td>L</td><td>66</td><td>72</td></tr><tr><td>XL</td><td>69</td><td>74</td></tr><tr><td>XXL</td><td>72</td><td>76</td></tr></tbody>
          </table>
        </details>
        <details>
          <summary>Versand &amp; Retouren</summary>
          <p>DHL 7,33 € · DPD 12,33 € · DHL Express 21,66 €. Retouren innerhalb von 30 Tagen.</p>
        </details>
      </div>
    </div>
  </div>

  <?php if ($related): ?>
  <section class="carousel-section" aria-labelledby="rel-title">
    <div class="section-head"><h2 class="section-title" id="rel-title">Styled with</h2></div>
    <div class="grid grid--4">
      <?php foreach ($related as $p) { require BASE_PATH . '/templates/product-card.php'; } ?>
    </div>
  </section>
  <?php endif; ?>
</div>
<?php require BASE_PATH . '/templates/footer.php'; ?>
