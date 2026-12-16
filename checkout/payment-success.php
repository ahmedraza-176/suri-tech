<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";


/*
|--------------------------------------------------------------------------
| GET ORDER NUMBER
|--------------------------------------------------------------------------
*/

$order_number = $_SESSION['payment_order_number'] ?? '';

/*
|--------------------------------------------------------------------------
| CLEAR PAYMENT SESSION
|--------------------------------------------------------------------------
*/

unset($_SESSION['safepay']);
unset($_SESSION['safepay_tracker_response']);
unset($_SESSION['safepay_process_response']);
unset($_SESSION['safepay_next_action']);
unset($_SESSION['checkout_data']);
unset($_SESSION['payment_order_number']);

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

    <title>
        Payment Successful - Suri's Tech
    </title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../css/tailwind.css?v=20261203-2">

</head>


<body class="store-subpage checkout-page">


<?php include __DIR__ . "/../partials-frontend/partials/header.php"; ?>


<!-- =========================================================
     SUCCESS
========================================================= -->

<main class="max-w-3xl mx-auto px-6 py-16 store-subpage-main checkout-result-main">

    <div
        class="bg-white border rounded-2xl p-10 text-center shadow-sm"
    >


        <!-- SUCCESS ICON -->

        <div
            class="w-20 h-20 mx-auto mb-6 rounded-full bg-green-100 flex items-center justify-center"
        >

            <svg
                xmlns="http://www.w3.org/2000/svg"
                class="w-10 h-10 text-green-600"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >

                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M5 13l4 4L19 7"
                />

            </svg>

        </div>


        <!-- TITLE -->

        <h1
            class="text-3xl font-bold text-gray-900 mb-3"
        >

            Payment Successful!

        </h1>


        <p
            class="text-gray-600 max-w-xl mx-auto"
        >

            Your online payment has been successfully completed.
            Thank you for your order.

        </p>


        <!-- ORDER NUMBER -->

        <?php if (!empty($order_number)): ?>

            <div
                class="mt-6 bg-green-50 border border-green-200 rounded-xl p-5"
            >

                <p
                    class="text-sm text-gray-600 mb-1"
                >
                    Order Number
                </p>


                <p
                    class="text-xl font-bold text-green-700"
                >

                    <?php
                    echo htmlspecialchars($order_number);
                    ?>

                </p>

            </div>

        <?php endif; ?>


        <!-- MESSAGE -->

        <div
            class="mt-6 bg-gray-50 border rounded-xl p-4 text-left"
        >

            <p class="text-sm text-gray-600">

                Your order has been received and will be processed
                by our team.

            </p>

        </div>


        <!-- BUTTONS -->

        <div
            class="mt-8 flex flex-col sm:flex-row justify-center gap-4"
        >

            <a
                href="../accounts/index.php"
                class="px-6 py-3 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700 transition"
            >
                My Account
            </a>


            <a
                href="../products/index.php"
                class="px-6 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition"
            >
                Continue Shopping
            </a>


            <a
                href="../index.php"
                class="px-6 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50 transition"
            >
                Home
            </a>

        </div>


    </div>

</main>

<?php include __DIR__ . "/../partials-frontend/partials/footer.php"; ?>


</body>

</html>

