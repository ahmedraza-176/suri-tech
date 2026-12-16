<?php

session_start();

require_once "config/connection.php";
require_once __DIR__ . '/../includes/shipping.php';

$shippingSettings = getStoreShippingSettings($conn);


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| ADD TO CART
|--------------------------------------------------------------------------
*/

if (isset($_GET['add'])) {

    $product_id = (int) $_GET['add'];

    if ($product_id > 0) {

        // Check product
        $productQuery = "
            SELECT id, stock, status
            FROM products
            WHERE id = ?
            LIMIT 1
        ";

        $productStmt = mysqli_prepare($conn, $productQuery);
        mysqli_stmt_bind_param($productStmt, "i", $product_id);
        mysqli_stmt_execute($productStmt);

        $productResult = mysqli_stmt_get_result($productStmt);
        $product = mysqli_fetch_assoc($productResult);

        mysqli_stmt_close($productStmt);


        if ($product && $product['status'] === 'available' && $product['stock'] > 0) {

            // Check existing cart item
            $checkQuery = "
                SELECT id, quantity
                FROM cart
                WHERE user_id = ?
                AND product_id = ?
                LIMIT 1
            ";

            $checkStmt = mysqli_prepare($conn, $checkQuery);
            mysqli_stmt_bind_param(
                $checkStmt,
                "ii",
                $user_id,
                $product_id
            );

            mysqli_stmt_execute($checkStmt);

            $checkResult = mysqli_stmt_get_result($checkStmt);
            $existingCart = mysqli_fetch_assoc($checkResult);

            mysqli_stmt_close($checkStmt);


            if ($existingCart) {

                $newQuantity = $existingCart['quantity'] + 1;

                if ($newQuantity > $product['stock']) {
                    $newQuantity = $product['stock'];
                }

                $updateQuery = "
                    UPDATE cart
                    SET quantity = ?
                    WHERE id = ?
                    AND user_id = ?
                ";

                $updateStmt = mysqli_prepare($conn, $updateQuery);

                mysqli_stmt_bind_param(
                    $updateStmt,
                    "iii",
                    $newQuantity,
                    $existingCart['id'],
                    $user_id
                );

                mysqli_stmt_execute($updateStmt);

                mysqli_stmt_close($updateStmt);

            } else {

                $insertQuery = "
                    INSERT INTO cart
                    (user_id, product_id, quantity)
                    VALUES (?, ?, 1)
                ";

                $insertStmt = mysqli_prepare($conn, $insertQuery);

                mysqli_stmt_bind_param(
                    $insertStmt,
                    "ii",
                    $user_id,
                    $product_id
                );

                mysqli_stmt_execute($insertStmt);

                mysqli_stmt_close($insertStmt);
            }
        }
    }


    header("Location: cart.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| UPDATE CART QUANTITY
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {

    $cart_id = (int)($_POST['cart_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    if ($cart_id > 0) {

        // Get product stock
        $stockQuery = "
            SELECT p.stock
            FROM cart c
            INNER JOIN products p
                ON c.product_id = p.id
            WHERE c.id = ?
            AND c.user_id = ?
            LIMIT 1
        ";

        $stockStmt = mysqli_prepare($conn, $stockQuery);

        mysqli_stmt_bind_param(
            $stockStmt,
            "ii",
            $cart_id,
            $user_id
        );

        mysqli_stmt_execute($stockStmt);

        $stockResult = mysqli_stmt_get_result($stockStmt);
        $stockData = mysqli_fetch_assoc($stockResult);

        mysqli_stmt_close($stockStmt);


        if ($stockData) {

            $stock = (int)$stockData['stock'];

            if ($quantity < 1) {
                $quantity = 1;
            }

            if ($quantity > $stock) {
                $quantity = $stock;
            }


            $updateQuery = "
                UPDATE cart
                SET quantity = ?
                WHERE id = ?
                AND user_id = ?
            ";

            $updateStmt = mysqli_prepare($conn, $updateQuery);

            mysqli_stmt_bind_param(
                $updateStmt,
                "iii",
                $quantity,
                $cart_id,
                $user_id
            );

            mysqli_stmt_execute($updateStmt);

            mysqli_stmt_close($updateStmt);
        }
    }

    header("Location: cart.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| REMOVE ITEM
|--------------------------------------------------------------------------
*/

if (isset($_GET['remove'])) {

    $cart_id = (int) $_GET['remove'];

    if ($cart_id > 0) {

        $deleteQuery = "
            DELETE FROM cart
            WHERE id = ?
            AND user_id = ?
        ";

        $deleteStmt = mysqli_prepare($conn, $deleteQuery);

        mysqli_stmt_bind_param(
            $deleteStmt,
            "ii",
            $cart_id,
            $user_id
        );

        mysqli_stmt_execute($deleteStmt);

        mysqli_stmt_close($deleteStmt);
    }

    header("Location: cart.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| CLEAR CART
|--------------------------------------------------------------------------
*/

if (isset($_GET['clear'])) {

    $clearQuery = "
        DELETE FROM cart
        WHERE user_id = ?
    ";

    $clearStmt = mysqli_prepare($conn, $clearQuery);

    mysqli_stmt_bind_param(
        $clearStmt,
        "i",
        $user_id
    );

    mysqli_stmt_execute($clearStmt);

    mysqli_stmt_close($clearStmt);

    header("Location: cart.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| GET CART ITEMS
|--------------------------------------------------------------------------
*/

$cartQuery = "
    SELECT
        c.id AS cart_id,
        c.product_id,
        c.quantity,

        p.name,
        p.slug,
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

    INNER JOIN products p
        ON c.product_id = p.id

    WHERE c.user_id = ?

    ORDER BY c.id DESC
";

$cartStmt = mysqli_prepare($conn, $cartQuery);

mysqli_stmt_bind_param(
    $cartStmt,
    "i",
    $user_id
);

mysqli_stmt_execute($cartStmt);

$cartResult = mysqli_stmt_get_result($cartStmt);

$cartItems = [];

$subtotal = 0;

while ($row = mysqli_fetch_assoc($cartResult)) {

    $price = (!empty($row['sale_price']) && $row['sale_price'] > 0)
        ? (float)$row['sale_price']
        : (float)$row['price'];

    $row['final_price'] = $price;

    $row['item_total'] = $price * (int)$row['quantity'];

    $subtotal += $row['item_total'];

    $cartItems[] = $row;
}

mysqli_stmt_close($cartStmt);


$total = $subtotal;

?>

<?php include "partials-frontend/partials/header.php"; ?>


<main class="bg-gray-50 min-h-screen">


    <!-- PAGE HEADER -->

    <section class="bg-white border-b border-gray-200">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Shopping Cart
            </h1>

            <p class="text-gray-500 mt-2">
                Review your items before checkout.
            </p>

        </div>

    </section>


    <!-- CART -->

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">


        <?php if (empty($cartItems)): ?>


            <!-- EMPTY CART -->

            <div class="max-w-2xl mx-auto bg-white border border-gray-200 rounded-2xl p-10 text-center">


                <div class="w-20 h-20 mx-auto bg-gray-100 rounded-full flex items-center justify-center">

                    <svg class="w-10 h-10 text-gray-400"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">

                        <path stroke-linecap="round"
                              stroke-linejoin="round"
                              stroke-width="2"
                              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9h14l-2-9M10 21h4"/>

                    </svg>

                </div>


                <h2 class="text-2xl font-bold text-gray-900 mt-6">
                    Your cart is empty
                </h2>


                <p class="text-gray-500 mt-2">
                    You haven't added any products to your cart yet.
                </p>


                <a href="products.php"
                   class="inline-flex items-center justify-center mt-6 px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition">

                    Continue Shopping

                </a>

            </div>


        <?php else: ?>


            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">


                <!-- CART ITEMS -->

                <div class="lg:col-span-2">


                    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden">


                        <!-- Header -->

                        <div class="px-6 py-5 border-b border-gray-200 flex items-center justify-between">

                            <div>

                                <h2 class="text-xl font-bold text-gray-900">
                                    Cart Items
                                </h2>

                                <p class="text-sm text-gray-500 mt-1">

                                    <?php echo count($cartItems); ?>

                                    <?php echo count($cartItems) == 1 ? 'product' : 'products'; ?>

                                </p>

                            </div>


                            <a href="cart.php?clear=1"
                               onclick="return confirm('Are you sure you want to clear your cart?');"
                               class="text-sm text-red-500 hover:text-red-600 font-medium">

                                Clear Cart

                            </a>

                        </div>


                        <!-- Items -->

                        <div class="divide-y divide-gray-100">


                            <?php foreach ($cartItems as $item): ?>


                                <div class="p-5 sm:p-6">


                                    <div class="flex flex-col sm:flex-row gap-5">


                                        <!-- IMAGE -->

                                        <a href="product-details.php?slug=<?php echo urlencode($item['slug']); ?>"
                                           class="w-28 h-28 bg-gray-50 border border-gray-200 rounded-xl flex items-center justify-center overflow-hidden flex-shrink-0">

                                            <?php if (!empty($item['product_image'])): ?>

                                                <img
                                                    src="uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>"
                                                    alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                    class="w-full h-full object-contain p-3"
                                                >

                                            <?php else: ?>

                                                <span class="text-xs text-gray-400">
                                                    No Image
                                                </span>

                                            <?php endif; ?>

                                        </a>


                                        <!-- PRODUCT INFO -->

                                        <div class="flex-1 min-w-0">


                                            <div class="flex items-start justify-between gap-4">


                                                <div>

                                                    <a href="product-details.php?slug=<?php echo urlencode($item['slug']); ?>"
                                                       class="font-semibold text-gray-900 hover:text-green-600 transition">

                                                        <?php echo htmlspecialchars($item['name']); ?>

                                                    </a>


                                                    <p class="text-sm text-gray-500 mt-1">

                                                        Rs.
                                                        <?php echo number_format($item['final_price'], 2); ?>

                                                        each

                                                    </p>

                                                </div>


                                                <!-- REMOVE -->

                                                <a href="cart.php?remove=<?php echo (int)$item['cart_id']; ?>"
                                                   onclick="return confirm('Remove this item from your cart?');"
                                                   class="text-gray-400 hover:text-red-500 transition">

                                                    <svg class="w-5 h-5"
                                                         fill="none"
                                                         stroke="currentColor"
                                                         viewBox="0 0 24 24">

                                                        <path stroke-linecap="round"
                                                              stroke-linejoin="round"
                                                              stroke-width="2"
                                                              d="M6 18L18 6M6 6l12 12"/>

                                                    </svg>

                                                </a>

                                            </div>


                                            <!-- QUANTITY -->

                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mt-5">


                                                <form
                                                    action="cart.php"
                                                    method="POST"
                                                    class="flex items-center gap-2"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="cart_id"
                                                        value="<?php echo (int)$item['cart_id']; ?>"
                                                    >


                                                    <label class="text-sm text-gray-500">
                                                        Quantity
                                                    </label>


                                                    <input
                                                        type="number"
                                                        name="quantity"
                                                        value="<?php echo (int)$item['quantity']; ?>"
                                                        min="1"
                                                        max="<?php echo (int)$item['stock']; ?>"
                                                        class="w-20 h-10 px-3 border border-gray-300 rounded-lg text-center outline-none focus:border-green-500"
                                                    >


                                                    <button
                                                        type="submit"
                                                        name="update_cart"
                                                        class="h-10 px-4 border border-gray-300 hover:border-green-600 hover:text-green-600 rounded-lg text-sm font-medium transition"
                                                    >

                                                        Update

                                                    </button>

                                                </form>


                                                <!-- ITEM TOTAL -->

                                                <div class="text-left sm:text-right">

                                                    <p class="text-xs text-gray-500">
                                                        Item Total
                                                    </p>

                                                    <p class="text-lg font-bold text-gray-900">

                                                        Rs.
                                                        <?php echo number_format($item['item_total'], 2); ?>

                                                    </p>

                                                </div>

                                            </div>


                                            <!-- STOCK -->

                                            <div class="mt-3">

                                                <?php if ((int)$item['stock'] > 0): ?>

                                                    <span class="text-xs text-green-600">

                                                        <?php echo (int)$item['stock']; ?>
                                                        available

                                                    </span>

                                                <?php else: ?>

                                                    <span class="text-xs text-red-500">

                                                        Currently out of stock

                                                    </span>

                                                <?php endif; ?>

                                            </div>


                                        </div>

                                    </div>

                                </div>


                            <?php endforeach; ?>


                        </div>

                    </div>


                    <!-- CONTINUE SHOPPING -->

                    <div class="mt-5">

                        <a href="products.php"
                           class="inline-flex items-center gap-2 text-sm font-medium text-green-600 hover:text-green-700">

                            <svg class="w-4 h-4"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M15 19l-7-7 7-7"/>

                            </svg>

                            Continue Shopping

                        </a>

                    </div>

                </div>


                <!-- ORDER SUMMARY -->

                <div class="lg:col-span-1">


                    <div class="bg-white border border-gray-200 rounded-2xl p-6 sticky top-28">


                        <h2 class="text-xl font-bold text-gray-900 mb-6">
                            Order Summary
                        </h2>


                        <!-- Subtotal -->

                        <div class="flex justify-between text-sm mb-4">

                            <span class="text-gray-500">
                                Subtotal
                            </span>

                            <span class="font-medium text-gray-900">

                                Rs.
                                <?php echo number_format($subtotal, 2); ?>

                            </span>

                        </div>


                        <!-- Shipping -->

                        <div class="flex justify-between text-sm mb-4">

                            <span class="text-gray-500">
                                Delivery Fee
                            </span>

                            <span class="font-medium text-gray-900">

                                <?php echo isStoreFreeShippingEligible((float) $subtotal, $shippingSettings) ? 'Free' : 'Calculated at checkout'; ?>

                            </span>

                        </div>


                        <?php if ($subtotal > 0 && !isStoreFreeShippingEligible((float) $subtotal, $shippingSettings)): ?>

                            <div class="bg-green-50 border border-green-100 rounded-lg p-3 mb-5">

                                <p class="text-xs text-green-700">
                                    Delivery coverage is all Pakistan. A city-specific delivery rate is required unless free shipping applies.
                                    <?php if ($shippingSettings['free_shipping_enabled']): ?>
                                        Orders of Rs. <?php echo number_format($shippingSettings['free_shipping_minimum_order'], 2); ?> or more get free delivery.
                                    <?php endif; ?>
                                </p>

                            </div>

                        <?php elseif (isStoreFreeShippingEligible((float) $subtotal, $shippingSettings)): ?>

                            <div class="bg-green-50 border border-green-100 rounded-lg p-3 mb-5">
                                <p class="text-xs text-green-700">
                                    Your order qualifies for free delivery.
                                </p>
                            </div>

                        <?php endif; ?>


                        <div class="border-t border-gray-200 my-5"></div>


                        <!-- Total -->

                        <div class="flex items-center justify-between mb-6">

                            <span class="text-lg font-bold text-gray-900">
                                Total
                            </span>

                            <span class="text-2xl font-bold text-green-600">

                                Rs.
                                <?php echo number_format($total, 2); ?>

                            </span>

                        </div>


                        <!-- CHECKOUT -->

                        <a href="checkout/details.php"
                           class="w-full h-12 flex items-center justify-center bg-green-600 hover:bg-green-700 text-white rounded-lg font-semibold transition">

                            Proceed to Checkout

                        </a>


                        <!-- PAYMENT INFO -->

                        <div class="mt-5 space-y-3">


                            <div class="flex items-center gap-3 text-sm text-gray-500">

                                <svg class="w-5 h-5 text-green-600"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M5 13l4 4L19 7"/>

                                </svg>

                                Secure checkout

                            </div>


                            <div class="flex items-center gap-3 text-sm text-gray-500">

                                <svg class="w-5 h-5 text-green-600"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M5 13l4 4L19 7"/>

                                </svg>

                                Cash on Delivery available

                            </div>


                            <div class="flex items-center gap-3 text-sm text-gray-500">

                                <svg class="w-5 h-5 text-green-600"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M5 13l4 4L19 7"/>

                                </svg>

                                Easy order tracking

                            </div>


                        </div>

                    </div>

                </div>


            </div>

        <?php endif; ?>

    </section>

</main>


<?php include "partials-frontend/partials/footer.php"; ?>