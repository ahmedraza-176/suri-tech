
<?php
session_start();

require_once "../config/connection.php";
require_once "../config/safepay.php";
require_once "../includes/notifications/EmailService.php";
require_once __DIR__ . '/../includes/shipping.php';

/*
|--------------------------------------------------------------------------
| BASIC VALIDATION
|--------------------------------------------------------------------------
*/

function paymentFail($message, $logMessage = null)
{
    if ($logMessage !== null) {
        error_log("[SAFEPAY] " . $logMessage);
    }

    $_SESSION['safepay_error'] = $message;

    header(
        "Location: payment-failed.php?error=" .
        urlencode($message)
    );
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    paymentFail("Invalid payment request.");
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$checkout_data = $_SESSION['checkout_data'] ?? null;
$safepay = $_SESSION['safepay'] ?? null;

if (!$checkout_data || !$safepay) {
    paymentFail("Your checkout session has expired.");
}

if (
    empty($safepay['tracker_token']) ||
    empty($safepay['guest_jwt'])
) {
    paymentFail("Safepay session is incomplete.");
}

if (
    isset($checkout_data['user_id']) &&
    (int) $checkout_data['user_id'] !== $user_id
) {
    paymentFail("Invalid checkout session.");
}

if (
    isset($safepay['user_id']) &&
    (int) $safepay['user_id'] !== $user_id
) {
    paymentFail("Invalid Safepay session.");
}

/*
|--------------------------------------------------------------------------
| PREVENT DUPLICATE ORDER SUBMISSION
|--------------------------------------------------------------------------
*/

if (!empty($_SESSION['payment_order_number'])) {
    header("Location: payment-success.php");
    exit();
}

$transient_token = trim($_POST['transient_token'] ?? '');

if ($transient_token === '') {
    paymentFail("Payment token is missing.");
}

$tracker_token = $safepay['tracker_token'];
$guest_jwt = $safepay['guest_jwt'];

/*
|--------------------------------------------------------------------------
| VERIFY PAYMENT WITH SAFEPAY
|--------------------------------------------------------------------------
|
| IMPORTANT:
| Confirm the final verification endpoint and response structure
| from your Safepay merchant documentation before production use.
|
| Do not treat an empty next_actions array or NO_OP alone as proof
| that the payment has been captured successfully.
|--------------------------------------------------------------------------
*/

function verifySafepayPayment($trackerToken, $guestJwt, $transientToken)
{
    $url = SAFEPAY_API_URL .
        "/order/payments/v3/" .
        urlencode($trackerToken);

    $payload = [
        "payload" => [
            "transient_token" => $transientToken
        ]
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Bearer " . $guestJwt
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false || $curlError !== '') {
        throw new Exception("Safepay connection failed.");
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        throw new Exception("Invalid Safepay response.");
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $message =
            $data['status']['message'] ??
            $data['message'] ??
            "Safepay rejected the payment request.";

        throw new Exception($message);
    }

    return $data;
}

/*
|--------------------------------------------------------------------------
| SEND PAYMENT REQUEST
|--------------------------------------------------------------------------
*/

try {
    $safepay_response = verifySafepayPayment(
        $tracker_token,
        $guest_jwt,
        $transient_token
    );
} catch (Exception $e) {
    paymentFail(
        "Safepay could not process the payment. Please try again.",
        $e->getMessage()
    );
}

$_SESSION['safepay_process_response'] = $safepay_response;

/*
|--------------------------------------------------------------------------
| GET TRACKER INFORMATION
|--------------------------------------------------------------------------
*/

$tracker =
    $safepay_response['data']['tracker'] ??
    $safepay_response['tracker'] ??
    null;

if (!is_array($tracker)) {
    paymentFail(
        "Safepay payment verification is incomplete.",
        "Tracker missing from response."
    );
}

$_SESSION['safepay_tracker'] = $tracker;

/*
|--------------------------------------------------------------------------
| HANDLE NEXT ACTIONS
|--------------------------------------------------------------------------
*/

$next_actions =
    $tracker['next_actions'] ??
    $safepay_response['data']['next_actions'] ??
    [];

if (!is_array($next_actions)) {
    paymentFail("Invalid Safepay next-action response.");
}

/*
|--------------------------------------------------------------------------
| 3D SECURE / ADDITIONAL ACTIONS
|--------------------------------------------------------------------------
*/

if (isset($next_actions['CYBERSOURCE'])) {

    $cybersource = $next_actions['CYBERSOURCE'];
    $kind = $cybersource['kind'] ?? '';

    if ($kind === 'PAYER_AUTHENTICATION_SETUP') {
        $_SESSION['safepay_next_action'] = $cybersource;

        header("Location: online-payment.php?step=3ds");
        exit();
    }

    if ($kind === 'GENERATE_CAPTURE_CONTEXT') {
        $_SESSION['safepay_next_action'] = $cybersource;

        header("Location: online-payment.php?step=capture-context");
        exit();
    }

    if ($kind !== 'NO_OP') {
        paymentFail(
            "Additional payment verification is required."
        );
    }
}

/*
|--------------------------------------------------------------------------
| PAYMENT STATUS CHECK
|--------------------------------------------------------------------------
|
| A successful HTTP response is NOT necessarily a successful payment.
| This code intentionally requires an explicit successful status.
|
| Map this field to the exact final status returned by Safepay's
| documented payment-verification response.
|--------------------------------------------------------------------------
*/

$payment_status_from_gateway =
    strtolower(
        (string) (
            $tracker['status'] ??
            $safepay_response['data']['status'] ??
            $safepay_response['status'] ??
            ''
        )
    );

$successful_statuses = [
    'paid',
    'succeeded',
    'success',
    'captured',
    'completed'
];

if (!in_array($payment_status_from_gateway, $successful_statuses, true)) {
    paymentFail(
        "Payment has not been confirmed by Safepay.",
        "Unconfirmed payment status: " . $payment_status_from_gateway
    );
}

/*
|--------------------------------------------------------------------------
| CHECKOUT INFORMATION
|--------------------------------------------------------------------------
*/

$full_name = trim($checkout_data['full_name'] ?? '');
$email = trim($checkout_data['email'] ?? '');
$phone = trim($checkout_data['phone'] ?? '');
$city = trim($checkout_data['city'] ?? '');
$address = trim($checkout_data['address'] ?? '');
$coupon_code = trim($checkout_data['coupon_code'] ?? '');

if (
    $full_name === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $phone === '' ||
    $city === '' ||
    $address === ''
) {
    paymentFail("Checkout information is incomplete.");
}

/*
|--------------------------------------------------------------------------
| FETCH CART
|--------------------------------------------------------------------------
*/

$cart_sql = "
    SELECT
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
            LIMIT 1
        ) AS product_image
    FROM cart c
    INNER JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
