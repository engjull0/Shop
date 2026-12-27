<nav class="site-nav" aria-label="Main navigation">
    <a class="brand neon-text" href="index.php">NEON MARKET</a>
    <div class="nav-links">
        <a href="index.php">Shop</a>
        <a href="cart.php">Cart<?= isset($_SESSION['cart']) && $_SESSION['cart'] ? ' (' . (int) array_sum(array_column($_SESSION['cart'], 'qty')) . ')' : '' ?></a>
        <?php if (isAdmin()): ?>
            <a href="admin.php">Admin</a>
        <?php endif; ?>
        <?php if (isLoggedIn()): ?>
            <form action="auth.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="logout">
                <button class="nav-button" type="submit">Log out</button>
            </form>
        <?php else: ?>
            <a href="auth.php">Sign in</a>
        <?php endif; ?>
    </div>
</nav>
