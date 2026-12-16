<?php

session_start();
require_once __DIR__ . '/../config/connection.php';

header('Content-Type: application/json; charset=utf-8');

function wishlistToggleResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    wishlistToggleResponse(['success' => false, 'message' => 'Invalid request.'], 405);
}

$productId = (int) ($_POST['product_id'] ?? 0);
if ($productId <= 0) {
    wishlistToggleResponse(['success' => false, 'message' => 'Invalid product.'], 400);
}

$productStmt = $conn->prepare(
    "SELECT id FROM products WHERE id = ? AND status IN ('available', 'out_of_stock') LIMIT 1"
);
if (!$productStmt) {
    wishlistToggleResponse(['success' => false, 'message' => 'Could not update wishlist.'], 500);
}
$productStmt->bind_param('i', $productId);
$productStmt->execute();
$product = $productStmt->get_result()->fetch_assoc();
$productStmt->close();

if (!$product) {
    wishlistToggleResponse(['success' => false, 'message' => 'Product is not available.'], 404);
}

if (isset($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];
    $checkStmt = $conn->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
    if (!$checkStmt) {
        wishlistToggleResponse(['success' => false, 'message' => 'Could not update wishlist.'], 500);
    }
    $checkStmt->bind_param('ii', $userId, $productId);
    $checkStmt->execute();
    $saved = (bool) $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if ($saved) {
        $changeStmt = $conn->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1');
        $nextSaved = false;
    } else {
        $changeStmt = $conn->prepare('INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)');
        $nextSaved = true;
    }
    if (!$changeStmt) {
        wishlistToggleResponse(['success' => false, 'message' => 'Could not update wishlist.'], 500);
    }
    $changeStmt->bind_param('ii', $userId, $productId);
    $ok = $changeStmt->execute();
    $changeStmt->close();
    wishlistToggleResponse(['success' => $ok, 'saved' => $nextSaved]);
}

$guestItems = $_SESSION['guest_wishlist'] ?? [];
if (!is_array($guestItems)) {
    $guestItems = [];
}
if (!$guestItems && !empty($_COOKIE['store_guest_wishlist'])) {
    $cookieItems = json_decode((string) $_COOKIE['store_guest_wishlist'], true);
    if (is_array($cookieItems)) {
        $guestItems = $cookieItems;
    }
}
$guestWishlist = array_values(array_unique(array_filter(array_map('intval', $guestItems))));
$saved = in_array($productId, $guestWishlist, true);

if ($saved) {
    $guestWishlist = array_values(array_filter(
        $guestWishlist,
        static fn ($savedId) => $savedId !== $productId
    ));
    $nextSaved = false;
} else {
    $guestWishlist[] = $productId;
    $nextSaved = true;
}

$_SESSION['guest_wishlist'] = $guestWishlist;
$cookiePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/wishlist/toggle.php')), '/') ?: '/';
setcookie('store_guest_wishlist', json_encode($guestWishlist), [
    'expires' => time() + (30 * 24 * 60 * 60),
    'path' => $cookiePath,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);

wishlistToggleResponse(['success' => true, 'saved' => $nextSaved]);
