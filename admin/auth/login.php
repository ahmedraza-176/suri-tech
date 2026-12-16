<?php
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - E-Commerce Store</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">
    <script src="/E-commerce-store/js/password-visibility.js" defer></script>
</head>
<body class="admin-login-page">
    <main class="admin-login-card">
        <span class="admin-login-mark" aria-hidden="true">E</span>
        <p class="admin-login-eyebrow">STORE ADMINISTRATION</p>
        <h1>Welcome back</h1>
        <p class="admin-login-description">Sign in with your admin email and password.</p>

        <?php if (isset($_SESSION['admin_error'])): ?>
            <p class="admin-login-error" role="alert">
                <?php echo htmlspecialchars($_SESSION['admin_error']); ?>
            </p>
            <?php unset($_SESSION['admin_error']); ?>
        <?php endif; ?>

        <form action="login-check.php" method="POST" class="admin-login-form">
            <label for="adminEmail">Email</label>
            <input id="adminEmail" type="email" name="email" autocomplete="username" required>

            <label for="adminPassword">Password</label>
            <input id="adminPassword" type="password" name="password" autocomplete="current-password" required>

            <button type="submit" name="login">Sign in</button>
        </form>
    </main>
</body>
</html>