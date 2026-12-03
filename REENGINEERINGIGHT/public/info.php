<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Statische Infoseiten (fiktives Studienprojekt)
$pages = [
    'versand' => ['Versand', [
        'Wir versenden innerhalb Deutschlands mit drei Versandarten, die du an der Kasse wählst:',
        'DHL – 7,33 € · DPD – 12,33 € · DHL Express – 21,66 €.',
        'Der Versand wird nach Mengenrabatt und Gutschein hinzugerechnet.',
    ]],
    'retouren' => ['Retouren', [
        'Du kannst versendete Artikel innerhalb von 30 Tagen zurückgeben.',
        'Nach Eingang prüfen wir die Ware; bei bestätigter Retoure wird der anteilige Positionsbetrag erstattet.',
        'Nicht versendete Bestellungen können vom Shop storniert werden.',
    ]],
    'brand' => ['Brand', [
        'IGHT steht für Streetwear aus 0711 Stuttgart – schwere Stoffe, weite Schnitte, klare Logos.',
        'Drop 01 umfasst Crewnecks, Joggers, Longsleeves, Tracksuits und Strick-Accessoires.',
    ]],
    'agb' => ['AGB', [
        'Dies ist ein Studienprojekt (Webprogrammierung, Wirtschaftsinformatik). Es kommen keine echten Kaufverträge zustande.',
        'Zahlungen werden ausschließlich simuliert; es werden keine Zahlungsdaten erhoben.',
    ]],
    'impressum' => ['Impressum', [
        'IGHT Webshop 2.0 – Studienprojekt. Keine kommerzielle Website.',
        'Verantwortlich: Projektteam IGHT (Kontaktdaten bitte vor einer Veröffentlichung ergänzen).',
    ]],
    'datenschutz' => ['Datenschutz', [
        'Wir speichern nur die Daten, die für Konto und Bestellung nötig sind: Name, E-Mail, Anschrift, Bestellungen.',
        'Passwörter werden ausschließlich als Argon2id-Hash gespeichert, 2FA-Schlüssel verschlüsselt.',
        'Session-Cookies sind HttpOnly und SameSite=Lax, unter HTTPS zusätzlich Secure. Es gibt keine Tracking- oder Werbe-Cookies.',
        'Im Projekt werden nur fiktive Testdaten verwendet.',
    ]],
];
$key = (string)($_GET['seite'] ?? '');
if (!isset($pages[$key])) {
    abort(404);
}
[$title, $paras] = $pages[$key];
$pageTitle = $title;
require BASE_PATH . '/templates/header.php';
?>
<section class="container page-narrow">
  <h1 class="page-title"><?= e($title) ?></h1>
  <?php foreach ($paras as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
  <p><a class="link-arrow" href="<?= url('/shop.php') ?>">Zum Shop</a></p>
</section>
<?php require BASE_PATH . '/templates/footer.php'; ?>
