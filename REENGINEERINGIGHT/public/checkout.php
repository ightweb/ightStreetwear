<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Services\CheckoutView;
use App\Services\CouponService;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Pricing;
use App\Services\ShopException;

// Kasse (A20–A27): nur angemeldete Kunden; Gäste werden zum Login geleitet
$user = Auth::requireLogin();
$uid = (int)$user['id'];

if (is_post()) {
    $action = (string)($_POST['action'] ?? '');
    $address = [
        'name' => (string)($_POST['name'] ?? ''), 'street' => (string)($_POST['street'] ?? ''),
        'zip' => (string)($_POST['zip'] ?? ''), 'city' => (string)($_POST['city'] ?? ''), 'country' => 'Deutschland',
    ];
    $shipping = (string)($_POST['shipping'] ?? 'dhl');

    if ($action === 'coupon') {
        $code = strtoupper(trim((string)($_POST['coupon'] ?? '')));
        $check = CouponService::validate($code, $uid, CartService::summary($uid)['subtotal_cents']);
        if ($check['ok']) {
            $_SESSION['coupon_code'] = $code;
            flash('success', $check['message']);
        } else {
            unset($_SESSION['coupon_code']);
            flash('error', $check['message']);
        }
        redirect('/checkout.php');
    }
    if ($action === 'remove_coupon') {
        unset($_SESSION['coupon_code']);
        flash('success', 'Gutschein entfernt.');
        redirect('/checkout.php');
    }
    if ($action === 'order') {
        $_SESSION['old'] = $address + ['shipping' => $shipping];
        try {
            $result = OrderService::placeOrder($uid, (string)($_POST['checkout_token'] ?? ''), $shipping, $_SESSION['coupon_code'] ?? null, $address);
            unset($_SESSION['coupon_code'], $_SESSION['old']);
            if (!$result['created']) {
                flash('info', 'Diese Bestellung wurde bereits abgeschickt – es wurde keine zweite Bestellung angelegt.');
            }
            redirect('/order-success.php?id=' . (int)$result['order']['id']);
        } catch (ShopException $e) {
            flash('error', $e->getMessage());
            redirect('/checkout.php');
        }
    }
    redirect('/checkout.php');
}

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
$shipping = isset(Pricing::SHIPPING[$old['shipping'] ?? '']) ? $old['shipping'] : 'dhl';
$quote = CheckoutView::quote($uid, $shipping);
if (!$quote['lines']) {
    flash('info', 'Dein Warenkorb ist leer.');
    redirect('/cart.php');
}
$token = OrderService::newCheckoutToken();
$addr = [
    'name' => $old['name'] ?? $user['name'], 'street' => $old['street'] ?? ($user['street'] ?? ''),
    'zip' => $old['zip'] ?? ($user['zip'] ?? ''), 'city' => $old['city'] ?? ($user['city'] ?? ''),
];
$pageTitle = 'Kasse';
require BASE_PATH . '/templates/header.php';
?>
<section class="container checkout">
  <h1 class="page-title">Kasse</h1>
  <ol class="steps" aria-label="Bestellschritte"><li>Warenkorb</li><li aria-current="step"><strong>Adresse &amp; Versand</strong></li><li>Bestätigung</li></ol>

  <?php if ($quote['issues']): ?>
    <div class="alert alert--error" role="alert"><?php foreach ($quote['issues'] as $i): ?><p><?= e($i) ?></p><?php endforeach; ?>
      <p><a href="<?= url('/cart.php') ?>">Warenkorb anpassen</a></p></div>
  <?php endif; ?>

  <div class="cart-layout">
    <div>
      <!-- Gutschein (eigenes Formular) -->
      <div class="panel">
        <h2 class="panel__title">Gutschein</h2>
        <?php if ($quote['coupon']): ?>
          <p class="alert alert--success">Gutschein <strong><?= e($quote['coupon']['code']) ?></strong> aktiv: <?= (int)$quote['coupon']['percent'] ?> % auf die rabattierte Zwischensumme.</p>
          <form method="post" action="<?= url('/checkout.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove_coupon">
            <button class="link-underline" type="submit">Gutschein entfernen</button></form>
        <?php else: ?>
          <?php if ($quote['coupon_message']): ?><p class="alert alert--error" role="alert"><?= e($quote['coupon_message']) ?></p><?php endif; ?>
          <form method="post" action="<?= url('/checkout.php') ?>" class="inline-form">
            <?= csrf_field() ?><input type="hidden" name="action" value="coupon">
            <div class="field"><label for="coupon">Gutscheincode</label>
              <input id="coupon" name="coupon" type="text" maxlength="40" autocomplete="off" placeholder="z. B. NEU10" required></div>
            <button class="btn btn--ghost" type="submit">Einlösen</button>
          </form>
        <?php endif; ?>
      </div>

      <form method="post" action="<?= url('/checkout.php') ?>" class="panel checkout-form" data-checkout-form novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="order">
        <input type="hidden" name="checkout_token" value="<?= e($token) ?>">
        <h2 class="panel__title">Lieferanschrift</h2>
        <div class="form-grid">
          <div class="field field--full"><label for="name">Vor- und Nachname</label><input id="name" name="name" value="<?= e($addr['name']) ?>" required maxlength="120" autocomplete="name"></div>
          <div class="field field--full"><label for="street">Straße und Hausnummer</label><input id="street" name="street" value="<?= e($addr['street']) ?>" required maxlength="150" autocomplete="street-address"></div>
          <div class="field"><label for="zip">PLZ</label><input id="zip" name="zip" value="<?= e($addr['zip']) ?>" required pattern="\d{5}" inputmode="numeric" maxlength="5" autocomplete="postal-code"></div>
          <div class="field"><label for="city">Ort</label><input id="city" name="city" value="<?= e($addr['city']) ?>" required maxlength="100" autocomplete="address-level2"></div>
          <div class="field field--full"><label for="country">Land</label><input id="country" value="Deutschland" disabled></div>
        </div>

        <fieldset class="shipping">
          <legend class="panel__title">Versandart</legend>
          <?php foreach (Pricing::SHIPPING as $key => $s): ?>
            <label class="radio-card">
              <input type="radio" name="shipping" value="<?= e($key) ?>" <?= $key === $shipping ? 'checked' : '' ?> data-shipping>
              <span class="radio-card__label"><?= e($s['label']) ?></span>
              <span class="radio-card__price"><?= money($s['cents']) ?></span>
            </label>
          <?php endforeach; ?>
        </fieldset>

        <div class="panel panel--muted">
          <p class="panel__title">Zahlung</p>
          <p class="small">Zahlungssimulation – es werden keine Zahlungsdaten abgefragt und kein Geld abgebucht.</p>
        </div>

        <p class="field-error" data-form-error role="alert" hidden></p>
        <button class="btn btn--dark btn--block btn--lg" type="submit" data-submit<?= $quote['issues'] ? ' disabled' : '' ?>>
          Zahlungspflichtig bestellen · <span data-q="total"><?= money($quote['total_cents']) ?></span>
        </button>
      </form>
    </div>

    <aside class="summary" aria-labelledby="sum-title">
      <h2 class="summary__title" id="sum-title">Deine Bestellung</h2>
      <ul class="summary-items">
        <?php foreach ($quote['lines'] as $l): ?>
          <li>
            <span><?= (int)$l['quantity'] ?> × <?= e($l['product_name']) ?> <span class="muted">(<?= e($l['variant_label']) ?>)</span>
              <?php if ($l['discount_percent']): ?><br><span class="muted small">−<?= (int)$l['discount_percent'] ?> % = −<?= money($l['discount_cents']) ?></span><?php endif; ?></span>
            <span><?= money($l['final_cents']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <dl class="sum-list" aria-live="polite">
        <div><dt>Warenwert</dt><dd data-q="goods"><?= money($quote['goods_cents']) ?></dd></div>
        <div><dt>Mengenrabatt</dt><dd data-q="item_discount">−<?= money($quote['item_discount_cents']) ?></dd></div>
        <div class="sum-list__strong"><dt>Rabattierte Zwischensumme</dt><dd data-q="subtotal"><?= money($quote['subtotal_cents']) ?></dd></div>
        <?php if ($quote['coupon']): ?>
          <div><dt>Gutschein <?= e($quote['coupon']['code']) ?> (<?= (int)$quote['coupon']['percent'] ?> %)</dt><dd data-q="coupon_discount">−<?= money($quote['coupon_discount_cents']) ?></dd></div>
        <?php endif; ?>
        <div><dt>Versand (<span data-q="shipping_label"><?= e(Pricing::SHIPPING[$shipping]['label']) ?></span>)</dt><dd data-q="shipping"><?= money($quote['shipping_cents']) ?></dd></div>
        <div class="sum-list__total"><dt>Endbetrag <span class="muted small">inkl. MwSt.</span></dt><dd data-q="total"><?= money($quote['total_cents']) ?></dd></div>
      </dl>
      <p class="muted small">Reihenfolge: Mengenrabatt → Gutschein → Versand.</p>
    </aside>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
