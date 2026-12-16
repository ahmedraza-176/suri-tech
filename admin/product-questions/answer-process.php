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

$question_id = intval($_POST['question_id'] ?? 0);

$answer = trim($_POST['answer'] ?? '');


/* =========================================
   VALIDATE QUESTION ID
========================================= */

if ($question_id <= 0) {

    header(
        "Location: index.php?error=Invalid+question+ID"
    );

    exit();

}


/* =========================================
   VALIDATE ANSWER
========================================= */

if ($answer === '') {

    header(
        "Location: answer.php?id=" . $question_id .
        "&error=Answer+is+required"
    );

    exit();

}


/* =========================================
   CHECK QUESTION EXISTS
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM product_questions
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "i",
    $question_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$question = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if (!$question) {

    header(
        "Location: index.php?error=Question+not+found"
    );

    exit();

}


/* =========================================
   UPDATE ANSWER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE product_questions
     SET
        answer = ?,
        status = 'answered'
     WHERE id = ?"
);


if (!$stmt) {

    header(
        "Location: answer.php?id=" . $question_id .
        "&error=Database+error"
    );

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "si",
    $answer,
    $question_id
);


/* =========================================
   EXECUTE UPDATE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header(
        "Location: index.php?success=Answer+saved+successfully"
    );

    exit();

}


/* =========================================
   UPDATE FAILED
========================================= */

mysqli_stmt_close($stmt);

header(
    "Location: answer.php?id=" . $question_id .
    "&error=Failed+to+save+answer"
);

exit();

?>