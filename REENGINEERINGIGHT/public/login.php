<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;

// Login mit E-Mail, Passwort UND 6-stelligem Authenticator-Code (A07, A09a, T13)
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (Auth::check()) {
    redirect($next);
}
$error = null;
$email = '';
if (is_post()) {
    $email = (string)($_POST['email'] ?? '');
    $result = Auth::attemptLogin($email, (string)($_POST['password'] ?? ''), (string)($_POST['totp'] ?? ''));
    if ($result['status'] === 'ok') {
        flash('success', 'Willkommen zurück! +5 Treuepunkte für deinen Login.');
        redirect($next);
    }
    if ($result['status'] === 'setup') {
        $_SESSION['after_setup'] = $next;
        flash('info', 'Passwort korrekt. Bevor du dein Konto nutzen kannst, richte bitte die Zwei-Faktor-Authentifizierung ein.');
        redirect('/2fa-setup.php');
    }
    $error = $result['message'];
}
$pageTitle = 'Anmelden';
require BASE_PATH . '/templates/header.php';
?>
<section class="container auth">
  <div class="auth__card">
    <h1 class="page-title">Anmelden</h1>
    <p class="muted">Mit Passwort und Code aus deiner Authenticator-App (z. B. Google Authenticator, Microsoft Authenticator, 2FAS).</p>
    <?php if ($error): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('/login.php') ?>" class="form" data-validate novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field">
        <label for="email">E-Mail-Adresse</label>
        <input id="email" type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="username" autofocus>
      </div>
      <div class="field">
        <label for="password">Passwort</label>
        <input id="password" type="password" name="password" required maxlength="200" autocomplete="current-password">
      </div>
      <div class="field">
        <label for="totp">6-stelliger Authenticator-Code</label>
        <input id="totp" type="text" name="totp" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code"
               placeholder="123456" aria-describedby="totp-hint">
        <p id="totp-hint" class="muted small">Neu hier oder 2FA noch nicht eingerichtet? Feld leer lassen – du wirst nach dem Passwort zur Einrichtung geführt.</p>
      </div>
      <button class="btn btn--dark btn--block btn--lg" type="submit">Anmelden</button>
    </form>
    <p class="auth__links"><a href="<?= url('/forgot.php') ?>">Passwort vergessen?</a> · <a href="<?= url('/register.php') ?>">Neues Konto erstellen</a></p>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
