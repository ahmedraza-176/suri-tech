
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/cart-quantity.php';

/*
|--------------------------------------------------------------------------
| RESPONSE HELPERS
|--------------------------------------------------------------------------
*/

function cartAddFailure(string $message, int $productId = 0): void
{
    $isAjax =
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => false,
            'message' => $message
        ]);

        exit();
    }

    header("Location: ../index.php?error=" . urlencode($message));
    exit();
}

function cartAddSuccess(
    string $message,
    int $cartCount,
    bool $checkoutIntent,
    int $productId
): void {
    $isAjax =
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => true,
            'message' => $message,
            'cart_count' => $cartCount,
            'product_id' => $productId,
            'product_url' => '../products/detail.php?id=' . $productId,
            'redirect' => $checkoutIntent
                ? '../checkout/details.php'
                : '../cart/index.php'
        ]);

        exit();
    }

    if ($checkoutIntent) {
        header("Location: ../checkout/details.php");
        exit();
    }

    header("Location: ../cart/index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| GET FORM DATA
|--------------------------------------------------------------------------
*/

$productId = (int) (
    $_POST['product_id']
    ?? $_GET['product_id']
    ?? 0
);

$requestedQuantity = (int) (
    $_POST['quantity']
    ?? $_GET['quantity']
    ?? 1
);

$checkoutIntent =
    (isset($_POST['checkout']) && $_POST['checkout'] == '1') ||
    (isset($_GET['checkout']) && $_GET['checkout'] == '1');

/*
|--------------------------------------------------------------------------
| VALIDATION
|--------------------------------------------------------------------------
*/

if ($productId <= 0) {
    cartAddFailure('Invalid product.');
}

if ($requestedQuantity <= 0) {
    cartAddFailure('Please select a valid quantity.', $productId);
}

if ($requestedQuantity > 100) {
    cartAddFailure('Maximum quantity allowed is 100.', $productId);
}

/*
|--------------------------------------------------------------------------
| CHECK PRODUCT
|--------------------------------------------------------------------------
*/

$productStmt = mysqli_prepare(
    $conn,
    "SELECT id, stock, status
     FROM products
     WHERE id = ?
     LIMIT 1"
);

if (!$productStmt) {
    error_log("Cart product prepare error: " . mysqli_error($conn));
    cartAddFailure('Something went wrong. Please try again.', $productId);
}

mysqli_stmt_bind_param($productStmt, "i", $productId);
mysqli_stmt_execute($productStmt);

$productResult = mysqli_stmt_get_result($productStmt);
$product = mysqli_fetch_assoc($productResult);

mysqli_stmt_close($productStmt);

if (!$product) {
    cartAddFailure('Product not found.', $productId);
}

/*
|--------------------------------------------------------------------------
| IMPORTANT: PRODUCT STATUS
|--------------------------------------------------------------------------
*/

if ($product['status'] !== 'available') {
    cartAddFailure('This product is currently unavailable.', $productId);
}

$stock = (int) $product['stock'];

if ($stock <= 0) {
    cartAddFailure('This product is out of stock.', $productId);
}

/*
|--------------------------------------------------------------------------
| GUEST CART
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {

    if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = [];
    }

    $currentQuantity = (int) (
        $_SESSION['guest_cart'][$productId] ?? 0
    );

    $quantityToAdd = calculateCartQuantityToAdd(
        $requestedQuantity,
        $currentQuantity,
        $checkoutIntent
    );

    $newQuantity = $currentQuantity + $quantityToAdd;

    if ($newQuantity > $stock) {
        cartAddFailure(
            "Only {$stock} units are available.",
            $productId
        );
    }

    if ($quantityToAdd > 0) {
        $_SESSION['guest_cart'][$productId] = $newQuantity;
    }

    if (empty($_SESSION['guest_cart'][$productId])) {
        unset($_SESSION['guest_cart'][$productId]);
    }

    $cartCount = array_sum($_SESSION['guest_cart']);

    cartAddSuccess(
        'Product added to cart successfully.',
        (int) $cartCount,
        $checkoutIntent,
        $productId
    );
}

/*
|--------------------------------------------------------------------------
| REGISTERED USER CART
|--------------------------------------------------------------------------
*/

$userId = (int) $_SESSION['user_id'];

try {

    mysqli_begin_transaction($conn);

    /*
    |--------------------------------------------------------------------------
    | LOCK AND CHECK PRODUCT STOCK
    |--------------------------------------------------------------------------
    */

    $productStmt = mysqli_prepare(
        $conn,
        "SELECT id, stock, status
         FROM products
         WHERE id = ?
         LIMIT 1
         FOR UPDATE"
    );

    if (!$productStmt) {
        throw new Exception('Unable to check product stock.');
    }

    mysqli_stmt_bind_param($productStmt, "i", $productId);
    mysqli_stmt_execute($productStmt);

    $productResult = mysqli_stmt_get_result($productStmt);
    $product = mysqli_fetch_assoc($productResult);

    mysqli_stmt_close($productStmt);

    if (!$product || $product['status'] !== 'available') {
        throw new Exception('This product is currently unavailable.');
    }

    $stock = (int) $product['stock'];

    if ($stock <= 0) {
        throw new Exception('This product is out of stock.');
    }

    /*
    |--------------------------------------------------------------------------
    | GET EXISTING CART
    |--------------------------------------------------------------------------
    */

    $cartStmt = mysqli_prepare(
        $conn,
        "SELECT id, quantity
         FROM cart
         WHERE user_id = ?
         AND product_id = ?
         LIMIT 1
         FOR UPDATE"
    );

    if (!$cartStmt) {
        throw new Exception('Unable to check your cart.');
    }

    mysqli_stmt_bind_param(
        $cartStmt,
        "ii",
        $userId,
        $productId
    );

    mysqli_stmt_execute($cartStmt);

    $cartResult = mysqli_stmt_get_result($cartStmt);
    $existingCart = mysqli_fetch_assoc($cartResult);

    mysqli_stmt_close($cartStmt);

    $currentQuantity = $existingCart
        ? (int) $existingCart['quantity']
        : 0;

    /*
    |--------------------------------------------------------------------------
    | CALCULATE QUANTITY
    |--------------------------------------------------------------------------
    */

    $quantityToAdd = calculateCartQuantityToAdd(
        $requestedQuantity,
        $currentQuantity,
        $checkoutIntent
    );

    $newQuantity = $currentQuantity + $quantityToAdd;

    if ($newQuantity > $stock) {
        throw new Exception(
            "Only {$stock} units are available."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT OR UPDATE CART
    |--------------------------------------------------------------------------
    */

    if ($quantityToAdd > 0) {

        if ($existingCart) {

            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE cart
                 SET quantity = ?
                 WHERE id = ?
                 AND user_id = ?"
            );

            if (!$updateStmt) {
                throw new Exception('Unable to update cart.');
            }

            $cartId = (int) $existingCart['id'];

            mysqli_stmt_bind_param(
                $updateStmt,
                "iii",
                $newQuantity,
                $cartId,
                $userId
            );

            if (!mysqli_stmt_execute($updateStmt)) {
                mysqli_stmt_close($updateStmt);
                throw new Exception('Unable to update cart.');
            }

            mysqli_stmt_close($updateStmt);

        } else {

            $insertStmt = mysqli_prepare(
                $conn,
                "INSERT INTO cart
                 (user_id, product_id, quantity)
                 VALUES (?, ?, ?)"
            );

            if (!$insertStmt) {
                throw new Exception('Unable to add product to cart.');
            }

            mysqli_stmt_bind_param(
                $insertStmt,
                "iii",
                $userId,
                $productId,
                $newQuantity
            );

            if (!mysqli_stmt_execute($insertStmt)) {
                mysqli_stmt_close($insertStmt);
                throw new Exception('Unable to add product to cart.');
            }

            mysqli_stmt_close($insertStmt);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET CART COUNT
    |--------------------------------------------------------------------------
    */

    $countStmt = mysqli_prepare(
        $conn,
        "SELECT COALESCE(SUM(quantity), 0) AS total
         FROM cart
         WHERE user_id = ?"
    );

    if (!$countStmt) {
        throw new Exception('Unable to calculate cart count.');
    }

    mysqli_stmt_bind_param($countStmt, "i", $userId);
    mysqli_stmt_execute($countStmt);

    $countResult = mysqli_stmt_get_result($countStmt);
    $countRow = mysqli_fetch_assoc($countResult);

    mysqli_stmt_close($countStmt);

    $cartCount = (int) ($countRow['total'] ?? 0);

    mysqli_commit($conn);

    cartAddSuccess(
        'Product added to cart successfully.',
        $cartCount,
        $checkoutIntent,
        $productId
    );

} catch (Throwable $e) {

    mysqli_rollback($conn);

    error_log("Cart add error: " . $e->getMessage());

    cartAddFailure(
        $e->getMessage(),
        $productId
    );
}
