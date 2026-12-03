<?php
use App\Security\Auth;
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<nav class="tabs" aria-label="Konto-Navigation">
  <a href="<?= url('/account/index.php') ?>"<?= $current === 'index.php' ? ' aria-current="page"' : '' ?>>Übersicht &amp; Bestellungen</a>
  <a href="<?= url('/account/wishlist.php') ?>"<?= $current === 'wishlist.php' ? ' aria-current="page"' : '' ?>>Merkliste</a>
  <?php if (Auth::isAdmin()): ?><a href="<?= url('/admin/index.php') ?>">Admin-Bereich</a><?php endif; ?>
  <form method="post" action="<?= url('/logout.php') ?>" class="tabs__logout"><?= csrf_field() ?><button type="submit" class="link-underline">Abmelden</button></form>
</nav>
