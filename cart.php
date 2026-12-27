<?php
require __DIR__ . '/config.php';

$_SESSION['cart'] ??= [];
foreach ($_SESSION['cart'] as $productId => $item) {
    $quantity = is_array($item) ? ($item['qty'] ?? 0) : $item;
    if (!ctype_digit((string) $productId) || (int) $productId < 1 || !is_numeric($quantity) || (int) $quantity < 1) {
        unset($_SESSION['cart'][$productId]);
        continue;
    }
    $_SESSION['cart'][(int) $productId] = ['qty' => (int) $quantity];
}

$error = takeFlash('cart_error');
$success = takeFlash('cart_success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    if (isset($_POST['product_id'])) {
        if (!isLoggedIn()) {
            http_response_code(403);
            exit('Sign in before adding products to your cart.');
        }

        $productId = filter_var($_POST['product_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($productId === false || $quantity === false) {
            setFlash('cart_error', 'Choose a valid product quantity.');
        } else {
            $statement = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
            $statement->execute([$productId]);
            $stock = $statement->fetchColumn();
            $inCart = (int) ($_SESSION['cart'][$productId]['qty'] ?? 0);
            if ($stock === false || $inCart + $quantity > (int) $stock) {
                setFlash('cart_error', 'The requested quantity is not available.');
            } else {
                $_SESSION['cart'][$productId] = ['qty' => $inCart + $quantity];
            }
        }
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['remove_product'])) {
        $productId = filter_var($_POST['remove_product'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($productId !== false) {
            unset($_SESSION['cart'][$productId]);
        }
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['checkout']) && isLoggedIn() && $_SESSION['cart'] !== []) {
        $productIds = array_map('intval', array_keys($_SESSION['cart']));
        sort($productIds);

        try {
            $pdo->beginTransaction();

            $userStatement = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
            $userStatement->execute([$_SESSION['user_id']]);
            $balance = $userStatement->fetchColumn();
            if ($balance === false) {
                throw new DomainException('The account no longer exists.');
            }

            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $productStatement = $pdo->prepare(
                "SELECT id, name, price, stock FROM products WHERE id IN ($placeholders) ORDER BY id FOR UPDATE"
            );
            $productStatement->execute($productIds);
            $products = [];
            foreach ($productStatement->fetchAll() as $row) {
                $products[(int) $row['id']] = $row;
            }

            $totalCents = 0;
            foreach ($_SESSION['cart'] as $productId => $item) {
                $productId = (int) $productId;
                $product = $products[$productId] ?? null;
                if (!$product || (int) $product['stock'] < $item['qty']) {
                    throw new DomainException('One or more products no longer have enough stock.');
                }
                $totalCents += (int) round((float) $product['price'] * 100) * $item['qty'];
            }

            $balanceCents = (int) round((float) $balance * 100);
            if ($totalCents > $balanceCents) {
                $pdo->rollBack();
                $error = 'Insufficient funds. Your current balance is ' . number_format($balanceCents / 100, 2) . ' BTC.';
            } else {
                $total = number_format($totalCents / 100, 2, '.', '');
                $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')
                    ->execute([$total, $_SESSION['user_id']]);
                $pdo->prepare('INSERT INTO orders (user_id, total) VALUES (?, ?)')
                    ->execute([$_SESSION['user_id'], $total]);
                $orderId = (int) $pdo->lastInsertId();
                $itemStatement = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)'
                );
                $stockStatement = $pdo->prepare(
                    'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
                );

                foreach ($_SESSION['cart'] as $productId => $item) {
                    $product = $products[(int) $productId];
                    $stockStatement->execute([$item['qty'], $productId, $item['qty']]);
                    if ($stockStatement->rowCount() !== 1) {
                        throw new DomainException('One or more products no longer have enough stock.');
                    }
                    $itemStatement->execute([$orderId, $productId, $item['qty'], $product['price']]);
                }

                $pdo->commit();
                $_SESSION['cart'] = [];
                setFlash('cart_success', 'Order #' . $orderId . ' placed successfully.');
                header('Location: cart.php');
                exit;
            }
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Checkout failed: ' . $exception->getMessage());
            $error = 'Checkout could not be completed. Your balance and stock were not changed.';
        }
    }
}

$cartItems = [];
$grandTotalCents = 0;
if ($_SESSION['cart'] !== []) {
    $productIds = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $statement = $pdo->prepare("SELECT id, name, price, stock, image FROM products WHERE id IN ($placeholders)");
    $statement->execute($productIds);
    $availableIds = [];
    foreach ($statement->fetchAll() as $product) {
        $productId = (int) $product['id'];
        $availableIds[$productId] = true;
        $quantity = $_SESSION['cart'][$productId]['qty'];
        $unitCents = (int) round((float) $product['price'] * 100);
        $product['quantity'] = $quantity;
        $product['subtotal_cents'] = $unitCents * $quantity;
        $grandTotalCents += $product['subtotal_cents'];
        $cartItems[] = $product;
    }
    foreach ($productIds as $productId) {
        if (!isset($availableIds[$productId])) {
            unset($_SESSION['cart'][$productId]);
            $error = 'A product that is no longer available was removed from your cart.';
        }
    }
}

$balance = null;
if (isLoggedIn()) {
    $statement = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $statement->execute([$_SESSION['user_id']]);
    $balance = $statement->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <title>Your cart | Neon Market</title>
</head>
<body>
    <?php include __DIR__ . '/includes/header_nav.php'; ?>
    <main class="container">
        <h1 class="neon-text">Your cart</h1>
        <?php if ($success): ?><p class="success-msg" role="status"><?= e($success) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error-msg" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if ($balance !== null): ?><p>Wallet balance: <?= number_format((float) $balance, 2) ?> BTC</p><?php endif; ?>

        <table class="cyber-table">
            <thead><tr><th>Product</th><th>Quantity</th><th>Subtotal</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($cartItems === []): ?>
                <tr><td colspan="4">Your cart is empty.</td></tr>
            <?php else: ?>
                <?php foreach ($cartItems as $item): ?>
                    <tr>
                        <td><?= e($item['name']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= number_format($item['subtotal_cents'] / 100, 2) ?> BTC</td>
                        <td>
                            <form method="post">
                                <?= csrfField() ?>
                                <input type="hidden" name="remove_product" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="neon-btn-danger" aria-label="Remove <?= e($item['name']) ?>">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total</th><th colspan="2"><?= number_format($grandTotalCents / 100, 2) ?> BTC</th></tr></tfoot>
        </table>

        <?php if (isLoggedIn() && $cartItems !== []): ?>
            <form method="post">
                <?= csrfField() ?>
                <button type="submit" name="checkout" value="1" class="neon-btn">Place order</button>
            </form>
        <?php elseif (!isLoggedIn()): ?>
            <p><a href="auth.php">Sign in</a> to place an order.</p>
        <?php endif; ?>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
