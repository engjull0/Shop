<?php
require __DIR__ . '/config.php';
if (!isAdmin()) {
    http_response_code(403);
    exit('Administrator access required.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    if (isset($_POST['add_cat']) || isset($_POST['edit_cat'])) {
        $name = trim((string) ($_POST['cat_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 50) {
            setFlash('admin_error', 'Category names must be between 1 and 50 characters.');
        } else {
            try {
                if (isset($_POST['add_cat'])) {
                    $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
                } else {
                    $id = filter_var($_POST['cat_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) {
                        setFlash('admin_error', 'Choose a valid category.');
                    } else {
                        $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
                    }
                }
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    setFlash('admin_error', 'A category with that name already exists.');
                } else {
                    throw $exception;
                }
            }
        }
        header('Location: admin.php');
        exit;
    }

    if (isset($_POST['delete_cat'])) {
        $id = filter_var($_POST['cat_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        }
        header('Location: admin.php');
        exit;
    }

    if (isset($_POST['update_order'])) {
        $id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = $_POST['status'] ?? '';
        $allowedStatuses = ['pending', 'shipped', 'delivered', 'cancelled'];
        if ($id !== false && in_array($status, $allowedStatuses, true)) {
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
        }
        header('Location: admin.php');
        exit;
    }

    if (isset($_POST['delete_order'])) {
        $id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$id]);
                $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
                $pdo->commit();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        }
        header('Location: admin.php');
        exit;
    }
}

$error = takeFlash('admin_error');
$orders = $pdo->query(
    'SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC'
)->fetchAll();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <title>Admin dashboard | Neon Market</title>
</head>
<body>
    <?php include __DIR__ . '/includes/header_nav.php'; ?>
    <main class="container admin-layout">
        <aside class="sidebar">
            <h2>Admin</h2>
            <nav aria-label="Administration">
                <a href="admin.php">Dashboard</a>
                <a href="admin_products.php">Products</a>
                <a href="admin_bank.php">Demo balances</a>
            </nav>
        </aside>
        <section class="admin-content">
            <h1 class="neon-text">Dashboard</h1>
            <?php if ($error): ?><p class="error-msg" role="alert"><?= e($error) ?></p><?php endif; ?>

            <h2>Categories</h2>
            <form method="post" class="action-bar">
                <?= csrfField() ?>
                <label class="sr-only" for="new-category">New category</label>
                <input id="new-category" type="text" name="cat_name" maxlength="50" placeholder="New category name" required>
                <button type="submit" name="add_cat" class="neon-btn-small">Add category</button>
            </form>
            <div class="category-list">
                <?php foreach ($categories as $category): ?>
                    <div class="cat-item">
                        <span><?= e($category['name']) ?></span>
                        <div>
                            <button type="button" class="edit-btn" data-category-id="<?= (int) $category['id'] ?>" data-category-name="<?= e($category['name']) ?>">Edit</button>
                            <form method="post" class="inline-form" onsubmit="return confirm('Delete this category? Products will remain uncategorized.');">
                                <?= csrfField() ?>
                                <input type="hidden" name="cat_id" value="<?= (int) $category['id'] ?>">
                                <button type="submit" name="delete_cat" class="neon-btn-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="editModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="edit-title">
                <div class="modal-box">
                    <h2 id="edit-title">Edit category</h2>
                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="cat_id" id="edit-category-id">
                        <label for="edit-category-name">Name</label>
                        <input id="edit-category-name" type="text" name="cat_name" maxlength="50" required>
                        <button type="button" id="close-edit" class="neon-btn-small">Cancel</button>
                        <button type="submit" name="edit_cat" class="neon-btn-small">Save</button>
                    </form>
                </div>
            </div>

            <h2>Orders</h2>
            <div class="table-wrap">
                <table class="cyber-table">
                    <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['username']) ?></td>
                            <td><?= number_format((float) $order['total'], 2) ?> BTC</td>
                            <td><?= e(ucfirst($order['status'])) ?></td>
                            <td>
                                <form method="post" class="inline-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <label class="sr-only" for="status-<?= (int) $order['id'] ?>">Order status</label>
                                    <select id="status-<?= (int) $order['id'] ?>" name="status">
                                        <?php foreach (['pending', 'shipped', 'delivered', 'cancelled'] as $status): ?>
                                            <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_order" class="neon-btn-small">Save</button>
                                </form>
                                <form method="post" class="inline-form" onsubmit="return confirm('Permanently delete this order?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <button type="submit" name="delete_order" class="neon-btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script>
        const modal = document.getElementById('editModal');
        document.querySelectorAll('[data-category-id]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById('edit-category-id').value = button.dataset.categoryId;
                document.getElementById('edit-category-name').value = button.dataset.categoryName;
                modal.style.display = 'flex';
                document.getElementById('edit-category-name').focus();
            });
        });
        document.getElementById('close-edit').addEventListener('click', () => {
            modal.style.display = 'none';
        });
    </script>
</body>
</html>
