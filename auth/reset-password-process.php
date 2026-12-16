<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../config/password-reset.php';

function resetPasswordRedirect(string $token, string $error): void
{
    header('Location: reset-password.php?' . http_build_query([
        'token' => $token,
        'error' => $error,
    ]));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?login_popup=1&login_tab=login');
    exit();
}

$csrf = (string) ($_POST['csrf_token'] ?? '');
$sessionCsrf = (string) ($_SESSION['password_reset_csrf'] ?? '');
$token = trim((string) ($_POST['token'] ?? ''));
if ($csrf === '' || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrf)) {
    resetPasswordRedirect($token, 'Your session expired. Please open the reset link again.');
}

if (preg_match('/^[a-f0-9]{64}$/i', $token) !== 1) {
    resetPasswordRedirect('', 'This password reset link is invalid or has expired. Request a new link to continue.');
}

$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');
if (strlen($password) < 8 || strlen($password) > 128) {
    resetPasswordRedirect($token, 'Use a password between 8 and 128 characters.');
}
if (!hash_equals($password, $confirmPassword)) {
    resetPasswordRedirect($token, 'The passwords do not match.');
}

if (!ensurePasswordResetTable($conn)) {
    resetPasswordRedirect($token, 'Password recovery is temporarily unavailable. Please try again later.');
}

$tokenHash = hash('sha256', $token);
$stmt = mysqli_prepare(
    $conn,
    "SELECT user_id
     FROM password_resets
     WHERE token_hash = ? AND expires_at > NOW()
     LIMIT 1"
);
if (!$stmt) {
    error_log("Password reset process query prepare failed: " . mysqli_error($conn));
    resetPasswordRedirect($token, 'Password recovery is temporarily unavailable. Please try again later.');
}

mysqli_stmt_bind_param($stmt, 's', $tokenHash);
if (!mysqli_stmt_execute($stmt)) {
    error_log("Password reset process query failed: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    resetPasswordRedirect($token, 'Password recovery is temporarily unavailable. Please try again later.');
}
$reset = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$reset) {
    resetPasswordRedirect('', 'This password reset link is invalid or has expired. Request a new link to continue.');
}

$userId = (int) $reset['user_id'];
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    error_log('Password reset password_hash failed for user ID ' . $userId);
    resetPasswordRedirect($token, 'Unable to update your password right now. Please try again.');
}

mysqli_begin_transaction($conn);

$updateStmt = mysqli_prepare(
    $conn,
    "UPDATE users SET password = ? WHERE id = ? AND role = 'customer' AND status = 'active'"
);
if (!$updateStmt) {
    mysqli_rollback($conn);
    error_log("Password reset update prepare failed: " . mysqli_error($conn));
    resetPasswordRedirect($token, 'Unable to update your password right now. Please try again.');
}
mysqli_stmt_bind_param($updateStmt, 'si', $passwordHash, $userId);
if (!mysqli_stmt_execute($updateStmt) || mysqli_stmt_affected_rows($updateStmt) !== 1) {
    $updateError = mysqli_stmt_error($updateStmt);
    mysqli_stmt_close($updateStmt);
    mysqli_rollback($conn);
    error_log("Password reset update failed for user ID " . $userId . ': ' . $updateError);
    resetPasswordRedirect('', 'This password reset link is invalid or has expired. Request a new link to continue.');
}
mysqli_stmt_close($updateStmt);

$deleteResetStmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE user_id = ?");
$deleteOtpStmt = mysqli_prepare($conn, "DELETE FROM login_otps WHERE user_id = ?");
if (!$deleteResetStmt || !$deleteOtpStmt) {
    if ($deleteResetStmt) {
        mysqli_stmt_close($deleteResetStmt);
    }
    if ($deleteOtpStmt) {
        mysqli_stmt_close($deleteOtpStmt);
    }
    mysqli_rollback($conn);
    error_log("Password reset cleanup prepare failed: " . mysqli_error($conn));
    resetPasswordRedirect($token, 'Unable to complete your password reset right now. Please try again.');
}

mysqli_stmt_bind_param($deleteResetStmt, 'i', $userId);
mysqli_stmt_bind_param($deleteOtpStmt, 'i', $userId);
$cleanupSucceeded = mysqli_stmt_execute($deleteResetStmt) && mysqli_stmt_execute($deleteOtpStmt);
mysqli_stmt_close($deleteResetStmt);
mysqli_stmt_close($deleteOtpStmt);
if (!$cleanupSucceeded || !mysqli_commit($conn)) {
    mysqli_rollback($conn);
    error_log("Password reset transaction commit failed for user ID " . $userId . ': ' . mysqli_error($conn));
    resetPasswordRedirect($token, 'Unable to complete your password reset right now. Please try again.');
}

unset(
    $_SESSION['pending_login_user_id'],
    $_SESSION['pending_login_redirect'],
    $_SESSION['pending_login_started'],
    $_SESSION['otp_last_sent']
);

header('Location: reset-password.php?success=1');
exit();
