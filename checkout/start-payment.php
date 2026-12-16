
<?php

session_start();

require_once "../config/connection.php";
require_once "../config/safepay.php";

/*
|--------------------------------------------------------------------------
| HELPER: SAFE REDIRECT
|--------------------------------------------------------------------------
*/

function startPaymentRedirect($url)

{
    header("Location: " . $url);
    exit();
}

/*
|--------------------------------------------------------------------------
| HELPER: LOG ERROR
|--------------------------------------------------------------------------
*/

function startPaymentLog($message)
{
    error_log("[SAFEPAY START] " . $message);
}

/*
|--------------------------------------------------------------------------
| HELPER: API POST REQUEST
|--------------------------------------------------------------------------
*/

function safepayPostRequest($url, array $payload, array $headers = [])
{
    $jsonPayload = json_encode($payload);

    if ($jsonPayload === false) {
        return [
            "success" => false,
            "http_code" => 0,
            "data" => null,
            "error" => "JSON encoding failed."
        ];
    }

    $defaultHeaders = [
        "Content-Type: application/json",
        "Accept: application/json"
    ];

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_HTTPHEADER => array_merge($defaultHeaders, $headers),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => false
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
error_log("[SAFEPAY DEBUG] HTTP CODE: " . $httpCode);
error_log("[SAFEPAY DEBUG] CURL ERROR: " . $curlError);
    curl_close($ch);

    if ($response === false) {
        return [
            "success" => false,
            "http_code" => $httpCode,
            "data" => null,
            "error" => $curlError
        ];
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        return [
            "success" => false,
            "http_code" => $httpCode,
            "data" => null,
            "error" => "Invalid JSON response."
        ];
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        return [
            "success" => false,
            "http_code" => $httpCode,
            "data" => $data,
            "error" => "HTTP " . $httpCode
        ];
    }

    return [
        "success" => true,
        "http_code" => $httpCode,
        "data" => $data,
        "error" => null
    ];
}

/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (empty($_SESSION['user_id'])) {
    startPaymentRedirect("../auth/login.php");
}

$user_id = (int) $_SESSION['user_id'];

/*
|--------------------------------------------------------------------------
| REQUEST METHOD
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    startPaymentRedirect("details.php");
}

/*
|--------------------------------------------------------------------------
| CHECKOUT SESSION CHECK
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['checkout_data']) ||
    !is_array($_SESSION['checkout_data'])
) {
    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Checkout session expired. Please try again.")
    );
}

$checkoutData = $_SESSION['checkout_data'];

/*
|--------------------------------------------------------------------------
| CUSTOMER DETAILS
|--------------------------------------------------------------------------
*/

$checkoutUserId = (int) ($checkoutData['user_id'] ?? 0);
$fullName = trim($checkoutData['full_name'] ?? '');
$email = trim($checkoutData['email'] ?? '');
$phone = trim($checkoutData['phone'] ?? '');
$city = trim($checkoutData['city'] ?? '');
$address = trim($checkoutData['address'] ?? '');
$paymentMethod = trim($checkoutData['payment_method'] ?? '');
$totalAmount = (float) ($checkoutData['total_amount'] ?? 0);

/*
|--------------------------------------------------------------------------
| VALIDATE CHECKOUT
|--------------------------------------------------------------------------
*/

if (
    $checkoutUserId !== $user_id ||
    $fullName === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $phone === '' ||
    $city === '' ||
    $address === '' ||
    $paymentMethod !== 'online_payment' ||
    !is_finite($totalAmount) ||
    $totalAmount <= 0
) {
    unset($_SESSION['safepay']);

    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Invalid checkout information. Please try again.")
    );
}

/*
|--------------------------------------------------------------------------
| CHECK SAFEPAY CONFIGURATION
|--------------------------------------------------------------------------
*/

if (
    !defined('SAFEPAY_API_URL') ||
    !defined('SAFEPAY_API_KEY') ||
    trim(SAFEPAY_API_URL) === '' ||
    trim(SAFEPAY_API_KEY) === ''
) {
    startPaymentLog("Safepay configuration is incomplete.");

    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Payment gateway configuration is incomplete.")
    );
}

/*
|--------------------------------------------------------------------------
| CHECK CURL
|--------------------------------------------------------------------------
*/

if (!function_exists('curl_init')) {
    startPaymentLog("PHP cURL extension is unavailable.");

    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Payment service is temporarily unavailable.")
    );
}

/*
|--------------------------------------------------------------------------
| AMOUNT CONVERSION
|--------------------------------------------------------------------------
*/

$amountMinor = (int) round($totalAmount * 100);

if ($amountMinor <= 0) {
    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Invalid payment amount.")
    );
}

/*
|--------------------------------------------------------------------------
| REUSE VALID TRACKER
|--------------------------------------------------------------------------
*/

