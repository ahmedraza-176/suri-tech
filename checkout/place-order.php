
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/notifications/EmailService.php';
require_once __DIR__ . '/../includes/notifications/AdminNotificationService.php';
require_once __DIR__ . '/../includes/shipping.php';
require_once __DIR__ . '/../includes/payment-settings.php';

/*
|--------------------------------------------------------------------------
| HELPER: SAFE REDIRECT
|--------------------------------------------------------------------------
*/

function placeOrderRedirect($url)
{
    header("Location: " . $url);
    exit();
}

/*
|--------------------------------------------------------------------------
| LOGIN STATUS
|--------------------------------------------------------------------------
*/

$isLoggedIn = isset($_SESSION['user_id']);

$user_id = $isLoggedIn
    ? (int) $_SESSION['user_id']
    : null;

/*
|--------------------------------------------------------------------------
| POST REQUEST CHECK
|--------------------------------------------------------------------------
*/

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    placeOrderRedirect("details.php");
}

/*
|--------------------------------------------------------------------------
| CSRF VALIDATION
|--------------------------------------------------------------------------
*/

$submittedCsrf = $_POST['checkout_csrf'] ?? '';
$sessionCsrf = $_SESSION['checkout_csrf'] ?? '';

if (
    !is_string($submittedCsrf) ||
    !is_string($sessionCsrf) ||
    $submittedCsrf === '' ||
    $sessionCsrf === '' ||
    !hash_equals($sessionCsrf, $submittedCsrf)
) {
    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Your checkout session expired. Please try again.")
    );
}

/*
|--------------------------------------------------------------------------
| FORM DATA
|--------------------------------------------------------------------------
*/

$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$city = trim($_POST['city'] ?? '');
$address = trim($_POST['address'] ?? '');

$payment_method = trim($_POST['payment_method'] ?? '');

$coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));

$unboxing_video_acknowledged =
    ($_POST['unboxing_video_acknowledged'] ?? '') === '1' ? 1 : 0;

$bank_account_name_confirmed = 0;

$terms_accepted =
    ($_POST['terms_accepted'] ?? '') === '1' ? 1 : 0;

/*
|--------------------------------------------------------------------------
| VALIDATE FORM
|--------------------------------------------------------------------------
*/

if (
    $full_name === '' ||
    $email === '' ||
    $phone === '' ||
    $city === '' ||
    $address === ''
) {
    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Please fill all required fields.")
    );
}

if (
    mb_strlen($full_name) > 100 ||
    mb_strlen($email) > 150 ||
    mb_strlen($phone) > 20 ||
    mb_strlen($city) > 100 ||
    mb_strlen($address) > 1000
) {
    placeOrderRedirect(
        "details.php?error=" .
        urlencode("One or more fields are too long.")
    );
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Please enter a valid email address.")
    );
}

$deliveryAddress = $address . "\nCity: " . $city;

/*
|--------------------------------------------------------------------------
| ALLOWED PAYMENT METHODS
|--------------------------------------------------------------------------
*/

$allowed_payment_methods = [
    'cash_on_delivery',
    'bank_transfer'
];

if (!in_array($payment_method, $allowed_payment_methods, true)) {
    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Invalid or unavailable payment method.")
    );
}

if (
    $unboxing_video_acknowledged !== 1 ||
    $terms_accepted !== 1
) {
    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Please confirm the unboxing video acknowledgement and accept the store terms.")
    );
}

/*
|--------------------------------------------------------------------------
| BANK TRANSFER VALIDATION
|--------------------------------------------------------------------------
*/

