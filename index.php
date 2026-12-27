<?php
require __DIR__ . '/config.php';

$search = trim((string) ($_GET['search'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$statement = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.name LIKE ? AND (? = \'\' OR c.name = ?)
     ORDER BY p.id DESC'
);
$statement->execute(['%' . $search . '%', $category, $category]);
$products = $statement->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <title>Neon Market</title>
</head>
<body>
    <?php include __DIR__ . '/includes/header_nav.php'; ?>
    <main class="container">
        <h1 class="neon-text">Discover products</h1>
        <form method="get" class="filter-bar">
            <label class="sr-only" for="search">Search products</label>
            <input id="search" type="search" name="search" placeholder="Search products" value="<?= e($search) ?>">
            <label class="sr-only" for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $item): ?>
                    <option value="<?= e($item['name']) ?>" <?= $category === $item['name'] ? 'selected' : '' ?>>
                        <?= e($item['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="neon-btn">Search</button>
        </form>

        <?php if ($products === []): ?>
            <p>No products found. An administrator can add products from the admin panel.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <article class="card">
                        <img src="<?= e(productImageUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                        <h2><?= e($product['name']) ?></h2>
                        <p><?= e($product['category_name'] ?? 'Uncategorized') ?></p>
                        <p class="price"><?= number_format((float) $product['price'], 2) ?> BTC</p>
                        <a href="product.php?id=<?= (int) $product['id'] ?>" class="neon-btn-small">View product</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