if (
    isset($_SESSION['safepay']) &&
    is_array($_SESSION['safepay'])
) {
    $existing = $_SESSION['safepay'];

    $createdAt = (int) ($existing['created_at'] ?? 0);
    $existingUserId = (int) ($existing['user_id'] ?? 0);
    $existingAmount = (int) ($existing['amount_minor'] ?? 0);

    $tracker = trim($existing['tracker_token'] ?? '');
    $guestJwt = trim($existing['guest_jwt'] ?? '');

    $validSession = (
        $tracker !== '' &&
        $guestJwt !== '' &&
        $existingUserId === $user_id &&
        $existingAmount === $amountMinor &&
        $createdAt > 0 &&
        (time() - $createdAt) < 600
    );

    if ($validSession) {
        startPaymentRedirect("online-payment.php");
    }

    unset(
        $_SESSION['safepay'],
        $_SESSION['safepay_tracker_response'],
        $_SESSION['safepay_capture_response'],
        $_SESSION['safepay_process_response'],
        $_SESSION['safepay_next_action']
    );
}

/*
|--------------------------------------------------------------------------
| SPLIT CUSTOMER NAME
|--------------------------------------------------------------------------
*/

$nameParts = preg_split(
    '/\s+/',
    $fullName,
    2,
    PREG_SPLIT_NO_EMPTY
);

$firstName = $nameParts[0] ?? 'Customer';
$lastName = $nameParts[1] ?? '';

/*
|--------------------------------------------------------------------------
| CREATE GUEST SESSION
|--------------------------------------------------------------------------
*/

$guestPayload = [
    "first_name" => $firstName,
    "last_name" => $lastName,
    "email" => $email,
    "country" => "PK",
    "phone" => $phone
];

$guestUrl = rtrim(SAFEPAY_API_URL, '/') . "/user/v1/guest/";

$guestResult = safepayPostRequest(
    $guestUrl,
    $guestPayload
);

if (!$guestResult['success']) {
    startPaymentLog(
        "Guest request failed. HTTP: " .
        $guestResult['http_code'] .
        ". Error: " .
        $guestResult['error']
    );

    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Unable to start payment session. Please try again.")
    );
}

/*
|--------------------------------------------------------------------------
| EXTRACT GUEST DETAILS
|--------------------------------------------------------------------------
*/

$guestData = $guestResult['data'];

$guestJwt = trim(
    $guestData['data']['session'] ?? ''
);

$guestToken = trim(
    $guestData['data']['token'] ?? ''
);

if ($guestJwt === '' || $guestToken === '') {
    startPaymentLog(
        "Expected guest session fields were missing."
    );

    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Payment session could not be created.")
    );
}

/*
|--------------------------------------------------------------------------
| CREATE PAYMENT TRACKER
|--------------------------------------------------------------------------
*/

$trackerPayload = [
    "merchant_api_key" => SAFEPAY_API_KEY,
    "intent" => "CYBERSOURCE",
    "mode" => "payment",
    "currency" => "PKR",
    "user" => $guestToken,
    "amount" => $amountMinor,
    "entry_mode" => "flex",
    "metadata" => [
        "source" => "ecommerce_store",
        "user_id" => (string) $user_id
    ]
];

$trackerUrl = rtrim(SAFEPAY_API_URL, '/') . "/order/payments/v3/";

$trackerResult = safepayPostRequest(
    $trackerUrl,
    $trackerPayload,
    [
        "Authorization: Bearer " . $guestJwt
    ]
);

if (!$trackerResult['success']) {
    startPaymentLog(
        "Tracker request failed. HTTP: " .
        $trackerResult['http_code'] .
        ". Error: " .
        $trackerResult['error']
    );

    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Unable to initialize payment. Please try again.")
    );
}

/*
|--------------------------------------------------------------------------
| EXTRACT TRACKER TOKEN
|--------------------------------------------------------------------------
*/

$trackerData = $trackerResult['data'];

$trackerToken =
    $trackerData['data']['token']
    ?? $trackerData['data']['tracker']
    ?? null;

if (
    !is_string($trackerToken) ||
    trim($trackerToken) === ''
) {
    startPaymentLog("Tracker token missing from response.");

    startPaymentRedirect(
        "details.php?error=" .
        urlencode("Payment tracker could not be initialized.")
    );
}

$trackerToken = trim($trackerToken);

/*
|--------------------------------------------------------------------------
| SAVE PAYMENT SESSION
|--------------------------------------------------------------------------
*/

$_SESSION['safepay'] = [
    "user_id" => $user_id,
    "guest_jwt" => $guestJwt,
    "guest_token" => $guestToken,
    "tracker_token" => $trackerToken,
    "amount" => $totalAmount,
    "amount_minor" => $amountMinor,
    "currency" => "PKR",
    "created_at" => time(),
    "capture_context" => ""
];

$_SESSION['safepay_tracker_response'] = $trackerData;

/*
|--------------------------------------------------------------------------
| SAVE SESSION BEFORE REDIRECT
|--------------------------------------------------------------------------
*/

session_write_close();

/*
|--------------------------------------------------------------------------
| REDIRECT TO PAYMENT PAGE
|--------------------------------------------------------------------------
*/

header("Location: online-payment.php");
exit();

?>
