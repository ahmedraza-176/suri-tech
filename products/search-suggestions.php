<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/connection.php';

$rawQuery = $_GET['q'] ?? '';

if (!is_string($rawQuery)) {
    http_response_code(400);
    echo json_encode(['error' => 'The search query is invalid.']);
    exit;
}

$query = trim($rawQuery);

if (!preg_match('//u', $query)) {
    http_response_code(400);
    echo json_encode(['error' => 'The search query is invalid.']);
    exit;
}

if (preg_match('/.{2}/us', $query) !== 1) {
    echo json_encode(['results' => []]);
    exit;
}

if (preg_match('/^(.{1,100})/us', $query, $matches) === 1) {
    $query = $matches[1];
}

$searchValue = '%' . $query . '%';

$stmt = $conn->prepare("
    SELECT
        p.id,
        p.name,
        p.slug,
        p.price,
        p.sale_price,
        c.name AS category_name,
        b.name AS brand_name,
        (
            SELECT pi.image
            FROM product_images pi
            WHERE pi.product_id = p.id
            ORDER BY COALESCE(pi.is_primary, 0) DESC, pi.id ASC
            LIMIT 1
        ) AS primary_image
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN brands b ON b.id = p.brand_id
    WHERE p.status IN ('available', 'out_of_stock')
      AND (
          p.name LIKE ?
          OR p.sku LIKE ?
          OR c.name LIKE ?
          OR b.name LIKE ?
      )
    ORDER BY p.featured DESC, p.created_at DESC
    LIMIT 6
");

if (!$stmt) {
    error_log('Product search suggestions prepare failed: ' . $conn->error);
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load product suggestions.']);
    exit;
}

$stmt->bind_param(
    'ssss',
    $searchValue,
    $searchValue,
    $searchValue,
    $searchValue
);

if (!$stmt->execute()) {
    error_log('Product search suggestions query failed: ' . $stmt->error);
    $stmt->close();
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load product suggestions.']);
    exit;
}

$result = $stmt->get_result();
$products = [];
$storeBase = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/E-commerce-store/products/search-suggestions.php')), '/\\');

while ($product = $result->fetch_assoc()) {
    $price = (float) $product['price'];
    $salePrice = (float) ($product['sale_price'] ?? 0);
    $displayPrice = $salePrice > 0 && $salePrice < $price
        ? $salePrice
        : $price;
    $image = trim((string) ($product['primary_image'] ?? ''));
    $slug = trim((string) ($product['slug'] ?? ''));
    $url = $storeBase . '/products/detail.php?id=' . (int) $product['id'];

    if ($slug !== '') {
        $url .= '&slug=' . rawurlencode($slug);
    }

    $products[] = [
        'name' => (string) $product['name'],
        'category' => (string) ($product['category_name'] ?? ''),
        'brand' => (string) ($product['brand_name'] ?? ''),
        'price' => 'Rs. ' . number_format($displayPrice, 0),
        'image' => $image !== ''
            ? $storeBase . '/uploads/products/' . rawurlencode($image)
            : '',
        'url' => $url,
    ];
}

$stmt->close();

echo json_encode(
    ['results' => $products],
    JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
);
