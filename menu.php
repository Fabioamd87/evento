<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_admin = !empty($_SESSION['user']['is_admin']) || !empty($_SESSION['user']['admin']) || !empty($_SESSION['is_admin']);
?>

<?php if (isset($_SESSION['user'])): ?>

<nav>
    <ul>
        <li><a href="events.php">Eventi</a></li>
        <li><a href="people.php">Persone</a></li>
        <?php if ($is_admin): ?>
            <li><a href="admin.php" style="color: #e74c3c; font-weight: 600;">Admin ⚡</a></li>
        <?php endif; ?>
        <li><a href="myprofile.php">
                <?php echo htmlspecialchars($_SESSION['user']['name']); ?>
        </a></li>
    </ul>
</nav>

<div class="buttons">
        <a href="logout.php" class="button primary">Logout</a>
</div>

<?php else: ?>

        <div class="buttons">
                <a href="login.html" class="button primary">Login</a>
                <a href="register.php" class="button">Register</a>
        </div>

<?php endif; ?>