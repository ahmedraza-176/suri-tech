
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";
require_once __DIR__ . '/../includes/shipping.php';

$shippingSettings = getStoreShippingSettings($conn);

$storeBase = '/E-commerce-store';
$user_id = (int)$_SESSION['user_id'];

function cartEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* =========================================
   FETCH CART PRODUCTS
========================================= */

$stmt = $conn->prepare("
    SELECT
        c.id AS cart_id,
        c.product_id,
        c.quantity,
        p.name,
        p.price,
        p.sale_price,
        p.stock,
        p.status
    FROM cart c
    INNER JOIN products p ON p.id = c.product_id
    WHERE c.user_id = ?
    ORDER BY c.id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$cartItems = [];
$subtotal = 0;
$totalQuantity = 0;
$cartHasError = false;

while ($item = $result->fetch_assoc()) {

    $price = (float)$item['price'];

    if (
        $item['sale_price'] !== null &&
        (float)$item['sale_price'] > 0 &&
        (float)$item['sale_price'] < $price
    ) {
        $price = (float)$item['sale_price'];
    }

    $quantity = (int)$item['quantity'];
    $stock = (int)$item['stock'];

    $item['final_price'] = $price;
    $item['item_total'] = $price * $quantity;

    $item['available'] = (
        $item['status'] === 'available' &&
        $stock > 0 &&
        $quantity > 0 &&
        $quantity <= $stock
    );

    if (!$item['available']) {
        $cartHasError = true;
    }

    $subtotal += $item['item_total'];
    $totalQuantity += max(0, $quantity);

    $cartItems[] = $item;
}

$stmt->close();

$total = $subtotal;

$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

/* =========================================
   FETCH PRODUCT IMAGES
========================================= */

foreach ($cartItems as &$item) {

    $image = '';

    $imageStmt = $conn->prepare("
        SELECT image
        FROM product_images
        WHERE product_id = ?
        ORDER BY is_primary DESC
        LIMIT 1
    ");

    if ($imageStmt) {

        $imageStmt->bind_param("i", $item['product_id']);
        $imageStmt->execute();

        $imageResult = $imageStmt->get_result();
        $imageRow = $imageResult->fetch_assoc();

        $image = $imageRow['image'] ?? '';

        $imageStmt->close();
    }

    if ($image === '') {
        $image = $item['image'] ?? '';
    }

    $image = trim((string)$image);

    if ($image === '') {
        $imageUrl = $storeBase . '/images/no-image.png';
    } elseif (preg_match('/^https?:\/\//i', $image)) {
        $imageUrl = $image;
    } elseif (strpos($image, '/') === 0) {
        $imageUrl = $image;
    } else {
        $imageUrl = $storeBase . '/uploads/products/' . rawurlencode(basename($image));
    }

    $item['image_url'] = $imageUrl;
}

unset($item);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Shopping Cart | Suri's Tech</title>

<link rel="stylesheet" href="<?= cartEscape($storeBase) ?>/css/tailwind.css?v=20261203-2">

<style>

* {
    box-sizing: border-box;
}

.cart-page {
    background: #f5f7fa;
    min-height: 70vh;
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
    color: #172b4d;
}

.cart-hero {
    position: relative;
    overflow: hidden;
    padding: 38px 0;
    background:
        radial-gradient(circle at 85% 15%, rgba(78,155,255,.25), transparent 300px),
        linear-gradient(120deg, #071a35, #0d3b7a);
    color: #fff;
}

.cart-hero::after {
    position: absolute;
    right: -80px;
    bottom: -190px;
    width: 430px;
    height: 430px;
    border: 1px solid rgba(255,255,255,.14);
    border-radius: 50%;
    box-shadow: 0 0 0 35px rgba(255,255,255,.035), 0 0 0 75px rgba(255,255,255,.025);
    content: "";
    pointer-events: none;
}

.cart-hero-inner {
    position: relative;
    z-index: 1;
    max-width: 1250px;
    margin: auto;
    padding: 0 20px;
}

.cart-hero .cart-breadcrumb {
    margin-bottom: 16px;
    color: #c3d6f0;
}

.cart-hero .cart-breadcrumb a {
    color: #93c5fd;
}

.cart-hero .cart-heading {
    margin-bottom: 0;
}

.cart-hero .cart-heading h1 {
    color: #fff;
}

.cart-hero .cart-heading p {
    margin-bottom: 0;
    color: #d6e4f6;
}

.cart-hero-count {
    padding: 10px 15px;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 999px;
    background: rgba(255,255,255,.08);
    color: #e7f1ff;
    font-size: 13px;
    font-weight: 750;
}

.cart-container {
    max-width: 1250px;
    margin: auto;
    padding: 35px 20px 65px;
}

.cart-breadcrumb {
    font-size: 13px;
    color: #7b8798;
    margin-bottom: 22px;
}

.cart-breadcrumb a {
    color: #2563eb;
    text-decoration: none;
}

.cart-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.cart-heading h1 {
    font-size: 32px;
    font-weight: 850;
    color: #10294d;
    margin: 0;
}

.cart-heading p {
    color: #7b8798;
    font-size: 14px;
    margin-top: 7px;
}

.cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 350px;
    gap: 25px;
    align-items: start;
}

.cart-panel {
    background: white;
    border: 1px solid #e5eaf1;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 4px 18px rgba(15, 23, 42, .035);
}

.cart-panel-header {
    padding: 20px 24px;
    border-bottom: 1px solid #edf0f4;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.cart-panel-header h2 {
    font-size: 18px;
    font-weight: 800;
    margin: 0;
}

.cart-panel-header span {
    font-size: 13px;
    color: #7b8798;
}

.cart-item {
    padding: 23px 24px;
    display: grid;
    grid-template-columns: 115px minmax(0, 1fr) auto;
    gap: 20px;
    align-items: center;
    border-bottom: 1px solid #edf0f4;
}

.cart-item:last-child {
    border-bottom: 0;
}

.cart-product-image {
    width: 115px;
    height: 115px;
    background: #f6f8fb;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 10px;
}

.cart-product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.cart-product-name {
    color: #17365d;
    font-size: 16px;
    font-weight: 750;
    line-height: 1.5;
    text-decoration: none;
}

.cart-product-name:hover {
    color: #2563eb;
}

.cart-stock {
    font-size: 12px;
    color: #16834b;
    margin-top: 9px;
    font-weight: 700;
}

.cart-stock.out {
    color: #dc3545;
}

.cart-price {
    color: #2563eb;
    font-size: 17px;
    font-weight: 850;
    margin-top: 9px;
}

.cart-old-price {
    color: #9ca3af;
    text-decoration: line-through;
    font-size: 12px;
    margin-left: 5px;
}

.cart-item-actions {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 17px;
}

.cart-line-total {
    font-size: 16px;
    font-weight: 850;
    color: #10294d;
}

.cart-quantity {
    display: flex;
    align-items: center;
    border: 1px solid #dce3ed;
    border-radius: 8px;
    overflow: hidden;
    height: 38px;
}

.cart-quantity button {
    border: 0;
    width: 35px;
    height: 38px;
    background: #f5f7fa;
    font-size: 18px;
    color: #183456;
    cursor: pointer;
}

.cart-quantity button:hover {
    background: #e7efff;
}

.cart-quantity input {
    border: 0;
    outline: none;
    width: 42px;
    height: 38px;
    text-align: center;
    font-weight: 700;
    color: #172b4d;
    background: white;
}

.cart-remove {
    color: #dc3545;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.cart-remove:hover {
    text-decoration: underline;
}

.cart-summary {
    background: white;
    border: 1px solid #e5eaf1;
    border-radius: 15px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(15, 23, 42, .035);
    position: sticky;
    top: 25px;
}

.cart-summary h2 {
    font-size: 19px;
    font-weight: 850;
    margin: 0 0 22px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 14px;
    margin-bottom: 17px;
    color: #64748b;
}

.summary-row strong {
    color: #183456;
}

.summary-divider {
    border-top: 1px solid #e9edf3;
    margin: 20px 0;
}

.summary-total {
    font-size: 16px;
    font-weight: 850;
    color: #10294d;
}

.summary-total strong {
    color: #2563eb;
    font-size: 21px;
}

.cart-checkout {
    display: block;
    text-align: center;
    padding: 15px;
    background: #2563eb;
    color: white;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
    margin-top: 23px;
    transition: .2s;
}

.cart-checkout:hover {
    background: #174db8;
    transform: translateY(-2px);
}

.cart-checkout.disabled {
    background: #9ca3af;
    pointer-events: none;
}

.continue-shopping {
    display: inline-block;
    margin-top: 20px;
    color: #2563eb;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

.cart-benefits {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-top: 23px;
}

.cart-benefit {
    background: white;
    border: 1px solid #e5eaf1;
    padding: 15px 10px;
    text-align: center;
    border-radius: 11px;
}

.cart-benefit span {
    font-size: 22px;
}

.cart-benefit strong {
    display: block;
    font-size: 12px;
    margin-top: 7px;
    color: #183456;
}

.cart-benefit small {
    color: #8a96a7;
    font-size: 10px;
}

.cart-message {
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 13px;
}

.cart-error {
    background: #fff0f0;
    color: #b42318;
    border: 1px solid #ffd5d5;
}

.cart-success {
    background: #e9f9ef;
    color: #167342;
    border: 1px solid #c8eed6;
}

.empty-cart {
    text-align: center;
    padding: 65px 20px;
}

.empty-cart-icon {
    font-size: 65px;
    margin-bottom: 18px;
}

.empty-cart h2 {
    font-size: 24px;
    font-weight: 850;
    color: #10294d;
}

.empty-cart p {
    color: #7b8798;
    margin: 10px 0 25px;
}

.empty-cart a {
    display: inline-block;
    padding: 13px 25px;
    background: #2563eb;
    color: white;
    border-radius: 9px;
    font-weight: 800;
    text-decoration: none;
}

@media(max-width: 950px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }

    .cart-summary {
        position: static;
    }
}

@media(max-width: 600px) {

    .cart-hero {
        padding: 30px 0;
    }

    .cart-hero-inner {
        padding: 0 12px;
    }

    .cart-container {
        padding: 25px 12px 45px;
    }

    .cart-heading h1 {
        font-size: 26px;
    }

    .cart-item {
        grid-template-columns: 85px minmax(0, 1fr);
        gap: 13px;
        padding: 17px 13px;
    }

    .cart-product-image {
        width: 85px;
        height: 85px;
    }

    .cart-product-name {
        font-size: 13px;
    }

    .cart-item-actions {
        grid-column: 2;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        width: 100%;
    }

    .cart-line-total {
        font-size: 14px;
    }

    .cart-benefits {
        grid-template-columns: 1fr;
    }

    .cart-panel-header {
        padding: 16px;
    }
}

.cart-page {
    background: #f2f6ff;
    color: #172b4d;
}

.cart-page .cart-panel,
.cart-page .cart-summary,
.cart-page .cart-benefit {
    background-color: #fff;
    border-color: #dce7f8;
    color: #172b4d;
}

.cart-page .cart-panel,
.cart-page .cart-summary {
    box-shadow: 0 8px 26px rgba(30, 64, 120, .08);
}

.cart-page .cart-panel-header {
    background: #f7faff;
    border-color: #e4ecf8;
}

.cart-page .cart-panel-header h2,
.cart-page .cart-summary h2,
.cart-page .cart-line-total,
.cart-page .summary-row strong,
.cart-page .summary-total {
    color: #17365d;
}

.cart-page .cart-product-name {
    color: #1d4ed8;
}

.cart-page .cart-product-name:hover {
    color: #1e40af;
}

.cart-page .cart-product-image {
    background: #f3f7ff;
    border: 1px solid #e6eefb;
}

.cart-page .cart-item {
    border-color: #e8eef8;
}

.cart-page .cart-quantity {
    border-color: #bfdbfe;
}

.cart-page .cart-quantity button {
    background: #eff6ff;
    color: #1d4ed8;
}

.cart-page .cart-quantity button:hover {
    background: #dbeafe;
}

.cart-page .cart-quantity input {
    color: #17365d;
    background: #fff;
}

.cart-page .cart-summary {
    border-top: 3px solid #2563eb;
}

.cart-page .summary-divider {
    border-color: #dce7f8;
}

.cart-page .cart-benefit {
    border-color: #e1eaf8;
}

.cart-page .cart-benefit span {
    color: #2563eb;
}

</style>

</head>

<body class="store-subpage cart-page">

<?php
include __DIR__ . "/../partials-frontend/partials/header.php";
?>

<section class="cart-hero">
    <div class="cart-hero-inner">
        <div class="cart-breadcrumb">
            <a href="<?= cartEscape($storeBase) ?>/index.php">Home</a>
            /
            <span>Shopping Cart</span>
        </div>
        <div class="cart-heading">
            <div>
                <h1>Shopping Cart</h1>
                <p>Review your selected products before checkout.</p>
            </div>
            <div class="cart-hero-count"><?= $totalQuantity ?> Item(s)</div>
        </div>
    </div>
</section>

<main class="cart-container">

    <?php if ($error !== ''): ?>
        <div class="cart-message cart-error">
            <?= cartEscape($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="cart-message cart-success">
            <?= cartEscape($success) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>

        <section class="cart-panel empty-cart">

            <div class="empty-cart-icon">ðŸ›’</div>

            <h2>Your Cart is Empty</h2>

            <p>
                You haven't added any products to your cart yet.
                Explore our collection and find your next tech upgrade.
            </p>

            <a href="<?= cartEscape($storeBase) ?>/products/index.php">
                Continue Shopping
            </a>

        </section>

    <?php else: ?>

        <div class="cart-layout">

            <section class="cart-panel">

                <div class="cart-panel-header">

                    <h2>Your Products</h2>

                    <span><?= count($cartItems) ?> Product(s)</span>

                </div>

                <?php foreach ($cartItems as $item): ?>

                    <?php

                    $hasSale = (
                        $item['sale_price'] !== null &&
                        (float)$item['sale_price'] > 0 &&
                        (float)$item['sale_price'] < (float)$item['price']
                    );

                    ?>

                    <article class="cart-item">

                        <a
                            href="<?= cartEscape($storeBase) ?>/products/overview.php?id=<?= (int)$item['product_id'] ?>"
                            class="cart-product-image"
                        >

                            <img
                                src="<?= cartEscape($item['image_url']) ?>"
                                alt="<?= cartEscape($item['name']) ?>"
                                onerror="this.onerror=null;this.src='<?= cartEscape($storeBase) ?>/images/no-image.png';"
                            >

                        </a>

                        <div>

                            <a
                                class="cart-product-name"
                                href="<?= cartEscape($storeBase) ?>/products/overview.php?id=<?= (int)$item['product_id'] ?>"
                            >
                                <?= cartEscape($item['name']) ?>
                            </a>

                            <div class="cart-stock <?= !$item['available'] ? 'out' : '' ?>">

                                <?= $item['available']
                                    ? 'âœ“ In Stock'
                                    : 'âš  Unavailable / Insufficient Stock' ?>

                            </div>

                            <div class="cart-price">

                                Rs. <?= number_format($item['final_price'], 2) ?>

                                <?php if ($hasSale): ?>

                                    <span class="cart-old-price">
                                        Rs. <?= number_format((float)$item['price'], 2) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="cart-item-actions">

                            <div class="cart-line-total">
                                Rs. <?= number_format($item['item_total'], 2) ?>
                            </div>

                            <form
                                action="../cart/update.php"
                                method="POST"
                                class="cart-quantity"
                            >

                                <input
                                    type="hidden"
                                    name="cart_id"
                                    value="<?= (int)$item['cart_id'] ?>"
                                >

                                <button
                                    type="button"
                                    onclick="changeQuantity(this, -1)"
                                    aria-label="Decrease quantity"
                                >
                                    âˆ’
                                </button>

                                <input
                                    type="number"
                                    name="quantity"
                                    value="<?= (int)$item['quantity'] ?>"
                                    min="1"
                                    max="<?= max(1, (int)$item['stock']) ?>"
                                    required
                                    readonly
                                >

                                <button
                                    type="button"
                                    onclick="changeQuantity(this, 1)"
                                    aria-label="Increase quantity"
                                >
                                    +
                                </button>

                            </form>

                            <a
                                href="../cart/remove.php?cart_id=<?= (int)$item['cart_id'] ?>"
                                class="cart-remove"
                                onclick="return confirm('Remove this product from your cart?')"
                            >
                                âœ• Remove
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

                <div style="padding:18px 22px;border-top:1px solid #edf0f4;">

                    <a
                        href="<?= cartEscape($storeBase) ?>/products/index.php"
                        class="continue-shopping"
                    >
                        â† Continue Shopping
                    </a>

                </div>

            </section>

            <!-- ORDER SUMMARY -->

            <aside>

                <div class="cart-summary">

                    <h2>Order Summary</h2>

                    <div class="summary-row">

                        <span>Products (<?= $totalQuantity ?> items)</span>

                        <strong>
                            Rs. <?= number_format($subtotal, 2) ?>
                        </strong>

                    </div>

                    <div class="summary-row">

                        <span>Delivery Fee</span>

                        <strong style="color:#16834b;">
                            <?= isStoreFreeShippingEligible((float) $subtotal, $shippingSettings) ? 'FREE' : 'Calculated at checkout' ?>
                        </strong>

                    </div>

                    <?php if ($subtotal > 0 && !isStoreFreeShippingEligible((float) $subtotal, $shippingSettings)): ?>
                        <p class="text-xs text-gray-500">
                            Delivery coverage is all Pakistan. A city-specific delivery rate is required unless free shipping applies.
                            <?php if ($shippingSettings['free_shipping_enabled']): ?>
                                Orders of Rs. <?= number_format($shippingSettings['free_shipping_minimum_order'], 2) ?> or more get free delivery.
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>

                    <div class="summary-divider"></div>

                    <div class="summary-row summary-total">

                        <span>Total</span>

                        <strong>
                            Rs. <?= number_format($total, 2) ?>
                        </strong>

                    </div>

                    <?php if ($cartHasError): ?>

                        <div class="cart-message cart-error" style="margin-top:15px;">
                            Please remove unavailable products or correct quantities before checkout.
                        </div>

                        <a class="cart-checkout disabled">
                            Checkout Unavailable
                        </a>

                    <?php else: ?>

                        <a
                            href="<?= cartEscape($storeBase) ?>/checkout/details.php"
                            class="cart-checkout"
                        >
                            Proceed to Checkout â†’
                        </a>

                    <?php endif; ?>

                    <div class="cart-benefits">

                        <div class="cart-benefit">
                            <span>ðŸ”’</span>
                            <strong>Secure</strong>
                            <small>Shopping</small>
                        </div>

                        <div class="cart-benefit">
                            <span>ðŸ“¦</span>
                            <strong>Reliable</strong>
                            <small>Delivery</small>
                        </div>

                        <div class="cart-benefit">
                            <span>ðŸ’»</span>
                            <strong>Genuine</strong>
                            <small>Products</small>
                        </div>

                    </div>

                </div>

            </aside>

        </div>

    <?php endif; ?>

</main>

<?php
include __DIR__ . "/../partials-frontend/partials/footer.php";
?>

<script>

function changeQuantity(button, amount) {

    const form = button.closest('form');
    const input = form.querySelector('input[name="quantity"]');

    const current = parseInt(input.value) || 1;
    const minimum = parseInt(input.min) || 1;
    const maximum = parseInt(input.max) || 999;

    const next = current + amount;

    if (next < minimum || next > maximum) {
        return;
    }

    input.value = next;

    form.submit();
}

</script>

</body>
</html>

