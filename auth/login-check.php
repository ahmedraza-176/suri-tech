
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../config/mail-sender.php';


/* =========================================
   ONLY POST REQUEST
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

$allowedPages = [
    'account.php',
    'build-pc.php',
    'sell-device.php',
    'checkout/details.php',
    'accounts/index.php',
    'cart/index.php',
    'cart/add.php',
];
$redirect = $_POST['redirect'] ?? '';
if (!in_array($redirect, $allowedPages, true)) {
    $redirect = 'account.php';
}

function redirectToLoginError(string $message, string $redirect): void
{
    header('Location: login.php?' . http_build_query([
        'error' => $message,
        'redirect' => $redirect,
    ]));
    exit();
}


/* =========================================
   GET FORM DATA
========================================= */

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    redirectToLoginError('Please enter email and password', $redirect);
}


/* =========================================
   FIND USER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        full_name,
        email,
        password,
        phone,
        address,
        role,
        status
     FROM users
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    error_log("Login query error: " . mysqli_error($conn));
    redirectToLoginError('Something went wrong', $redirect);
}

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   CHECK USER
========================================= */

if (!$user) {
    redirectToLoginError('Invalid email or password', $redirect);
}


/* =========================================
   CHECK ACCOUNT STATUS
========================================= */

if ($user['status'] !== 'active') {
    redirectToLoginError('Your account is inactive', $redirect);
}


/* =========================================
   VERIFY PASSWORD
========================================= */

if (!password_verify($password, $user['password'])) {
    redirectToLoginError('Invalid email or password', $redirect);
}


/* =========================================
   GENERATE OTP
========================================= */

$otp = (string) random_int(100000, 999999);

$otpHash = password_hash($otp, PASSWORD_DEFAULT);

$expiresAt = date(
    'Y-m-d H:i:s',
    time() + 300
);


/* =========================================
   DELETE PREVIOUS OTP
========================================= */

$deleteStmt = mysqli_prepare(
    $conn,
    "DELETE FROM login_otps WHERE user_id = ?"
);

if (!$deleteStmt) {
    error_log("OTP delete prepare error: " . mysqli_error($conn));
    redirectToLoginError('Unable to process login', $redirect);
}

mysqli_stmt_bind_param($deleteStmt, "i", $user['id']);

if (!mysqli_stmt_execute($deleteStmt)) {
    error_log("OTP delete error: " . mysqli_stmt_error($deleteStmt));
    mysqli_stmt_close($deleteStmt);

    redirectToLoginError('Unable to process login', $redirect);
}

mysqli_stmt_close($deleteStmt);


/* =========================================
   SAVE OTP IN DATABASE
========================================= */

$otpStmt = mysqli_prepare(
    $conn,
    "INSERT INTO login_otps
    (
        user_id,
        otp_hash,
        expires_at,
        attempts
    )
    VALUES (?, ?, ?, 0)"
);

if (!$otpStmt) {
    error_log("OTP insert prepare error: " . mysqli_error($conn));
    redirectToLoginError('Unable to generate OTP', $redirect);
}

mysqli_stmt_bind_param(
    $otpStmt,
    "iss",
    $user['id'],
    $otpHash,
    $expiresAt
);

if (!mysqli_stmt_execute($otpStmt)) {
    error_log("OTP insert error: " . mysqli_stmt_error($otpStmt));
    mysqli_stmt_close($otpStmt);

    redirectToLoginError('Unable to generate OTP', $redirect);
}

mysqli_stmt_close($otpStmt);


/* =========================================
   SEND OTP EMAIL
========================================= */

if (!sendLoginOTP($user['email'], $user['full_name'], $otp)) {

    // Remove OTP if email sending fails
    $deleteStmt = mysqli_prepare(
        $conn,
        "DELETE FROM login_otps WHERE user_id = ?"
    );

    if ($deleteStmt) {
        mysqli_stmt_bind_param($deleteStmt, "i", $user['id']);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);
    }

    redirectToLoginError('OTP email could not be sent', $redirect);
}


/* =========================================
   PENDING LOGIN SESSION
========================================= */

// Do not create authenticated user session here.

$_SESSION['pending_login_user_id'] = (int) $user['id'];

$_SESSION['pending_login_redirect'] = $redirect;

$_SESSION['pending_login_started'] = time();

// Start 60-second resend cooldown
$_SESSION['otp_last_sent'] = time();


/* =========================================
   REDIRECT TO OTP PAGE
========================================= */

header(
    "Location: verify-otp.php?success=OTP+sent+to+your+email"
);

exit();

?>
