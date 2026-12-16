<?php

session_start();

$isLoggedIn = isset($_SESSION['user_id']);
$isGuestOrder = !$isLoggedIn && isset($_SESSION['guest_order_number']);

$order_number = isset($_GET['order']) && is_string($_GET['order'])
    ? trim($_GET['order'])
    : '';

if ($order_number === '' || strlen($order_number) > 50) {
    header("Location: ../products/index.php");
    exit();
}

if (!$isLoggedIn && (!$isGuestOrder || !hash_equals((string) $_SESSION['guest_order_number'], $order_number))) {
    header("Location: ../products/index.php");
    exit();
}

require_once __DIR__ . '/../config/connection.php';

$orderQuery = $isLoggedIn
    ? "SELECT payment_method, total_amount, payment_bank_name, payment_account_title, payment_account_number
       FROM orders WHERE order_number = ? AND user_id = ? LIMIT 1"
    : "SELECT payment_method, total_amount, payment_bank_name, payment_account_title, payment_account_number
       FROM orders WHERE order_number = ? AND user_id IS NULL LIMIT 1";

$orderStmt = mysqli_prepare($conn, $orderQuery);
if (!$orderStmt) {
    error_log('Order confirmation query prepare failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Unable to load your order confirmation.');
}
if ($isLoggedIn) {
    $userId = (int) $_SESSION['user_id'];
    mysqli_stmt_bind_param($orderStmt, 'si', $order_number, $userId);
} else {
    mysqli_stmt_bind_param($orderStmt, 's', $order_number);
}
if (!mysqli_stmt_execute($orderStmt)) {
    error_log('Order confirmation query failed: ' . mysqli_stmt_error($orderStmt));
    mysqli_stmt_close($orderStmt);
    http_response_code(500);
    exit('Unable to load your order confirmation.');
}
$orderResult = mysqli_stmt_get_result($orderStmt);
$order = mysqli_fetch_assoc($orderResult);
mysqli_stmt_close($orderStmt);

if (!$order) {
    header('Location: ../products/index.php');
    exit();
}

$bankTransferSettings = $order['payment_method'] === 'bank_transfer'
    ? [
        'bank_name' => $order['payment_bank_name'],
        'account_title' => $order['payment_account_title'],
        'account_number' => $order['payment_account_number']
    ]
    : null;

