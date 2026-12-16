
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================
// CHECK PENDING LOGIN SESSION
// =====================================

if (empty($_SESSION['pending_login_user_id'])) {
    header("Location: ../index.php");
    exit();
}

// =====================================
// OPEN OTP POPUP IN HOMEPAGE HEADER
// =====================================

$_SESSION['otp_popup'] = true;

// =====================================
// GET SUCCESS AND ERROR MESSAGES
// =====================================

$success = trim($_GET['success'] ?? '');
$error = trim($_GET['error'] ?? '');

$params = [];

// Success message
if ($success !== '') {
    $params['login_success'] = $success;
}

// Error message
if ($error !== '') {
    $params['login_error'] = $error;
}

// =====================================
// REDIRECT TO HOMEPAGE
// =====================================

$redirectUrl = '../index.php';

if (!empty($params)) {
    $redirectUrl .= '?' . http_build_query($params);
}

header("Location: " . $redirectUrl);
exit();

?>
