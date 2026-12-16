<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET REVIEW ID
========================================= */

$review_id = intval($_GET['id'] ?? 0);

$status = $_GET['status'] ?? '';


/* =========================================
   VALIDATE REVIEW ID
========================================= */

if ($review_id <= 0) {

    header("Location: index.php?error=Invalid+review+ID");
    exit();

}


/* =========================================
   VALIDATE STATUS
========================================= */

$allowed_statuses = [
    'approved',
    'rejected'
];


if (!in_array($status, $allowed_statuses, true)) {

    header("Location: index.php?error=Invalid+review+status");
    exit();

}


/* =========================================
   CHECK REVIEW EXISTS
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM reviews
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "i",
    $review_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$review = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if (!$review) {

    header("Location: index.php?error=Review+not+found");
    exit();

}


/* =========================================
   UPDATE REVIEW STATUS
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE reviews
     SET status = ?
     WHERE id = ?"
);


if (!$stmt) {

    header("Location: index.php?error=Database+error");
    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "si",
    $status,
    $review_id
);


/* =========================================
   EXECUTE UPDATE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    if ($status === 'approved') {

        header(
            "Location: index.php?success=Review+approved+successfully"
        );

    } else {

        header(
            "Location: index.php?success=Review+rejected+successfully"
        );

    }

    exit();

}


/* =========================================
   UPDATE FAILED
========================================= */

mysqli_stmt_close($stmt);

header(
    "Location: index.php?error=Failed+to+update+review"
);

exit();

?>