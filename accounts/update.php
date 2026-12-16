<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";


/* =========================================
   ONLY POST REQUEST
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}


$user_id = (int) $_SESSION['user_id'];

$full_name = trim($_POST['full_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');


/* =========================================
   VALIDATION
========================================= */

if (empty($full_name)) {

    header(
        "Location: index.php?error=Full+name+is+required"
    );

    exit();
}


/* =========================================
   UPDATE USER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE users
     SET full_name = ?,
         phone = ?,
         address = ?
     WHERE id = ?
     LIMIT 1"
);


if (!$stmt) {

    header(
        "Location: index.php?error=Database+error"
    );

    exit();
}


mysqli_stmt_bind_param(
    $stmt,
    "sssi",
    $full_name,
    $phone,
    $address,
    $user_id
);


if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    /* Update session name too */

    $_SESSION['user_name'] = $full_name;

    header(
        "Location: index.php?success=Account+updated+successfully"
    );

    exit();

}


mysqli_stmt_close($stmt);


header(
    "Location: index.php?error=Failed+to+update+account"
);

exit();

?>