if ($payment_method === 'bank_transfer') {

    $bank_account_name_confirmed =
        ($_POST['bank_account_name_confirmed'] ?? '') === '1' ? 1 : 0;

    $bankTransferSettings = getStoreBankTransferSettings($conn);

    $bankTransferAvailable =
        (int) $bankTransferSettings['bank_transfer_enabled'] === 1 &&
        (int) $bankTransferSettings['is_test_account'] !== 1 &&
        trim($bankTransferSettings['bank_name']) !== '' &&
        trim($bankTransferSettings['account_title']) !== '' &&
        trim($bankTransferSettings['account_number']) !== '';

    if (!$bankTransferAvailable) {
        placeOrderRedirect(
            "details.php?error=" .
            urlencode("Bank transfer is currently unavailable. Please select another payment method.")
        );
    }

    if ($bank_account_name_confirmed !== 1) {
        placeOrderRedirect(
            "details.php?error=" .
            urlencode("Please confirm that your bank account is registered under your order name.")
        );
    }

    $payment_bank_name = $bankTransferSettings['bank_name'];
    $payment_account_title = $bankTransferSettings['account_title'];
    $payment_account_number = $bankTransferSettings['account_number'];

} else {

    $payment_bank_name = '';
    $payment_account_title = '';
    $payment_account_number = '';
}

/*
|--------------------------------------------------------------------------
| REGISTERED USER VALIDATION
|--------------------------------------------------------------------------
*/

if ($isLoggedIn) {

    $user_sql = "
        SELECT id
        FROM users
        WHERE id = ?
        LIMIT 1
    ";

    $user_stmt = mysqli_prepare($conn, $user_sql);

    if (!$user_stmt) {
        error_log("User query prepare failed: " . mysqli_error($conn));

        placeOrderRedirect(
            "details.php?error=" .
            urlencode("Unable to process your order.")
        );
    }

    mysqli_stmt_bind_param($user_stmt, "i", $user_id);
    mysqli_stmt_execute($user_stmt);

    $user_result = mysqli_stmt_get_result($user_stmt);

    $user_exists = mysqli_num_rows($user_result) === 1;

    mysqli_stmt_close($user_stmt);

    if (!$user_exists) {
        unset($_SESSION['user_id']);
        placeOrderRedirect("../auth/login.php");
    }
}

/*
|--------------------------------------------------------------------------
| FETCH CART ITEMS
|--------------------------------------------------------------------------
*/

$cart_items = [];
$subtotal = 0.0;

/*
|--------------------------------------------------------------------------
| REGISTERED USER CART
|--------------------------------------------------------------------------
*/