";

$cart_stmt = mysqli_prepare($conn, $cart_sql);

if (!$cart_stmt) {
    paymentFail("Unable to prepare cart query.", mysqli_error($conn));
}

mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
mysqli_stmt_execute($cart_stmt);

$cart_result = mysqli_stmt_get_result($cart_stmt);

$cart_items = [];
$subtotal = 0;

while ($row = mysqli_fetch_assoc($cart_result)) {

    $quantity = (int) $row['quantity'];
    $stock = (int) $row['stock'];

    if (
        $quantity <= 0 ||
        $row['status'] !== 'available' ||
        $stock < $quantity
    ) {
        paymentFail("One or more products are no longer available.");
    }

    $price = (
        $row['sale_price'] !== null &&
        (float) $row['sale_price'] > 0
    )
        ? (float) $row['sale_price']
        : (float) $row['price'];

    $itemSubtotal = $price * $quantity;

    $row['final_price'] = $price;
    $row['item_subtotal'] = $itemSubtotal;

    $subtotal += $itemSubtotal;

    $cart_items[] = $row;
}

mysqli_stmt_close($cart_stmt);

if (count($cart_items) === 0) {
    paymentFail("Your cart is empty.");
}

/*
|--------------------------------------------------------------------------
| COUPON VALIDATION
|--------------------------------------------------------------------------
*/

$discount = 0;
$coupon_id = 0;

