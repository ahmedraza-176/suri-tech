
<?php

session_start();

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/shipping.php';

$shippingSettings = getStoreShippingSettings($conn);

$isLoggedIn = isset($_SESSION['user_id']);
$user_id = $isLoggedIn ? (int) $_SESSION['user_id'] : 0;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$storeBase = rtrim(
    dirname(dirname($_SERVER['SCRIPT_NAME'])),
    '/\\'
);

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$cart_items = [];
$subtotal = 0;
$hasProblemItems = false;

try {

    /*
    |--------------------------------------------------------------------------
    | LOAD REGISTERED USER CART
    |--------------------------------------------------------------------------
    */

    if ($isLoggedIn) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                c.id AS cart_id,
                c.product_id,
                c.quantity,
                p.name,
                p.price,
                p.sale_price,
                p.stock,
                p.status,
                (
                    SELECT pi.image
                    FROM product_images pi
                    WHERE pi.product_id = p.id
                    ORDER BY COALESCE(pi.is_primary, 0) DESC
                    LIMIT 1
                ) AS image
             FROM cart c
             INNER JOIN products p ON c.product_id = p.id
             WHERE c.user_id = ?
             ORDER BY c.id DESC"
        );

        if (!$stmt) {
            throw new RuntimeException(mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($item = mysqli_fetch_assoc($result)) {
            $cart_items[] = $item;
        }

        mysqli_stmt_close($stmt);

    } else {

        /*
        |--------------------------------------------------------------------------
        | LOAD GUEST SESSION CART
        |--------------------------------------------------------------------------
        */

        if (
            !isset($_SESSION['guest_cart']) ||
            !is_array($_SESSION['guest_cart'])
        ) {
            $_SESSION['guest_cart'] = [];
        }

        $guestCart = $_SESSION['guest_cart'];

        if (!empty($guestCart)) {

            $productIds = [];

            foreach ($guestCart as $productId => $quantity) {
                $productId = (int) $productId;
                $quantity = (int) $quantity;

                if ($productId > 0 && $quantity > 0) {
                    $productIds[$productId] = $quantity;
                }
            }

            if (!empty($productIds)) {

                $ids = array_keys($productIds);
                $placeholders = implode(',', array_fill(0, count($ids), '?'));

                $sql = "
                    SELECT
                        p.id AS product_id,
                        p.name,
                        p.price,
                        p.sale_price,
                        p.stock,
                        p.status,
                        (
                            SELECT pi.image
                            FROM product_images pi
                            WHERE pi.product_id = p.id
                            ORDER BY COALESCE(pi.is_primary, 0) DESC
                            LIMIT 1
                        ) AS image
                    FROM products p
                    WHERE p.id IN ($placeholders)
                ";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {
                    throw new RuntimeException(mysqli_error($conn));
                }

                $types = str_repeat('i', count($ids));

                mysqli_stmt_bind_param($stmt, $types, ...$ids);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                $products = [];

                while ($product = mysqli_fetch_assoc($result)) {
                    $products[(int) $product['product_id']] = $product;
                }

                mysqli_stmt_close($stmt);

                foreach ($productIds as $productId => $quantity) {

                    if (!isset($products[$productId])) {
                        continue;
                    }

                    $item = $products[$productId];

                    // Guest cart uses product ID as its temporary cart ID.
                    $item['cart_id'] = $productId;
                    $item['quantity'] = $quantity;

                    $cart_items[] = $item;
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CALCULATE PRICES AND STOCK
    |--------------------------------------------------------------------------
    */

    foreach ($cart_items as &$item) {

        $price = (float) $item['price'];

        if (
            !empty($item['sale_price']) &&
            (float) $item['sale_price'] > 0 &&
            (float) $item['sale_price'] < (float) $item['price']
        ) {
            $price = (float) $item['sale_price'];
        }

        $item['final_price'] = $price;

        $item['item_subtotal'] = $price * (int) $item['quantity'];

        $item['has_problem'] = (
            $item['status'] !== 'available' ||
            (int) $item['stock'] <= 0 ||
            (int) $item['quantity'] > (int) $item['stock']
        );

        if ($item['has_problem']) {
            $hasProblemItems = true;
        }

        $subtotal += $item['item_subtotal'];
    }

    unset($item);

} catch (Throwable $exception) {

    error_log("Cart page query failed: " . $exception->getMessage());

    $error = "Unable to load your cart right now. Please try again.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Shopping Cart | Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        rel="stylesheet"
        href="<?php echo e($storeBase); ?>/css/tailwind.css?v=20261203-2"
    >

    <style>
.store-cart-continue {
    color: #0866f5;
    text-decoration: none;
    font-weight: 600;
}

.store-cart-continue:hover {
    color: #071b35;
    text-decoration: underline;
}
        html,
        body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden !important;
        }

        .cart-flash {
            transition: opacity .4s ease, transform .4s ease;
        }

        .cart-flash.is-hiding {
            opacity: 0;
            transform: translateY(-6px);
        }

        .cart-remove-btn {
            padding: 4px 0;
            border: 0;
            background: transparent;
            color: #dc2626;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
        }

        .cart-remove-btn:hover {
            color: #991b1b;
            text-decoration: underline;
        }

        body.store-dark-mode.cart-page main {
            background: #0b1220 !important;
            color: #e5e7eb;
        }

        body.store-dark-mode.cart-page main h1,
        body.store-dark-mode.cart-page main h2,
        body.store-dark-mode.cart-page main p {
            color: #e5e7eb;
        }

        body.store-dark-mode.cart-page main .bg-white {
            background: #111c2e !important;
            border-color: #26364d !important;
        }

        body.store-dark-mode.cart-page main .text-gray-900,
        body.store-dark-mode.cart-page main .text-gray-700,
        body.store-dark-mode.cart-page main .text-gray-600,
        body.store-dark-mode.cart-page main .text-gray-500 {
            color: #cbd5e1 !important;
        }

        body.store-dark-mode.cart-page main .font-bold {
            color: #f1f5f9;
        }

        body.store-dark-mode.cart-page main .bg-gray-100 {
            background: #1e293b !important;
        }

        body.store-dark-mode.cart-page main .border-gray-200,
        body.store-dark-mode.cart-page main .border-gray-300 {
            border-color: #334155 !important;
        }

        body.store-dark-mode.cart-page main input[type="number"] {
            background: #0f172a !important;
            color: #f8fafc !important;
            border: 1px solid #475569 !important;
        }

        body.store-dark-mode.cart-page main button,
        body.store-dark-mode.cart-page main a[href="../checkout/details.php"],
        body.store-dark-mode.cart-page main a[href="../products/index.php"].inline-block {
            background: #2563eb !important;
            color: #ffffff !important;
        }

        body.store-dark-mode.cart-page main button:hover {
            background: #1d4ed8 !important;
        }

        body.store-dark-mode.cart-page main button.cart-remove-btn {
            background: transparent !important;
            color: #f87171 !important;
        }

        body.store-dark-mode.cart-page main .cart-checkout-disabled {
            background: #334155 !important;
            color: #94a3b8 !important;
        }

        body.store-dark-mode.cart-page main a[href="../products/index.php"]:not(.inline-block) {
            background: transparent !important;
            color: #93c5fd !important;
        }

        body.store-dark-mode.cart-page main .bg-green-100 {
            background: #123524 !important;
            border-color: #166534 !important;
            color: #86efac !important;
        }

        body.store-dark-mode.cart-page main .bg-red-100 {
            background: #3b1720 !important;
            border-color: #991b1b !important;
            color: #fca5a5 !important;
        }

        body.store-dark-mode.cart-page main .bg-yellow-100 {
            background: #3a2f10 !important;
            border-color: #854d0e !important;
            color: #fde68a !important;
        }

        body.store-dark-mode.cart-page main .line-through {
            color: #94a3b8 !important;
        }

        @media (max-width: 600px) {
            body.store-dark-mode.cart-page main {
                padding-top: 24px;
                padding-bottom: 24px;
            }

            body.store-dark-mode.cart-page main .sticky {
                position: static;
            }
        }
        .store-cart-continue {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #0866f5;
    text-decoration: none;
    font-weight: 600;
}

.store-cart-continue svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.store-cart-continue:hover {
    color: #071b35;
}

    </style>

</head>

<body class="store-subpage cart-page">

<?php
include __DIR__ . "/../partials-frontend/partials/header.php";
?>

<main class="min-h-screen bg-gray-50 py-10">

    <div class="max-w-7xl mx-auto px-4">

        <div class="mb-8">

            <h1 class="text-3xl md:text-4xl font-bold text-gray-900">
                Shopping Cart
            </h1>

            <p class="text-gray-500 mt-2">
                Review your selected products before checkout.
            </p>

            <?php if (!$isLoggedIn): ?>
                <p class="text-sm text-blue-600 mt-2">
                    You are shopping as a guest. Your cart is saved for this session.
                </p>
            <?php endif; ?>

        </div>

        <?php if (!empty($success)): ?>
            <div class="cart-flash mb-6 rounded-lg bg-green-100 border border-green-200 text-green-700 px-5 py-4" role="status">
                <?php echo e($success); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="cart-flash mb-6 rounded-lg bg-red-100 border border-red-200 text-red-700 px-5 py-4" role="alert">
                <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($hasProblemItems): ?>
            <div class="mb-6 rounded-lg bg-yellow-100 border border-yellow-200 text-yellow-800 px-5 py-4" role="alert">
                Some products in your cart are unavailable or the quantity is more than the available stock. Please update the quantity or remove them to continue.
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>

          
<div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-10 text-center">

    <!-- Shopping Cart Icon -->
    <div class="mb-5 flex justify-center text-blue-600">
        <svg
            xmlns="http://www.w3.org/2000/svg"
            width="64"
            height="64"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <circle cx="9" cy="21" r="1"/>
            <circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
    </div>

    <h2 class="text-2xl font-bold text-gray-900 mb-2">
        Your cart is empty
    </h2>

    <p class="text-gray-500 mb-6">
        You haven't added any products to your cart yet.
    </p>

    <a
        href="../products/index.php"
        class="inline-block bg-black text-white px-6 py-3 rounded-lg font-semibold hover:bg-gray-800 transition"
    >
        Continue Shopping
    </a>

</div>


        <?php else: ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <div class="lg:col-span-2 space-y-5">

                    <?php foreach ($cart_items as $item): ?>

                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5">

                            <div class="flex flex-col md:flex-row gap-5">

                                <div class="w-full md:w-32 h-32 bg-gray-100 rounded-xl overflow-hidden flex-shrink-0">

                                    <?php if (!empty($item['image'])): ?>

                                        <img
                                            src="../uploads/products/<?php echo e($item['image']); ?>"
                                            alt="<?php echo e($item['name']); ?>"
                                            class="w-full h-full object-contain"
                                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                        >

                                        <div
                                            class="w-full h-full items-center justify-center text-gray-400"
                                            style="display:none;"
                                        >
                                            No Image
                                        </div>

                                    <?php else: ?>

                                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                                            No Image
                                        </div>

                                    <?php endif; ?>

                                </div>

                                <div class="flex-1">

                                    <div class="flex flex-col md:flex-row md:justify-between gap-4">

                                        <div>

                                            <h2 class="text-lg font-bold text-gray-900">
                                                <?php echo e($item['name']); ?>
                                            </h2>

                                            <div class="mt-2">

                                                <span class="text-lg font-bold text-gray-900">
                                                    Rs. <?php echo number_format($item['final_price']); ?>
                                                </span>

                                                <?php if (
                                                    !empty($item['sale_price']) &&
                                                    (float) $item['sale_price'] > 0 &&
                                                    (float) $item['sale_price'] < (float) $item['price']
                                                ): ?>

                                                    <span class="ml-2 text-sm text-gray-400 line-through">
                                                        Rs. <?php echo number_format($item['price']); ?>
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                        <div>

                                            <form action="remove.php" method="POST" style="margin:0;">

                                                <input
                                                    type="hidden"
                                                    name="<?php echo $isLoggedIn ? 'cart_id' : 'product_id'; ?>"
                                                    value="<?php echo (int) $item['cart_id']; ?>"
                                                >

                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                                                <button
                                                    type="submit"
                                                    class="cart-remove-btn"
                                                    aria-label="Remove <?php echo e($item['name']); ?> from cart"
                                                >
                                                    Remove
                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                    <div class="mt-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                                        <form action="update.php" method="POST" class="flex items-center gap-2">

                                            <input
                                                type="hidden"
                                                name="<?php echo $isLoggedIn ? 'cart_id' : 'product_id'; ?>"
                                                value="<?php echo (int) $item['cart_id']; ?>"
                                            >

                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                                            <label
                                                class="text-sm text-gray-600"
                                                for="qty-<?php echo (int) $item['cart_id']; ?>"
                                            >
                                                Quantity:
                                            </label>

                                            <input
                                                type="number"
                                                id="qty-<?php echo (int) $item['cart_id']; ?>"
                                                name="quantity"
                                                value="<?php echo (int) $item['quantity']; ?>"
                                                min="1"
                                                max="<?php echo max(1, (int) $item['stock']); ?>"
                                                class="w-20 border border-gray-300 rounded-lg px-3 py-2 text-center focus:outline-none focus:ring-2 focus:ring-black"
                                            >

                                            <button
                                                type="submit"
                                                class="bg-black text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-800 transition"
                                            >
                                                Update
                                            </button>

                                        </form>

                                        <div class="text-right">

                                            <p class="text-sm text-gray-500">
                                                Item Total
                                            </p>

                                            <p class="text-xl font-bold text-gray-900">
                                                Rs. <?php echo number_format($item['item_subtotal']); ?>
                                            </p>

                                        </div>

                                    </div>

                                    <div class="mt-3">

                                        <?php if ($item['status'] !== 'available'): ?>

                                            <span class="text-xs text-red-600">
                                                This product is no longer available
                                            </span>

                                        <?php elseif ((int) $item['stock'] <= 0): ?>

                                            <span class="text-xs text-red-600">
                                                Out of stock
                                            </span>

                                        <?php elseif ((int) $item['quantity'] > (int) $item['stock']): ?>

                                            <span class="text-xs text-red-600">
                                                Only <?php echo (int) $item['stock']; ?> available. Please reduce the quantity.
                                            </span>

                                        <?php else: ?>

                                            <span class="text-xs text-green-600">
                                                <?php echo (int) $item['stock']; ?> available in stock
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <div>
                       <a href="<?= $e($shopUrl) ?>" class="store-cart-continue">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M19 12H5M12 19l-7-7 7-7"/>
    </svg>
    <span>Continue Shopping</span>
</a>
                    </div>

                </div>

                <div>

                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sticky top-6">

                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            Order Summary
                        </h2>

                        <div class="flex justify-between text-gray-600 mb-4">

                            <span>Subtotal</span>

                            <span class="font-semibold text-gray-900">
                                Rs. <?php echo number_format($subtotal); ?>
                            </span>

                        </div>

                        <div class="flex justify-between text-gray-600 mb-4">

                            <span>Delivery Fee</span>

                            <span class="font-semibold text-gray-900">
                                <?php
                                echo isStoreFreeShippingEligible(
                                    (float) $subtotal,
                                    $shippingSettings
                                ) ? 'Free' : 'Calculated at checkout';
                                ?>
                            </span>

                        </div>

                        <?php if (
                            $subtotal > 0 &&
                            !isStoreFreeShippingEligible((float) $subtotal, $shippingSettings)
                        ): ?>

                            <p class="text-xs text-gray-500 mb-4">

                                Delivery coverage is all Pakistan. A city-specific delivery rate is required unless free shipping applies.

                                <?php if ($shippingSettings['free_shipping_enabled']): ?>

                                    Orders of Rs.
                                    <?= number_format($shippingSettings['free_shipping_minimum_order'], 2) ?>
                                    or more get free delivery.

                                <?php endif; ?>

                            </p>

                        <?php endif; ?>

                        <div class="border-t border-gray-200 my-5"></div>

                        <div class="flex justify-between items-center mb-6">

                            <span class="text-lg font-bold text-gray-900">
                                Total
                            </span>

                            <span class="text-2xl font-bold text-gray-900">
                                Rs. <?php echo number_format($subtotal); ?>
                            </span>

                        </div>

                        <?php if ($hasProblemItems): ?>

                            <span
                                class="cart-checkout-disabled block w-full bg-gray-300 text-gray-500 text-center py-3.5 rounded-xl font-semibold cursor-not-allowed"
                                aria-disabled="true"
                            >
                                Fix cart to checkout
                            </span>

                        <?php else: ?>

                            <a
                                href="../checkout/details.php"
                                class="block w-full bg-black text-white text-center py-3.5 rounded-xl font-semibold hover:bg-gray-800 transition"
                            >
                                Proceed to Checkout
                            </a>

                        <?php endif; ?>

                     <p class="flex items-center justify-center gap-2 text-center text-xs text-gray-500 mt-4">
    <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor"
         viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2zm3-11V7a3 3 0 1 1 6 0v3"/>
    </svg>
    <span>Secure checkout • Multiple payment options</span>
</p>
                    </div>

                </div>

            </div>

        <?php endif; ?>

    </div>

</main>

<?php
include __DIR__ . "/../partials-frontend/partials/footer.php";
?>

<script>

(function () {

    if (
        window.history &&
        window.history.replaceState &&
        /[?&](success|error)=/.test(window.location.search)
    ) {

        const url = new URL(window.location.href);

        url.searchParams.delete('success');
        url.searchParams.delete('error');

        window.history.replaceState(
            {},
            '',
            url.pathname + url.search + url.hash
        );
    }

    document.querySelectorAll('.cart-flash').forEach(function (message) {

        window.setTimeout(function () {

            message.classList.add('is-hiding');

            window.setTimeout(function () {
                message.remove();
            }, 450);

        }, 4500);

    });

})();

</script>

</body>
</html>

