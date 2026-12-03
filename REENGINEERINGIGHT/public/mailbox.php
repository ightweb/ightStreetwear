<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Config;
use App\Services\Mailer;

// Test-Mailbox (A08, A27) – nur im Entwicklungsmodus, ersetzt einen echten Mailserver
if (!Config::isDev()) {
    abort(404);
}
$mails = Mailer::all();
$pageTitle = 'Test-Mailbox';
require BASE_PATH . '/templates/header.php';
?>
<section class="container">
  <h1 class="page-title">Test-Mailbox</h1>
  <p class="muted">Alle vom Shop erzeugten E-Mails (storage/mail/*.eml). Nur bei <code>app.env = dev</code> sichtbar.</p>
  <?php if (!$mails): ?><p>Noch keine E-Mails.</p><?php endif; ?>
  <?php foreach ($mails as $m): ?>
    <details class="mail panel">
      <summary><strong><?= e($m['subject']) ?></strong> <span class="muted small">an <?= e($m['to']) ?> · <?= e($m['date']) ?></span></summary>
      <pre class="mail__body"><?= preg_replace('#(https?://[^\s<]+)#', '<a href="$1">$1</a>', e($m['body'])) ?></pre>
    </details>
  <?php endforeach; ?>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
