```php
<?php

session_start();

require_once "../config/connection.php";
require_once "../config/safepay.php";

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function onlinePaymentRedirect($url)
{
    header("Location: " . $url);
    exit();
}

function onlinePaymentEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {
    onlinePaymentRedirect("../auth/login.php");
}

$user_id = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| CHECKOUT SESSION
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['checkout_data']) ||
    !is_array($_SESSION['checkout_data'])
) {
    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Checkout session expired. Please checkout again.")
    );
}

$checkout = $_SESSION['checkout_data'];

/*
|--------------------------------------------------------------------------
| CHECK CHECKOUT USER
|--------------------------------------------------------------------------
|
| Agar user_id checkout_data mein saved hai to match check hoga.
| Agar saved nahi hai to current login session use hogi.
|--------------------------------------------------------------------------
*/

if (
    isset($checkout['user_id']) &&
    (int) $checkout['user_id'] !== $user_id
) {
    unset(
        $_SESSION['checkout_data'],
        $_SESSION['safepay']
    );

    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Invalid checkout session.")
    );
}

/*
|--------------------------------------------------------------------------
| SAFEPAY SESSION
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['safepay']) ||
    !is_array($_SESSION['safepay'])
) {
    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Payment session expired. Please start payment again.")
    );
}

$safepay = $_SESSION['safepay'];

/*
|--------------------------------------------------------------------------
| REQUIRED SAFEPAY VALUES
|--------------------------------------------------------------------------
*/

$tracker_token = trim(
    $safepay['tracker_token'] ?? ''
);

$guest_jwt = trim(
    $safepay['guest_jwt'] ?? ''
);

if ($tracker_token === '' || $guest_jwt === '') {

    error_log(
        "Safepay session missing tracker_token or guest_jwt."
    );

    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Payment session expired. Please try again.")
    );
}

/*
|--------------------------------------------------------------------------
| OPTIONAL USER ID CHECK
|--------------------------------------------------------------------------
*/

if (
    isset($safepay['user_id']) &&
    (int) $safepay['user_id'] !== $user_id
) {
    error_log("Safepay session user mismatch.");

    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Invalid payment session.")
    );
}

/*
|--------------------------------------------------------------------------
| CHECK AMOUNT
|--------------------------------------------------------------------------
*/

$total_amount = (float) (
    $checkout['total_amount'] ??
    $safepay['amount'] ??
    0
);

$session_amount = (float) (
    $safepay['amount'] ??
    $total_amount
);

if ($total_amount <= 0) {
    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Invalid checkout amount.")
    );
}

if (abs($total_amount - $session_amount) > 0.01) {

    error_log(
        "Safepay amount mismatch. Checkout: " .
        $total_amount .
        " Session: " .
        $session_amount
    );

    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Payment amount does not match checkout.")
    );
}

/*
|--------------------------------------------------------------------------
| SESSION AGE
|--------------------------------------------------------------------------
|
| Expiry tabhi check hogi jab created_at available ho.
| Missing created_at ko automatically expired nahi samjha jayega.
|--------------------------------------------------------------------------
*/

$created_at = (int) (
    $safepay['created_at'] ?? 0
);

if ($created_at > 0 && (time() - $created_at) > 600) {

    unset(
        $_SESSION['safepay'],
        $_SESSION['safepay_capture_response']
    );

    onlinePaymentRedirect(
        "details.php?error=" .
        urlencode("Payment session expired. Please try again.")
    );
}

/*
|--------------------------------------------------------------------------
| SAFEPAY CONFIGURATION
|--------------------------------------------------------------------------
*/

if (
    !defined('SAFEPAY_API_URL') ||
    trim(SAFEPAY_API_URL) === ''
) {
    error_log("SAFEPAY_API_URL is missing.");

    onlinePaymentRedirect(
        "payment-failed.php?error=" .
        urlencode("Payment service is unavailable.")
    );
}

if (!function_exists('curl_init')) {
    onlinePaymentRedirect(
        "payment-failed.php?error=" .
        urlencode("Payment service is unavailable.")
    );
}

/*
|--------------------------------------------------------------------------
| GET ERROR
|--------------------------------------------------------------------------
*/

$error = trim($_GET['error'] ?? '');
$error = substr($error, 0, 250);

/*
|--------------------------------------------------------------------------
| GET EXISTING CAPTURE CONTEXT
|--------------------------------------------------------------------------
*/

$capture_context = trim(
    $_SESSION['safepay']['capture_context'] ?? ''
);

/*
|--------------------------------------------------------------------------
| GENERATE CAPTURE CONTEXT
|--------------------------------------------------------------------------
*/

if ($capture_context === '') {

    $url = rtrim(SAFEPAY_API_URL, '/') .
        "/order/payments/v3/" .
        rawurlencode($tracker_token);

    $payload = [
        "payload" => []
    ];

    $json_payload = json_encode($payload);

    if ($json_payload === false) {
        error_log("Safepay JSON encoding failed.");

        onlinePaymentRedirect(
            "payment-failed.php?error=" .
            urlencode("Unable to initialize payment.")
        );
    }

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $json_payload,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Bearer " . $guest_jwt
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => false
    ]);

    $response = curl_exec($ch);

    $http_code = (int) curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

    $curl_error = curl_error($ch);

    curl_close($ch);

    if ($response === false) {

        error_log(
            "Safepay connection error: " . $curl_error
        );

        onlinePaymentRedirect(
            "payment-failed.php?error=" .
            urlencode("Unable to connect to payment service.")
        );
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {

        error_log("Invalid Safepay capture context response.");

        onlinePaymentRedirect(
            "payment-failed.php?error=" .
            urlencode("Invalid payment gateway response.")
        );
    }

    if ($http_code < 200 || $http_code >= 300) {

        error_log(
            "Safepay capture context HTTP error: " .
            $http_code
        );

        onlinePaymentRedirect(
            "payment-failed.php?error=" .
            urlencode("Unable to initialize secure payment.")
        );
    }

    $_SESSION['safepay_capture_response'] = $data;

    $capture_context =
        $data['data']['action']['token']
        ?? $data['data']['capture_context']
        ?? $data['action']['token']
        ?? $data['capture_context']
        ?? '';

    if (
        !is_string($capture_context) ||
        trim($capture_context) === ''
    ) {

        error_log(
            "Safepay capture context missing from API response."
        );

        onlinePaymentRedirect(
            "payment-failed.php?error=" .
            urlencode("Secure payment form could not be initialized.")
        );
    }

    $capture_context = trim($capture_context);

    $_SESSION['safepay']['capture_context'] =
        $capture_context;
}

/*
|--------------------------------------------------------------------------
| CUSTOMER INFORMATION
|--------------------------------------------------------------------------
*/

$user_name = trim(
    $checkout['full_name'] ?? 'Customer'
);

$user_email = trim(
    $checkout['email'] ?? ''
);

if ($user_name === '') {
    $user_name = 'Customer';
}

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['payment_csrf_token'])) {

    $_SESSION['payment_csrf_token'] =
        bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| STORE BASE
|--------------------------------------------------------------------------
*/

$storeBase = rtrim(
    dirname(dirname($_SERVER['SCRIPT_NAME'])),
    '/\\'
);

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

    <title>Secure Payment | Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link
        rel="stylesheet"
        href="../css/tailwind.css?v=20261203-2"
    >

    <script
        src="https://testflex.cybersource.com/microform/b/0.11.0/flex-microform.min.js"
    ></script>

    <style>

        .payment-field {
            min-height: 52px;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            padding: 14px;
            background: #ffffff;
            transition: border-color .2s ease;
        }

        .payment-field:focus-within {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
        }

        .pay-button:disabled {
            opacity: .65;
            cursor: not-allowed;
        }

    </style>

</head>

<body class="store-subpage checkout-page">

<?php
include __DIR__ . "/../partials-frontend/partials/header.php";
?>

<main class="max-w-5xl mx-auto px-5 py-12 checkout-content">

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <section class="lg:col-span-2">

            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 md:p-8">

                <div class="mb-8">

                    <p class="text-sm font-bold text-blue-600 mb-2">
                        SECURE CHECKOUT
                    </p>

                    <h1 class="text-3xl font-bold text-gray-900">
                        Pay Online
                    </h1>

                    <p class="text-gray-500 mt-2">
                        Enter your card details to complete your payment securely.
                    </p>

                </div>

                <?php if ($error !== ''): ?>

                    <div class="mb-6 bg-red-50 border border-red-200 rounded-xl p-4">

                        <p class="text-sm text-red-700">
                            <?php echo onlinePaymentEscape($error); ?>
                        </p>

                    </div>

                <?php endif; ?>

                <div
                    id="payment-general-error"
                    class="hidden mb-6 bg-red-50 border border-red-200 rounded-xl p-4"
                >
                    <p
                        class="text-sm text-red-700"
                        id="general-error-message"
                    ></p>
                </div>

                <form
                    id="payment-form"
                    method="POST"
                    action="process-payment.php"
                >

                    <div class="mb-6">

                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Cardholder Name
                        </label>

                        <input
                            type="text"
                            value="<?php echo onlinePaymentEscape($user_name); ?>"
                            readonly
                            class="w-full border border-gray-300 rounded-xl px-4 py-3 bg-gray-50 text-gray-600"
                        >

                    </div>

                    <div class="mb-6">

                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Card Number
                        </label>

                        <div
                            id="card-number-container"
                            class="payment-field"
                        ></div>

                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                        <div>

                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Expiry Date
                            </label>

                            <div
                                id="card-expiry-container"
                                class="payment-field"
                            ></div>

                        </div>

                        <div>

                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                CVV
                            </label>

                            <div
                                id="card-security-container"
                                class="payment-field"
                            ></div>

                        </div>

                    </div>

                    <input
                        type="hidden"
                        name="transient_token"
                        id="transient-token"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php
                        echo onlinePaymentEscape(
                            $_SESSION['payment_csrf_token']
                        );
                        ?>"
                    >

                    <button
                        type="submit"
                        id="pay-button"
                        class="pay-button w-full mt-8 bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl transition"
                    >
                        Pay PKR <?php echo number_format($total_amount, 2); ?>
                    </button>

                    <p class="text-xs text-gray-500 text-center mt-4">
                        Your card information is handled through secure payment fields.
                    </p>

                </form>

            </div>

        </section>

        <aside>

            <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 sticky top-6">

                <h2 class="text-xl font-bold text-gray-900 mb-6">
                    Payment Summary
                </h2>

                <div class="flex justify-between gap-3 text-sm mb-4">

                    <span class="text-gray-500">
                        Customer
                    </span>

                    <span class="font-semibold text-gray-900 text-right">
                        <?php echo onlinePaymentEscape($user_name); ?>
                    </span>

                </div>

                <div class="flex justify-between gap-3 text-sm mb-4">

                    <span class="text-gray-500">
                        Email
                    </span>

                    <span class="font-medium text-gray-900 text-right break-all">
                        <?php echo onlinePaymentEscape($user_email); ?>
                    </span>

                </div>

                <div class="border-t border-gray-200 pt-5 mt-5">

                    <div class="flex justify-between items-center gap-3">

                        <span class="text-lg font-bold text-gray-900">
                            Total
                        </span>

                        <span class="text-xl font-bold text-blue-600">
                            PKR <?php echo number_format($total_amount, 2); ?>
                        </span>

                    </div>

                </div>

                <div class="mt-6 bg-green-50 border border-green-200 rounded-xl p-4">

                    <p class="text-sm font-medium text-green-700">
                        Secure online payment powered by Safepay.
                    </p>

                </div>

            </div>

        </aside>

    </div>

</main>

<?php
include __DIR__ . "/../partials-frontend/partials/footer.php";
?>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const captureContext = <?php
        echo json_encode(
            $capture_context,
            JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_HEX_AMP
        );
    ?>;

    const form = document.getElementById("payment-form");
    const payButton = document.getElementById("pay-button");

    const generalError = document.getElementById(
        "payment-general-error"
    );

    const generalErrorMessage = document.getElementById(
        "general-error-message"
    );

    let paymentSubmitting = false;

    function showError(message) {

        generalError.classList.remove("hidden");

        generalErrorMessage.textContent = message;

    }

    if (typeof Flex === "undefined") {

        showError(
            "Secure payment form could not be loaded. Please refresh the page."
        );

        payButton.disabled = true;

        return;
    }

    let flex;

    try {

        flex = new Flex(captureContext);

    } catch (error) {

        console.error("Flex initialization error:", error);

        showError(
            "Unable to initialize the secure payment form."
        );

        payButton.disabled = true;

        return;
    }

    let microform;

    try {

        microform = flex.microform({
            styles: {
                input: {
                    "font-size": "16px",
                    "font-family": "\"Manrope\", \"Segoe UI\", Arial, sans-serif",
                    "color": "#111827"
                },
                ":focus": {
                    "color": "#111827"
                },
                ":disabled": {
                    "cursor": "not-allowed"
                }
            }
        });

    } catch (error) {

        console.error("Microform error:", error);

        showError(
            "Secure card fields could not be initialized."
        );

        payButton.disabled = true;

        return;
    }

    try {

        const cardNumber = microform.createField(
            "number",
            { placeholder: "Card number" }
        );

        const cardExpiry = microform.createField(
            "expirationDate",
            { placeholder: "MM / YY" }
        );

        const cardSecurity = microform.createField(
            "securityCode",
            { placeholder: "CVV" }
        );

        cardNumber.load("#card-number-container");
        cardExpiry.load("#card-expiry-container");
        cardSecurity.load("#card-security-container");

    } catch (error) {

        console.error("Card field error:", error);

        showError(
            "Unable to load card fields. Please refresh the page."
        );

        payButton.disabled = true;

        return;
    }

    form.addEventListener("submit", function (event) {

        event.preventDefault();

        if (paymentSubmitting) {
            return;
        }

        paymentSubmitting = true;

        payButton.disabled = true;
        payButton.textContent = "Processing Payment...";

        generalError.classList.add("hidden");

        microform.createToken({}, function (error, response) {

            if (error) {

                console.error("Token generation error:", error);

                paymentSubmitting = false;
                payButton.disabled = false;

                payButton.textContent =
                    "Pay PKR <?php echo number_format($total_amount, 2); ?>";

                showError(
                    "Card details could not be verified. Please check your details and try again."
                );

                return;
            }

            const transientToken =
                response?.contents?.transientToken ||
                response?.transientToken ||
                "";

            if (!transientToken) {

                console.error("Transient token missing.");

                paymentSubmitting = false;
                payButton.disabled = false;

                payButton.textContent =
                    "Pay PKR <?php echo number_format($total_amount, 2); ?>";

                showError(
                    "Payment token could not be generated. Please try again."
                );

                return;
            }

            document.getElementById(
                "transient-token"
            ).value = transientToken;

            form.submit();

        });

    });

});

</script>

</body>
</html>
```

