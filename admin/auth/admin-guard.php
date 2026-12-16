<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: /E-commerce-store/admin/auth/login.php");
    exit();
}

if (
    !isset($_SESSION['admin_role']) ||
    !in_array(strtolower((string) $_SESSION['admin_role']), ['admin', 'super_admin'], true)
) {
    session_unset();
    session_destroy();

    header("Location: /E-commerce-store/admin/auth/login.php");
    exit();
}

require_once __DIR__ . '/../../config/connection.php';

$adminId = (int) $_SESSION['admin_id'];
$adminStmt = mysqli_prepare(
    $conn,
    "SELECT role, status
     FROM users
     WHERE id = ?
     LIMIT 1"
);

if (!$adminStmt) {
    error_log('Admin session validation prepare error: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Unable to verify admin access.');
}

mysqli_stmt_bind_param($adminStmt, 'i', $adminId);
try {
    $adminLoaded = mysqli_stmt_execute($adminStmt);
} catch (mysqli_sql_exception $exception) {
    error_log('Admin session validation error: ' . $exception->getMessage());
    mysqli_stmt_close($adminStmt);
    http_response_code(500);
    exit('Unable to verify admin access.');
}

if (!$adminLoaded) {
    error_log('Admin session validation error: ' . mysqli_stmt_error($adminStmt));
    mysqli_stmt_close($adminStmt);
    http_response_code(500);
    exit('Unable to verify admin access.');
}

$adminAccount = mysqli_stmt_get_result($adminStmt)->fetch_assoc();
mysqli_stmt_close($adminStmt);

if (
    !$adminAccount ||
    $adminAccount['status'] !== 'active' ||
    !in_array(strtolower((string) $adminAccount['role']), ['admin', 'super_admin'], true)
) {
    session_unset();
    session_destroy();
    header("Location: /E-commerce-store/admin/auth/login.php");
    exit();
}

$_SESSION['admin_role'] = $adminAccount['role'];