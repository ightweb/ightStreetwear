<?php
/**
 * Produktkarte (Grid/Carousel) – Bild mit Vorder-/Rückansicht beim Hover, Badges, Preis, Tags, Merkliste.
 * @var array $p
 * @var array $wishIds
 */
$stock = (int)($p['total_stock'] ?? 0);
$wide = product_has_back($p['image']);
$inWish = in_array((int)$p['id'], $wishIds ?? [], true);
$href = url('/product.php?slug=' . rawurlencode($p['slug']));
?>
<article class="card">
  <a class="card__media<?= $wide ? ' card__media--duo' : '' ?>" href="<?= $href ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= product_image($p['image']) ?>" alt="" loading="lazy">
  </a>
  <div class="card__badges">
    <?php if ($stock === 0): ?><span class="badge badge--dark">Ausverkauft</span>
    <?php elseif ($stock <= 5): ?><span class="badge">Nur noch wenige</span><?php endif; ?>
    <?php if ((int)$p['is_new']): ?><span class="badge badge--light">New</span><?php endif; ?>
  </div>
  <button class="wish-btn<?= $inWish ? ' is-active' : '' ?>" type="button" data-wish="<?= (int)$p['id'] ?>"
          aria-pressed="<?= $inWish ? 'true' : 'false' ?>" aria-label="<?= e($p['name']) ?> auf die Merkliste">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z"/></svg>
  </button>
  <div class="card__info">
    <h3 class="card__name"><a href="<?= $href ?>"><?= e($p['name']) ?></a></h3>
    <p class="card__price"><?= price_range($p) ?></p>
    <?php if (!empty($p['tags'])): ?>
      <p class="card__tags"><?php foreach (explode('|', $p['tags']) as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></p>
    <?php endif; ?>
  </div>
</article>
