<?php
/** @var string $pageTitle */
use App\Security\Auth;
use App\Services\CartService;
use App\Services\Catalog;

$user = Auth::user();
$cartCount = $user ? CartService::count((int)$user['id']) : 0;
$navCategories = Catalog::categories();
$pageTitle = $pageTitle ?? 'IGHT';
$bodyClass = $bodyClass ?? '';
$searchValue = $_GET['q'] ?? '';
?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | IGHT</title>
<meta name="description" content="<?= e($metaDescription ?? 'IGHT – Streetwear aus Stuttgart. Crewnecks, Joggers, Longsleeves und Accessoires.') ?>">
<meta name="csrf-token" content="<?= e(\App\Security\Csrf::token()) ?>">
<link rel="icon" href="<?= asset('img/brand/favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script src="<?= asset('js/app.js') ?>" defer></script>
</head>
<body class="<?= e($bodyClass) ?>" data-base="<?= e(url('')) ?>" data-logged-in="<?= $user ? '1' : '0' ?>">
<a class="skip-link" href="#main">Zum Inhalt springen</a>

<!-- Ankündigungsleiste (Ticker) -->
<div class="announcement" aria-label="Hinweise">
  <div class="announcement__track">
    <?php for ($i = 0; $i < 2; $i++): ?>
    <div class="announcement__group"<?= $i ? ' aria-hidden="true"' : '' ?>>
      <a href="<?= url('/shop.php?neu=1') ?>"<?= $i ? ' tabindex="-1"' : '' ?>>Drop 01 – jetzt erhältlich</a><span>✦</span>
      <a href="<?= url('/info.php?seite=versand') ?>"<?= $i ? ' tabindex="-1"' : '' ?>>Versand mit DHL, DPD oder DHL Express</a><span>✦</span>
      <a href="<?= url('/register.php') ?>"<?= $i ? ' tabindex="-1"' : '' ?>>10 % mit Code NEU10 ab 50 €</a><span>✦</span>
      <a href="<?= url('/info.php?seite=retouren') ?>"<?= $i ? ' tabindex="-1"' : '' ?>>Einfache Retouren</a><span>✦</span>
      <a href="<?= url('/shop.php?q=0711') ?>"<?= $i ? ' tabindex="-1"' : '' ?>>0711 Stuttgart</a><span>✦</span>
    </div>
    <?php endfor; ?>
  </div>
</div>

<header class="site-header" id="top">
  <!-- Schnellzugriff-Chips -->
  <nav class="quicklinks" aria-label="Schnellzugriff">
    <a href="<?= url('/shop.php?neu=1') ?>">New in</a>
    <a href="<?= url('/shop.php?kategorie=crewnecks') ?>">Crewnecks</a>
    <a href="<?= url('/shop.php?kategorie=joggers') ?>">Joggers</a>
    <a href="<?= url('/shop.php?kategorie=sets') ?>">Tracksuits</a>
    <a href="<?= url('/shop.php?kategorie=accessoires') ?>">Beanies</a>
    <a href="<?= url('/shop.php?q=K%C3%A4se+%26+%C3%96l') ?>">Käse &amp; Öl</a>
    <a href="<?= url('/shop.php?sort=preis_auf') ?>">Geschenke unter 50 €</a>
  </nav>

  <div class="header-bar">
    <button class="icon-btn menu-toggle" type="button" aria-controls="mobile-nav" aria-expanded="false" aria-label="Menü öffnen">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
    </button>

    <nav class="main-nav" aria-label="Hauptnavigation">
      <ul>
        <li><a href="<?= url('/shop.php?neu=1') ?>">New in</a></li>
        <li class="has-mega">
          <a href="<?= url('/shop.php') ?>" aria-haspopup="true">Shop</a>
          <div class="mega" role="region" aria-label="Kategorien">
            <div class="mega__col">
              <p class="mega__title">Tops</p>
              <a href="<?= url('/shop.php?kategorie=crewnecks') ?>">Crewnecks</a>
              <a href="<?= url('/shop.php?kategorie=longsleeves') ?>">Longsleeves</a>
              <a href="<?= url('/shop.php?kategorie=tees') ?>">T-Shirts</a>
              <a class="mega__all" href="<?= url('/shop.php') ?>">Alle Produkte</a>
            </div>
            <div class="mega__col">
              <p class="mega__title">Bottoms &amp; Sets</p>
              <a href="<?= url('/shop.php?kategorie=joggers') ?>">Joggers</a>
              <a href="<?= url('/shop.php?kategorie=sets') ?>">Tracksuits &amp; Sets</a>
              <a class="mega__all" href="<?= url('/shop.php?kategorie=joggers') ?>">Alle Bottoms</a>
            </div>
            <div class="mega__col">
              <p class="mega__title">Accessoires</p>
              <a href="<?= url('/shop.php?kategorie=accessoires') ?>">Beanies &amp; Socken</a>
              <a href="<?= url('/shop.php?verfuegbar=1') ?>">Sofort lieferbar</a>
              <a class="mega__all" href="<?= url('/shop.php?kategorie=accessoires') ?>">Alle Accessoires</a>
            </div>
            <a class="mega__promo" href="<?= url('/product.php?slug=vertical-tracksuit') ?>">
              <img src="<?= product_image('vertical-tracksuit.jpg') ?>" alt="Vertical Tracksuit – Jacke und Hose" loading="lazy">
              <span class="mega__promo-label">Vertical Tracksuit</span>
              <span class="link-arrow">Jetzt shoppen</span>
            </a>
          </div>
        </li>
        <li><a href="<?= url('/shop.php?kategorie=sets') ?>">Highlights</a></li>
        <li><a href="<?= url('/shop.php?sort=preis_auf') ?>">Basics</a></li>
        <li><a href="<?= url('/info.php?seite=brand') ?>">Brand</a></li>
      </ul>
    </nav>

    <a class="logo" href="<?= url('/') ?>" aria-label="IGHT – zur Startseite">
      <img src="<?= asset('img/brand/ight-schwarz.png') ?>" alt="IGHT" width="172" height="56">
    </a>

    <div class="header-actions">
      <button class="icon-btn search-toggle" type="button" aria-controls="search-overlay" aria-expanded="false" aria-label="Suche öffnen">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
      </button>
      <a class="icon-btn" href="<?= url($user ? '/account/index.php' : '/login.php') ?>" aria-label="<?= $user ? 'Mein Konto' : 'Anmelden' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
      </a>
      <a class="icon-btn hide-sm" href="<?= url('/account/wishlist.php') ?>" aria-label="Merkliste">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-9-9a5 5 0 0 1 9-3 5 5 0 0 1 9 3c-2 4.6-9 9-9 9z"/></svg>
      </a>
      <a class="icon-btn cart-toggle" href="<?= url('/cart.php') ?>" aria-label="Warenkorb, <?= $cartCount ?> Artikel" data-cart-link>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
        <span class="cart-badge<?= $cartCount ? '' : ' is-empty' ?>" data-cart-count aria-live="polite"><?= $cartCount ?></span>
      </a>
    </div>
  </div>

  <!-- Such-Overlay -->
  <div class="search-overlay" id="search-overlay" hidden>
    <form action="<?= url('/shop.php') ?>" method="get" role="search">
      <label for="search-q" class="visually-hidden">Wonach suchst du?</label>
      <input id="search-q" type="search" name="q" value="<?= e($searchValue) ?>" placeholder="Wonach suchst du?" maxlength="100" autocomplete="off">
      <button class="btn btn--dark" type="submit">Suchen</button>
    </form>
    <div class="search-overlay__chips">
      <a href="<?= url('/shop.php?q=Crew') ?>">Crew</a>
      <a href="<?= url('/shop.php?q=Jogger') ?>">Jogger</a>
      <a href="<?= url('/shop.php?q=Beanie') ?>">Beanie</a>
      <a href="<?= url('/shop.php?q=K%C3%A4se+%26+%C3%96l') ?>">Käse &amp; Öl</a>
    </div>
  </div>
