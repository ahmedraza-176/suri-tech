
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/shipping.php';
require_once __DIR__ . '/../includes/payment-settings.php';

$storeBase = '/E-commerce-store';

$isLoggedIn = isset($_SESSION['user_id']);
$user_id = $isLoggedIn ? (int) $_SESSION['user_id'] : null;

/*
|--------------------------------------------------------------------------
| CHECKOUT CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['checkout_csrf'])) {
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

$checkoutCsrfToken = $_SESSION['checkout_csrf'];

/*
|--------------------------------------------------------------------------
| PAYMENT SETTINGS
|--------------------------------------------------------------------------
*/

$bankTransferSettings = getStoreBankTransferSettings($conn);

$bankDetailsConfigured =
    trim($bankTransferSettings['bank_name']) !== '' &&
    trim($bankTransferSettings['account_title']) !== '' &&
    trim($bankTransferSettings['account_number']) !== '';

$bankTransferTestMode =
    (int) $bankTransferSettings['is_test_account'] === 1;

$bankTransferAvailable =
    $bankDetailsConfigured &&
    (int) $bankTransferSettings['bank_transfer_enabled'] === 1 &&
    !$bankTransferTestMode;

/*
|--------------------------------------------------------------------------
| CUSTOMER DETAILS
|--------------------------------------------------------------------------
*/

$user = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'address' => ''
];

if ($isLoggedIn) {

    $userQuery = "
        SELECT full_name, email, phone, address
        FROM users
        WHERE id = ?
        LIMIT 1
    ";

    $userStmt = mysqli_prepare($conn, $userQuery);

    if (!$userStmt) {
        error_log('Checkout customer query prepare failed: ' . mysqli_error($conn));
        http_response_code(500);
        exit('Unable to load checkout details. Please try again later.');
    }

    mysqli_stmt_bind_param($userStmt, "i", $user_id);
    mysqli_stmt_execute($userStmt);

    $userResult = mysqli_stmt_get_result($userStmt);
    $userData = mysqli_fetch_assoc($userResult);

    mysqli_stmt_close($userStmt);

    if (!$userData) {
        session_destroy();
        header("Location: {$storeBase}/auth/login.php");
        exit;
    }

    $user = $userData;
}

/*
|--------------------------------------------------------------------------
| GET CART ITEMS
|--------------------------------------------------------------------------
*/

$cartItems = [];
$subtotal = 0;

/*
|--------------------------------------------------------------------------
| REGISTERED USER CART
|--------------------------------------------------------------------------
*/

if ($isLoggedIn) {

    $cartQuery = "
        SELECT
            c.id AS cart_id,
            c.quantity,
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
                ORDER BY pi.is_primary DESC, pi.id ASC
                LIMIT 1
            ) AS product_image
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        AND p.status = 'available'
        ORDER BY c.id DESC
    ";

    $cartStmt = mysqli_prepare($conn, $cartQuery);

    if (!$cartStmt) {
        error_log('Checkout cart query prepare failed: ' . mysqli_error($conn));
        http_response_code(500);
        exit('Unable to load checkout items. Please try again later.');
    }

    mysqli_stmt_bind_param($cartStmt, "i", $user_id);
    mysqli_stmt_execute($cartStmt);

    $cartResult = mysqli_stmt_get_result($cartStmt);

    while ($row = mysqli_fetch_assoc($cartResult)) {

        $regularPrice = (float) $row['price'];
        $salePrice = (float) ($row['sale_price'] ?? 0);

        $price = (
            $salePrice > 0 &&
            $salePrice < $regularPrice
        ) ? $salePrice : $regularPrice;

        $row['final_price'] = $price;
        $row['item_total'] = $price * (int) $row['quantity'];

        $subtotal += $row['item_total'];

        $cartItems[] = $row;
    }

    mysqli_stmt_close($cartStmt);
}

/*
|--------------------------------------------------------------------------
| GUEST USER CART
|--------------------------------------------------------------------------
*/

