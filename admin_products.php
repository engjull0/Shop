<?php
require __DIR__ . '/config.php';
if (!isAdmin()) {
    http_response_code(403);
    exit('Administrator access required.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    if (isset($_POST['save_product'])) {
        $id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = parseMoney($_POST['price'] ?? null);
        $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $categoryInput = $_POST['category_id'] ?? '';
        $categoryId = $categoryInput === ''
            ? null
            : filter_var($categoryInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($name === '' || mb_strlen($name) > 100 || mb_strlen($description) > 10000
            || $price === null || $stock === false || $categoryId === false) {
            $error = 'Enter a name, non-negative price and stock, and valid category.';
        } elseif (isset($_POST['product_id']) && $id === false) {
            $error = 'Choose a valid product to update.';
        } else {
            $imageName = null;
            $upload = $_FILES['image'] ?? null;
            if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024
                    || !is_uploaded_file($upload['tmp_name'])) {
                    $error = 'Image upload failed. Choose an image smaller than 5 MB.';
                } else {
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
                    $extensions = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp',
                    ];
                    if (!isset($extensions[$mime]) || getimagesize($upload['tmp_name']) === false) {
                        $error = 'Upload a valid JPEG, PNG, GIF, or WebP image.';
                    } else {
                        $imageName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                        $uploadDirectory = __DIR__ . '/uploads';
                        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                            $error = 'The image upload directory is unavailable.';
                        } elseif (!move_uploaded_file($upload['tmp_name'], $uploadDirectory . '/' . $imageName)) {
                            $error = 'The image could not be saved.';
                        }
                    }
                }
            }

            if ($error === '') {
                if ($categoryId !== null) {
                    $categoryStatement = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
                    $categoryStatement->execute([$categoryId]);
                    if (!$categoryStatement->fetchColumn()) {
                        $error = 'Choose an existing category or leave the category blank.';
                    }
                }
            }

            if ($error === '') {
                if ($id !== false && $id !== null) {
                    $statement = $pdo->prepare('SELECT image FROM products WHERE id = ?');
                    $statement->execute([$id]);
                    $oldImage = $statement->fetchColumn();
                    if ($oldImage === false) {
                        $error = 'The product no longer exists.';
                    } elseif ($imageName !== null) {
                        $pdo->prepare(
                            'UPDATE products SET name = ?, description = ?, price = ?, stock = ?, category_id = ?, image = ? WHERE id = ?'
                        )->execute([$name, $description, $price, $stock, $categoryId, $imageName, $id]);
                        if ($oldImage && $oldImage !== 'placeholder.svg') {
                            $oldPath = __DIR__ . '/uploads/' . basename($oldImage);
                            if (is_file($oldPath)) {
                                unlink($oldPath);
                            }
                        }
                    } else {
                        $pdo->prepare(
                            'UPDATE products SET name = ?, description = ?, price = ?, stock = ?, category_id = ? WHERE id = ?'
                        )->execute([$name, $description, $price, $stock, $categoryId, $id]);
                    }
                } else {
                    $pdo->prepare(
                        'INSERT INTO products (name, description, price, stock, category_id, image) VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute([$name, $description, $price, $stock, $categoryId, $imageName]);
                }

                if ($error === '') {
                    header('Location: admin_products.php');
                    exit;
                }
            }
        }
    } elseif (isset($_POST['delete_product'])) {
        $id = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) {
            $statement = $pdo->prepare('SELECT image FROM products WHERE id = ?');
            $statement->execute([$id]);
            $image = $statement->fetchColumn();
            try {
                $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
                if ($image && $image !== 'placeholder.svg') {
                    $imagePath = __DIR__ . '/uploads/' . basename($image);
                    if (is_file($imagePath)) {
                        unlink($imagePath);
                    }
                }
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $error = 'This product has order history and cannot be deleted.';
                } else {
                    throw $exception;
                }
            }
        }
        if ($error === '') {
            header('Location: admin_products.php');
            exit;
        }
    }
}

$editProduct = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($editId) {
    $statement = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $statement->execute([$editId]);
    $editProduct = $statement->fetch();
}
$products = $pdo->query(
    'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC'
)->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <title>Manage products | Neon Market</title>
</head>
<body>
    <?php include __DIR__ . '/includes/header_nav.php'; ?>
    <main class="container">
        <p><a href="admin.php">&larr; Admin dashboard</a></p>
        <h1 class="neon-text">Manage products</h1>
        <?php if ($error !== ''): ?><p class="error-msg" role="alert"><?= e($error) ?></p><?php endif; ?>

        <section class="auth-box">
            <h2><?= $editProduct ? 'Edit product' : 'Add product' ?></h2>
            <form method="post" enctype="multipart/form-data">
                <?= csrfField() ?>
                <?php if ($editProduct): ?><input type="hidden" name="product_id" value="<?= (int) $editProduct['id'] ?>"><?php endif; ?>
                <div class="form-group">
                    <label for="name">Name</label>
                    <input id="name" class="form-control" name="name" maxlength="100" value="<?= e($editProduct['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="price">Price (BTC)</label>
                    <input id="price" class="form-control" type="number" name="price" min="0" step="0.01" value="<?= e($editProduct['price'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="stock">Stock</label>
                    <input id="stock" class="form-control" type="number" name="stock" min="0" value="<?= e($editProduct['stock'] ?? '0') ?>" required>
                </div>
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" class="form-control" name="category_id">
                        <option value="">Uncategorized</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (string) ($editProduct['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                                <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" class="form-control" name="description" rows="4" maxlength="10000"><?= e($editProduct['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="image">Product image (JPEG, PNG, GIF, or WebP; up to 5 MB)</label>
                    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                </div>
                <button type="submit" name="save_product" class="neon-btn"><?= $editProduct ? 'Update product' : 'Add product' ?></button>
                <?php if ($editProduct): ?><a href="admin_products.php">Cancel</a><?php endif; ?>
            </form>
        </section>

        <h2>Product list</h2>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><img src="<?= e(productImageUrl($product['image'])) ?>" alt=""></td>
                        <td><?= e($product['name']) ?></td>
                        <td><?= e($product['category_name'] ?? 'Uncategorized') ?></td>
                        <td><?= number_format((float) $product['price'], 2) ?> BTC</td>
                        <td><?= (int) $product['stock'] ?></td>
                        <td>
                            <a class="neon-btn-small" href="admin_products.php?edit=<?= (int) $product['id'] ?>">Edit</a>
                            <form method="post" class="inline-form" onsubmit="return confirm('Delete this product? Orders referring to it must be retained.');">
                                <?= csrfField() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button type="submit" name="delete_product" class="neon-btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