if ($isLoggedIn) {

    $cart_sql = "
        SELECT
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
                  AND pi.is_primary = 1
                ORDER BY pi.id ASC
                LIMIT 1
            ) AS product_image
        FROM cart c
        INNER JOIN products p
            ON p.id = c.product_id
        WHERE c.user_id = ?
        ORDER BY c.id ASC
    ";

    $cart_stmt = mysqli_prepare($conn, $cart_sql);

    if (!$cart_stmt) {
        error_log("Cart query prepare failed: " . mysqli_error($conn));

        placeOrderRedirect(
            "details.php?error=" .
            urlencode("Unable to load your cart.")
        );
    }

    mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
    mysqli_stmt_execute($cart_stmt);

    $cart_result = mysqli_stmt_get_result($cart_stmt);

    while ($row = mysqli_fetch_assoc($cart_result)) {

        $quantity = (int) $row['quantity'];
        $stock = (int) $row['stock'];

        if ($quantity <= 0) {
            mysqli_stmt_close($cart_stmt);

            placeOrderRedirect(
                "../cart/index.php?error=" .
                urlencode("Invalid product quantity in your cart.")
            );
        }

        if (
            $row['status'] !== 'available' ||
            $stock < $quantity
        ) {
            mysqli_stmt_close($cart_stmt);

            placeOrderRedirect(
                "../cart/index.php?error=" .
                urlencode("A product is unavailable or has insufficient stock.")
            );
        }

        $regular_price = (float) $row['price'];
        $sale_price = $row['sale_price'];

        $price = $regular_price;

        if (
            $sale_price !== null &&
            (float) $sale_price > 0 &&
            (float) $sale_price < $regular_price
        ) {
            $price = (float) $sale_price;
        }

        $item_subtotal = round($price * $quantity, 2);

        $subtotal += $item_subtotal;

        $cart_items[] = [
            'product_id' => (int) $row['product_id'],
            'name' => $row['name'],
            'price' => $price,
            'quantity' => $quantity,
            'subtotal' => $item_subtotal,
            'product_image' => $row['product_image'] ?? ''
        ];
    }

    mysqli_stmt_close($cart_stmt);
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
        placeOrderRedirect(
            "../cart/index.php?error=" .
            urlencode("Your cart is empty.")
        );
    }

    foreach ($_SESSION['guest_cart'] as $productId => $quantity) {

        $productId = (int) $productId;
        $quantity = (int) $quantity;

        if ($productId <= 0 || $quantity <= 0) {
            placeOrderRedirect(
                "../cart/index.php?error=" .
                urlencode("Invalid product quantity in your cart.")
            );
        }

        $product_sql = "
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
                      AND pi.is_primary = 1
                    ORDER BY pi.id ASC
                    LIMIT 1
                ) AS product_image
            FROM products p
            WHERE p.id = ?
            LIMIT 1
        ";

        $product_stmt = mysqli_prepare($conn, $product_sql);

        if (!$product_stmt) {
            error_log(
                "Guest product query prepare failed: " . mysqli_error($conn)
            );

            placeOrderRedirect(
                "details.php?error=" .
                urlencode("Unable to load your cart.")
            );
        }

        mysqli_stmt_bind_param(
            $product_stmt,
            "i",
            $productId
        );

        mysqli_stmt_execute($product_stmt);

        $product_result = mysqli_stmt_get_result($product_stmt);

        $row = mysqli_fetch_assoc($product_result);

        mysqli_stmt_close($product_stmt);

        if (!$row) {
            placeOrderRedirect(
                "../cart/index.php?error=" .
                urlencode("A product in your cart no longer exists.")
            );
        }

        $stock = (int) $row['stock'];

        if (
            $row['status'] !== 'available' ||
            $stock < $quantity
        ) {
            placeOrderRedirect(
                "../cart/index.php?error=" .
                urlencode("A product is unavailable or has insufficient stock.")
            );
        }

        $regular_price = (float) $row['price'];
        $sale_price = $row['sale_price'];

        $price = $regular_price;

        if (
            $sale_price !== null &&
            (float) $sale_price > 0 &&
            (float) $sale_price < $regular_price
        ) {
            $price = (float) $sale_price;
        }

        $item_subtotal = round($price * $quantity, 2);

        $subtotal += $item_subtotal;

        $cart_items[] = [
            'product_id' => (int) $row['product_id'],
            'name' => $row['name'],
            'price' => $price,
            'quantity' => $quantity,
            'subtotal' => $item_subtotal,
            'product_image' => $row['product_image'] ?? ''
        ];
    }
}

$subtotal = round($subtotal, 2);

if (empty($cart_items)) {
    placeOrderRedirect(
        "../cart/index.php?error=" .
        urlencode("Your cart is empty.")
    );
}

/*
|--------------------------------------------------------------------------
| COUPON VALIDATION
|--------------------------------------------------------------------------
*/

$discount = 0.0;
$coupon_id = null;