$storeBase = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Order Placed - Suri's Tech</title>

    <link rel="stylesheet" href="../css/tailwind.css?v=20261203-2">

    <style>
        body.order-success-popup-page {
            background: #eef2f7;
        }

        body.order-success-popup-page .checkout-result-main {
            width: 100%;
            min-height: 58vh;
            margin: 0;
            padding: clamp(36px, 7vh, 72px) 20px;
            background: transparent;
        }

        body.order-success-popup-page .checkout-result-card {
            width: min(640px, calc(100vw - 32px));
            padding: 48px 46px;
            border: 1px solid #edf0f4;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 18px 55px rgba(15, 23, 42, .12);
        }

        body.order-success-popup-page .checkout-result-icon {
            width: 88px;
            height: 88px;
            margin-bottom: 24px;
            background: transparent;
            color: #0878ff;
        }

        body.order-success-popup-page .checkout-result-icon svg {
            width: 50px;
            height: 50px;
            stroke: currentColor;
            stroke-width: 2.1;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        body.order-success-popup-page .checkout-result-title {
            color: #0f172a;
            font-size: 30px;
            font-weight: 900;
            letter-spacing: -.8px;
        }

        body.order-success-popup-page .checkout-result-message {
            color: #64748b;
            font-size: 15px;
        }

        body.order-success-popup-page .checkout-result-order {
            margin: 34px 0 24px;
            padding: 18px 20px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
        }

        body.order-success-popup-page .checkout-result-order-label {
            margin-bottom: 8px;
            color: #64748b;
        }

        body.order-success-popup-page .checkout-result-order-number {
            margin: 0;
            color: #0f172a;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 18px;
        }

        body.order-success-popup-page .checkout-result-actions {
            margin: 0;
            gap: 12px;
        }

        body.order-success-popup-page .checkout-result-button {
            height: 46px;
            min-height: 46px;
            border-radius: 8px;
        }

        body.order-success-popup-page .checkout-result-button-primary {
            background: #0878ff;
        }

        body.order-success-popup-page .checkout-result-button-secondary {
            border-color: #dbe3ef;
            color: #0f172a;
        }

        body.store-dark-mode.order-success-popup-page {
            background: #0b1220;
        }

        body.store-dark-mode.order-success-popup-page .checkout-result-main {
            background: rgba(2, 6, 23, .72);
        }

        body.store-dark-mode.order-success-popup-page .checkout-result-card {
            border-color: #26364f;
            background: #111c2d;
        }

        body.store-dark-mode.order-success-popup-page .checkout-result-title,
        body.store-dark-mode.order-success-popup-page .checkout-result-order-number {
            color: #f1f5f9;
        }

        body.store-dark-mode.order-success-popup-page .checkout-result-message,
        body.store-dark-mode.order-success-popup-page .checkout-result-order-label {
            color: #a8b7cc;
        }

        body.store-dark-mode.order-success-popup-page .checkout-result-order {
            border-color: #31415a;
            background: #0b1220;
        }

        body.store-dark-mode.order-success-popup-page .checkout-result-button-secondary {
            border-color: #48617f;
            background: #111c2d;
            color: #eff6ff;
        }

        @media (max-width: 520px) {
            body.order-success-popup-page .checkout-result-main {
                padding: 16px;
            }

            body.order-success-popup-page .checkout-result-card {
                width: calc(100vw - 32px);
                padding: 34px 20px 24px;
            }

            body.order-success-popup-page .checkout-result-icon {
                width: 72px;
                height: 72px;
            }

            body.order-success-popup-page .checkout-result-title {
                font-size: 24px;
            }

            body.order-success-popup-page .checkout-result-order {
                margin: 24px 0 18px;
            }
        }
    </style>

</head>

<body class="store-subpage checkout-page order-success-popup-page">

    <?php include __DIR__ . "/../partials-frontend/partials/header.php"; ?>

    <main class="store-subpage-main checkout-result-main">
    <section class="checkout-result-card store-page-panel" aria-labelledby="order-success-title">

        <div class="checkout-result-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
                <path d="M5.5 12.5l4 4L18.5 7" />
            </svg>
        </div>

        <h1 id="order-success-title" class="checkout-result-title">
            Order Placed Successfully
        </h1>

        <p class="checkout-result-message">
            Thank you for your order. Your order has been received.
        </p>

        <?php if ($order['payment_method'] === 'bank_transfer' && $bankTransferSettings !== null): ?>
            <div class="checkout-result-order" role="note">
                <p class="checkout-result-order-label">Bank Transfer Payment</p>
                <p class="checkout-result-message">Please transfer the full order amount to the bank account below. Your order will remain pending until payment is verified.</p>
                <p class="checkout-result-order-number" style="margin-top: 12px;">Rs. <?= number_format((float) $order['total_amount'], 2) ?></p>
                <p class="checkout-result-message" style="margin-top: 12px;">
                    <?= htmlspecialchars($bankTransferSettings['bank_name'], ENT_QUOTES, 'UTF-8') ?><br>
                    Account Title: <?= htmlspecialchars($bankTransferSettings['account_title'], ENT_QUOTES, 'UTF-8') ?><br>
                    Account Number / IBAN: <?= htmlspecialchars($bankTransferSettings['account_number'], ENT_QUOTES, 'UTF-8') ?>
                </p>
                <p class="checkout-result-message" style="margin-top: 12px;">TapTap Send and other third-party remittance payments are not accepted.</p>
            </div>
        <?php endif; ?>

        <div class="checkout-result-order">

            <p class="checkout-result-order-label">
                Order Number
            </p>

            <p class="checkout-result-order-number">
                <?php echo htmlspecialchars($order_number); ?>
            </p>

        </div>

        <div class="checkout-result-actions">

            <?php if ($isLoggedIn): ?>
                <a
                    href="../accounts/index.php"
                    class="checkout-result-button checkout-result-button-primary"
                >
                    My Account
                </a>
            <?php endif; ?>

            <a
                href="../products/index.php"
                class="checkout-result-button checkout-result-button-secondary"
            >
                Continue Shopping
            </a>

        </div>

    </section>
    </main>

    <?php include __DIR__ . "/../partials-frontend/partials/footer.php"; ?>

</body>

</html>

