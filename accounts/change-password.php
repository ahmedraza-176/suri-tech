<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

$submitted_token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['change_password_csrf'] ?? '';

if ($session_token === '' || !hash_equals($session_token, $submitted_token)) {
    header("Location: index.php?error=Invalid+request.+Please+try+again");
    exit();
}

$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if ($current_password === '' || $new_password === '' || $confirm_password === '') {
    header("Location: index.php?error=Please+fill+in+all+password+fields");
    exit();
}

if (strlen($new_password) < 6) {
    header("Location: index.php?error=New+password+must+be+at+least+6+characters");
    exit();
}

if ($new_password !== $confirm_password) {
    header("Location: index.php?error=New+passwords+do+not+match");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ? LIMIT 1");

if (!$stmt) {
    header("Location: index.php?error=Database+error");
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user || !password_verify($current_password, $user['password'])) {
    header("Location: index.php?error=Current+password+is+incorrect");
    exit();
}

$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
$update_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ? LIMIT 1");

if (!$update_stmt) {
    header("Location: index.php?error=Database+error");
    exit();
}

mysqli_stmt_bind_param($update_stmt, "si", $hashed_password, $user_id);
$updated = mysqli_stmt_execute($update_stmt);
mysqli_stmt_close($update_stmt);

if (!$updated) {
    header("Location: index.php?error=Failed+to+change+password");
    exit();
}

$_SESSION['change_password_csrf'] = bin2hex(random_bytes(32));

header("Location: index.php?success=Password+changed+successfully");
exit();

?>