<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   ONLY POST REQUEST
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: index.php");
    exit();

}


/* =========================================
   GET FORM DATA
========================================= */

$message_id = intval($_POST['message_id'] ?? 0);

$status = $_POST['status'] ?? '';


/* =========================================
   VALIDATE MESSAGE ID
========================================= */

if ($message_id <= 0) {

    header(
        "Location: index.php?error=Invalid+message+ID"
    );

    exit();

}


/* =========================================
   VALIDATE STATUS
========================================= */

$allowed_statuses = [
    'unread',
    'read',
    'replied'
];

if (!in_array($status, $allowed_statuses, true)) {

    header(
        "Location: view.php?id=$message_id&error=Invalid+status"
    );

    exit();

}


/* =========================================
   CHECK MESSAGE EXISTS
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM contact_messages
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "i",
    $message_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$message = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if (!$message) {

    header(
        "Location: index.php?error=Message+not+found"
    );

    exit();

}


/* =========================================
   UPDATE STATUS
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE contact_messages
     SET status = ?
     WHERE id = ?"
);


if (!$stmt) {

    header(
        "Location: view.php?id=$message_id&error=Database+error"
    );

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "si",
    $status,
    $message_id
);


/* =========================================
   EXECUTE UPDATE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header(
        "Location: view.php?id=$message_id&success=Message+status+updated+successfully"
    );

    exit();

}


/* =========================================
   UPDATE FAILED
========================================= */

mysqli_stmt_close($stmt);

header(
    "Location: view.php?id=$message_id&error=Failed+to+update+message+status"
);

exit();

?>