if ($coupon_code !== '') {

    $coupon_sql = "
        SELECT *
        FROM coupons
        WHERE code = ?
          AND status = 'active'
        LIMIT 1
    ";

    $coupon_stmt = mysqli_prepare($conn, $coupon_sql);

    if (!$coupon_stmt) {
        paymentFail("Unable to validate coupon.");
    }

    mysqli_stmt_bind_param($coupon_stmt, "s", $coupon_code);
    mysqli_stmt_execute($coupon_stmt);

    $coupon_result = mysqli_stmt_get_result($coupon_stmt);
    $coupon = mysqli_fetch_assoc($coupon_result);

    mysqli_stmt_close($coupon_stmt);

    if ($coupon) {

        $valid = true;

        if ($subtotal < (float) $coupon['minimum_order']) {
            $valid = false;
        }

        if (
            !empty($coupon['start_date']) &&
            strtotime($coupon['start_date']) > time()
        ) {
            $valid = false;
        }

        if (
            !empty($coupon['end_date']) &&
            strtotime($coupon['end_date']) < time()
        ) {
            $valid = false;
        }

        if (
            $coupon['usage_limit'] !== null &&
            (int) $coupon['used_count'] >= (int) $coupon['usage_limit']
        ) {
            $valid = false;
        }

        if ($valid) {

            $coupon_id = (int) $coupon['id'];

            if ($coupon['discount_type'] === 'percentage') {
                $discount = $subtotal *
                    ((float) $coupon['discount_value'] / 100);
            } else {
                $discount = (float) $coupon['discount_value'];
            }

            $discount = min($discount, $subtotal);
        } else {
            paymentFail(
                "Your coupon is no longer valid. Please contact support before retrying."
            );
        }
    } else {
        paymentFail("The applied coupon is no longer available.");
    }
}

/*
|--------------------------------------------------------------------------
| CALCULATE TOTAL
|--------------------------------------------------------------------------
*/

$shippingSettings = getStoreShippingSettings($conn);
$shipping_fee = calculateStoreShippingFee(
    max(0.0, $subtotal - $discount),
    $city,
    $shippingSettings
);

if ($shipping_fee === null) {
    paymentFail(
        trim($city) === ''
            ? "Checkout delivery city is missing."
            : "A delivery fee is not configured for this city."
    );
}

$total_amount = max(
    0,
    $subtotal - $discount + $shipping_fee
);

/*
|--------------------------------------------------------------------------
| VERIFY AMOUNT AGAINST SAFEPAY SESSION
|--------------------------------------------------------------------------
|
| The Safepay session amount should be the same amount that was
| originally charged. This check helps prevent amount mismatches.
|--------------------------------------------------------------------------
*/

$expected_amount_minor = (int) round($total_amount * 100);

if (
    isset($safepay['amount_minor']) &&
    (int) $safepay['amount_minor'] !== $expected_amount_minor
) {
    paymentFail(
        "The checkout amount does not match the payment amount."
    );
}

/*
|--------------------------------------------------------------------------
| CREATE ORDER
|--------------------------------------------------------------------------
*/

$order_number = "ORD-" .
    date("YmdHis") . "-" .
    strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

$payment_method = 'online_payment';
$payment_status = 'paid';
$order_status = 'confirmed';

mysqli_begin_transaction($conn);

