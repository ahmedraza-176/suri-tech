
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../config/mail-sender.php';
require_once __DIR__ . '/../includes/notifications/AdminNotificationService.php';

// =====================================
// ONLY POST REQUEST ALLOWED
// =====================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: verify-otp.php");
    exit;
}

// =====================================
// CHECK PENDING LOGIN SESSION
// =====================================

if (empty($_SESSION['pending_login_user_id'])) {
    header("Location: login.php?error=Please login first");
    exit;
}

$userId = (int) $_SESSION['pending_login_user_id'];

// =====================================
// PENDING LOGIN TIMEOUT: 10 MINUTES
// =====================================

if (
    empty($_SESSION['pending_login_started']) ||
    time() - $_SESSION['pending_login_started'] > 600
) {

    unset(
        $_SESSION['pending_login_user_id'],
        $_SESSION['pending_login_redirect'],
        $_SESSION['pending_login_started']
    );

    header("Location: login.php?error=Login session expired");
    exit;
}

// =====================================
// GET SUBMITTED OTP
// =====================================

$otp = trim($_POST['otp'] ?? '');

if (!preg_match('/^[0-9]{6}$/', $otp)) {
    header("Location: verify-otp.php?error=Please enter a valid 6-digit OTP");
    exit;
}

// =====================================
// FIND OTP RECORD
// =====================================

$stmt = $conn->prepare("
    SELECT id, otp_hash, expires_at, attempts
    FROM login_otps
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1
");

if (!$stmt) {
    error_log("OTP SELECT error: " . $conn->error);
    die("Database error. Please try again.");
}

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$otpRecord = $result->fetch_assoc();

$stmt->close();

// OTP RECORD NOT FOUND

if (!$otpRecord) {
    header("Location: verify-otp.php?error=OTP not found. Please request a new OTP");
    exit;
}

$otpId = (int) $otpRecord['id'];

// =====================================
// CHECK OTP ATTEMPTS
// =====================================

if ((int) $otpRecord['attempts'] >= 5) {

    $delete = $conn->prepare("
        DELETE FROM login_otps WHERE id = ?
    ");

    $delete->bind_param("i", $otpId);
    $delete->execute();
    $delete->close();

    header("Location: login.php?error=Too many OTP attempts. Please login again");
    exit;
}

// =====================================
// CHECK OTP EXPIRY
// =====================================

if (strtotime($otpRecord['expires_at']) <= time()) {

    $delete = $conn->prepare("
        DELETE FROM login_otps WHERE id = ?
    ");

    $delete->bind_param("i", $otpId);
    $delete->execute();
    $delete->close();

    header("Location: login.php?error=OTP expired. Please login again");
    exit;
}

// =====================================
// INCREASE ATTEMPT COUNT
// =====================================

$update = $conn->prepare("
    UPDATE login_otps
    SET attempts = attempts + 1
    WHERE id = ?
");

$update->bind_param("i", $otpId);
$update->execute();
$update->close();

// =====================================
// VERIFY OTP HASH
// =====================================

if (!password_verify($otp, $otpRecord['otp_hash'])) {
    header("Location: verify-otp.php?error=Incorrect OTP. Please try again");
    exit;
}

// =====================================
// GET USER DETAILS
// =====================================

$stmt = $conn->prepare("
    SELECT id, full_name, email, role, status
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

// =====================================
// CHECK USER STATUS
// =====================================

if (!$user || $user['status'] !== 'active') {

    $delete = $conn->prepare("
        DELETE FROM login_otps WHERE id = ?
    ");

    $delete->bind_param("i", $otpId);
    $delete->execute();
    $delete->close();

    unset(
        $_SESSION['pending_login_user_id'],
        $_SESSION['pending_login_redirect'],
        $_SESSION['pending_login_started']
    );

    header("Location: login.php?error=Your account is not active");
    exit;
}

// =====================================
// DELETE USED OTP
// =====================================

$delete = $conn->prepare("
    DELETE FROM login_otps WHERE id = ?
");

$delete->bind_param("i", $otpId);
$delete->execute();
$delete->close();

// =====================================
// REGENERATE SESSION ID
// =====================================

session_regenerate_id(true);

// =====================================
// CREATE AUTHENTICATED SESSION
// =====================================

$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];

// =====================================
// SEND LOGIN SUCCESS EMAIL
// =====================================

$emailSent = sendLoginSuccessEmail(
    $user['email'],
    $user['full_name']
);

if (!$emailSent) {
    error_log(
        "Login Success Email failed for user ID: " . $user['id']
    );
}

// =====================================
// INSERT USER ACTIVITY
// =====================================

$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

$activity = $conn->prepare("
    INSERT INTO user_activity
    (user_id, login_time, last_activity, ip_address)
    VALUES (?, NOW(), NOW(), ?)
");

if ($activity) {

    $activity->bind_param("is", $userId, $ipAddress);

    if ($activity->execute()) {
        $_SESSION['activity_id'] = $conn->insert_id;
    } else {
        error_log("User activity insert error: " . $activity->error);
    }

    $activity->close();
}

// =====================================
// ADMIN CUSTOMER LOGIN NOTIFICATION
// =====================================

if ($user['role'] === 'customer') {

    AdminNotificationService::recordCustomerEvent(
        $conn,
        (int) $user['id'],
        $user['full_name'],
        $user['email'],
        'customer_login'
    );
}

// =====================================
// GET SAFE REDIRECT DESTINATION
// =====================================

$allowedPages = [
    'account.php',
    'build-pc.php',
    'sell-device.php',
    'checkout/details.php',
    'accounts/index.php',
    'cart/index.php',
    'cart/add.php',
];

$redirect = $_SESSION['pending_login_redirect'] ?? 'account.php';

if (!in_array($redirect, $allowedPages, true)) {
    $redirect = 'account.php';
}

// =====================================
// CLEAR PENDING LOGIN SESSION
// =====================================

unset(
    $_SESSION['pending_login_user_id'],
    $_SESSION['pending_login_redirect'],
    $_SESSION['pending_login_started'],
    $_SESSION['otp_last_sent']
);

// =====================================
// REDIRECT AFTER SUCCESSFUL LOGIN
// =====================================

header("Location: ../" . $redirect);
exit;

?>
