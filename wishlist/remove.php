<?php

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

require_once "../config/connection.php";

if (!isset($_SESSION['user_id'])) {
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $guestItems = $_SESSION['guest_wishlist'] ?? [];
    $guestWishlist = is_array($guestItems) ? array_map('intval', $guestItems) : [];
    $_SESSION['guest_wishlist'] = array_values(array_filter(
        $guestWishlist,
        static fn ($savedProductId) => $savedProductId !== $product_id
    ));
    $cookiePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/wishlist/remove.php')), '/') ?: '/';
    setcookie('store_guest_wishlist', json_encode($_SESSION['guest_wishlist']), [
        'expires' => time() + (30 * 24 * 60 * 60),
        'path' => $cookiePath,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    header("Location: index.php?success=Product+removed+from+your+wishlist");
    exit();
}

$wishlist_id = (int) ($_POST['wishlist_id'] ?? 0);
$user_id = (int) $_SESSION['user_id'];

if ($wishlist_id <= 0) {
    header("Location: index.php?error=Invalid+wishlist+item");
    exit();
}

$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM wishlist WHERE id = ? AND user_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "ii", $wishlist_id, $user_id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: index.php?success=Product+removed+from+wishlist");
    exit();
}

mysqli_stmt_close($stmt);
header("Location: index.php?error=Could+not+remove+this+product");
exit();
