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

$code = strtoupper(trim($_POST['code'] ?? ''));

$discount_type = $_POST['discount_type'] ?? '';

$discount_value = trim($_POST['discount_value'] ?? '');

$minimum_order = trim($_POST['minimum_order'] ?? '0');

$usage_limit = trim($_POST['usage_limit'] ?? '');

$start_date = trim($_POST['start_date'] ?? '');

$end_date = trim($_POST['end_date'] ?? '');

$status = $_POST['status'] ?? 'active';


/* =========================================
   VALIDATE COUPON CODE
========================================= */

if ($code === '') {

    header(
        "Location: add.php?error=Coupon+code+is+required"
    );

    exit();

}


if (strlen($code) > 50) {

    header(
        "Location: add.php?error=Coupon+code+is+too+long"
    );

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

    header(
        "Location: add.php?error=Invalid+discount+type"
    );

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
    (float) $discount_value <= 0
) {

    header(
        "Location: add.php?error=Invalid+discount+value"
    );

    exit();

}

$discount_value = (float) $discount_value;


/* =========================================
   PERCENTAGE VALIDATION
========================================= */

if (
    $discount_type === 'percentage'
    &&
    $discount_value > 100
) {

    header(
        "Location: add.php?error=Percentage+discount+cannot+be+more+than+100"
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
    (float) $minimum_order < 0
) {

    header(
        "Location: add.php?error=Invalid+minimum+order"
    );

    exit();

}

$minimum_order = (float) $minimum_order;


/* =========================================
   VALIDATE USAGE LIMIT
========================================= */

if ($usage_limit !== '') {

    if (
        !ctype_digit($usage_limit)
        ||
        (int) $usage_limit <= 0
    ) {

        header(
            "Location: add.php?error=Invalid+usage+limit"
        );

        exit();

    }

    $usage_limit = (int) $usage_limit;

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
        "Location: add.php?error=Invalid+status"
    );

    exit();

}


/* =========================================
   CONVERT DATES
========================================= */

$start_datetime = null;
$end_datetime = null;


if ($start_date !== '') {

    $timestamp = strtotime($start_date);

    if ($timestamp === false) {

        header(
            "Location: add.php?error=Invalid+start+date"
        );

        exit();

    }

    $start_datetime = date(
        'Y-m-d H:i:s',
        $timestamp
    );

}


if ($end_date !== '') {

    $timestamp = strtotime($end_date);

    if ($timestamp === false) {

        header(
            "Location: add.php?error=Invalid+end+date"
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
        "Location: add.php?error=End+date+cannot+be+before+start+date"
    );

    exit();

}


/* =========================================
   CHECK DUPLICATE COUPON CODE
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM coupons
     WHERE code = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "s",
    $code
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$existing_coupon = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if ($existing_coupon) {

    header(
        "Location: add.php?error=Coupon+code+already+exists"
    );

    exit();

}


/* =========================================
   INSERT COUPON
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO coupons
    (
        code,
        discount_type,
        discount_value,
        minimum_order,
        usage_limit,
        used_count,
        start_date,
        end_date,
        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        0,
        ?,
        ?,
        ?
    )"
);


if (!$stmt) {

    header(
        "Location: add.php?error=Database+error"
    );

    exit();

}


/*
    usage_limit can be NULL,
    so we bind it as a variable.
*/

mysqli_stmt_bind_param(
    $stmt,
    "ssddisss",
    $code,
    $discount_type,
    $discount_value,
    $minimum_order,
    $usage_limit,
    $start_datetime,
    $end_datetime,
    $status
);


/* =========================================
   EXECUTE INSERT
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header(
        "Location: index.php?success=Coupon+added+successfully"
    );

    exit();

}


/* =========================================
   INSERT FAILED
========================================= */

mysqli_stmt_close($stmt);

header(
    "Location: add.php?error=Failed+to+add+coupon"
);

exit();

?>