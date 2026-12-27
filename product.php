<?php
require __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$statement = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$statement->execute([$id ?: 0]);
$product = $statement->fetch();

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    requireCsrfToken();

    if (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        header('Location: index.php');
        exit;
    }

    if (isset($_POST['update'])) {
        $name = trim((string) ($_POST['name'] ?? ''));
        $price = parseMoney($_POST['price'] ?? null);
        $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($name === '' || mb_strlen($name) > 100 || $price === null || $stock === false) {
            $message = 'Enter a product name, non-negative price, and non-negative stock amount.';
        } else {
            $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?')
                ->execute([$name, $price, $stock, $id]);
            header('Location: product.php?id=' . $id);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <title><?= e($product['name']) ?> | Neon Market</title>
</head>
<body>
    <?php include __DIR__ . '/includes/header_nav.php'; ?>
    <main class="container">
        <p><a href="index.php">&larr; Back to products</a></p>
        <?php if ($message !== ''): ?><p class="error-msg" role="alert"><?= e($message) ?></p><?php endif; ?>
        <article class="product-detail">
            <img class="detail-img" src="<?= e(productImageUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>">
            <div>
                <h1 class="neon-text"><?= e($product['name']) ?></h1>
                <p><?= nl2br(e($product['description'] ?? '')) ?></p>
                <p class="price"><?= number_format((float) $product['price'], 2) ?> BTC</p>
                <p><?= (int) $product['stock'] ?> in stock</p>

                <?php if (isLoggedIn() && (int) $product['stock'] > 0): ?>
                    <form action="cart.php" method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <label for="quantity">Quantity</label>
                        <input id="quantity" type="number" name="qty" value="1" min="1" max="<?= (int) $product['stock'] ?>" required>
                        <button type="submit" class="neon-btn">Add to cart</button>
                    </form>
                <?php elseif (!isLoggedIn()): ?>
                    <p><a href="auth.php">Sign in</a> to add this product to your cart.</p>
                <?php else: ?>
                    <p>Out of stock.</p>
                <?php endif; ?>

                <?php if (isAdmin()): ?>
                    <hr>
                    <h2>Admin controls</h2>
                    <form method="post">
                        <?= csrfField() ?>
                        <label for="name">Name</label>
                        <input id="name" name="name" maxlength="100" value="<?= e($product['name']) ?>" required>
                        <label for="price">Price</label>
                        <input id="price" type="number" name="price" min="0" step="0.01" value="<?= e($product['price']) ?>" required>
                        <label for="stock">Stock</label>
                        <input id="stock" type="number" name="stock" min="0" value="<?= (int) $product['stock'] ?>" required>
                        <button type="submit" name="update" class="neon-btn-small">Update</button>
                        <button type="submit" name="delete" class="neon-btn-danger" formnovalidate onclick="return confirm('Delete this product?')">Delete</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
