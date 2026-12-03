<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;

// Passwort vergessen (A08): Antwort ist immer gleich, damit niemand testen kann, welche E-Mails registriert sind
$sent = false;
$error = null;
if (is_post()) {
    $email = trim((string)($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Bitte eine gültige E-Mail-Adresse eingeben.';
    } else {
        Auth::requestPasswordReset($email, base_url_absolute());
        $sent = true;
    }
}
$pageTitle = 'Passwort vergessen';
require BASE_PATH . '/templates/header.php';
?>
<section class="container auth">
  <div class="auth__card">
    <h1 class="page-title">Passwort vergessen</h1>
    <?php if ($sent): ?>
      <div class="alert alert--success" role="status">Falls ein Konto mit dieser E-Mail existiert, haben wir einen Link gesendet. Er ist <?= Auth::RESET_TTL_MINUTES ?> Minuten gültig und nur einmal nutzbar.</div>
      <?php if (\App\Core\Config::isDev()): ?><p><a href="<?= url('/mailbox.php') ?>">Zur Test-Mailbox</a></p><?php endif; ?>
    <?php else: ?>
      <?php if ($error): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= url('/forgot.php') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field">
          <label for="email">E-Mail-Adresse</label>
          <input id="email" type="email" name="email" required maxlength="190" autocomplete="email" autofocus>
        </div>
        <button class="btn btn--dark btn--block btn--lg" type="submit">Link anfordern</button>
      </form>
    <?php endif; ?>
    <p class="auth__links"><a href="<?= url('/login.php') ?>">Zurück zum Login</a></p>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