else {

    if (
        !isset($_SESSION['guest_cart']) ||
        !is_array($_SESSION['guest_cart'])
    ) {
        $_SESSION['guest_cart'] = [];
    }

    $guestCart = $_SESSION['guest_cart'];

    foreach ($guestCart as $productId => $quantity) {

        $productId = (int) $productId;
        $quantity = (int) $quantity;

        if ($productId <= 0 || $quantity <= 0) {
            continue;
        }

        $productQuery = "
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
                    ORDER BY pi.is_primary DESC, pi.id ASC
                    LIMIT 1
                ) AS product_image
            FROM products p
            WHERE p.id = ?
            AND p.status = 'available'
            LIMIT 1
        ";

        $productStmt = mysqli_prepare($conn, $productQuery);

        if (!$productStmt) {
            error_log('Guest checkout product query failed: ' . mysqli_error($conn));
            http_response_code(500);
            exit('Unable to load checkout items. Please try again later.');
        }

        mysqli_stmt_bind_param($productStmt, "i", $productId);
        mysqli_stmt_execute($productStmt);

        $productResult = mysqli_stmt_get_result($productStmt);
        $row = mysqli_fetch_assoc($productResult);

        mysqli_stmt_close($productStmt);

        if (!$row) {
            continue;
        }

        $regularPrice = (float) $row['price'];
        $salePrice = (float) ($row['sale_price'] ?? 0);

        $price = (
            $salePrice > 0 &&
            $salePrice < $regularPrice
        ) ? $salePrice : $regularPrice;

        $row['cart_id'] = $productId;
        $row['quantity'] = $quantity;
        $row['final_price'] = $price;
        $row['item_total'] = $price * $quantity;

        $subtotal += $row['item_total'];

        $cartItems[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| SHIPPING
|--------------------------------------------------------------------------
*/

$shippingSettings = getStoreShippingSettings($conn);

$shipping_fee = calculateStoreShippingFee(
    (float) $subtotal,
    '',
    $shippingSettings
);

$total_amount = $shipping_fee === null
    ? null
    : $subtotal + $shipping_fee;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/css/tailwind.css?v=20261203-2"
    >

</head>

<body class="store-subpage checkout-page bg-gray-50">

<?php include __DIR__ . '/partials/header.php'; ?>

<main class="bg-gray-50 min-h-screen">

    <!-- Page Header -->

    <section class="bg-white border-b border-gray-200">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Checkout
            </h1>

            <p class="text-gray-500 mt-2">
                Complete your order by providing your details and payment method.
            </p>

            <?php if (!$isLoggedIn): ?>

                <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">

                    <strong>Guest Checkout</strong>

                    <p class="mt-1">
                        You are checking out as a guest. You do not need an account to place your order.
                    </p>

                    <p class="mt-2">
                        Already have an account?

                        <a
                            href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/auth/login.php?redirect=checkout/details.php"
                            class="font-semibold underline"
                        >
                            Login here
                        </a>

                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <?php if (!empty($_GET['error'])): ?>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">

            <div
                class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800"
                role="alert"
            >
                <?= htmlspecialchars((string) $_GET['error'], ENT_QUOTES, 'UTF-8') ?>
            </div>

        </section>

    <?php endif; ?>

    <?php if (empty($cartItems)): ?>

        <!-- Empty Cart -->

        <section class="max-w-4xl mx-auto px-4 py-16">

            <div class="bg-white rounded-2xl border border-gray-200 p-10 text-center">

                <div class="w-16 h-16 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-5">

                    <svg
                        class="w-8 h-8 text-gray-400"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9h14l-2-9M10 21h4"
                        />

                    </svg>

                </div>

                <h2 class="text-xl font-semibold text-gray-900">
                    Your cart is empty
                </h2>

                <p class="text-gray-500 mt-2">
                    Add some products to your cart before checkout.
                </p>

                <a
                    href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/products/index.php"
                    class="inline-block mt-6 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition"
                >
                    Continue Shopping
                </a>

            </div>

        </section>

    <?php else: ?>

        <!-- Checkout -->

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

            <form
                action="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/checkout/place-order.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="checkout_csrf"
                    value="<?= htmlspecialchars($checkoutCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                    <!-- LEFT SIDE -->

                    <div class="lg:col-span-2 space-y-6">

                        <!-- Customer Information -->

                        <div class="checkout-panel bg-white rounded-2xl border border-gray-200 p-6">

                            <div class="flex items-center justify-between mb-6">

                                <div>

                                    <h2 class="text-xl font-bold text-gray-900">
                                        Customer Information
                                    </h2>

                                    <p class="checkout-quantity text-sm text-gray-500 mt-1">
                                        Enter your delivery information.
                                    </p>

                                </div>

                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                <!-- Full Name -->

                                <div>

                                    <label class="checkout-label block text-sm font-medium text-gray-700 mb-2">
                                        Full Name
                                    </label>

                                    <input
                                        type="text"
                                        name="full_name"
                                        value="<?= htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        maxlength="100"
                                        required
                                        autocomplete="name"
                                        class="checkout-field w-full h-12 px-4 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                    >

                                </div>

                                <!-- Email -->

                                <div>

                                    <label class="checkout-label block text-sm font-medium text-gray-700 mb-2">
                                        Email Address
                                    </label>

                                    <input
                                        type="email"
                                        name="email"
                                        value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        maxlength="150"
                                        required
                                        autocomplete="email"
                                        class="checkout-field w-full h-12 px-4 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                    >

                                </div>

                                <!-- Phone -->

                                <div>

                                    <label class="checkout-label block text-sm font-medium text-gray-700 mb-2">
                                        Phone Number
                                    </label>

                                    <input
                                        type="text"
                                        name="phone"
                                        value="<?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        maxlength="20"
                                        required
                                        autocomplete="tel"
                                        placeholder="03XX XXXXXXX"
                                        class="checkout-field w-full h-12 px-4 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                    >

                                </div>

                                <!-- City -->

                                <div>

                                    <label
                                        for="checkoutCity"
                                        class="checkout-label block text-sm font-medium text-gray-700 mb-2"
                                    >
                                        City
                                    </label>

                                    <input
                                        id="checkoutCity"
                                        type="text"
                                        name="city"
                                        required
                                        maxlength="100"
                                        autocomplete="address-level2"
                                        placeholder="e.g. Karachi"
                                        class="checkout-field w-full h-12 px-4 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                    >

                                    <p class="mt-2 text-xs text-gray-500">

                                        <?php if ($shippingSettings['free_shipping_enabled']): ?>

                                            Free delivery on orders of Rs.
                                            <?= number_format($shippingSettings['free_shipping_minimum_order'], 2) ?>
                                            or more.

                                        <?php else: ?>

                                            Free delivery is currently unavailable.

                                        <?php endif; ?>

                                        Delivery coverage: all Pakistan. Each chargeable order requires a city-specific fee.

                                    </p>

                                </div>

                                <!-- Address -->

                                <div class="md:col-span-2">

                                    <label class="checkout-label block text-sm font-medium text-gray-700 mb-2">
                                        Delivery Address
                                    </label>

                                    <textarea
                                        name="address"
                                        rows="4"
                                        required
                                        maxlength="2000"
                                        autocomplete="street-address"
                                        placeholder="Enter your complete delivery address"
                                        class="checkout-field w-full px-4 py-3 border border-gray-300 rounded-lg outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 resize-none"
                                    ><?= htmlspecialchars($user['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                                </div>

                            </div>

                        </div>

                        <!-- Payment Method -->

                        <div class="checkout-panel bg-white rounded-2xl border border-gray-200 p-6">

                            <h2 class="text-xl font-bold text-gray-900">
                                Payment Method
                            </h2>

                            <p class="text-sm text-gray-500 mt-1 mb-6">
                                Select your preferred payment method.
                            </p>

                            <div class="space-y-3">

                                <!-- COD -->

                                <label class="checkout-payment-option flex items-start gap-4 p-4 border border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 hover:bg-blue-50 transition">

                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value="cash_on_delivery"
                                        checked
                                        class="mt-1 w-4 h-4 accent-blue-600"
                                    >

                                    <div>

                                        <div class="font-semibold text-gray-900">
                                            Cash on Delivery
                                        </div>

                                        <div class="text-sm text-gray-500 mt-1">
                                            Pay when your order is delivered.
                                        </div>

                                    </div>

                                </label>

                                <!-- Bank Transfer -->

                                <?php if ($bankTransferAvailable): ?>

                                    <label class="checkout-payment-option flex items-start gap-4 p-4 border border-gray-200 rounded-xl cursor-pointer hover:border-blue-500 hover:bg-blue-50 transition">

                                        <input
                                            type="radio"
                                            name="payment_method"
                                            value="bank_transfer"
                                            class="mt-1 w-4 h-4 accent-blue-600"
                                        >

                                        <div>

                                            <div class="font-semibold text-gray-900">
                                                Bank Transfer
                                            </div>

                                            <div class="text-sm text-gray-500 mt-1">
                                                Transfer payment directly to our bank account.
                                            </div>

                                        </div>

                                    </label>

                                <?php endif; ?>

                                <?php if ($bankTransferAvailable): ?>

                                    <div
                                        id="bankTransferDetails"
                                        class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-gray-800"
                                        hidden
                                    >

                                        <div class="flex items-center gap-3">

                                            <img
                                                src="https://cdn.webx.pk/images/partners/bank-transfer.png"
                                                alt=""
                                                class="h-8 w-8 object-contain"
                                            >

                                            <h3 class="font-semibold text-gray-900">
                                                Bank Transfer
                                            </h3>

                                        </div>

                                        <p class="mt-3">
                                            Transfer your order amount to this bank account:
                                        </p>

                                        <div class="mt-3 rounded-lg border border-blue-100 bg-white p-3">

                                            <p class="font-semibold">
                                                <?= htmlspecialchars($bankTransferSettings['bank_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </p>

                                            <p class="mt-1">
                                                Account Title:
                                                <strong><?= htmlspecialchars($bankTransferSettings['account_title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            </p>

                                            <p>
                                                Account Number / IBAN:
                                                <strong><?= htmlspecialchars($bankTransferSettings['account_number'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            </p>

                                        </div>

                                     <ul class="mt-3 list-disc space-y-1 pl-5 text-gray-700">

    <li>
        If your cart contains an item marked &ldquo;On Order Only,&rdquo; reconfirm its price and availability with us before transferring, as it may need to be specially arranged and its price may vary.
    </li>

    <li>
        TapTap Send and payments through other third-party remittance services are not accepted.
    </li>

    <li>
        The account used for payment must be registered under the same full name entered in your order.
    </li>

</ul>

                                        <label class="mt-4 flex items-start gap-3">

                                            <input
                                                type="checkbox"
                                                name="bank_account_name_confirmed"
                                                value="1"
                                                id="bankAccountNameConfirmed"
                                                class="mt-1 h-4 w-4 accent-blue-600"
                                            >

                                            <span>
                                                I confirm that the bank account I use for payment is registered under my full name as provided on this order.
                                            </span>

                                        </label>

                                    </div>

                                <?php elseif ($bankDetailsConfigured && $bankTransferTestMode): ?>

                                    <div
                                        class="rounded-xl border-2 border-red-500 bg-red-50 p-4 text-sm text-red-900"
                                        role="alert"
                                    >

                                       <h3 class="font-bold uppercase tracking-wide">
    TEST ONLY &mdash; NOT FOR REAL PAYMENTS
</h3>

                                        <p class="mt-1">
                                            This sample bank account is displayed for testing only. Bank transfer orders are disabled.
                                        </p>

                                        <div class="mt-3 rounded-lg border border-red-200 bg-white p-3">

                                            <p class="font-semibold">
                                                <?= htmlspecialchars($bankTransferSettings['bank_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </p>

                                            <p class="mt-1">
                                                Account Title:
                                                <strong><?= htmlspecialchars($bankTransferSettings['account_title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            </p>

                                            <p>
                                                Account Number:
                                                <strong><?= htmlspecialchars($bankTransferSettings['account_number'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            </p>

                                        </div>

                                        <p class="mt-3 font-semibold">
                                            Status: Not for real payments.
                                        </p>

                                    </div>

                                <?php else: ?>

                                    <p
                                        class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900"
                                        role="note"
                                    >
                                        Bank transfer is temporarily unavailable. Please contact the store if you need this payment method.
                                    </p>

                                <?php endif; ?>

                            </div>

                            <script>

                                (function () {

                                    var paymentOptions = document.querySelectorAll('input[name="payment_method"]');

                                    var bankTransferDetails = document.getElementById('bankTransferDetails');

                                    var bankNameConfirmation = document.getElementById('bankAccountNameConfirmed');

                                    function updateBankTransferDetails() {

                                        var selectedOption = document.querySelector('input[name="payment_method"]:checked');

                                        var bankTransferSelected = Boolean(
                                            selectedOption &&
                                            selectedOption.value === 'bank_transfer'
                                        );

                                        if (bankTransferDetails) {
                                            bankTransferDetails.hidden = !bankTransferSelected;
                                        }

                                        if (bankNameConfirmation) {
                                            bankNameConfirmation.required = bankTransferSelected;
                                        }

                                    }

                                    paymentOptions.forEach(function (option) {
                                        option.addEventListener('change', updateBankTransferDetails);
                                    });

                                    updateBankTransferDetails();

                                })();

                            </script>

                        </div>

                        <!-- Required Order Acknowledgements -->

                        <div class="checkout-panel bg-white rounded-2xl border border-gray-200 p-6">

                            <h2 class="text-xl font-bold text-gray-900">
                                Additional Information
                            </h2>

                            <div class="mt-4 space-y-4 text-sm text-gray-700">

                                <label class="flex items-start gap-3">

                                    <input
                                        type="checkbox"
                                        name="unboxing_video_acknowledged"
                                        value="1"
                                        required
                                        class="mt-1 h-4 w-4 accent-blue-600"
                                    >

                                    <span>
                                        I agree to record an unboxing video of the product to facilitate any claims related to damage or defects upon delivery.
                                    </span>

                                </label>

                                <label class="flex items-start gap-3">

                                    <input
                                        type="checkbox"
                                        name="terms_accepted"
                                        value="1"
                                        required
                                        class="mt-1 h-4 w-4 accent-blue-600"
                                    >

                                    <span>
                                        I have read and agree to the store policies and

                                        <a
                                            href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/policies.php"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="font-medium text-blue-600 underline"
                                        >
                                            Terms &amp; Conditions
                                        </a>.

                                    </span>

                                </label>

                            </div>

                        </div>

                        <!-- Order Items -->

                        <div class="bg-white rounded-2xl border border-gray-200 p-6">

                            <div class="flex items-center justify-between mb-6">

                                <h2 class="text-xl font-bold text-gray-900">
                                    Your Items
                                </h2>

                                <a
                                    href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/cart/index.php"
                                    class="text-sm text-blue-600 hover:text-blue-700 font-medium"
                                >
                                    Edit Cart
                                </a>

                            </div>

                            <div class="space-y-5">

                                <?php foreach ($cartItems as $item): ?>

                                    <div class="flex items-center gap-4">

                                        <!-- Image -->

                                        <div class="w-20 h-20 rounded-lg bg-gray-50 border border-gray-200 flex items-center justify-center overflow-hidden flex-shrink-0">

                                            <?php if (!empty($item['product_image'])): ?>

                                                <img
                                                    src="<?= htmlspecialchars(
                                                        strpos((string) $item['product_image'], 'http') === 0
                                                            ? (string) $item['product_image']
                                                            : $storeBase . '/uploads/products/' . rawurlencode(basename((string) $item['product_image'])),
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>"
                                                    alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                    class="w-full h-full object-contain p-2"
                                                >

                                            <?php else: ?>

                                                <span class="text-xs text-gray-400">
                                                    No Image
                                                </span>

                                            <?php endif; ?>

                                        </div>

                                        <!-- Product -->

                                        <div class="flex-1 min-w-0">

                                            <h3 class="font-semibold text-gray-900 truncate">
                                                <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </h3>

                                            <p class="text-sm text-gray-500 mt-1">
                                                Quantity:
                                                <?= (int) $item['quantity'] ?>
                                            </p>

                                        </div>

                                        <!-- Price -->

                                        <div class="text-right">

                                            <div class="font-semibold text-gray-900">
                                                Rs. <?= number_format($item['item_total'], 2) ?>
                                            </div>

                                            <div class="text-xs text-gray-500 mt-1">
                                                Rs. <?= number_format($item['final_price'], 2) ?> each
                                            </div>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    </div>

                    <!-- RIGHT SIDE -->

                    <div class="lg:col-span-1">

                        <div class="bg-white rounded-2xl border border-gray-200 p-6 sticky top-28">

                            <h2 class="text-xl font-bold text-gray-900 mb-6">
                                Order Summary
                            </h2>

                            <!-- Subtotal -->

                            <div class="flex justify-between text-sm mb-4">

                                <span class="text-gray-500">
                                    Subtotal
                                </span>

                                <span class="font-medium text-gray-900">
                                    Rs. <?= number_format($subtotal, 2) ?>
                                </span>

                            </div>

                            <!-- Shipping -->

                            <div class="flex justify-between text-sm mb-4">

                                <span class="text-gray-500">
                                    Delivery Fee
                                </span>

                                <span
                                    id="checkoutShippingAmount"
                                    class="font-medium text-gray-900"
                                    aria-live="polite"
                                >

                                    <?php if ($shipping_fee === null): ?>

                                        Enter city

                                    <?php elseif ($shipping_fee === 0.0): ?>

                                        Free

                                    <?php else: ?>

                                        Rs. <?= number_format($shipping_fee, 2) ?>

                                    <?php endif; ?>

                                </span>

                            </div>

                            <div class="border-t border-gray-200 my-5"></div>

                            <!-- Total -->

                            <div class="flex justify-between items-center mb-6">

                                <span class="text-lg font-bold text-gray-900">
                                    Total
                                </span>

                                <span
                                    id="checkoutTotalAmount"
                                    class="text-2xl font-bold text-blue-600"
                                    aria-live="polite"
                                >

                                    <?php if ($total_amount === null): ?>

                                        Enter city

                                    <?php else: ?>

                                        Rs. <?= number_format($total_amount, 2) ?>

                                    <?php endif; ?>

                                </span>

                            </div>

                            <!-- Place Order -->

                            <button
                                type="submit"
                                class="checkout-place-order w-full h-12 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed"
                                disabled
                            >
                                Place Order
                            </button>

                        </div>

                    </div>

                </div>

            </form>

            <!-- Delivery Estimate -->

            <script>

                (function () {

                    var cityInput = document.getElementById('checkoutCity');

                    var shippingAmount = document.getElementById('checkoutShippingAmount');

                    var totalAmount = document.getElementById('checkoutTotalAmount');

                    var placeOrderButton = document.querySelector('.checkout-place-order');

                    var subtotal = <?= json_encode((float) $subtotal) ?>;

                    var freeShippingEnabled = <?= json_encode((bool) $shippingSettings['free_shipping_enabled']) ?>;

                    var freeDeliveryThreshold = <?= json_encode((float) $shippingSettings['free_shipping_minimum_order']) ?>;

                    var cityDeliveryFees = <?= json_encode(
                        $shippingSettings['city_fees'],
                        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                    ) ?>;

                    function formatPrice(amount) {

                        return 'Rs. ' + amount.toLocaleString('en-PK', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                    }

                    function updateDeliveryEstimate() {

                        var city = cityInput.value.trim().toLowerCase();

                        var fee;

                        if (city === '') {

                            shippingAmount.textContent = 'Enter city';

                            totalAmount.textContent = 'Enter city';

                            placeOrderButton.disabled = true;

                            return;

                        }

                        if (
                            freeShippingEnabled &&
                            subtotal >= freeDeliveryThreshold
                        ) {

                            fee = 0;

                        } else if (
                            Object.prototype.hasOwnProperty.call(cityDeliveryFees, city)
                        ) {

                            fee = Number(cityDeliveryFees[city]);

                        } else {

                            shippingAmount.textContent = 'City rate unavailable';

                            totalAmount.textContent = 'City rate unavailable';

                            placeOrderButton.disabled = true;

                            return;

                        }

                        shippingAmount.textContent = fee === 0
                            ? 'Free'
                            : formatPrice(fee);

                        totalAmount.textContent = formatPrice(subtotal + fee);

                        placeOrderButton.disabled = false;

                    }

                    cityInput.addEventListener('input', updateDeliveryEstimate);

                    updateDeliveryEstimate();

                })();

            </script>

        </section>

    <?php endif; ?>

</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

</body>
</html>

