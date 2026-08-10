<?php 
include_once 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_admin = false;
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) {
        $is_admin = true;
    } else {
        $stmt_admin = $pdo->prepare("SELECT admin FROM users WHERE id = ?");
        $stmt_admin->execute([$_SESSION['user_id']]);
        $u_admin = $stmt_admin->fetch(PDO::FETCH_ASSOC);
        if ($u_admin && $u_admin['admin']) {
            $is_admin = true;
            $_SESSION['is_admin'] = true;
        }
    }
}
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
                <?php echo htmlspecialchars($_SESSION['name']); ?>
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