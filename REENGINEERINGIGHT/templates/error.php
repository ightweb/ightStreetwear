<?php
/** @var string $pageTitle @var string $errorMessage @var int $errorCode */
require BASE_PATH . '/templates/header.php';
?>
<section class="container page-narrow error-page">
  <p class="overline">Fehler <?= (int)$errorCode ?></p>
  <h1 class="page-title"><?= e($pageTitle) ?></h1>
  <p><?= e($errorMessage) ?></p>
  <p><a class="btn btn--dark" href="<?= url('/') ?>">Zur Startseite</a> <a class="btn btn--ghost" href="<?= url('/shop.php') ?>">Zum Shop</a></p>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
