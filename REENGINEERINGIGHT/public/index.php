<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Services\Catalog;
use App\Services\WishlistService;

$pageTitle = 'Streetwear aus Stuttgart';
$bodyClass = 'page-home';
$wishIds = Auth::user() ? WishlistService::productIds((int)Auth::user()['id']) : [];
$newIn = Catalog::search(['new' => true, 'sort' => 'neu', 'limit' => 10]);
$all = Catalog::search(['limit' => 12]);
$crews = Catalog::search(['cat' => 'crewnecks', 'limit' => 10]);
$joggers = Catalog::search(['cat' => 'joggers', 'limit' => 10]);

$carousel = function (string $id, string $title, array $products, string $link, string $linkText) use ($wishIds) {
    ?>
    <section class="carousel-section container" aria-labelledby="<?= e($id) ?>-title">
      <div class="section-head">
        <h2 class="section-title" id="<?= e($id) ?>-title"><?= e($title) ?></h2>
        <div class="carousel-ctrl">
          <span class="carousel-pager" data-pager-for="<?= e($id) ?>" aria-live="polite">1 / 1</span>
          <button class="icon-btn" type="button" data-scroll="<?= e($id) ?>" data-dir="-1" aria-label="<?= e($title) ?>: zurück">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
          <button class="icon-btn" type="button" data-scroll="<?= e($id) ?>" data-dir="1" aria-label="<?= e($title) ?>: weiter">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
          <a class="link-arrow" href="<?= url($link) ?>"><?= e($linkText) ?></a>
        </div>
      </div>
      <div class="carousel" id="<?= e($id) ?>" tabindex="0" aria-label="<?= e($title) ?> – horizontal scrollbar">
        <?php foreach ($products as $p) { require BASE_PATH . '/templates/product-card.php'; } ?>
      </div>
    </section>
    <?php
};

require BASE_PATH . '/templates/header.php';
?>

<!-- Hero-Slider -->
<section class="hero" aria-roledescription="Karussell" aria-label="Highlights">
  <div class="hero__slides">
    <div class="hero__slide is-active" role="group" aria-roledescription="Folie" aria-label="1 von 3">
      <img class="hero__img" src="<?= product_image('vertical-tracksuit.jpg') ?>" alt="Vertical Tracksuit mit großem IGHT-Backprint">
      <div class="hero__content">
        <p class="overline">New in</p>
        <h1 class="hero__title">Drop 01<br>Collection</h1>
        <div class="hero__ctas">
          <a class="btn btn--light" href="<?= url('/shop.php?neu=1') ?>">Jetzt shoppen</a>
          <a class="link-arrow link-arrow--light" href="<?= url('/info.php?seite=brand') ?>">Mehr erfahren</a>
        </div>
      </div>
    </div>
    <div class="hero__slide" role="group" aria-roledescription="Folie" aria-label="2 von 3">
      <img class="hero__img" src="<?= product_image('line-jersey-0711-stuttgart.jpg') ?>" alt="Line Jersey 0711 Stuttgart – Vorder- und Rückseite" loading="lazy">
      <div class="hero__content">
        <p class="overline">Stuttgart Edition</p>
        <h2 class="hero__title">0711<br>Jersey</h2>
        <div class="hero__ctas">
          <a class="btn btn--light" href="<?= url('/product.php?slug=line-jersey-0711-stuttgart') ?>">Jetzt shoppen</a>
          <a class="link-arrow link-arrow--light" href="<?= url('/shop.php?kategorie=longsleeves') ?>">Alle Longsleeves</a>
        </div>
      </div>
    </div>
    <div class="hero__slide" role="group" aria-roledescription="Folie" aria-label="3 von 3">
      <img class="hero__img" src="<?= product_image('contour-jogger.jpg') ?>" alt="Contour Jogger – Vorder- und Rückseite" loading="lazy">
      <div class="hero__content">
        <p class="overline">Winter Collection</p>
        <h2 class="hero__title">Wide<br>Joggers</h2>
        <div class="hero__ctas">
          <a class="btn btn--light" href="<?= url('/shop.php?kategorie=joggers') ?>">Jetzt shoppen</a>
          <a class="link-arrow link-arrow--light" href="<?= url('/shop.php?kategorie=sets') ?>">Tracksuits ansehen</a>
        </div>
      </div>
    </div>
  </div>
  <div class="hero__nav">
    <button type="button" class="hero__dot is-active" data-slide="0" aria-label="Folie 1 anzeigen" aria-current="true"></button>
    <button type="button" class="hero__dot" data-slide="1" aria-label="Folie 2 anzeigen"></button>
    <button type="button" class="hero__dot" data-slide="2" aria-label="Folie 3 anzeigen"></button>
    <button type="button" class="hero__pause" data-hero-pause aria-label="Automatischen Wechsel pausieren">❚❚</button>
  </div>
