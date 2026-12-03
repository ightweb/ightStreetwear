<?php
$pageTitle = 'Willkommen';
require __DIR__ . '/../templates/header.php';

$products = [
    ['name' => 'Produkt Name 1', 'price' => '19,99'],
    ['name' => 'Produkt Name 2', 'price' => '29,99'],
    ['name' => 'Produkt Name 3', 'price' => '39,99'],
    ['name' => 'Produkt Name 4', 'price' => '49,99'],
];
?>

    <section class="hero">
        <h1>Willkommen in unserem Store</h1>
        <p>Entdecke die neuesten Trends und exklusiven Angebote.</p>
    </section>

    <main class="container">
        <h2 class="section-title">Unsere Bestseller</h2>

        <div class="product-grid">
            <?php foreach ($products as $i => $product): ?>
                <div class="product-card">
                    <img src="https://via.placeholder.com/200" alt="<?= htmlspecialchars($product['name']) ?>">
                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                    <p>Kurze Beschreibung des tollen Produkts.</p>
                    <p class="price"><?= $product['price'] ?> €</p>
                    <button>In den Warenkorb</button>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

<?php require __DIR__ . '/../templates/footer.php'; ?>