if ($coupon_code !== '') {

    $coupon_sql = "
        SELECT
            id,
            code,
            discount_type,
            discount_value,
            minimum_order,
            usage_limit,
            used_count,
            start_date,
            end_date
        FROM coupons
        WHERE code = ?
          AND status = 'active'
        LIMIT 1
    ";

    $coupon_stmt = mysqli_prepare($conn, $coupon_sql);

    if (!$coupon_stmt) {
        error_log("Coupon query prepare failed: " . mysqli_error($conn));

        placeOrderRedirect(
            "details.php?error=" .
            urlencode("Unable to validate the coupon.")
        );
    }

    mysqli_stmt_bind_param($coupon_stmt, "s", $coupon_code);
    mysqli_stmt_execute($coupon_stmt);

    $coupon_result = mysqli_stmt_get_result($coupon_stmt);

    if (mysqli_num_rows($coupon_result) === 0) {

        mysqli_stmt_close($coupon_stmt);

        placeOrderRedirect(
            "details.php?error=" .
            urlencode("Invalid or inactive coupon code.")
        );
    }

    $coupon = mysqli_fetch_assoc($coupon_result);

    mysqli_stmt_close($coupon_stmt);

    $now = date('Y-m-d H:i:s');

    if (
        !empty($coupon['start_date']) &&
        $now < $coupon['start_date']
    ) {
        placeOrderRedirect(
            "details.php?error=" .
            urlencode("This coupon is not active yet.")
        );
    }

    if (
        !empty($coupon['end_date']) &&
        $now > $coupon['end_date']
    ) {
        placeOrderRedirect(
            "details.php?error=" .
            urlencode("This coupon has expired.")
        );
    }

    if (
        $coupon['usage_limit'] !== null &&
        (int) $coupon['used_count'] >= (int) $coupon['usage_limit']
    ) {
        placeOrderRedirect(
            "details.php?error=" .
            urlencode("This coupon has reached its usage limit.")
        );
    }

    if ($subtotal < (float) $coupon['minimum_order']) {
        placeOrderRedirect(
            "details.php?error=" .
            urlencode("Your order does not meet the coupon minimum.")
        );
    }

    $discount_value = (float) $coupon['discount_value'];

    if ($coupon['discount_type'] === 'percentage') {

        if ($discount_value < 0 || $discount_value > 100) {
            placeOrderRedirect(
                "details.php?error=" .
                urlencode("Invalid coupon discount.")
            );
        }

        $discount = ($subtotal * $discount_value) / 100;

    } else {

        $discount = $discount_value;
    }

    $discount = max(0, min($discount, $subtotal));

    $discount = round($discount, 2);

    $coupon_id = (int) $coupon['id'];
}

/*
|--------------------------------------------------------------------------
| SHIPPING AND TOTAL
|--------------------------------------------------------------------------
*/

$shippingSettings = getStoreShippingSettings($conn);

$shipping_fee = calculateStoreShippingFee(
    max(0.0, $subtotal - $discount),
    $city,
    $shippingSettings
);

if ($shipping_fee === null) {

    $shippingError = trim($city) === ''
        ? "Please enter your delivery city."
        : "A delivery fee has not been configured for this city. Please contact the store.";

    placeOrderRedirect(
        "details.php?error=" .
        urlencode($shippingError)
    );
}

$total_amount = round(
    $subtotal - $discount + $shipping_fee,
    2
);

if ($total_amount <= 0) {
    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Invalid order total.")
    );
}

/*
|--------------------------------------------------------------------------
| ONLINE PAYMENT
|--------------------------------------------------------------------------
|
| Online payment is not currently included in the allowed payment methods.
| This block is retained from your existing code.
|--------------------------------------------------------------------------
*/

if ($payment_method === 'online_payment') {

    $_SESSION['checkout_data'] = [
        'user_id' => $user_id,
        'full_name' => $full_name,
        'email' => $email,
        'phone' => $phone,
        'address' => $deliveryAddress,
        'city' => $city,
        'payment_method' => 'online_payment',
        'coupon_code' => $coupon_code,
        'coupon_id' => $coupon_id,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'shipping_fee' => $shipping_fee,
        'total_amount' => $total_amount,
        'cart_items' => $cart_items,
        'created_at' => time()
    ];

    unset($_SESSION['checkout_csrf']);

    session_write_close();

    placeOrderRedirect("start-payment.php");
}

/*
|--------------------------------------------------------------------------
| GENERATE ORDER NUMBER
|--------------------------------------------------------------------------
*/

try {

    $order_number = 'ORD-' .
        date('YmdHis') . '-' .
        strtoupper(bin2hex(random_bytes(3)));

} catch (Throwable $e) {

    error_log("Order number generation failed: " . $e->getMessage());

    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Unable to create your order.")
    );
}

