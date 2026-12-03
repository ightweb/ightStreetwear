<?php $current = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
<nav class="tabs" aria-label="Admin-Navigation">
  <?php foreach ([
      'index.php' => 'Dashboard', 'products.php' => 'Produkte', 'import.php' => 'CSV-Import',
      'orders.php' => 'Bestellungen', 'report.php' => 'Reporting', 'log.php' => 'Ereignisprotokoll',
  ] as $file => $label): ?>
    <a href="<?= url('/admin/' . $file) ?>"<?= $current === $file || ($file === 'orders.php' && $current === 'order.php') ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
