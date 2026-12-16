
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/config/connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection failed.");
}

/*
|--------------------------------------------------------------------------
| STORE SETTINGS
|--------------------------------------------------------------------------
*/

$storeBase = '/E-commerce-store';

$productImageFolder = $storeBase . '/uploads/products/';

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function orderEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| PRODUCT IMAGE URL
|--------------------------------------------------------------------------
*/

function getProductImageURL($image, $productImageFolder) {

    $image = trim((string)$image);

    if ($image === '') {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $image)) {
        return $image;
    }

    $filename = basename($image);

    return $productImageFolder . rawurlencode($filename);
}

/*
|--------------------------------------------------------------------------
| PRODUCT DETAIL URL
|--------------------------------------------------------------------------
*/

function getProductDetailURL($productId, $slug, $storeBase) {

    $url = $storeBase . '/products/detail.php?id=' . (int)$productId;

    if (!empty($slug)) {
        $url .= '&slug=' . urlencode($slug);
    }

    return $url;
}

/*
|--------------------------------------------------------------------------
| GET ORDERS
|--------------------------------------------------------------------------
*/

$userId = (int)$_SESSION['user_id'];

$orders = [];

if (isset($_GET['order']) && (int)$_GET['order'] > 0) {

    $orderId = (int)$_GET['order'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM orders
         WHERE id = ? AND user_id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        die("Unable to prepare order query.");
    }

    mysqli_stmt_bind_param($stmt, "ii", $orderId, $userId);

} else {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT *
         FROM orders
         WHERE user_id = ?
         ORDER BY id DESC"
    );

    if (!$stmt) {
        die("Unable to prepare order query.");
    }

    mysqli_stmt_bind_param($stmt, "i", $userId);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

while ($row = mysqli_fetch_assoc($result)) {
    $orders[] = $row;
}

mysqli_stmt_close($stmt);

/*
|--------------------------------------------------------------------------
| ORDER STATUS CLASS
|--------------------------------------------------------------------------
*/

function orderStatusClass($status) {

    $status = strtolower(trim((string)$status));

    $classes = [
        'pending'    => 'pending',
        'confirmed'  => 'confirmed',
        'processing' => 'processing',
        'shipped'    => 'shipped',
        'delivered'  => 'delivered',
        'completed'  => 'delivered',
        'cancelled'  => 'cancelled'
    ];

    return $classes[$status] ?? 'pending';
}

/*
|--------------------------------------------------------------------------
| GET ORDER ITEMS
|--------------------------------------------------------------------------
*/

function getOrderItems($conn, $orderId) {

    $items = [];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            oi.id,
            oi.product_id,
            oi.product_name,
            oi.price,
            oi.quantity,
            oi.subtotal,

            p.slug AS product_slug,

            (
                SELECT pi.image
                FROM product_images pi
                WHERE pi.product_id = oi.product_id
                ORDER BY pi.is_primary DESC, pi.id ASC
                LIMIT 1
            ) AS product_image

        FROM order_items oi

        LEFT JOIN products p
            ON p.id = oi.product_id

        WHERE oi.order_id = ?

        ORDER BY oi.id DESC"
    );

    if (!$stmt) {
        return $items;
    }

    mysqli_stmt_bind_param($stmt, "i", $orderId);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $items[] = $row;
    }

    mysqli_stmt_close($stmt);

    return $items;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Orders - Suri's Tech</title>

<style>

/* =========================================
   GLOBAL
========================================= */

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f7fb;
    color: #172033;
}

/* =========================================
   MAIN CONTAINER
========================================= */

.orders-container {
    max-width: 1200px;
    width: 100%;
    margin: 40px auto;
    padding: 20px;
}

.page-title {
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 8px;
}

.page-description {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 25px;
}

/* =========================================
   ORDER CARD
========================================= */

.order-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-bottom: 25px;
    overflow: hidden;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    padding: 20px;
    background: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
}

.order-header h3 {
    font-size: 18px;
    margin-bottom: 6px;
}

.order-header p {
    color: #64748b;
    font-size: 13px;
}

/* =========================================
   STATUS
========================================= */

.status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: bold;
    text-transform: capitalize;
}

.pending {
    background: #fef3c7;
    color: #92400e;
}

.confirmed {
    background: #dcfce7;
    color: #15803d;
}

.processing {
    background: #dbeafe;
    color: #1d4ed8;
}

.shipped {
    background: #ede9fe;
    color: #6d28d9;
}

.delivered {
    background: #dcfce7;
    color: #15803d;
}

.cancelled {
    background: #fee2e2;
    color: #b91c1c;
}

/* =========================================
   ORDER BODY
========================================= */

.order-body {
    padding: 20px;
}

/* =========================================
   PRODUCTS TABLE
========================================= */

