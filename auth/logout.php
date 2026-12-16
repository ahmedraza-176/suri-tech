<?php

session_start();

require_once "../config/connection.php";
require_once __DIR__ . '/../includes/notifications/AdminNotificationService.php';

$userId = (int) ($_SESSION['user_id'] ?? 0);
$userRole = strtolower((string) ($_SESSION['user_role'] ?? ''));
$userName = trim((string) ($_SESSION['user_name'] ?? 'Customer'));
$userEmail = trim((string) ($_SESSION['user_email'] ?? ''));

if ($userId > 0 && $userRole === 'customer') {
    if ($userEmail === '') {
        $userStmt = mysqli_prepare($conn, "SELECT email FROM users WHERE id = ? LIMIT 1");
        if ($userStmt) {
            mysqli_stmt_bind_param($userStmt, 'i', $userId);
            if (mysqli_stmt_execute($userStmt)) {
                $userResult = mysqli_stmt_get_result($userStmt);
                $user = mysqli_fetch_assoc($userResult);
                $userEmail = (string) ($user['email'] ?? '');
            } else {
                error_log('Logout notification customer lookup failed: ' . mysqli_stmt_error($userStmt));
            }
            mysqli_stmt_close($userStmt);
        } else {
            error_log('Logout notification customer lookup prepare failed: ' . mysqli_error($conn));
        }
    }

    AdminNotificationService::recordCustomerEvent(
        $conn,
        $userId,
        $userName,
        $userEmail,
        'customer_logout'
    );
}

/* =========================================
   UPDATE USER ACTIVITY
========================================= */

if (
    isset($_SESSION['activity_id']) &&
    isset($_SESSION['user_id'])
) {

    $activity_id = (int) $_SESSION['activity_id'];

    $logout_time = date("Y-m-d H:i:s");

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE user_activity
         SET logout_time = ?,
             last_activity = ?
         WHERE id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssi",
        $logout_time,
        $logout_time,
        $activity_id
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

}


/* =========================================
   DESTROY SESSION
========================================= */

session_unset();

session_destroy();


/* =========================================
   REDIRECT
========================================= */

header("Location: ../index.php");

exit();

?>