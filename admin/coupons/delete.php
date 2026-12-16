<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET COUPON ID
========================================= */

$coupon_id = intval($_GET['id'] ?? 0);

if ($coupon_id <= 0) {

    header("Location: index.php?error=Invalid+coupon+ID");
    exit();

}


/* =========================================
   CHECK COUPON EXISTS
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, code
     FROM coupons
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $coupon_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$coupon = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$coupon) {

    header("Location: index.php?error=Coupon+not+found");
    exit();

}


/* =========================================
   CHECK COUPON USAGE
========================================= */

$usage_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total_usage
     FROM coupon_usage
     WHERE coupon_id = ?"
);

mysqli_stmt_bind_param(
    $usage_stmt,
    "i",
    $coupon_id
);

mysqli_stmt_execute($usage_stmt);

$usage_result = mysqli_stmt_get_result($usage_stmt);

$usage_data = mysqli_fetch_assoc($usage_result);

mysqli_stmt_close($usage_stmt);

$total_usage = (int)$usage_data['total_usage'];


/* =========================================
   DON'T DELETE USED COUPON
========================================= */

if ($total_usage > 0) {

    header(
        "Location: index.php?error=This+coupon+cannot+be+deleted+because+it+has+already+been+used"
    );

    exit();

}


/* =========================================
   DELETE COUPON
========================================= */

$delete_stmt = mysqli_prepare(
    $conn,
    "DELETE FROM coupons
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $delete_stmt,
    "i",
    $coupon_id
);


if (mysqli_stmt_execute($delete_stmt)) {

    mysqli_stmt_close($delete_stmt);

    header(
        "Location: index.php?success=Coupon+deleted+successfully"
    );

    exit();

}


/* =========================================
   DELETE FAILED
========================================= */

mysqli_stmt_close($delete_stmt);

header(
    "Location: index.php?error=Failed+to+delete+coupon"
);

exit();

?>