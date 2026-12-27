<?php
require __DIR__ . '/config.php';
if (!isAdmin()) {
    http_response_code(403);
    exit('Administrator access required.');
}

$message = '';
$messageType = 'error';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $amount = parseMoney($_POST['amount'] ?? null);

    if ($userId === false || $amount === null || (float) $amount <= 0 || (float) $amount > 1000000) {
        $message = 'Choose a user and enter an amount greater than 0 and no more than 1,000,000 BTC.';
    } else {
        $statement = $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
        $statement->execute([$amount, $userId]);
        if ($statement->rowCount() !== 1) {
            $message = 'The selected account does not exist.';
        } else {
            $message = 'Demo balance updated.';
            $messageType = 'success';
        }
    }
}

$users = $pdo->query('SELECT id, username, email, balance FROM users ORDER BY id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <title>Demo balances | Neon Market</title>
</head>
<body>
    <?php include __DIR__ . '/includes/header_nav.php'; ?>
    <main class="container">
        <p><a href="admin.php">&larr; Admin dashboard</a></p>
        <h1 class="neon-text">Demo balances</h1>
        <p>Balances are a local application demo only; this page does not transfer or process real funds.</p>
        <?php if ($message !== ''): ?><p class="<?= e($messageType) ?>-msg" role="status"><?= e($message) ?></p><?php endif; ?>

        <section class="auth-box">
            <h2>Add demo balance</h2>
            <form method="post">
                <?= csrfField() ?>
                <label for="user">Account</label>
                <select id="user" name="user_id" required>
                    <option value="">Select an account</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user['id'] ?>"><?= e($user['username']) ?> (<?= number_format((float) $user['balance'], 2) ?> BTC)</option>
                    <?php endforeach; ?>
                </select>
                <label for="amount">Amount (BTC)</label>
                <input id="amount" type="number" name="amount" min="0.01" max="1000000" step="0.01" required>
                <button type="submit" class="neon-btn">Add demo balance</button>
            </form>
        </section>

        <h2>Account balances</h2>
        <div class="table-wrap">
            <table class="bank-table">
                <thead><tr><th>Username</th><th>Email</th><th>Balance</th></tr></thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['username']) ?></td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= number_format((float) $user['balance'], 2) ?> BTC</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
