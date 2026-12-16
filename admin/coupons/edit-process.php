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

$coupon_id = intval($_POST['coupon_id'] ?? 0);

$code = strtoupper(trim($_POST['code'] ?? ''));

$discount_type = $_POST['discount_type'] ?? '';

$discount_value = trim($_POST['discount_value'] ?? '');

$minimum_order = trim($_POST['minimum_order'] ?? '0');

$usage_limit = trim($_POST['usage_limit'] ?? '');

$start_date = trim($_POST['start_date'] ?? '');

$end_date = trim($_POST['end_date'] ?? '');

$status = $_POST['status'] ?? 'active';


/* =========================================
   VALIDATE COUPON ID
========================================= */

if ($coupon_id <= 0) {

    header("Location: index.php?error=Invalid+coupon+ID");
    exit();

}


/* =========================================
   CHECK COUPON EXISTS
========================================= */

$check_coupon = mysqli_prepare(
    $conn,
    "SELECT id, used_count
     FROM coupons
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_coupon,
    "i",
    $coupon_id
);

mysqli_stmt_execute($check_coupon);

$check_result = mysqli_stmt_get_result($check_coupon);

$existing_coupon = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_coupon);


if (!$existing_coupon) {

    header("Location: index.php?error=Coupon+not+found");
    exit();

}


/* =========================================
   VALIDATE COUPON CODE
========================================= */

if ($code === '') {

    header("Location: edit.php?id=$coupon_id&error=Coupon+code+is+required");
    exit();

}


if (strlen($code) > 50) {

    header("Location: edit.php?id=$coupon_id&error=Coupon+code+is+too+long");
    exit();

}


/* =========================================
   VALIDATE DISCOUNT TYPE
========================================= */

$allowed_discount_types = [
    'percentage',
    'fixed'
];

if (!in_array($discount_type, $allowed_discount_types, true)) {

    header("Location: edit.php?id=$coupon_id&error=Invalid+discount+type");
    exit();

}


/* =========================================
   VALIDATE DISCOUNT VALUE
========================================= */

if (
    $discount_value === ''
    ||
    !is_numeric($discount_value)
    ||
    (float)$discount_value <= 0
) {

    header("Location: edit.php?id=$coupon_id&error=Invalid+discount+value");
    exit();

}

$discount_value = (float)$discount_value;


/* =========================================
   PERCENTAGE VALIDATION
========================================= */

if (
    $discount_type === 'percentage'
    &&
    $discount_value > 100
) {

    header(
        "Location: edit.php?id=$coupon_id&error=Percentage+discount+cannot+be+more+than+100"
    );

    exit();

}


/* =========================================
   VALIDATE MINIMUM ORDER
========================================= */

if (
    $minimum_order === ''
    ||
    !is_numeric($minimum_order)
    ||
    (float)$minimum_order < 0
) {

    header(
        "Location: edit.php?id=$coupon_id&error=Invalid+minimum+order"
    );

    exit();

}

$minimum_order = (float)$minimum_order;


/* =========================================
   VALIDATE USAGE LIMIT
========================================= */

if ($usage_limit !== '') {

    if (
        !ctype_digit($usage_limit)
        ||
        (int)$usage_limit <= 0
    ) {

        header(
            "Location: edit.php?id=$coupon_id&error=Invalid+usage+limit"
        );

        exit();

    }

    $usage_limit = (int)$usage_limit;

    /*
       Usage limit cannot be smaller
       than already used count.
    */

    if ($usage_limit < (int)$existing_coupon['used_count']) {

        header(
            "Location: edit.php?id=$coupon_id&error=Usage+limit+cannot+be+less+than+used+count"
        );

        exit();

    }

} else {

    $usage_limit = null;

}


/* =========================================
   VALIDATE STATUS
========================================= */

$allowed_statuses = [
    'active',
    'inactive'
];

if (!in_array($status, $allowed_statuses, true)) {

    header(
        "Location: edit.php?id=$coupon_id&error=Invalid+status"
    );

    exit();

}


/* =========================================
   CONVERT START DATE
========================================= */

$start_datetime = null;

if ($start_date !== '') {

    $timestamp = strtotime($start_date);

    if ($timestamp === false) {

        header(
            "Location: edit.php?id=$coupon_id&error=Invalid+start+date"
        );

        exit();

    }

    $start_datetime = date(
        'Y-m-d H:i:s',
        $timestamp
    );

}


/* =========================================
   CONVERT END DATE
========================================= */

$end_datetime = null;

if ($end_date !== '') {

    $timestamp = strtotime($end_date);

    if ($timestamp === false) {

        header(
            "Location: edit.php?id=$coupon_id&error=Invalid+end+date"
        );

        exit();

    }

    $end_datetime = date(
        'Y-m-d H:i:s',
        $timestamp
    );

}


/* =========================================
   CHECK DATE RANGE
========================================= */

if (
    $start_datetime !== null
    &&
    $end_datetime !== null
    &&
    strtotime($end_datetime) < strtotime($start_datetime)
) {

    header(
        "Location: edit.php?id=$coupon_id&error=End+date+cannot+be+before+start+date"
    );

    exit();

}


/* =========================================
   CHECK DUPLICATE COUPON CODE
========================================= */

$duplicate_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM coupons
     WHERE code = ?
     AND id != ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $duplicate_stmt,
    "si",
    $code,
    $coupon_id
);

mysqli_stmt_execute($duplicate_stmt);

$duplicate_result = mysqli_stmt_get_result($duplicate_stmt);

$duplicate_coupon = mysqli_fetch_assoc($duplicate_result);

mysqli_stmt_close($duplicate_stmt);


if ($duplicate_coupon) {

    header(
        "Location: edit.php?id=$coupon_id&error=Coupon+code+already+exists"
    );

    exit();

}


/* =========================================
   UPDATE COUPON
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE coupons
     SET
        code = ?,
        discount_type = ?,
        discount_value = ?,
        minimum_order = ?,
        usage_limit = ?,
        start_date = ?,
        end_date = ?,
        status = ?
     WHERE id = ?"
);


if (!$stmt) {

    header(
        "Location: edit.php?id=$coupon_id&error=Database+error"
    );

    exit();

}


/*
    usage_limit can be NULL.
*/

mysqli_stmt_bind_param(
    $stmt,
    "ssddisssi",
    $code,
    $discount_type,
    $discount_value,
    $minimum_order,
    $usage_limit,
    $start_datetime,
    $end_datetime,
    $status,
    $coupon_id
);


/* =========================================
   EXECUTE UPDATE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header(
        "Location: index.php?success=Coupon+updated+successfully"
    );

    exit();

}


/* =========================================
   UPDATE FAILED
========================================= */

mysqli_stmt_close($stmt);

header(
    "Location: edit.php?id=$coupon_id&error=Failed+to+update+coupon"
);

exit();

?>