/*
|--------------------------------------------------------------------------
| PAYMENT STATUS
|--------------------------------------------------------------------------
*/

if (
    $payment_method === 'cash_on_delivery' ||
    $payment_method === 'bank_transfer'
) {

    $payment_status = 'pending';

} else {

    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Unsupported payment method.")
    );
}

/*
|--------------------------------------------------------------------------
| DATABASE TRANSACTION
|--------------------------------------------------------------------------
*/

$transactionStarted = false;

try {

    if (!mysqli_begin_transaction($conn)) {
        throw new Exception("Could not start database transaction.");
    }

    $transactionStarted = true;

    /*
    |--------------------------------------------------------------------------
    | INSERT ORDER
    |--------------------------------------------------------------------------
    |
    | IMPORTANT:
    | Guest: user_id is SQL NULL.
    | Registered: user_id is the actual logged-in user's ID.
    |--------------------------------------------------------------------------
    */

    if ($isLoggedIn) {

        $order_sql = "
            INSERT INTO orders
            (
                user_id,
                order_number,
                full_name,
                email,
                phone,
                address,
                subtotal,
                discount,
                shipping_fee,
                total_amount,
                payment_method,
                payment_status,
                unboxing_video_acknowledged,
                bank_account_name_confirmed,
                terms_accepted,
                payment_bank_name,
                payment_account_title,
                payment_account_number,
                order_status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ";

        $order_stmt = mysqli_prepare($conn, $order_sql);

        if (!$order_stmt) {
            throw new Exception(
                "Order query prepare failed: " . mysqli_error($conn)
            );
        }

        mysqli_stmt_bind_param(
            $order_stmt,
            "isssssddddssiiisss",
            $user_id,
            $order_number,
            $full_name,
            $email,
            $phone,
            $deliveryAddress,
            $subtotal,
            $discount,
            $shipping_fee,
            $total_amount,
            $payment_method,
            $payment_status,
            $unboxing_video_acknowledged,
            $bank_account_name_confirmed,
            $terms_accepted,
            $payment_bank_name,
            $payment_account_title,
            $payment_account_number
        );

    } else {

        /*
        | SQL NULL is written directly.
        | It is not converted to 0.
        */

        $order_sql = "
            INSERT INTO orders
            (
                user_id,
                order_number,
                full_name,
                email,
                phone,
                address,
                subtotal,
                discount,
                shipping_fee,
                total_amount,
                payment_method,
                payment_status,
                unboxing_video_acknowledged,
                bank_account_name_confirmed,
                terms_accepted,
                payment_bank_name,
                payment_account_title,
                payment_account_number,
                order_status
            )
            VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ";

        $order_stmt = mysqli_prepare($conn, $order_sql);

        if (!$order_stmt) {
            throw new Exception(
                "Guest order query prepare failed: " . mysqli_error($conn)
            );
        }

        mysqli_stmt_bind_param(
            $order_stmt,
            "sssssddddssiiisss",
            $order_number,
            $full_name,
            $email,
            $phone,
            $deliveryAddress,
            $subtotal,
            $discount,
            $shipping_fee,
            $total_amount,
            $payment_method,
            $payment_status,
            $unboxing_video_acknowledged,
            $bank_account_name_confirmed,
            $terms_accepted,
            $payment_bank_name,
            $payment_account_title,
            $payment_account_number
        );
    }

    if (!mysqli_stmt_execute($order_stmt)) {
        throw new Exception(
            "Order insert failed: " . mysqli_stmt_error($order_stmt)
        );
    }

    $order_id = mysqli_insert_id($conn);

    mysqli_stmt_close($order_stmt);

    /*
    |--------------------------------------------------------------------------
    | INSERT ORDER ITEMS
    |--------------------------------------------------------------------------
    */

    $item_sql = "
        INSERT INTO order_items
        (
            order_id,
            product_id,
            product_name,
            price,
            quantity,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $item_stmt = mysqli_prepare($conn, $item_sql);

    if (!$item_stmt) {
        throw new Exception(
            "Order item query prepare failed: " . mysqli_error($conn)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PRODUCT STOCK
    |--------------------------------------------------------------------------
    */

    $stock_sql = "
        UPDATE products
        SET
            stock = stock - ?,
            status = CASE
                WHEN stock - ? <= 0 THEN 'out_of_stock'
                ELSE 'available'
            END
        WHERE id = ?
          AND stock >= ?
          AND status = 'available'
    ";

    $stock_stmt = mysqli_prepare($conn, $stock_sql);

    if (!$stock_stmt) {
        throw new Exception(
            "Stock query prepare failed: " . mysqli_error($conn)
        );
    }

    foreach ($cart_items as $item) {

        $product_id = (int) $item['product_id'];
        $product_name = $item['name'];
        $price = (float) $item['price'];
        $quantity = (int) $item['quantity'];
        $item_subtotal = (float) $item['subtotal'];

        /*
        | Save order item.
        */

        mysqli_stmt_bind_param(
            $item_stmt,
            "iisdid",
            $order_id,
            $product_id,
            $product_name,
            $price,
            $quantity,
            $item_subtotal
        );

        if (!mysqli_stmt_execute($item_stmt)) {
            throw new Exception(
                "Order item insert failed: " . mysqli_stmt_error($item_stmt)
            );
        }

        /*
        | Reduce stock only if enough stock is still available.
        */

        mysqli_stmt_bind_param(
            $stock_stmt,
            "iiii",
            $quantity,
            $quantity,
            $product_id,
            $quantity
        );

        if (!mysqli_stmt_execute($stock_stmt)) {
            throw new Exception(
                "Stock update failed: " . mysqli_stmt_error($stock_stmt)
            );
        }

        if (mysqli_stmt_affected_rows($stock_stmt) !== 1) {
            throw new Exception(
                "Product stock changed. Please review your cart."
            );
        }
    }

    mysqli_stmt_close($item_stmt);
    mysqli_stmt_close($stock_stmt);

    /*
    |--------------------------------------------------------------------------
    | COUPON USAGE
    |--------------------------------------------------------------------------
    */

    if ($coupon_id !== null) {

        $coupon_update_sql = "
            UPDATE coupons
            SET used_count = used_count + 1
            WHERE id = ?
              AND status = 'active'
              AND (
                    usage_limit IS NULL
                    OR used_count < usage_limit
              )
        ";

        $coupon_update_stmt = mysqli_prepare(
            $conn,
            $coupon_update_sql
        );

        if (!$coupon_update_stmt) {
            throw new Exception(
                "Coupon update prepare failed: " . mysqli_error($conn)
            );
        }

        mysqli_stmt_bind_param(
            $coupon_update_stmt,
            "i",
            $coupon_id
        );

        if (!mysqli_stmt_execute($coupon_update_stmt)) {
            throw new Exception(
                "Coupon update failed: " .
                mysqli_stmt_error($coupon_update_stmt)
            );
        }

        if (mysqli_stmt_affected_rows($coupon_update_stmt) !== 1) {

            mysqli_stmt_close($coupon_update_stmt);

            throw new Exception(
                "This coupon has reached its usage limit."
            );
        }

        mysqli_stmt_close($coupon_update_stmt);

        /*
        |--------------------------------------------------------------------------
        | SAVE COUPON USAGE
        |--------------------------------------------------------------------------
        |
        | Guest user_id = SQL NULL.
        | Registered user_id = actual user ID.
        |--------------------------------------------------------------------------
        */

        if ($isLoggedIn) {

            $coupon_usage_sql = "
                INSERT INTO coupon_usage
                (
                    coupon_id,
                    user_id,
                    order_id,
                    discount_amount
                )
                VALUES (?, ?, ?, ?)
            ";

            $coupon_usage_stmt = mysqli_prepare(
                $conn,
                $coupon_usage_sql
            );

            if (!$coupon_usage_stmt) {
                throw new Exception(
                    "Coupon usage prepare failed: " . mysqli_error($conn)
                );
            }

            mysqli_stmt_bind_param(
                $coupon_usage_stmt,
                "iiid",
                $coupon_id,
                $user_id,
                $order_id,
                $discount
            );

        } else {

            $coupon_usage_sql = "
                INSERT INTO coupon_usage
                (
                    coupon_id,
                    user_id,
                    order_id,
                    discount_amount
                )
                VALUES (?, NULL, ?, ?)
            ";

            $coupon_usage_stmt = mysqli_prepare(
                $conn,
                $coupon_usage_sql
            );

            if (!$coupon_usage_stmt) {
                throw new Exception(
                    "Guest coupon usage prepare failed: " . mysqli_error($conn)
                );
            }

            mysqli_stmt_bind_param(
                $coupon_usage_stmt,
                "iid",
                $coupon_id,
                $order_id,
                $discount
            );
        }

        if (!mysqli_stmt_execute($coupon_usage_stmt)) {
            throw new Exception(
                "Coupon usage insert failed: " .
                mysqli_stmt_error($coupon_usage_stmt)
            );
        }

        mysqli_stmt_close($coupon_usage_stmt);
    }

    /*
    |--------------------------------------------------------------------------
    | CLEAR REGISTERED USER CART
    |--------------------------------------------------------------------------
    */

    if ($isLoggedIn) {

        $clear_cart_sql = "
            DELETE FROM cart
            WHERE user_id = ?
        ";

        $clear_cart_stmt = mysqli_prepare($conn, $clear_cart_sql);

        if (!$clear_cart_stmt) {
            throw new Exception(
                "Clear cart prepare failed: " . mysqli_error($conn)
            );
        }

        mysqli_stmt_bind_param(
            $clear_cart_stmt,
            "i",
            $user_id
        );

        if (!mysqli_stmt_execute($clear_cart_stmt)) {
            throw new Exception(
                "Clear cart failed: " . mysqli_stmt_error($clear_cart_stmt)
            );
        }

        mysqli_stmt_close($clear_cart_stmt);
    }

    /*
    |--------------------------------------------------------------------------
    | COMMIT TRANSACTION
    |--------------------------------------------------------------------------
    */

    if (!mysqli_commit($conn)) {
        throw new Exception(
            "Database transaction could not be committed."
        );
    }

    $transactionStarted = false;

    /*
    |--------------------------------------------------------------------------
    | CLEAR GUEST SESSION CART AFTER SUCCESS
    |--------------------------------------------------------------------------
    */

    if (!$isLoggedIn) {
        $_SESSION['guest_cart'] = [];
    }

    /*
    |--------------------------------------------------------------------------
    | SEND EMAILS
    |--------------------------------------------------------------------------
    */

    try {

        $emailService = new EmailService();

        $customerEmailResult = $emailService->sendOrderEmail(
            $email,
            $full_name,
            $order_number,
            'pending',
            $total_amount,
            $cart_items
        );

        $adminEmailResult = $emailService->sendAdminOrderEmail(
            $order_number,
            $full_name,
            $email,
            $total_amount
        );

    } catch (Throwable $emailError) {

        error_log(
            "Order email error: " . $emailError->getMessage()
        );
    }

    if (!$isLoggedIn) {
        AdminNotificationService::recordGuestEvent(
            $conn,
            $full_name,
            $email,
            'guest_order_placed'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SUCCESS
    |--------------------------------------------------------------------------
    */

    unset($_SESSION['checkout_data']);
    unset($_SESSION['checkout_csrf']);

    if (!$isLoggedIn) {
        // Allow the guest to view this confirmation once without an account.
        $_SESSION['guest_order_number'] = $order_number;
    }

    placeOrderRedirect(
        "success.php?order=" . urlencode($order_number)
    );

} catch (Throwable $e) {

    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    error_log(
        "Order placement failed: " . $e->getMessage()
    );

    placeOrderRedirect(
        "details.php?error=" .
        urlencode("Order could not be placed. Please check your cart and try again.")
    );
}

?>
