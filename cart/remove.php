
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';

/*
|--------------------------------------------------------------------------
| REDIRECT HELPER
|--------------------------------------------------------------------------
*/

function redirectTo($url)
{
    header("Location: " . $url);
    exit();
}

/*
|--------------------------------------------------------------------------
| ONLY POST REQUEST
|--------------------------------------------------------------------------
*/

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirectTo('../cart/index.php');
}

/*
|--------------------------------------------------------------------------
| CSRF CHECK
|--------------------------------------------------------------------------
*/

$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
$postedToken = (string) ($_POST['csrf_token'] ?? '');

if (
    $sessionToken === '' ||
    !hash_equals($sessionToken, $postedToken)
) {
    redirectTo('../cart/index.php?error=Session+expired.+Please+try+again');
}

/*
|--------------------------------------------------------------------------
| CHECK LOGIN STATUS
|--------------------------------------------------------------------------
*/

$isLoggedIn = isset($_SESSION['user_id']);

/*
|--------------------------------------------------------------------------
| GUEST CART REMOVE
|--------------------------------------------------------------------------
*/

if (!$isLoggedIn) {

    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($productId <= 0) {
        redirectTo('../cart/index.php?error=Invalid+cart+item');
    }

    if (
        !isset($_SESSION['guest_cart']) ||
        !is_array($_SESSION['guest_cart']) ||
        !array_key_exists($productId, $_SESSION['guest_cart'])
    ) {
        redirectTo('../cart/index.php?error=Item+was+not+found+in+your+cart');
    }

    unset($_SESSION['guest_cart'][$productId]);

    if (empty($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = [];
    }

    redirectTo('../cart/index.php?success=Product+removed+from+cart');
}

/*
|--------------------------------------------------------------------------
| REGISTERED USER CART REMOVE
|--------------------------------------------------------------------------
*/

$userId = (int) $_SESSION['user_id'];

$cartId = (int) ($_POST['cart_id'] ?? 0);

if ($cartId <= 0) {
    redirectTo('../cart/index.php?error=Invalid+cart+item');
}

/*
|--------------------------------------------------------------------------
| REMOVE ONLY THIS USER'S CART ITEM
|--------------------------------------------------------------------------
*/

try {

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM cart
         WHERE id = ?
           AND user_id = ?"
    );

    if (!$stmt) {
        throw new RuntimeException(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $cartId,
        $userId
    );

    $removed = mysqli_stmt_execute($stmt);

    $affectedRows = mysqli_stmt_affected_rows($stmt);

    mysqli_stmt_close($stmt);

    if (!$removed) {
        redirectTo('../cart/index.php?error=Could+not+remove+product');
    }

    if ($affectedRows > 0) {

        if (
            !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) {

            header('Content-Type: application/json; charset=utf-8');

            echo json_encode([
                'success' => true,
                'message' => 'Product removed'
            ]);

            exit();
        }

        redirectTo('../cart/index.php?success=Product+removed+from+cart');
    }

    redirectTo('../cart/index.php?error=Item+was+not+found+in+your+cart');

} catch (Throwable $exception) {

    error_log(
        'Remove from cart failed: ' . $exception->getMessage()
    );

    redirectTo('../cart/index.php?error=Could+not+remove+product');
}

?>
