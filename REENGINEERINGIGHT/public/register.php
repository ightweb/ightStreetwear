<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;

// Registrierung (A05, T01): E-Mail eindeutig, Name mit Umlauten, Validierung im Frontend UND in PHP
if (Auth::check()) {
    redirect('/account/index.php');
}
$errors = [];
$v = ['name' => '', 'email' => '', 'street' => '', 'zip' => '', 'city' => ''];
if (is_post()) {
    foreach ($v as $k => $_) {
        $v[$k] = trim((string)($_POST[$k] ?? ''));
    }
    if ($v['zip'] !== '' && !preg_match('/^\d{5}$/', $v['zip'])) {
        $errors['zip'] = 'Bitte eine 5-stellige PLZ angeben (oder leer lassen).';
    }
    if (empty($_POST['privacy'])) {
        $errors['privacy'] = 'Bitte bestätige die Datenschutzhinweise.';
    }
    if (!$errors) {
        $result = Auth::register($v['name'], $v['email'], (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''),
            ['street' => $v['street'] ?: null, 'zip' => $v['zip'] ?: null, 'city' => $v['city'] ?: null]);
        if ($result['ok']) {
            flash('success', 'Konto angelegt (+550 Treuepunkte). Jetzt noch die Zwei-Faktor-Authentifizierung einrichten.');
            redirect('/2fa-setup.php');
        }
        $errors = $result['errors'];
    }
}
$pageTitle = 'Registrieren';
require BASE_PATH . '/templates/header.php';
?>
<section class="container auth">
  <div class="auth__card auth__card--wide">
    <h1 class="page-title">Konto erstellen</h1>
    <?php if ($errors): ?><div class="alert alert--error" role="alert">Bitte prüfe die markierten Felder.</div><?php endif; ?>
    <form method="post" action="<?= url('/register.php') ?>" class="form" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field field--full">
          <label for="name">Vor- und Nachname</label>
          <input id="name" name="name" value="<?= e($v['name']) ?>" required minlength="2" maxlength="120" autocomplete="name"<?= aria_invalid($errors, 'name') ?>>
          <?= field_error($errors, 'name') ?>
        </div>
        <div class="field field--full">
          <label for="email">E-Mail-Adresse (dein Login)</label>
          <input id="email" type="email" name="email" value="<?= e($v['email']) ?>" required maxlength="190" autocomplete="email"<?= aria_invalid($errors, 'email') ?>>
          <?= field_error($errors, 'email') ?>
        </div>
        <div class="field">
          <label for="password">Passwort</label>
          <input id="password" type="password" name="password" required minlength="10" maxlength="200" autocomplete="new-password" aria-describedby="pw-hint"<?= aria_invalid($errors, 'password') ?>>
          <p id="pw-hint" class="muted small">Mind. 10 Zeichen, mind. ein Buchstabe und eine Ziffer.</p>
          <?= field_error($errors, 'password') ?>
        </div>
        <div class="field">
          <label for="password2">Passwort wiederholen</label>
          <input id="password2" type="password" name="password2" required minlength="10" maxlength="200" autocomplete="new-password"<?= aria_invalid($errors, 'password2') ?>>
          <?= field_error($errors, 'password2') ?>
        </div>
        <div class="field field--full">
          <label for="street">Straße und Hausnummer <span class="muted">(optional)</span></label>
          <input id="street" name="street" value="<?= e($v['street']) ?>" maxlength="150" autocomplete="street-address">
        </div>
        <div class="field">
          <label for="zip">PLZ <span class="muted">(optional)</span></label>
          <input id="zip" name="zip" value="<?= e($v['zip']) ?>" pattern="\d{5}" maxlength="5" inputmode="numeric" autocomplete="postal-code"<?= aria_invalid($errors, 'zip') ?>>
          <?= field_error($errors, 'zip') ?>
        </div>
        <div class="field">
          <label for="city">Ort <span class="muted">(optional)</span></label>
          <input id="city" name="city" value="<?= e($v['city']) ?>" maxlength="100" autocomplete="address-level2">
        </div>
      </div>
      <label class="check"><input type="checkbox" name="privacy" value="1" required<?= aria_invalid($errors, 'privacy') ?>> Ich habe die <a href="<?= url('/info.php?seite=datenschutz') ?>">Datenschutzhinweise</a> gelesen.</label>
      <?= field_error($errors, 'privacy') ?>
      <button class="btn btn--dark btn--block btn--lg" type="submit">Konto erstellen &amp; 2FA einrichten</button>
    </form>
    <p class="auth__links">Schon registriert? <a href="<?= url('/login.php') ?>">Anmelden</a></p>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
