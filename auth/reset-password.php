<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../config/password-reset.php';

$token = trim((string) ($_GET['token'] ?? ''));
$validToken = preg_match('/^[a-f0-9]{64}$/i', $token) === 1;
$error = '';
$formError = trim((string) ($_GET['error'] ?? ''));
$isSuccess = isset($_GET['success']);
$tokenHash = $validToken ? hash('sha256', $token) : '';

if ($isSuccess) {
    $validToken = false;
} elseif (!ensurePasswordResetTable($conn)) {
    http_response_code(500);
    $error = 'Password recovery is temporarily unavailable. Please try again later.';
} elseif (!$validToken) {
    http_response_code(400);
    $error = 'This password reset link is invalid or has expired. Request a new link to continue.';
} else {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id
         FROM password_resets
         WHERE token_hash = ? AND expires_at > NOW()
         LIMIT 1"
    );

    if (!$stmt) {
        error_log("Password reset token query prepare failed: " . mysqli_error($conn));
        http_response_code(500);
        $error = 'Password recovery is temporarily unavailable. Please try again later.';
    } else {
        mysqli_stmt_bind_param($stmt, 's', $tokenHash);
        if (!mysqli_stmt_execute($stmt)) {
            error_log("Password reset token query failed: " . mysqli_stmt_error($stmt));
            http_response_code(500);
            $error = 'Password recovery is temporarily unavailable. Please try again later.';
        } elseif (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            http_response_code(400);
            $error = 'This password reset link is invalid or has expired. Request a new link to continue.';
            $validToken = false;
        }
        mysqli_stmt_close($stmt);
    }
}

if (empty($_SESSION['password_reset_csrf'])) {
    $_SESSION['password_reset_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['password_reset_csrf'];
$storeBase = '/E-commerce-store';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Suri's Tech</title>
    <link rel="stylesheet" href="../css/tailwind.css?v=20261203-2">
</head>
<body class="store-subpage auth-page">
    <?php include __DIR__ . '/../partials-frontend/partials/header.php'; ?>

    <main class="password-reset-main">
        <section class="password-reset-card" aria-labelledby="password-reset-title">
            <div class="password-reset-eyebrow">ACCOUNT SECURITY</div>
            <h1 id="password-reset-title">Create a new password</h1>
            <p class="password-reset-description">Choose a strong password to securely access your account again.</p>

            <?php if ($error !== ''): ?>
                <div class="password-reset-message password-reset-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <a class="password-reset-button password-reset-secondary" href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/index.php?login_popup=1&amp;login_tab=login&amp;auth_view=forgot">Request a new link</a>
            <?php elseif ($isSuccess): ?>
                <div class="password-reset-message password-reset-success" role="status">
                    Your password has been updated. Sign in with your new password to continue.
                </div>
                <a class="password-reset-button" href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/index.php?login_popup=1&amp;login_tab=login">Back to login</a>
            <?php else: ?>
                <?php if ($formError !== ''): ?>
                    <div class="password-reset-message password-reset-error" role="alert">
                        <?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
                <form class="password-reset-form" action="reset-password-process.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="newPassword">New password</label>
                    <input id="newPassword" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="128" required>
                    <label for="confirmPassword">Confirm new password</label>
                    <input id="confirmPassword" type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="128" required>
                    <button class="password-reset-button" type="submit">Update password</button>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/../partials-frontend/partials/footer.php'; ?>
</body>
</html>