</header>

<!-- Mobile Navigation -->
<nav class="mobile-nav" id="mobile-nav" aria-label="Mobile Navigation" hidden>
  <a href="<?= url('/shop.php?neu=1') ?>">New in</a>
  <a href="<?= url('/shop.php') ?>">Alle Produkte</a>
  <?php foreach ($navCategories as $c): ?>
    <a href="<?= url('/shop.php?kategorie=' . rawurlencode($c['slug'])) ?>"><?= e($c['name']) ?></a>
  <?php endforeach; ?>
  <a href="<?= url('/account/wishlist.php') ?>">Merkliste</a>
  <?php if ($user): ?>
    <a href="<?= url('/account/index.php') ?>">Mein Konto</a>
    <?php if (Auth::isAdmin()): ?><a href="<?= url('/admin/index.php') ?>">Admin</a><?php endif; ?>
  <?php else: ?>
    <a href="<?= url('/login.php') ?>">Anmelden</a>
    <a href="<?= url('/register.php') ?>">Registrieren</a>
  <?php endif; ?>
</nav>

<!-- Warenkorb-Drawer (wird per JS befüllt) -->
<div class="drawer-backdrop" data-drawer-close hidden></div>
<aside class="cart-drawer" id="cart-drawer" aria-label="Warenkorb" aria-hidden="true" tabindex="-1">
  <div class="cart-drawer__head">
    <p class="cart-drawer__title">Warenkorb <span data-cart-count-text></span></p>
    <button class="icon-btn" type="button" data-drawer-close aria-label="Warenkorb schließen">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
  </div>
  <div class="cart-drawer__body" data-drawer-body><p class="muted">Lade …</p></div>
  <div class="cart-drawer__foot">
    <div class="drawer-sum"><span>Zwischensumme</span><strong data-drawer-subtotal>–</strong></div>
    <p class="muted small">inkl. MwSt., zzgl. Versand. Mengenrabatt ab 4 Stück je Artikel.</p>
    <a class="btn btn--dark btn--block" href="<?= url('/cart.php') ?>">Zum Warenkorb</a>
    <a class="btn btn--ghost btn--block" href="<?= url('/checkout.php') ?>">Zur Kasse</a>
  </div>
</aside>

<div class="toast" role="status" aria-live="polite" hidden></div>

<main id="main" tabindex="-1">
<?php $flashes = take_flashes(); if ($flashes): ?>
  <div class="container flash-wrap">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert--<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