.products-table {
    width: 100%;
    border-collapse: collapse;
}

.products-table th,
.products-table td {
    padding: 13px 10px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

.products-table th {
    font-size: 13px;
    color: #64748b;
    background: #f8fafc;
}

/* =========================================
   PRODUCT INFO
========================================= */

.product-info {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 200px;
}

/* =========================================
   PRODUCT IMAGE
========================================= */

.product-image {
    width: 65px;
    height: 65px;
    object-fit: contain;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #fff;
    padding: 4px;
    transition: border-color 0.2s ease, transform 0.2s ease;
}

.product-image-link {
    display: block;
    flex-shrink: 0;
    text-decoration: none;
}

.product-image-link:hover .product-image {
    border-color: #2563eb;
    transform: scale(1.04);
}

/* =========================================
   IMAGE PLACEHOLDER
========================================= */

.image-placeholder {
    width: 65px;
    height: 65px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    color: #64748b;
    font-size: 11px;
    flex-shrink: 0;
}

/* =========================================
   PRODUCT TITLE
========================================= */

.product-name {
    font-weight: 600;
    font-size: 14px;
    line-height: 1.5;
}

.product-title-link {
    color: #172033;
    text-decoration: none;
    transition: color 0.2s ease;
}

.product-title-link:hover {
    color: #2563eb;
    text-decoration: underline;
}

/* =========================================
   ORDER TOTAL
========================================= */

.order-total {
    display: flex;
    justify-content: flex-end;
    padding-top: 18px;
    font-size: 18px;
    font-weight: bold;
    color: #172033;
}

/* =========================================
   EMPTY ORDERS
========================================= */

.empty-orders {
    background: #fff;
    padding: 50px 20px;
    text-align: center;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
}

.empty-orders h3 {
    margin-bottom: 10px;
}

.empty-orders p {
    color: #64748b;
}

/* =========================================
   RESPONSIVE
========================================= */

@media(max-width: 700px) {

    .orders-container {
        padding: 12px;
        margin: 20px auto;
    }

    .page-title {
        font-size: 24px;
    }

    .products-table thead {
        display: none;
    }

    .products-table,
    .products-table tbody,
    .products-table tr,
    .products-table td {
        display: block;
        width: 100%;
    }

    .products-table tr {
        padding: 12px 0;
        border-bottom: 1px solid #e5e7eb;
    }

    .products-table td {
        border: none;
        padding: 7px 0;
    }

    .products-table td:not(:first-child)::before {
        content: attr(data-label) ": ";
        font-weight: bold;
    }

    .order-total {
        font-size: 16px;
    }

}

/* =========================================
   DARK THEME SUPPORT - MY ORDERS
========================================= */

/* Light Theme */

.orders-container {
    color: var(--text-primary, #172033);
}

.order-card,
.empty-orders {
    background: var(--card-bg, #ffffff);
    border-color: var(--border-color, #e5e7eb);
}

.order-header,
.products-table th {
    background: var(--surface-bg, #f8fafc);
    border-color: var(--border-color, #e5e7eb);
}

.order-header h3,
.page-title,
.order-total,
.product-title-link {
    color: var(--text-primary, #172033);
}

.page-description,
.order-header p,
.products-table th {
    color: var(--text-secondary, #64748b);
}

.products-table td {
    border-color: var(--border-color, #e5e7eb);
}

.product-image {
    background: var(--card-bg, #ffffff);
    border-color: var(--border-color, #e5e7eb);
}

.image-placeholder {
    background: var(--surface-bg, #f1f5f9);
    border-color: var(--border-color, #e5e7eb);
    color: var(--text-secondary, #64748b);
}

/* Dark Theme */

html.dark body,
body.dark {
    background: #0b1220;
    color: #e5e7eb;
}

html.dark .orders-container,
body.dark .orders-container {
    color: #e5e7eb;
}

html.dark .order-card,
html.dark .empty-orders,
body.dark .order-card,
body.dark .empty-orders {
    background: #111c2e;
    border-color: #263449;
}

html.dark .order-header,
html.dark .products-table th,
body.dark .order-header,
body.dark .products-table th {
    background: #172438;
    border-color: #263449;
}

html.dark .page-title,
html.dark .order-header h3,
html.dark .order-total,
html.dark .product-title-link,
body.dark .page-title,
body.dark .order-header h3,
body.dark .order-total,
body.dark .product-title-link {
    color: #f1f5f9;
}

html.dark .page-description,
html.dark .order-header p,
html.dark .products-table th,
html.dark .empty-orders p,
body.dark .page-description,
body.dark .order-header p,
body.dark .products-table th,
body.dark .empty-orders p {
    color: #a7b4c7;
}

html.dark .products-table td,
body.dark .products-table td {
    border-color: #263449;
    color: #e5e7eb;
}

html.dark .product-image,
body.dark .product-image {
    background: #ffffff;
    border-color: #334155;
}

html.dark .image-placeholder,
body.dark .image-placeholder {
    background: #1e293b;
    border-color: #334155;
    color: #cbd5e1;
}

html.dark .product-title-link:hover,
body.dark .product-title-link:hover {
    color: #60a5fa;
}

/* Smooth Theme Transition */

.order-card,
.order-header,
.products-table th,
.products-table td,
.empty-orders,
.product-image,
.image-placeholder {
    transition:
        background-color 0.25s ease,
        color 0.25s ease,
        border-color 0.25s ease;
}

</style>

</head>

<body>

<?php include __DIR__ . '/partials-frontend/partials/header.php'; ?>

<main class="orders-container">

    <h1 class="page-title">
        My Orders
    </h1>

    <p class="page-description">
        View your orders and purchased products.
    </p>

    <?php if (empty($orders)): ?>

        <div class="empty-orders">

            <h3>No Orders Found</h3>

            <p>You have not placed any orders yet.</p>

        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <?php
            $orderItems = getOrderItems(
                $conn,
                (int)$order['id']
            );
            ?>

            <div class="order-card">

                <!-- ORDER HEADER -->

                <div class="order-header">

                    <div>

                        <h3>
                            Order #<?= (int)$order['id']; ?>
                        </h3>

                        <p>
                            <?= !empty($order['created_at'])
                                ? orderEscape(date(
                                    'd M Y',
                                    strtotime($order['created_at'])
                                ))
                                : 'Date unavailable'; ?>
                        </p>

                    </div>

                    <!-- ADMIN UPDATED ORDER STATUS -->

                    <span class="status <?= orderStatusClass($order['order_status'] ?? 'pending'); ?>">

                        <?= orderEscape(ucfirst($order['order_status'] ?? 'Pending')); ?>

                    </span>

                </div>

                <!-- ORDER BODY -->

                <div class="order-body">

                    <?php if (empty($orderItems)): ?>

                        <p>No products found for this order.</p>

                    <?php else: ?>

                        <table class="products-table">

                            <thead>

                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($orderItems as $item): ?>

                                    <?php

                                    $imageURL = getProductImageURL(
                                        $item['product_image'] ?? '',
                                        $productImageFolder
                                    );

                                    $productURL = getProductDetailURL(
                                        $item['product_id'],
                                        $item['product_slug'] ?? '',
                                        $storeBase
                                    );

                                    ?>

                                    <tr>

                                        <!-- PRODUCT IMAGE AND TITLE -->

                                        <td>

                                            <div class="product-info">

                                                <?php if ($imageURL !== ''): ?>

                                                    <a
                                                        href="<?= orderEscape($productURL); ?>"
                                                        class="product-image-link"
                                                        title="View Product"
                                                    >

                                                        <img
                                                            src="<?= orderEscape($imageURL); ?>"
                                                            alt="<?= orderEscape($item['product_name']); ?>"
                                                            class="product-image"
                                                            loading="lazy"
                                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                                        >

                                                        <div
                                                            class="image-placeholder"
                                                            style="display:none;"
                                                        >
                                                            IMG
                                                        </div>

                                                    </a>

                                                <?php else: ?>

                                                    <a
                                                        href="<?= orderEscape($productURL); ?>"
                                                        class="product-image-link"
                                                        title="View Product"
                                                    >

                                                        <div class="image-placeholder">
                                                            IMG
                                                        </div>

                                                    </a>

                                                <?php endif; ?>

                                                <!-- CLICKABLE PRODUCT TITLE -->

                                                <a
                                                    href="<?= orderEscape($productURL); ?>"
                                                    class="product-name product-title-link"
                                                >

                                                    <?= orderEscape($item['product_name']); ?>

                                                </a>

                                            </div>

                                        </td>

                                        <!-- PRICE -->

                                        <td data-label="Price">

                                            Rs.
                                            <?= number_format(
                                                (float)$item['price'],
                                                2
                                            ); ?>

                                        </td>

                                        <!-- QUANTITY -->

                                        <td data-label="Quantity">

                                            <?= (int)$item['quantity']; ?>

                                        </td>

                                        <!-- SUBTOTAL -->

                                        <td data-label="Subtotal">

                                            Rs.
                                            <?= number_format(
                                                (float)$item['subtotal'],
                                                2
                                            ); ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    <?php endif; ?>

                    <!-- ORDER TOTAL -->

                    <div class="order-total">

                        Total:

                        &nbsp;

                        Rs.
                        <?= number_format(
                            (float)($order['total_amount'] ?? 0),
                            2
                        ); ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/partials-frontend/partials/footer.php'; ?>

</body>

</html>
