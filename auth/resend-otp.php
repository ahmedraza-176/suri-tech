
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../config/mail-sender.php';

// Check pending login
if (empty($_SESSION['pending_login_user_id'])) {
    header("Location: login.php?error=Please login first");
    exit;
}

$userId = (int) $_SESSION['pending_login_user_id'];

// Check pending session timeout
if (
    empty($_SESSION['pending_login_started']) ||
    time() - $_SESSION['pending_login_started'] > 600
) {
    unset(
        $_SESSION['pending_login_user_id'],
        $_SESSION['pending_login_redirect'],
        $_SESSION['pending_login_started'],
        $_SESSION['otp_last_sent']
    );

    header("Location: login.php?error=Login session expired. Please login again");
    exit;
}

// Resend cooldown: 60 seconds
$lastSent = (int) ($_SESSION['otp_last_sent'] ?? 0);

if (time() - $lastSent < 60) {
    header("Location: verify-otp.php?error=Please wait 60 seconds before requesting another OTP");
    exit;
}

// Get user details
$stmt = $conn->prepare("
    SELECT id, full_name, email, status
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Check user
if (!$user || $user['status'] !== 'active') {
    unset(
        $_SESSION['pending_login_user_id'],
        $_SESSION['pending_login_redirect'],
        $_SESSION['pending_login_started'],
        $_SESSION['otp_last_sent']
    );

    header("Location: login.php?error=Account not found or inactive");
    exit;
}

// Generate new OTP
$otp = (string) random_int(100000, 999999);
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
$expiresAt = date('Y-m-d H:i:s', time() + 300);

// Delete old OTP
$delete = $conn->prepare("
    DELETE FROM login_otps
    WHERE user_id = ?
");

$delete->bind_param("i", $userId);

if (!$delete->execute()) {
    error_log("OTP delete error: " . $delete->error);
    $delete->close();

    header("Location: verify-otp.php?error=Unable to resend OTP");
    exit;
}

$delete->close();

// Insert new OTP
$stmt = $conn->prepare("
    INSERT INTO login_otps
    (user_id, otp_hash, expires_at, attempts)
    VALUES (?, ?, ?, 0)
");

$stmt->bind_param("iss", $userId, $otpHash, $expiresAt);

if (!$stmt->execute()) {
    error_log("OTP insert error: " . $stmt->error);
    $stmt->close();

    header("Location: verify-otp.php?error=Unable to generate OTP");
    exit;
}

$stmt->close();

// Send OTP email
if (sendLoginOTP($user['email'], $user['full_name'], $otp)) {

    $_SESSION['otp_last_sent'] = time();

    header("Location: verify-otp.php?success=New OTP sent successfully to your email");
    exit;

} else {

    // Delete OTP if email sending fails
    $delete = $conn->prepare("
        DELETE FROM login_otps
        WHERE user_id = ?
    ");

    $delete->bind_param("i", $userId);
    $delete->execute();
    $delete->close();

    header("Location: verify-otp.php?error=Email could not be sent. Please try again later");
    exit;
}

?>
