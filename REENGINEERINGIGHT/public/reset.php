<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;

// Neues Passwort setzen (A08): Token kurzlebig und einmalig. Zweiter Einsatz wird abgelehnt.
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$message = null;
$done = false;
if (is_post()) {
    $result = Auth::resetPassword($token, (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''));
    $done = $result['ok'];
    $message = $result['message'];
}
$valid = $done ? false : (bool)Auth::findValidReset($token);
$pageTitle = 'Neues Passwort';
require BASE_PATH . '/templates/header.php';
?>
<section class="container auth">
  <div class="auth__card">
    <h1 class="page-title">Neues Passwort</h1>
    <?php if ($done): ?>
      <div class="alert alert--success" role="status"><?= e($message) ?></div>
      <a class="btn btn--dark btn--block" href="<?= url('/login.php') ?>">Zum Login</a>
    <?php elseif (!$valid): ?>
      <div class="alert alert--error" role="alert">Dieser Link ist ungültig, abgelaufen oder wurde bereits verwendet. Bitte fordere einen neuen an.</div>
      <a class="btn btn--dark btn--block" href="<?= url('/forgot.php') ?>">Neuen Link anfordern</a>
    <?php else: ?>
      <?php if ($message): ?><div class="alert alert--error" role="alert"><?= e($message) ?></div><?php endif; ?>
      <form method="post" action="<?= url('/reset.php') ?>" class="form" data-validate novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field"><label for="password">Neues Passwort</label>
          <input id="password" type="password" name="password" required minlength="10" maxlength="200" autocomplete="new-password" aria-describedby="pw-hint">
          <p id="pw-hint" class="muted small">Mind. 10 Zeichen, mind. ein Buchstabe und eine Ziffer.</p></div>
        <div class="field"><label for="password2">Passwort wiederholen</label>
          <input id="password2" type="password" name="password2" required minlength="10" maxlength="200" autocomplete="new-password"></div>
        <button class="btn btn--dark btn--block btn--lg" type="submit">Passwort speichern</button>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
