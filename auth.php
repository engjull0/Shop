<?php
require __DIR__ . '/config.php';

$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    $action = $_POST['action'] ?? '';

    if ($action === 'logout' && isLoggedIn()) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        header('Location: index.php');
        exit;
    }

    if ($action === 'login') {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $statement = $pdo->prepare('SELECT id, password, role FROM users WHERE email = ?');
        $statement->execute([$email]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit;
        }

        $message = 'Invalid email or password.';
    } elseif ($action === 'register') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || mb_strlen($username) > 50) {
            $message = 'Choose a username between 1 and 50 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $message = 'Enter a valid email address (maximum 100 characters).';
        } elseif (strlen($password) < 10 || strlen($password) > 4096) {
            $message = 'Password must be at least 10 characters long.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $statement = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
                $statement->execute([$username, $email, $passwordHash]);
                $message = 'Registration successful. You can now sign in.';
                $messageType = 'success';
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $message = 'That username or email address is already in use.';
                } else {
                    throw $exception;
                }
            }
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
    <title>Sign in | Neon Market</title>
</head>
<body>
    <?php include __DIR__ . '/includes/header_nav.php'; ?>
    <main class="container">
        <h1 class="neon-text">Account access</h1>
        <?php if ($message !== ''): ?>
            <p class="<?= e($messageType) ?>-msg" role="status"><?= e($message) ?></p>
        <?php endif; ?>

        <section class="auth-box" aria-labelledby="login-heading">
            <h2 id="login-heading">Sign in</h2>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="login">
                <label for="login-email">Email</label>
                <input id="login-email" type="email" name="email" autocomplete="email" maxlength="100" required>
                <label for="login-password">Password</label>
                <input id="login-password" type="password" name="password" autocomplete="current-password" required>
                <button type="submit" class="neon-btn">Sign in</button>
            </form>
        </section>

        <section class="auth-box" aria-labelledby="register-heading">
            <h2 id="register-heading">Create an account</h2>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="register">
                <label for="register-username">Username</label>
                <input id="register-username" type="text" name="username" autocomplete="username" maxlength="50" required>
                <label for="register-email">Email</label>
                <input id="register-email" type="email" name="email" autocomplete="email" maxlength="100" required>
                <label for="register-password">Password (at least 10 characters)</label>
                <input id="register-password" type="password" name="password" autocomplete="new-password" minlength="10" maxlength="4096" required>
                <button type="submit" class="neon-btn">Register</button>
            </form>
        </section>
    </main>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
