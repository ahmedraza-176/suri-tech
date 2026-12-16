
<?php

session_start();

require_once __DIR__ . '/../config/connection.php';

/*
|--------------------------------------------------------------------------
| REDIRECT HELPER
|--------------------------------------------------------------------------
*/

function updateCartRedirect(string $message, string $type = 'error'): void
{
    header(
        "Location: index.php?" . $type . "=" . urlencode($message)
    );
    exit();
}

/*
|--------------------------------------------------------------------------
| POST REQUEST CHECK
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    updateCartRedirect('Invalid request');
}

/*
|--------------------------------------------------------------------------
| CSRF VALIDATION
|--------------------------------------------------------------------------
*/

$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    updateCartRedirect('Invalid security token. Please try again.');
}

/*
|--------------------------------------------------------------------------
| GET DATA
|--------------------------------------------------------------------------
*/

$quantity = (int) ($_POST['quantity'] ?? 0);

$isLoggedIn = isset($_SESSION['user_id']);

$cartId = (int) ($_POST['cart_id'] ?? 0);
$productId = (int) ($_POST['product_id'] ?? 0);

if ($quantity <= 0) {
    updateCartRedirect('Please enter a valid quantity.');
}

/*
|--------------------------------------------------------------------------
| GUEST CART UPDATE
|--------------------------------------------------------------------------
*/

if (!$isLoggedIn) {

    if ($productId <= 0) {
        updateCartRedirect('Invalid product.');
    }

    if (
        !isset($_SESSION['guest_cart']) ||
        !is_array($_SESSION['guest_cart']) ||
        !isset($_SESSION['guest_cart'][$productId])
    ) {
        updateCartRedirect('Cart item not found.');
    }

    /*
    |--------------------------------------------------------------------------
    | CHECK PRODUCT STOCK
    |--------------------------------------------------------------------------
    */

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, stock, status
         FROM products
         WHERE id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        updateCartRedirect('Unable to check product stock.');
    }

    mysqli_stmt_bind_param($stmt, "i", $productId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $item = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$item) {
        unset($_SESSION['guest_cart'][$productId]);
        updateCartRedirect('Product not found.');
    }

    if ($item['status'] !== 'available') {
        updateCartRedirect('Product is not available.');
    }

    $stock = (int) $item['stock'];

    if ($stock <= 0) {
        updateCartRedirect('Product is out of stock.');
    }

    /*
    |--------------------------------------------------------------------------
    | LIMIT QUANTITY TO STOCK
    |--------------------------------------------------------------------------
    */

    if ($quantity > $stock) {
        $quantity = $stock;
    }

    $_SESSION['guest_cart'][$productId] = $quantity;

    updateCartRedirect('Cart updated successfully.', 'success');
}

/*
|--------------------------------------------------------------------------
| REGISTERED USER CART UPDATE
|--------------------------------------------------------------------------
*/

$userId = (int) $_SESSION['user_id'];

if ($cartId <= 0) {
    updateCartRedirect('Invalid cart item.');
}

/*
|--------------------------------------------------------------------------
| CHECK CART ITEM + STOCK
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        c.id,
        p.stock,
        p.status
     FROM cart c
     INNER JOIN products p ON c.product_id = p.id
     WHERE c.id = ?
       AND c.user_id = ?
     LIMIT 1"
);

if (!$stmt) {
    updateCartRedirect('Unable to check your cart.');
}

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $cartId,
    $userId
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$item = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$item) {
    updateCartRedirect('Cart item not found.');
}

if ($item['status'] !== 'available') {
    updateCartRedirect('Product is not available.');
}

$stock = (int) $item['stock'];

if ($stock <= 0) {
    updateCartRedirect('Product is out of stock.');
}

if ($quantity > $stock) {
    $quantity = $stock;
}

/*
|--------------------------------------------------------------------------
| UPDATE DATABASE CART
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $conn,
    "UPDATE cart
     SET quantity = ?
     WHERE id = ?
       AND user_id = ?
     LIMIT 1"
);

if (!$stmt) {
    updateCartRedirect('Unable to update your cart.');
}

mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $quantity,
    $cartId,
    $userId
);

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    if (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => true,
            'message' => 'Cart updated successfully'
        ]);

        exit();
    }

    updateCartRedirect('Cart updated successfully.', 'success');
}

mysqli_stmt_close($stmt);

updateCartRedirect('Failed to update cart.');

?>
