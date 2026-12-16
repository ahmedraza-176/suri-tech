<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

// =========================================
// GET CATEGORY ID
// =========================================

$category_id = (int) ($_GET['id'] ?? 0);

if ($category_id <= 0) {
    header("Location: index.php?error=Invalid+category+ID");
    exit();
}

// =========================================
// FETCH CATEGORY
// =========================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, status
     FROM categories
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $category_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$category = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$category) {
    header("Location: index.php?error=Category+not+found");
    exit();
}

// =========================================
// CHECK ALREADY ARCHIVED
// =========================================

if ($category['status'] === 'inactive') {
    header("Location: index.php?error=Category+is+already+archived");
    exit();
}

// =========================================
// ARCHIVE CATEGORY
// =========================================

$archive_stmt = mysqli_prepare(
    $conn,
    "UPDATE categories
     SET status = 'inactive'
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $archive_stmt,
    "i",
    $category_id
);

if (mysqli_stmt_execute($archive_stmt)) {

    mysqli_stmt_close($archive_stmt);

    header(
        "Location: index.php?success=" .
        urlencode("Category archived successfully")
    );

    exit();
}

// =========================================
// ARCHIVE FAILED
// =========================================

mysqli_stmt_close($archive_stmt);

header(
    "Location: index.php?error=" .
    urlencode("Failed to archive category")
);

exit();

?>
