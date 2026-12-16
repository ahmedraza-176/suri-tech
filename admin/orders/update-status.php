<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../includes/notifications/EmailService.php";

/*
=========================================
ONLY POST REQUEST
=========================================
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

/*
=========================================
GET FORM DATA
=========================================
*/

$order_id = (int) ($_POST['order_id'] ?? 0);

$payment_status = strtolower(trim($_POST['payment_status'] ?? ''));
$order_status = strtolower(trim($_POST['order_status'] ?? ''));

if ($order_id <= 0) {
    header("Location: index.php?error=Invalid+order+ID");
    exit();
}

/*
=========================================
VALIDATE PAYMENT STATUS
=========================================
*/

$allowed_payment_status = [
    'pending',
    'paid',
    'failed',
    'refunded'
];

if (!in_array($payment_status, $allowed_payment_status, true)) {
    header("Location: view.php?id=$order_id&error=Invalid+payment+status");
    exit();
}

/*
=========================================
VALIDATE ORDER STATUS
=========================================
*/

$allowed_order_status = [
    'pending',
    'confirmed',
    'processing',
    'shipped',
    'delivered',
    'cancelled'
];

if (!in_array($order_status, $allowed_order_status, true)) {
    header("Location: view.php?id=$order_id&error=Invalid+order+status");
    exit();
}

/*
=========================================
GET EXISTING ORDER DETAILS
=========================================
*/

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        order_number,
        full_name,
        email,
        total_amount,
        payment_status,
        order_status
     FROM orders
     WHERE id = ?
     LIMIT 1"
);

if (!$check_stmt) {
    error_log("Order SELECT prepare failed: " . mysqli_error($conn));

    header("Location: index.php?error=Database+error");
    exit();
}

mysqli_stmt_bind_param($check_stmt, "i", $order_id);
mysqli_stmt_execute($check_stmt);

$result = mysqli_stmt_get_result($check_stmt);
$order = mysqli_fetch_assoc($result);

mysqli_stmt_close($check_stmt);

if (!$order) {
    header("Location: index.php?error=Order+not+found");
    exit();
}

/*
=========================================
CHECK WHAT CHANGED
=========================================
*/

$oldPaymentStatus = $order['payment_status'];
$oldOrderStatus = $order['order_status'];

$paymentChanged = ($oldPaymentStatus !== $payment_status);
$orderChanged = ($oldOrderStatus !== $order_status);

$hasChanges = ($paymentChanged || $orderChanged);

/*
=========================================
UPDATE ORDER
=========================================
*/

$stmt = mysqli_prepare(
    $conn,
    "UPDATE orders
     SET
        payment_status = ?,
        order_status = ?
     WHERE id = ?"
);

if (!$stmt) {
    error_log("Order UPDATE prepare failed: " . mysqli_error($conn));

    header("Location: view.php?id=$order_id&error=Database+error");
    exit();
}

mysqli_stmt_bind_param(
    $stmt,
    "ssi",
    $payment_status,
    $order_status,
    $order_id
);

if (!mysqli_stmt_execute($stmt)) {

    error_log("Order UPDATE failed: " . mysqli_stmt_error($stmt));

    mysqli_stmt_close($stmt);

    header("Location: view.php?id=$order_id&error=Failed+to+update+order");
    exit();
}

mysqli_stmt_close($stmt);

/*
=========================================
SEND CUSTOMER EMAIL
=========================================
*/

if ($hasChanges) {

    try {

        error_log(
            "Order status changed. Order: " .
            $order['order_number'] .
            " | Customer: " .
            $order['email']
        );

        $emailService = new EmailService();

        $notificationStatus =
            "Order Status: " . ucfirst($order_status) .
            "\nPayment Status: " . ucfirst($payment_status);

        $itemsStmt = mysqli_prepare(
            $conn,
            "SELECT
                oi.product_name,
                oi.price,
                oi.quantity,
                (
                    SELECT pi.image
                    FROM product_images pi
                    WHERE pi.product_id = oi.product_id
                      AND pi.is_primary = 1
                    LIMIT 1
                ) AS product_image
             FROM order_items oi
             WHERE oi.order_id = ?
             ORDER BY oi.id ASC"
        );

        if (!$itemsStmt) {
            throw new Exception("Unable to load order items for customer email: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($itemsStmt, "i", $order_id);

        if (!mysqli_stmt_execute($itemsStmt)) {
            $itemsError = mysqli_stmt_error($itemsStmt);
            mysqli_stmt_close($itemsStmt);
            throw new Exception("Unable to load order items for customer email: " . $itemsError);
        }

        $itemsResult = mysqli_stmt_get_result($itemsStmt);
        $orderItems = [];

        while ($item = mysqli_fetch_assoc($itemsResult)) {
            $orderItems[] = $item;
        }

        mysqli_stmt_close($itemsStmt);

        $emailResult = $emailService->sendOrderEmail(
            $order['email'],
            $order['full_name'],
            $order['order_number'],
            $notificationStatus,
            $order['total_amount'],
            $orderItems
        );

        if (!empty($emailResult['success'])) {

            error_log(
                "Customer notification email sent successfully. Order: " .
                $order['order_number'] .
                " | Email: " . $order['email']
            );

        } else {

            error_log(
                "Customer notification email failed. Order: " .
                $order['order_number'] .
                " | Email: " . $order['email'] .
                " | Error: " .
                ($emailResult['message'] ?? 'Unknown error')
            );
        }

    } catch (Throwable $e) {

        error_log(
            "Customer order email exception. Order: " .
            $order['order_number'] .
            " | Error: " . $e->getMessage()
        );
    }
}

/*
=========================================
SUCCESS REDIRECT
=========================================
*/

header(
    "Location: view.php?id=$order_id&success=Order+updated+successfully"
);

exit();

?>
