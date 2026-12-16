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

$request_id = intval($_POST['request_id'] ?? 0);

$status = $_POST['status'] ?? '';

$admin_notes = trim($_POST['admin_notes'] ?? '');


/* =========================================
   VALIDATE REQUEST ID
========================================= */

if ($request_id <= 0) {

    header(
        "Location: index.php?error=Invalid+request+ID"
    );

    exit();

}


/* =========================================
   VALIDATE STATUS
========================================= */

$allowed_statuses = [
    'pending',
    'reviewing',
    'quoted',
    'approved',
    'completed',
    'cancelled'
];


if (!in_array($status, $allowed_statuses, true)) {

    header(
        "Location: view.php?id=$request_id&error=Invalid+status"
    );

    exit();

}


/* =========================================
   CHECK REQUEST EXISTS
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM build_requests
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "i",
    $request_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$request = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if (!$request) {

    header(
        "Location: index.php?error=Build+request+not+found"
    );

    exit();

}


/* =========================================
   UPDATE REQUEST
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE build_requests
     SET
        status = ?,
        admin_notes = ?
     WHERE id = ?"
);


if (!$stmt) {

    header(
        "Location: view.php?id=$request_id&error=Database+error"
    );

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "ssi",
    $status,
    $admin_notes,
    $request_id
);


/* =========================================
   EXECUTE UPDATE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header(
        "Location: view.php?id=$request_id&success=Request+updated+successfully"
    );

    exit();

}


/* =========================================
   UPDATE FAILED
========================================= */

mysqli_stmt_close($stmt);

header(
    "Location: view.php?id=$request_id&error=Failed+to+update+request"
);

exit();

?>