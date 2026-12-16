<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/connection.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? (int) $_SESSION['user_id'] : 0;
$items = [];
$subtotal = 0;

$guestCart = !$isLoggedIn && isset($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])
    ? $_SESSION['guest_cart']
    : [];

if ($isLoggedIn) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price,
                p.sale_price, p.stock, p.status,
                (SELECT pi.image FROM product_images pi
                 WHERE pi.product_id = p.id
                 ORDER BY COALESCE(pi.is_primary, 0) DESC LIMIT 1) AS image
         FROM cart c
         INNER JOIN products p ON p.id = c.product_id
         WHERE c.user_id = ?
         ORDER BY c.id DESC"
    );
} else {
    $ids = array_values(array_filter(array_map('intval', array_keys($guestCart)), fn($id) => $id > 0));
    $stmt = null;
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.id AS cart_id, p.id AS product_id, p.name, p.price,
                    p.sale_price, p.stock, p.status,
                    (SELECT pi.image FROM product_images pi
                     WHERE pi.product_id = p.id
                     ORDER BY COALESCE(pi.is_primary, 0) DESC LIMIT 1) AS image
             FROM products p WHERE p.id IN ($placeholders)"
        );
        if ($stmt) {
            $types = str_repeat('i', count($ids));
            mysqli_stmt_bind_param($stmt, $types, ...$ids);
        }
    }
}

if ($stmt) {
    if ($isLoggedIn) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $regularPrice = (float) ($row['price'] ?? 0);
        $salePrice = (float) ($row['sale_price'] ?? 0);
        $price = ($salePrice > 0 && $salePrice < $regularPrice) ? $salePrice : $regularPrice;
        $quantity = $isLoggedIn
            ? (int) $row['quantity']
            : (int) ($guestCart[(int) $row['product_id']] ?? 0);
        $subtotal += $price * $quantity;

        $image = trim((string) ($row['image'] ?? ''));
        if ($image !== '' && !preg_match('~^(https?:)?//~i', $image)) {
            $baseName = basename(str_replace('\\', '/', $image));
            $projectRoot = realpath(__DIR__ . '/..');
            $candidates = [
                ltrim(preg_replace('~^/?E-commerce-store/~i', '', str_replace('\\', '/', $image)), '/'),
                'uploads/products/' . $baseName,
                'uploads/' . $baseName,
                'images/products/' . $baseName,
                'images/' . $baseName,
            ];
            $resolvedImage = '';
            foreach ($candidates as $candidate) {
                $filePath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate);
                if ($projectRoot && is_file($filePath)) {
                    $resolvedImage = '/E-commerce-store/' . $candidate;
                    break;
                }
            }
            $image = $resolvedImage;
        }

        $items[] = [
            'cart_id' => (int) $row['cart_id'],
            'product_id' => (int) $row['product_id'],
            'name' => (string) $row['name'],
            'quantity' => $quantity,
            'stock' => (int) $row['stock'],
            'price' => $price,
            'image' => $image,
        ];
    }
    mysqli_stmt_close($stmt);
}

echo json_encode([
    'loggedIn' => $isLoggedIn,
    'items' => $items,
    'subtotal' => $subtotal,
]);