</section>

<?php $carousel('c-new', 'New in', $newIn, '/shop.php?neu=1', 'Alle ansehen'); ?>

<!-- Featured -->
<section class="featured container" aria-labelledby="featured-title">
  <a class="featured__media" href="<?= url('/product.php?slug=kaese-und-oel-tee') ?>">
    <img src="<?= product_image('kaese-oel-tee.svg') ?>" alt="Käse &amp; Öl Tee – weißes T-Shirt mit Backprint" loading="lazy">
  </a>
  <div class="featured__text">
    <p class="overline">The new graphic tee</p>
    <h2 class="featured__title" id="featured-title">Käse &amp; Öl</h2>
    <p>Eine Liebeserklärung an die schwäbische Küche – schweres Heavyweight-Cotton, Backprint in Schwarz.</p>
    <div class="hero__ctas">
      <a class="btn btn--dark" href="<?= url('/product.php?slug=kaese-und-oel-tee') ?>">Jetzt shoppen</a>
      <a class="link-arrow" href="<?= url('/shop.php') ?>">Alle Produkte</a>
    </div>
  </div>
</section>

<?php $carousel('c-all', 'Alle Produkte', $all, '/shop.php', 'Shop all'); ?>
<?php $carousel('c-crews', 'Bestseller: Crewnecks', $crews, '/shop.php?kategorie=crewnecks', 'Alle Crewnecks'); ?>

<!-- Kategorie-Kacheln -->
<section class="container tiles-section" aria-labelledby="tiles-title">
  <h2 class="section-title" id="tiles-title">Kategorien</h2>
  <div class="tiles">
    <?php foreach ([
        ['joggers', 'Wide Joggers', 'coal-jogger.jpg', 'Weite Schnitte, schwerer Fleece.'],
        ['crewnecks', 'Crewnecks', 'coal-crew.jpg', 'Oversize Crews in Vintage-Wash.'],
        ['longsleeves', 'Longsleeves', 'curb-jersey-longsleeve.jpg', 'Jersey-Looks & Sweatshirts.'],
        ['accessoires', 'Beanies', 'coal-knit-beanie.jpg', 'Strick mit Logo.'],
    ] as [$slug, $label, $img, $text]): ?>
      <a class="tile" href="<?= url('/shop.php?kategorie=' . $slug) ?>">
        <img src="<?= product_image($img) ?>" alt="" loading="lazy">
        <span class="tile__label"><?= e($label) ?></span>
        <span class="tile__text"><?= e($text) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<?php $carousel('c-joggers', 'Winter Selection', $joggers, '/shop.php?kategorie=joggers', 'Alle Joggers'); ?>

<!-- Brand Content -->
<section class="container news" aria-labelledby="news-title">
  <div class="section-head">
    <h2 class="section-title" id="news-title">Latest News</h2>
    <a class="link-arrow" href="<?= url('/info.php?seite=brand') ?>">Alle Brand-Inhalte</a>
  </div>
  <div class="news__grid">
    <?php foreach ([
        ['Collection', 'Drop 01 ist da', 'Crewnecks, Joggers und Tracksuits in Coal, Ash und Graphite.', 'my-word-crew.jpg', '/shop.php?neu=1'],
        ['Stuttgart', '0711 – wo alles anfing', 'Warum unser Jersey die Vorwahl auf dem Rücken trägt.', 'line-jersey-0711-stuttgart.jpg', '/info.php?seite=brand'],
        ['Community', 'Community Fits', 'Eure besten Looks mit IGHT – zeigt uns, wie ihr eure Teile tragt.', 'curb-longsleeve-sweatshirt.jpg', '/info.php?seite=brand'],
    ] as [$tag, $title, $text, $img, $link]): ?>
      <article class="news-card">
        <a href="<?= url($link) ?>" class="news-card__media" tabindex="-1" aria-hidden="true"><img src="<?= product_image($img) ?>" alt="" loading="lazy"></a>
        <p class="news-card__tag"><?= e($tag) ?></p>
        <h3 class="news-card__title"><a href="<?= url($link) ?>"><?= e($title) ?></a></h3>
        <p><?= e($text) ?></p>
        <a class="link-arrow" href="<?= url($link) ?>" aria-label="Mehr lesen: <?= e($title) ?>">Read more</a>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require BASE_PATH . '/templates/footer.php'; ?>
