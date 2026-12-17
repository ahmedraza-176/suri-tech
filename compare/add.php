
<?php

session_start();

require_once __DIR__ . '/../config/connection.php';

/* =========================================
   ONLY POST REQUEST ALLOWED
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

/* =========================================
   PRODUCT ID VALIDATION
========================================= */

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if (!$productId || $productId <= 0) {
    header("Location: ../index.php");
    exit;
}

/* =========================================
   CHECK PRODUCT EXISTS
========================================= */

$stmt = $conn->prepare("
    SELECT id
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $productId);
$stmt->execute();

$result = $stmt->get_result();
$product = $result->fetch_assoc();

$stmt->close();

if (!$product) {
    header("Location: ../index.php");
    exit;
}

/* =========================================
   CREATE COMPARE SESSION
========================================= */

if (!isset($_SESSION['compare_products'])) {
    $_SESSION['compare_products'] = [];
}

/* =========================================
   CHECK DUPLICATE PRODUCT
========================================= */
if (in_array($productId, $_SESSION['compare_products'])) {

    $status = 'exists';

} elseif (count($_SESSION['compare_products']) >= 4) {

    $status = 'limit';

} else {

    $_SESSION['compare_products'][] = $productId;

    $status = 'added';
}

/* Redirect to compare page */

header("Location: index.php");
exit;

/* =========================================
   REDIRECT BACK TO PRODUCT PAGE
========================================= */

header(
    "Location: ../products/detail.php?id=" .
    $productId . "&compare=" . $status
);

exit;
