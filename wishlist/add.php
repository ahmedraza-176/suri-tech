<?php

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

require_once "../config/connection.php";

$product_id = (int) ($_POST['product_id'] ?? 0);

if ($product_id <= 0) {
    header("Location: ../products/index.php?error=Invalid+product");
    exit();
}

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM products WHERE id = ? AND status IN ('available', 'out_of_stock') LIMIT 1"
);
mysqli_stmt_bind_param($check_stmt, "i", $product_id);
mysqli_stmt_execute($check_stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt));
mysqli_stmt_close($check_stmt);

if (!$product) {
    header("Location: ../products/index.php?error=Product+is+not+available");
    exit();
}

if (!isset($_SESSION['user_id'])) {
    if (empty($_SESSION['guest_wishlist']) || !is_array($_SESSION['guest_wishlist'])) {
        $_SESSION['guest_wishlist'] = [];
    }
    $guestWishlist = array_map('intval', $_SESSION['guest_wishlist']);
    if (!in_array($product_id, $guestWishlist, true)) {
        $_SESSION['guest_wishlist'][] = $product_id;
    }
    $cookiePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/wishlist/add.php')), '/') ?: '/';
    setcookie('store_guest_wishlist', json_encode($_SESSION['guest_wishlist']), [
        'expires' => time() + (30 * 24 * 60 * 60),
        'path' => $cookiePath,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    header("Location: index.php?success=Product+saved+to+your+wishlist");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$insert_stmt = mysqli_prepare(
    $conn,
    "INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)"
);
mysqli_stmt_bind_param($insert_stmt, "ii", $user_id, $product_id);

if (mysqli_stmt_execute($insert_stmt)) {
    mysqli_stmt_close($insert_stmt);
    header("Location: index.php?success=Product+saved+to+your+wishlist");
    exit();
}

mysqli_stmt_close($insert_stmt);
header("Location: index.php?error=Could+not+save+this+product");
exit();
