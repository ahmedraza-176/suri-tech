
<?php

session_start();

/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| PAYMENT ERROR MESSAGE
|--------------------------------------------------------------------------
*/

$error = trim($_GET['error'] ?? '');

if ($error === '') {
    $error = "Your payment could not be completed. Please try again.";
}

/*
|--------------------------------------------------------------------------
| SAFE ERROR OUTPUT
|--------------------------------------------------------------------------
*/

$error = htmlspecialchars(
    $error,
    ENT_QUOTES,
    'UTF-8'
);

/*
|--------------------------------------------------------------------------
| CLEAR SAFEPAY SESSION
|--------------------------------------------------------------------------
|
| Checkout data ko clear nahi kar rahe.
| Is se user dobara payment try kar sakta hai.
|
*/

unset($_SESSION['safepay']);
unset($_SESSION['safepay_tracker_response']);
unset($_SESSION['safepay_process_response']);
unset($_SESSION['safepay_next_action']);

/*
|--------------------------------------------------------------------------
| STORE BASE PATH
|--------------------------------------------------------------------------
*/

$storeBase = rtrim(
    dirname(dirname($_SERVER['SCRIPT_NAME'])),
    '/\\'
);

if ($storeBase === '/' || $storeBase === '\\') {
    $storeBase = '';
}

$retryUrl = $storeBase . '/checkout/details.php';
$cartUrl = $storeBase . '/cart/index.php';
$homeUrl = $storeBase . '/index.php';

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

    <title>Payment Failed - Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        rel="stylesheet"
        href="../css/tailwind.css?v=20261203-2"
    >

</head>

<body class="store-subpage checkout-page bg-gray-50">

    <?php
    include __DIR__ . "/../partials-frontend/partials/header.php";
    ?>

    <main class="min-h-[65vh] flex items-center justify-center px-4 py-12">

        <div class="w-full max-w-2xl">

            <div class="bg-white border border-gray-200 rounded-3xl shadow-lg p-6 sm:p-10 text-center">

                <!-- ERROR ICON -->

                <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-red-100 flex items-center justify-center">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="w-10 h-10 text-red-600"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                    >

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 18L18 6M6 6l12 12"
                        />

                    </svg>

                </div>

                <!-- TITLE -->

                <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-3">

                    Payment Failed

                </h1>

                <p class="text-gray-600 max-w-lg mx-auto leading-relaxed">

                    We could not complete your online payment.
                    Your order has not been confirmed.

                </p>

                <!-- ERROR MESSAGE -->

                <div class="mt-7 bg-red-50 border border-red-200 rounded-2xl p-5 text-left">

                    <div class="flex items-center gap-2 mb-2">

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 text-red-600"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 9v2m0 4h.01M10.29 3.86l-8.1 14.02A2 2 0 003.92 21h16.16a2 2 0 001.73-3.12l-8.1-14.02a2 2 0 00-3.46 0z"
                            />

                        </svg>

                        <p class="font-semibold text-red-800">

                            Payment Error

                        </p>

                    </div>

                    <p class="text-sm text-red-700 break-words">

                        <?= $error ?>

                    </p>

                </div>

                <!-- INFORMATION -->

                <div class="mt-5 bg-gray-50 border border-gray-200 rounded-2xl p-5 text-left">

                    <h2 class="font-semibold text-gray-800 mb-2">

                        What happens next?

                    </h2>

                    <ul class="space-y-2 text-sm text-gray-600">

                        <li class="flex gap-2">

                            <span class="text-red-500">â€¢</span>

                            Your online payment was not confirmed.

                        </li>

                        <li class="flex gap-2">

                            <span class="text-red-500">â€¢</span>

                            Please check your payment details before trying again.

                        </li>

                        <li class="flex gap-2">

                            <span class="text-red-500">â€¢</span>

                            If money was deducted, contact the store support team before making another payment.

                        </li>

                    </ul>

                </div>

                <!-- BUTTONS -->

                <div class="mt-8 flex flex-col sm:flex-row justify-center gap-3">

                    <a
                        href="<?= htmlspecialchars($retryUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700 transition"
                    >

                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >

                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M4 4v5h5M20 20v-5h-5M5.64 9A7 7 0 0118.36 6L20 9M4 15l1.64 3A7 7 0 0018.36 15"
                            />

                        </svg>

                        Try Again

                    </a>

                    <a
                        href="<?= htmlspecialchars($cartUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="inline-flex items-center justify-center px-6 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-100 transition"
                    >

                        View Cart

                    </a>

                </div>

                <div class="mt-4">

                    <a
                        href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="text-sm text-gray-500 hover:text-blue-600 transition"
                    >

                        Continue Shopping

                    </a>

                </div>

                <!-- SUPPORT NOTE -->

                <p class="mt-8 text-xs text-gray-400">

                    If you need help, please contact our store support team.

                </p>

            </div>

        </div>

    </main>

    <?php
    include __DIR__ . "/../partials-frontend/partials/footer.php";
    ?>

</body>
</html>

