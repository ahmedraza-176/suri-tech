<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

// =========================================
// ONLY POST REQUEST
// =========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php?error=Invalid+request");
    exit();
}

// =========================================
// GET BRAND ID AND ACTION
// =========================================

$brand_id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($brand_id <= 0) {
    header("Location: index.php?error=Invalid+brand+ID");
    exit();
}

if (!in_array($action, ['archive', 'restore'], true)) {
    header("Location: index.php?error=Invalid+action");
    exit();
}

// =========================================
// FETCH BRAND
// =========================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, status
     FROM brands
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $brand_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$brand = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// =========================================
// BRAND NOT FOUND
// =========================================

if (!$brand) {
    header("Location: index.php?error=Brand+not+found");
    exit();
}

// =========================================
// CHECK CURRENT STATUS
// =========================================

if ($action === 'archive') {

    if ($brand['status'] === 'inactive') {
        header(
            "Location: index.php?error=Brand+already+archived"
        );
        exit();
    }

    $new_status = 'inactive';

    $success_message = 'Brand archived successfully';

    $redirect_view = 'active';

} else {

    if ($brand['status'] === 'active') {
        header(
            "Location: index.php?error=Brand+already+active"
        );
        exit();
    }

    $new_status = 'active';

    $success_message = 'Brand restored successfully';

    $redirect_view = 'archived';
}

// =========================================
// UPDATE BRAND STATUS
// =========================================

$update_stmt = mysqli_prepare(
    $conn,
    "UPDATE brands
     SET status = ?
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $update_stmt,
    "si",
    $new_status,
    $brand_id
);

// =========================================
// EXECUTE
// =========================================

if (mysqli_stmt_execute($update_stmt)) {

    mysqli_stmt_close($update_stmt);

    header(
        "Location: index.php?view=" .
        $redirect_view .
        "&success=" .
        urlencode($success_message)
    );

    exit();
}

// =========================================
// FAILED
// =========================================

mysqli_stmt_close($update_stmt);

header(
    "Location: index.php?view=" .
    $redirect_view .
    "&error=" .
    urlencode("Failed to update brand status")
);

exit();

?>
