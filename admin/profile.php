<?php

require_once __DIR__ . '/auth/admin-guard.php';
require_once __DIR__ . '/../config/connection.php';

$adminId = (int) $_SESSION['admin_id'];
$message = '';
$messageType = '';

if (empty($_SESSION['admin_profile_csrf'])) {
    $_SESSION['admin_profile_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admin_profile_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (
        !is_string($postedToken) ||
        !is_string($currentPassword) ||
        !is_string($newPassword) ||
        !is_string($confirmPassword) ||
        !hash_equals($csrfToken, $postedToken)
    ) {
        $message = 'Invalid request. Please reload the page and try again.';
        $messageType = 'error';
    } elseif (strlen($newPassword) < 8 || $newPassword !== $confirmPassword) {
        $message = 'New passwords must match and be at least 8 characters.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare(
            "SELECT password FROM users WHERE id = ? AND role IN ('admin', 'super_admin') AND status = 'active' LIMIT 1"
        );

        if (!$stmt) {
            error_log('Admin password lookup prepare error: ' . $conn->error);
            $message = 'Could not change the password right now.';
            $messageType = 'error';
        } else {
            $stmt->bind_param('i', $adminId);
            if (!$stmt->execute()) {
                error_log('Admin password lookup error: ' . $stmt->error);
                $message = 'Could not change the password right now.';
                $messageType = 'error';
                $stmt->close();
            } else {
                $admin = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$admin || !password_verify($currentPassword, $admin['password'])) {
                    $message = 'Current password is incorrect.';
                    $messageType = 'error';
                } else {
                    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updateStmt = $conn->prepare(
                        "UPDATE users SET password = ? WHERE id = ? AND role IN ('admin', 'super_admin') AND status = 'active' LIMIT 1"
                    );

                    if (!$updateStmt) {
                        error_log('Admin password update prepare error: ' . $conn->error);
                        $message = 'Could not change the password right now.';
                        $messageType = 'error';
                    } else {
                        $updateStmt->bind_param('si', $passwordHash, $adminId);
                        if ($updateStmt->execute()) {
                            session_regenerate_id(true);
                            $message = 'Your password has been changed.';
                            $messageType = 'success';
                        } else {
                            error_log('Admin password update error: ' . $updateStmt->error);
                            $message = 'Could not change the password right now.';
                            $messageType = 'error';
                        }
                        $updateStmt->close();
                    }
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Suri's Tech</title>
    <link rel="stylesheet" href="assets/css/admin.css?v=20261203">
    <script src="/E-commerce-store/js/password-visibility.js" defer></script>
    <style>
        .admin-profile-form{padding:20px}
        .admin-profile-form .form-actions{padding:16px 0 0}
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/menu.php'; ?>
<main class="admin-main">
    <div class="page-content">
        <div class="page-header">
            <div>
                <h1>Change My Password</h1>
                <p>Verify your current password before setting a new one.</p>
            </div>
            <a class="btn btn-secondary" href="admins/index.php">Admin Accounts</a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>" role="<?= $messageType === 'success' ? 'status' : 'alert' ?>">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="admin-card" style="max-width:560px">
            <form method="POST" action="profile.php" class="form-grid admin-profile-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group full-width">
                    <label for="currentPassword">Current password</label>
                    <input id="currentPassword" type="password" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="form-group full-width">
                    <label for="newPassword">New password</label>
                    <input id="newPassword" type="password" name="new_password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="form-group full-width">
                    <label for="confirmPassword">Confirm new password</label>
                    <input id="confirmPassword" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                </div>
                <div class="form-actions form-group-full">
                    <button class="btn btn-primary" type="submit">Change Password</button>
                </div>
            </form>
        </section>
    </div>
</main>
</body>
</html>
