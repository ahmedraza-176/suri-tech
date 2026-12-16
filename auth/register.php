<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$error = $_GET['error'] ?? $_GET['login_error'] ?? '';
$success = $_GET['success'] ?? $_GET['login_success'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account - Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="../css/tailwind.css?v=20261203-2">

</head>
<?php include __DIR__ . '/../partials-frontend/partials/header.php'; ?>
<body class="store-subpage auth-page auth-register-page">

    <main class="auth-shell">
        <a class="auth-brand" href="../index.php" aria-label="Suri's Tech home">
            <img src="../images/suristechlogo-photoroom.png" alt="Suris Tech" class="auth-brand-logo">
        </a>

        <section class="auth-card">
            <p class="auth-eyebrow">JOIN THE STORE</p>
            <h1>Create your account</h1>
            <p class="auth-description">A few details and youâ€™re ready to shop.</p>

            <?php if (!empty($error)): ?>
                <div class="auth-message auth-message-error" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="auth-message auth-message-success" role="status">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form action="register-process.php" method="POST" class="auth-form">
                <div>
                    <label for="registerName">Full name</label>
                    <input id="registerName" type="text" name="full_name" autocomplete="name" required maxlength="100" placeholder="Your full name">
                </div>

                <div>
                    <label for="registerEmail">Email address</label>
                    <input id="registerEmail" type="email" name="email" autocomplete="email" required maxlength="150" placeholder="you@example.com">
                </div>

                <div>
                    <label for="registerPhone">Phone number <span>(optional)</span></label>
                    <input id="registerPhone" type="tel" name="phone" autocomplete="tel" maxlength="20" placeholder="03XXXXXXXXX">
                </div>

                <div>
                    <label for="registerPassword">Password</label>
                    <input id="registerPassword" type="password" name="password" autocomplete="new-password" required minlength="6" placeholder="At least 6 characters">
                </div>

                <div>
                    <label for="registerConfirmPassword">Confirm password</label>
                    <input id="registerConfirmPassword" type="password" name="confirm_password" autocomplete="new-password" required minlength="6" placeholder="Enter your password again">
                </div>

                <button type="submit">Create account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
        </section>
    </main>
<?php include __DIR__ . '/../partials-frontend/partials/footer.php'; ?>
</body>

</html>