try {

    /*
    |--------------------------------------------------------------------------
    | LOCK AND RECHECK STOCK
    |--------------------------------------------------------------------------
    */

    foreach ($cart_items as $item) {

        $product_id = (int) $item['product_id'];
        $quantity = (int) $item['quantity'];

        $lock_sql = "
            SELECT stock, status
            FROM products
            WHERE id = ?
            FOR UPDATE
        ";

        $lock_stmt = mysqli_prepare($conn, $lock_sql);
        mysqli_stmt_bind_param($lock_stmt, "i", $product_id);
        mysqli_stmt_execute($lock_stmt);

        $lock_result = mysqli_stmt_get_result($lock_stmt);
        $locked_product = mysqli_fetch_assoc($lock_result);

        mysqli_stmt_close($lock_stmt);

        if (
            !$locked_product ||
            $locked_product['status'] !== 'available' ||
            (int) $locked_product['stock'] < $quantity
        ) {
            throw new Exception("Product stock is no longer available.");
        }
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT ORDER
    |--------------------------------------------------------------------------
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
            order_status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $order_stmt = mysqli_prepare($conn, $order_sql);

    if (!$order_stmt) {
        throw new Exception("Order query preparation failed.");
    }

    mysqli_stmt_bind_param(
        $order_stmt,
        "isssssddddsss",
        $user_id,
        $order_number,
        $full_name,
        $email,
        $phone,
        $address,
        $subtotal,
        $discount,
        $shipping_fee,
        $total_amount,
        $payment_method,
        $payment_status,
        $order_status
    );

    if (!mysqli_stmt_execute($order_stmt)) {
        throw new Exception("Order creation failed.");
    }

    $order_id = mysqli_insert_id($conn);
    mysqli_stmt_close($order_stmt);

    /*
    |--------------------------------------------------------------------------
    | INSERT ORDER ITEMS AND REDUCE STOCK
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
    ";

    $stock_stmt = mysqli_prepare($conn, $stock_sql);

    if (!$item_stmt || !$stock_stmt) {
        throw new Exception("Unable to prepare order item queries.");
    }

    foreach ($cart_items as $item) {

        $product_id = (int) $item['product_id'];
        $product_name = $item['name'];
        $price = (float) $item['final_price'];
        $quantity = (int) $item['quantity'];
        $item_subtotal = (float) $item['item_subtotal'];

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
            throw new Exception("Order item creation failed.");
        }

        mysqli_stmt_bind_param(
            $stock_stmt,
            "iiii",
            $quantity,
            $quantity,
            $product_id,
            $quantity
        );

        if (!mysqli_stmt_execute($stock_stmt)) {
            throw new Exception("Product stock update failed.");
        }

        if (mysqli_stmt_affected_rows($stock_stmt) !== 1) {
            throw new Exception("Product stock update was not completed.");
        }
    }

    mysqli_stmt_close($item_stmt);
    mysqli_stmt_close($stock_stmt);

    /*
    |--------------------------------------------------------------------------
    | UPDATE COUPON USAGE
    |--------------------------------------------------------------------------
    */

    if ($coupon_id > 0 && $discount > 0) {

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

        $coupon_update_stmt = mysqli_prepare($conn, $coupon_update_sql);
        mysqli_stmt_bind_param($coupon_update_stmt, "i", $coupon_id);

        if (!mysqli_stmt_execute($coupon_update_stmt)) {
            throw new Exception("Coupon update failed.");
        }

        if (mysqli_stmt_affected_rows($coupon_update_stmt) !== 1) {
            throw new Exception("Coupon usage limit has been reached.");
        }

        mysqli_stmt_close($coupon_update_stmt);

        $usage_sql = "
            INSERT INTO coupon_usage
            (
                coupon_id,
                user_id,
                order_id,
                discount_amount
            )
            VALUES (?, ?, ?, ?)
        ";

        $usage_stmt = mysqli_prepare($conn, $usage_sql);

        mysqli_stmt_bind_param(
            $usage_stmt,
            "iiid",
            $coupon_id,
            $user_id,
            $order_id,
            $discount
        );

        if (!mysqli_stmt_execute($usage_stmt)) {
            throw new Exception("Coupon usage record failed.");
        }

        mysqli_stmt_close($usage_stmt);
    }

    /*
    |--------------------------------------------------------------------------
    | CLEAR CART
    |--------------------------------------------------------------------------
    */

    $clear_sql = "DELETE FROM cart WHERE user_id = ?";
    $clear_stmt = mysqli_prepare($conn, $clear_sql);

    mysqli_stmt_bind_param($clear_stmt, "i", $user_id);

    if (!mysqli_stmt_execute($clear_stmt)) {
        throw new Exception("Unable to clear cart.");
    }

    mysqli_stmt_close($clear_stmt);

    /*
    |--------------------------------------------------------------------------
    | COMMIT TRANSACTION
    |--------------------------------------------------------------------------
    */

    mysqli_commit($conn);

} catch (Throwable $e) {

    mysqli_rollback($conn);

    error_log("[ORDER CREATION] " . $e->getMessage());

    paymentFail(
        "Payment verification succeeded, but order creation failed. Please contact support.",
        $e->getMessage()
    );
}

/*
|--------------------------------------------------------------------------
| SAVE ORDER SESSION
|--------------------------------------------------------------------------
*/

$_SESSION['payment_order_number'] = $order_number;

/*
|--------------------------------------------------------------------------
| CLEAR CHECKOUT AND PAYMENT SESSION
|--------------------------------------------------------------------------
*/

unset(
    $_SESSION['checkout_data'],
    $_SESSION['safepay'],
    $_SESSION['safepay_tracker'],
    $_SESSION['safepay_next_action'],
    $_SESSION['safepay_process_response']
);

/*
|--------------------------------------------------------------------------
| SEND ORDER EMAILS
|--------------------------------------------------------------------------
|
| Email failures must not undo an already-created order.
| Confirm these method names and arguments against EmailService.php.
|--------------------------------------------------------------------------
*/

try {

    $emailService = new EmailService();

    $emailService->sendOrderEmail(
        $email,
        $full_name,
        $order_number,
        'paid',
        $total_amount,
        $cart_items
    );

    $emailService->sendAdminOrderEmail(
        $order_number,
        $full_name,
        $email,
        $total_amount
    );

} catch (Throwable $e) {
    error_log("[ORDER EMAIL] " . $e->getMessage());
}

/*
|--------------------------------------------------------------------------
| SUCCESS
|--------------------------------------------------------------------------
*/

header("Location: payment-success.php");
exit();

?>
