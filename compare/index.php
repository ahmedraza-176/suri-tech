
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';

/* =========================================
   HELPER FUNCTION
========================================= */

function compareEscape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION['compare_csrf'])) {
    $_SESSION['compare_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['compare_csrf'];

/* =========================================
   REMOVE / CLEAR PRODUCTS
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($csrfToken, $postedToken)) {
        die('Invalid request. Please refresh the page.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'remove') {

        $removeId = filter_input(
            INPUT_POST,
            'product_id',
            FILTER_VALIDATE_INT
        );

        if ($removeId && $removeId > 0) {

            $_SESSION['compare_products'] = array_values(
                array_filter(
                    $_SESSION['compare_products'] ?? [],
                    fn($id) => (int)$id !== (int)$removeId
                )
            );
        }

    } elseif ($action === 'clear') {

        $_SESSION['compare_products'] = [];

    }

    header('Location: index.php');
    exit;
}

/* =========================================
   GET COMPARE PRODUCT IDS
========================================= */

$compareIds = array_values(
    array_unique(
        array_filter(
            array_map(
                'intval',
                $_SESSION['compare_products'] ?? []
            ),
            fn($id) => $id > 0
        )
    )
);

$compareIds = array_slice($compareIds, 0, 4);

$products = [];
$specifications = [];
$specificationNames = [];

/* =========================================
   FETCH PRODUCTS
========================================= */

if (!empty($compareIds)) {

    $idList = implode(',', $compareIds);

    $productQuery = "
        SELECT
            p.id,
            p.name,
            p.sku,
            p.description,
            p.price,
            p.sale_price,
            p.stock,
            p.status,
            p.condition_type,
            p.warranty,
            c.name AS category_name,
            b.name AS brand_name,

            (
                SELECT pi.image
                FROM product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.is_primary DESC, pi.id ASC
                LIMIT 1
            ) AS primary_image

        FROM products p

        LEFT JOIN categories c
            ON p.category_id = c.id

        LEFT JOIN brands b
            ON p.brand_id = b.id

        WHERE p.id IN ($idList)
        AND p.status IN ('available', 'out_of_stock')
    ";

    $result = $conn->query($productQuery);

    if ($result) {

        while ($product = $result->fetch_assoc()) {
            $products[] = $product;
        }

    }

    /* Remove unavailable products from session */

    $validIds = array_map(
        'intval',
        array_column($products, 'id')
    );

    $_SESSION['compare_products'] = $validIds;

    /* =========================================
       FETCH PRODUCT SPECIFICATIONS
    ========================================= */

    if (!empty($validIds)) {

        $validIdList = implode(',', $validIds);

        $specQuery = "
            SELECT
                product_id,
                spec_name,
                spec_value
            FROM product_specs
            WHERE product_id IN ($validIdList)
            ORDER BY id ASC
        ";

        $specResult = $conn->query($specQuery);

        if ($specResult) {

            while ($spec = $specResult->fetch_assoc()) {

                $productId = (int)$spec['product_id'];
                $specName = trim($spec['spec_name']);

                $specifications[$productId][$specName] =
                    $spec['spec_value'];

                $specificationNames[$specName] = true;
            }

        }

    }

}

/* =========================================
   DISPLAY PRICE HELPER
========================================= */

function compareDisplayPrice($product)
{
    $price = (float)$product['price'];
    $salePrice = (float)($product['sale_price'] ?? 0);

    return (
        $salePrice > 0 &&
        $salePrice < $price
    ) ? $salePrice : $price;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Compare Products - Suri's Tech</title>

    <link rel="stylesheet" href="../css/tailwind.css">


<style>

/* =========================================
   COMPARE PAGE - BASE STYLING
========================================= */

.compare-wrapper {
    width: 100%;
    max-width: 1400px;
    margin: 0 auto;
    padding: 35px 20px 60px;
    box-sizing: border-box;
}

.compare-wrapper * {
    box-sizing: border-box;
}

.compare-heading {
    margin-bottom: 28px;
}

.compare-heading h1 {
    font-size: 32px;
    font-weight: 800;
    line-height: 1.3;
    margin: 0 0 10px;
    color: #071b35;
}

.compare-heading p {
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
    margin: 0;
}

/* =========================================
   COMPARE ACTIONS
========================================= */

.compare-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    padding: 18px 20px;
    margin-bottom: 20px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
}

.compare-actions p {
    margin: 0;
    color: #334155;
    font-size: 14px;
    font-weight: 700;
}

.compare-action-buttons {
    display: flex;
    align-items: center;
    gap: 10px;
}

.compare-action-buttons form {
    margin: 0;
}

.compare-shop,
.compare-clear {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 42px;
    padding: 10px 17px;
    border: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: .2s ease;
}

.compare-shop {
    background: #0866f5;
    color: #fff;
}

.compare-shop:hover {
    background: #0754ca;
}

.compare-clear {
    background: #fee2e2;
    color: #dc2626;
}

.compare-clear:hover {
    background: #fecaca;
}

/* =========================================
   SCROLL CONTROLS
========================================= */

.compare-scroll-tools {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin: 20px 0 12px;
}

.compare-scroll-hint {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #64748b;
    font-size: 13px;
}

.compare-scroll-hint span {
    color: #0866f5;
    font-size: 19px;
}

.compare-scroll-buttons {
    display: flex;
    gap: 8px;
}

.compare-scroll-buttons button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #fff;
    color: #071b35;
    font-size: 21px;
    cursor: pointer;
    transition: .2s ease;
}

.compare-scroll-buttons button:hover {
    background: #0866f5;
    color: #fff;
    border-color: #0866f5;
}

/* =========================================
   COMPARISON TABLE
========================================= */

.compare-table-wrapper {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: visible;
    border: 1px solid #e2e8f0;
    border-radius: 13px;
    background: #fff;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior-x: contain;
    scrollbar-width: thin;
}

.compare-table {
    width: 100%;
    min-width: 850px;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: fixed;
}

.compare-table td,
.compare-table th {
    padding: 17px 15px;
    border-bottom: 1px solid #e2e8f0;
    border-right: 1px solid #e2e8f0;
    color: #334155;
    font-size: 13px;
    line-height: 1.7;
    vertical-align: middle;
    overflow-wrap: anywhere;
}

.compare-table tr:last-child td {
    border-bottom: none;
}

.compare-table td:first-child {
    position: sticky;
    left: 0;
    z-index: 2;
    width: 150px;
    min-width: 150px;
    background: #f8fafc;
    color: #071b35;
    font-weight: 700;
}

.compare-table tbody tr:first-child td {
    background: #f8fafc;
    vertical-align: top;
}

.compare-table tbody tr:first-child td:first-child {
    z-index: 3;
}

/* =========================================
   PRODUCT INFORMATION
========================================= */

.compare-product-image,
.compare-no-image {
    display: block;
    width: 135px;
    height: 125px;
    max-width: 100%;
    margin: 0 auto 14px;
    object-fit: contain;
    border-radius: 10px;
}

.compare-no-image {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 10px;
    background: #f1f5f9;
    color: #64748b;
    font-size: 11px;
    text-align: center;
}

.compare-product-name {
    display: block;
    max-width: 220px;
    margin: 0 auto 14px;
    color: #071b35;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.6;
    text-align: center;
    text-decoration: none;
    overflow-wrap: anywhere;
}

.compare-product-name:hover {
    color: #0866f5;
}

.compare-table td form {
    margin: 0;
    text-align: center;
}

.compare-remove {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    padding: 8px 15px;
    border: 1px solid #fecaca;
    border-radius: 8px;
    background: #fff1f2;
    color: #dc2626;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.compare-remove:hover {
    background: #fee2e2;
}

/* =========================================
   PRICE
========================================= */

.compare-price {
    color: #0866f5;
    font-size: 17px;
    font-weight: 800;
}

.compare-old-price {
    margin-top: 4px;
    color: #94a3b8;
    font-size: 12px;
    text-decoration: line-through;
}

/* =========================================
   AVAILABILITY
========================================= */

.compare-stock,
.compare-out {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
}

.compare-stock {
    background: #dcfce7;
    color: #15803d;
}

.compare-out {
    background: #fee2e2;
    color: #dc2626;
}

/* =========================================
   EMPTY STATE
========================================= */

.compare-empty {
    padding: 65px 20px;
    border: 1px solid #e2e8f0;
    border-radius: 15px;
    background: #fff;
    text-align: center;
}

.compare-empty-icon {
    margin-bottom: 15px;
    color: #0866f5;
    font-size: 48px;
}

.compare-empty h2 {
    margin: 0 0 10px;
    color: #071b35;
    font-size: 24px;
    font-weight: 800;
}

.compare-empty p {
    margin: 0 0 22px;
    color: #64748b;
    font-size: 14px;
    line-height: 1.7;
}

/* =========================================
   DARK THEME
========================================= */

html.dark .compare-heading h1,
html.dark .compare-empty h2 {
    color: #f8fafc;
}

html.dark .compare-heading p,
html.dark .compare-scroll-hint {
    color: #94a3b8;
}

html.dark .compare-actions,
html.dark .compare-table-wrapper,
html.dark .compare-empty {
    background: #111827;
    border-color: #334155;
}

html.dark .compare-actions p,
html.dark .compare-table td,
html.dark .compare-table td:first-child,
html.dark .compare-product-name,
html.dark .compare-scroll-buttons button {
    color: #e2e8f0;
}

html.dark .compare-table td,
html.dark .compare-table td:first-child,
html.dark .compare-table tbody tr:first-child td {
    background: #111827;
    border-color: #334155;
}

html.dark .compare-scroll-buttons button {
    background: #1e293b;
    border-color: #334155;
}

html.dark .compare-no-image {
    background: #1e293b;
    color: #94a3b8;
}

html.dark .compare-remove {
    background: #3f1d28;
    border-color: #7f1d1d;
    color: #fca5a5;
}

html.dark .compare-old-price {
    color: #64748b;
}

/* =========================================
   TABLET
========================================= */

@media (max-width: 900px) {
    .compare-wrapper {
        padding: 28px 15px 45px;
    }

    .compare-heading h1 {
        font-size: 28px;
    }

    .compare-table {
        min-width: 780px;
    }
}

/* =========================================
   MOBILE
========================================= */

@media (max-width: 650px) {
    .compare-wrapper {
        padding: 22px 10px 40px;
    }

    .compare-heading {
        margin-bottom: 20px;
    }

    .compare-heading h1 {
        font-size: 23px;
        letter-spacing: -.5px;
    }

    .compare-heading p {
        font-size: 12px;
        line-height: 1.7;
    }

    .compare-actions {
        flex-direction: column;
        align-items: stretch;
        padding: 13px;
        gap: 12px;
    }

    .compare-actions p {
        font-size: 13px;
    }

    .compare-action-buttons {
        display: flex;
        flex-direction: column;
        width: 100%;
        gap: 9px;
    }

    .compare-action-buttons form,
    .compare-action-buttons > a {
        display: flex;
        width: 100%;
        min-width: 0;
        margin: 0;
    }

    .compare-action-buttons button,
    .compare-action-buttons > a {
        width: 100%;
        min-height: 43px;
        justify-content: center;
    }

    .compare-scroll-tools {
        flex-wrap: wrap;
        gap: 10px;
        margin: 15px 0 10px;
    }

    .compare-scroll-hint {
        font-size: 11px;
    }

    .compare-table {
        width: max-content;
        min-width: 0;
        table-layout: fixed;
    }

    .compare-table td {
        width: 165px;
        min-width: 165px;
        max-width: 165px;
        padding: 12px 9px;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .compare-table td:first-child {
        width: 100px;
        min-width: 100px;
        max-width: 100px;
        padding: 10px 7px;
        font-size: 11px;
    }

    .compare-product-image,
    .compare-no-image {
        width: 95px;
        height: 90px;
        max-width: 100%;
        margin-bottom: 10px;
    }

    .compare-product-name {
        max-width: 100%;
        margin-bottom: 12px;
        font-size: 12px;
        line-height: 1.5;
    }

    .compare-remove {
        min-height: 36px;
        padding: 7px 10px;
        font-size: 11px;
    }

    .compare-price {
        font-size: 14px;
        overflow-wrap: anywhere;
    }

    .compare-old-price {
        font-size: 11px;
    }

    .compare-stock,
    .compare-out {
        padding: 5px 8px;
        font-size: 10px;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .compare-empty {
        padding: 35px 15px;
    }

    .compare-empty h2 {
        font-size: 20px;
    }

    .compare-empty p {
        font-size: 12px;
    }
}

/* =========================================
   SMALL MOBILE
========================================= */

@media (max-width: 380px) {
    .compare-wrapper {
        padding-left: 8px;
        padding-right: 8px;
    }

    .compare-heading h1 {
        font-size: 21px;
    }

    .compare-table td {
        width: 150px;
        min-width: 150px;
        max-width: 150px;
    }

    .compare-table td:first-child {
        width: 90px;
        min-width: 90px;
        max-width: 90px;
    }

    .compare-product-image,
    .compare-no-image {
        width: 85px;
        height: 80px;
    }
}

/* =========================================
   ACCESSIBILITY
========================================= */

.compare-table-wrapper:focus-visible {
    outline: 2px solid #0866f5;
    outline-offset: 3px;
}

.compare-shop:focus-visible,
.compare-clear:focus-visible,
.compare-remove:focus-visible,
.compare-scroll-buttons button:focus-visible {
    outline: 2px solid #0866f5;
    outline-offset: 3px;
}

/* =========================================
   COMPARE PAGE - SMOOTH ANIMATIONS
========================================= */

/* Main page entrance */
.compare-wrapper {
    animation: compareFadeIn .6s ease both;
}

@keyframes compareFadeIn {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Heading animation */
.compare-heading {
    animation: compareSlideDown .6s ease both;
}

@keyframes compareSlideDown {
    from {
        opacity: 0;
        transform: translateY(-12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Action box animation */
.compare-actions {
    transition: background .3s ease, border-color .3s ease,
                box-shadow .3s ease, transform .3s ease;
}

.compare-actions:hover {
    box-shadow: 0 8px 25px rgba(15, 23, 42, .07);
}

/* Buttons smooth hover */
.compare-shop,
.compare-clear,
.compare-remove,
.compare-scroll-buttons button {
    transition: all .25s ease;
}

.compare-shop:hover,
.compare-clear:hover,
.compare-remove:hover,
.compare-scroll-buttons button:hover {
    transform: translateY(-2px);
}

/* Table smooth appearance */
.compare-table-wrapper {
    scroll-behavior: smooth;
    transition: border-color .3s ease, box-shadow .3s ease;
}

.compare-table td {
    transition: background-color .25s ease, color .25s ease;
}

/* Product image hover */
.compare-product-image {
    transition: transform .3s ease;
}

.compare-product-image:hover {
    transform: scale(1.06);
}

/* Product name hover */
.compare-product-name {
    transition: color .25s ease;
}

/* Empty state animation */
.compare-empty {
    animation: compareFadeIn .6s ease both;
    transition: box-shadow .3s ease;
}

.compare-empty:hover {
    box-shadow: 0 10px 30px rgba(15, 23, 42, .07);
}

/* Dark theme shadows */
html.dark .compare-actions:hover,
html.dark .compare-empty:hover {
    box-shadow: 0 8px 25px rgba(0, 0, 0, .2);
}

/* Accessibility: reduce motion */
@media (prefers-reduced-motion: reduce) {
    .compare-wrapper,
    .compare-heading,
    .compare-empty {
        animation: none;
    }

    .compare-wrapper *,
    .compare-wrapper *::before,
    .compare-wrapper *::after {
        transition: none !important;
        scroll-behavior: auto !important;
    }
}
</style>

</head>

<body class="store-subpage">

<?php include __DIR__ . '/../partials-frontend/partials/header.php'; ?>

<main class="compare-wrapper">

    <!-- PAGE HEADING -->

    <div class="compare-heading">

        <h1>Compare Products</h1>

        <p>
            Compare specifications, prices and features to find
            the right product for you.
        </p>

    </div>

    <?php if (empty($products)): ?>

        <!-- EMPTY STATE -->

        <div class="compare-empty">

            <div class="compare-empty-icon">
                ⇄
            </div>

            <h2>Your Compare List is Empty</h2>

            <p>
                Add products to compare their prices,
                features and specifications.
            </p>

            <a href="../index.php" class="compare-shop">
                Continue Shopping
            </a>

        </div>

    <?php else: ?>

        <!-- COMPARE ACTIONS -->

        <div class="compare-actions">

            <p>
                <?= count($products) ?> products selected
            </p>

            <div class="compare-action-buttons">

                <a href="../index.php" class="compare-shop">
                    + Add More Products
                </a>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= compareEscape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="clear"
                    >

                    <button type="submit" class="compare-clear">
                        Clear All
                    </button>

                </form>

            </div>

        </div>

        <!-- SCROLL CONTROLS -->

        <div class="compare-scroll-tools">

            <span class="compare-scroll-hint">
                <span>↔</span>
                Swipe or scroll to compare products
            </span>

            <div class="compare-scroll-buttons">

                <button
                    type="button"
                    onclick="scrollCompare(-1)"
                    aria-label="Scroll left"
                >
                    ←
                </button>

                <button
                    type="button"
                    onclick="scrollCompare(1)"
                    aria-label="Scroll right"
                >
                    →
                </button>

            </div>

        </div>

        <!-- COMPARISON TABLE -->

        <div
            class="compare-table-wrapper"
            id="compareTableWrapper"
            tabindex="0"
            role="region"
            aria-label="Product comparison table. Scroll horizontally to compare products."
        >

            <table class="compare-table">

                <tbody>

                    <!-- PRODUCT INFORMATION -->

                    <tr>

                        <td>Product</td>

                        <?php foreach ($products as $item): ?>

                            <td>

                                <?php if (!empty($item['primary_image'])): ?>

                                    <img
                                        class="compare-product-image"
                                        src="../uploads/products/<?= compareEscape(basename($item['primary_image'])) ?>"
                                        alt="<?= compareEscape($item['name']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <div class="compare-no-image">
                                        No Image Available
                                    </div>

                                <?php endif; ?>

                                <a
                                    class="compare-product-name"
                                    href="../products/detail.php?id=<?= (int)$item['id'] ?>"
                                >
                                    <?= compareEscape($item['name']) ?>
                                </a>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= compareEscape($csrfToken) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="remove"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= (int)$item['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="compare-remove"
                                    >
                                        Remove
                                    </button>

                                </form>

                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- PRICE -->

                    <tr>

                        <td>Price</td>

                        <?php foreach ($products as $item): ?>

                            <td>

                                <div class="compare-price">
                                    Rs. <?= number_format(compareDisplayPrice($item), 2) ?>
                                </div>

                                <?php if (
                                    (float)$item['sale_price'] > 0 &&
                                    (float)$item['sale_price'] < (float)$item['price']
                                ): ?>

                                    <div class="compare-old-price">
                                        Rs. <?= number_format((float)$item['price'], 2) ?>
                                    </div>

                                <?php endif; ?>

                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- BRAND -->

                    <tr>

                        <td>Brand</td>

                        <?php foreach ($products as $item): ?>

                            <td>
                                <?= compareEscape($item['brand_name'] ?: 'Not specified') ?>
                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- CATEGORY -->

                    <tr>

                        <td>Category</td>

                        <?php foreach ($products as $item): ?>

                            <td>
                                <?= compareEscape($item['category_name'] ?: 'Not specified') ?>
                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- SKU -->

                    <tr>

                        <td>SKU</td>

                        <?php foreach ($products as $item): ?>

                            <td>
                                <?= compareEscape($item['sku'] ?: 'Not available') ?>
                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- CONDITION -->

                    <tr>

                        <td>Condition</td>

                        <?php foreach ($products as $item): ?>

                            <td>
                                <?= compareEscape(
                                    ucfirst($item['condition_type'] ?: 'Not specified')
                                ) ?>
                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- WARRANTY -->

                    <tr>

                        <td>Warranty</td>

                        <?php foreach ($products as $item): ?>

                            <td>
                                <?= compareEscape($item['warranty'] ?: 'Not specified') ?>
                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- AVAILABILITY -->

                    <tr>

                        <td>Availability</td>

                        <?php foreach ($products as $item): ?>

                            <td>

                                <?php if (
                                    $item['status'] === 'available' &&
                                    (int)$item['stock'] > 0
                                ): ?>

                                    <span class="compare-stock">
                                        In Stock (<?= (int)$item['stock'] ?>)
                                    </span>

                                <?php else: ?>

                                    <span class="compare-out">
                                        Out of Stock
                                    </span>

                                <?php endif; ?>

                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- DESCRIPTION -->

                    <tr>

                        <td>Description</td>

                        <?php foreach ($products as $item): ?>

                            <td>
                                <?= compareEscape(
                                    $item['description'] ?: 'Not available'
                                ) ?>
                            </td>

                        <?php endforeach; ?>

                    </tr>

                    <!-- DYNAMIC SPECIFICATIONS -->

                    <?php foreach (array_keys($specificationNames) as $specName): ?>

                        <tr>

                            <td>
                                <?= compareEscape($specName) ?>
                            </td>

                            <?php foreach ($products as $item): ?>

                                <td>

                                    <?= compareEscape(
                                        $specifications[(int)$item['id']][$specName]
                                        ?? 'Not specified'
                                    ) ?>

                                </td>

                            <?php endforeach; ?>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</main>


<?php include __DIR__ . '/../partials-frontend/partials/footer.php'; ?>
<!-- COMPARISON SCROLL SCRIPT -->


<script>
function scrollCompare(direction) {

    const wrapper = document.getElementById('compareTableWrapper');

    if (!wrapper) {
        return;
    }

    wrapper.scrollBy({
        left: direction * 300,
        behavior: 'smooth'
    });

}
</script>

</body>
</html>

</body>
</html>
