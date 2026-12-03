<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;
use App\Security\Totp;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRMarkupSVG;

// 2FA-Einrichtung (A09a): QR-Code + Secret, Bestätigung mit aktuellem Code. Ohne 2FA kein Kundenkonto.
$pending = Auth::pendingSetupUser();
if (!$pending) {
    flash('info', 'Bitte melde dich zuerst mit E-Mail und Passwort an.');
    redirect('/login.php');
}
$error = null;
if (is_post()) {
    $result = Auth::confirmSetup((string)($_POST['totp'] ?? ''));
    if ($result['ok']) {
        $next = safe_next($_SESSION['after_setup'] ?? null);
        flash('success', 'Zwei-Faktor-Authentifizierung aktiv. Du bist jetzt angemeldet.');
        redirect($next);
    }
    $error = $result['message'];
    if (!Auth::pendingSetupUser()) {
        flash('error', $error);
        redirect('/login.php');
    }
}
$secret = Auth::setupSecret();
$uri = Totp::provisioningUri('IGHT Shop', $pending['email'], $secret);
$qr = (new QRCode(new QROptions([
    'outputInterface' => QRMarkupSVG::class,
    'outputBase64'    => true,
    'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::M,
    'addQuietzone'    => true,
])))->render($uri);
$pageTitle = 'Zwei-Faktor-Authentifizierung einrichten';
require BASE_PATH . '/templates/header.php';
?>
<section class="container auth">
  <div class="auth__card auth__card--wide">
    <p class="overline">Schritt 2 von 2</p>
    <h1 class="page-title">2FA einrichten</h1>
    <p>Hallo <?= e($pending['name']) ?>, zum Schutz deines Kontos ist eine Authenticator-App Pflicht.</p>
    <ol class="setup-steps">
      <li>Öffne eine Authenticator-App (z. B. Google Authenticator, Microsoft Authenticator, 2FAS, Aegis).</li>
      <li>Scanne den QR-Code – oder gib den Schlüssel manuell ein.</li>
      <li>Gib den aktuell angezeigten 6-stelligen Code ein.</li>
    </ol>
    <div class="setup-grid">
      <img class="qr" src="<?= e($qr) ?>" alt="QR-Code für die Authenticator-App" width="220" height="220">
      <div>
        <p class="small muted">Schlüssel für die manuelle Eingabe (zeitbasiert, 6 Ziffern, 30 s):</p>
        <p class="secret" aria-label="Geheimer Schlüssel"><code><?= e(trim(chunk_split($secret, 4, ' '))) ?></code></p>
        <p class="small muted">Konto: <?= e($pending['email']) ?> · Aussteller: IGHT Shop. Der Schlüssel wird nie per E-Mail verschickt.</p>
      </div>
    </div>
    <?php if ($error): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('/2fa-setup.php') ?>" class="form" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="totp">6-stelliger Authenticator-Code</label>
        <input id="totp" name="totp" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="one-time-code" autofocus>
      </div>
      <button class="btn btn--dark btn--block btn--lg" type="submit">Bestätigen &amp; anmelden</button>
    </form>
  </div>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
