
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/connection.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit();
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    $_SESSION['admin_error'] = "Please enter email and password.";
    header("Location: login.php");
    exit();
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, full_name, email, password, role, status
     FROM users
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Database query error.");
}

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) !== 1) {
    $_SESSION['admin_error'] = "Invalid email or password.";
    header("Location: login.php");
    exit();
}

$admin = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!in_array(strtolower($admin['role']), ['admin', 'super_admin'], true)) {
    $_SESSION['admin_error'] = "You do not have admin access.";
    header("Location: login.php");
    exit();
}

if ($admin['status'] !== 'active') {
    $_SESSION['admin_error'] = "Your account is inactive.";
    header("Location: login.php");
    exit();
}

if (!password_verify($password, $admin['password'])) {
    $_SESSION['admin_error'] = "Invalid email or password.";
    header("Location: login.php");
    exit();
}

session_regenerate_id(true);
$_SESSION['admin_id'] = (int) $admin['id'];
$_SESSION['admin_name'] = $admin['full_name'];
$_SESSION['admin_email'] = $admin['email'];
$_SESSION['admin_role'] = $admin['role'];

header('Location: ../index.php');
exit();

?>
