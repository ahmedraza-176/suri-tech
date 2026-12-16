<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function googleAuthRedirect(string $message, string $tab, string $redirect): void
{
    $query = [
        'login_popup' => '1',
        'login_tab' => $tab,
        'login_error' => $message,
    ];
    if ($redirect !== '') {
        $query['redirect'] = $redirect;
    }
    header('Location: ../index.php?' . http_build_query($query));
    exit;
}

function googleAuthRequest(string $url, ?array $postFields = null, ?string $accessToken = null): ?array
{
    $curl = curl_init($url);
    if ($curl === false) {
        error_log('Unable to initialize the Google OAuth HTTP request.');
        return null;
    }

    $headers = ['Accept: application/json'];
    if ($accessToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => $headers,
    ];

    if ($postFields !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($postFields);
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $options[CURLOPT_HTTPHEADER] = $headers;
    }

    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($response === false) {
        error_log('Google OAuth HTTP request failed: ' . curl_error($curl));
        curl_close($curl);
        return null;
    }

    curl_close($curl);
    $data = json_decode($response, true);

    if ($status < 200 || $status >= 300 || !is_array($data)) {
        error_log('Google OAuth request returned an invalid response (HTTP ' . $status . ').');
        return null;
    }

    return $data;
}

$config = require __DIR__ . '/../config/google-auth.php';
$clientId = trim($config['client_id']);
$clientSecret = trim($config['client_secret']);
$redirectUri = trim($config['redirect_uri']);
$tab = ($_SESSION['google_oauth_tab'] ?? '') === 'register' ? 'register' : 'login';
$redirect = $_SESSION['google_oauth_redirect'] ?? 'account.php';
$allowedRedirects = ['account.php', 'build-pc.php', 'sell-device.php', 'checkout/details.php', 'accounts/index.php', 'cart/index.php', 'cart/add.php'];
if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = 'account.php';
}

$expectedState = $_SESSION['google_oauth_state'] ?? '';
unset(
    $_SESSION['google_oauth_state'],
    $_SESSION['google_oauth_tab'],
    $_SESSION['google_oauth_redirect']
);

if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
    error_log('Google sign-in callback reached without complete OAuth configuration.');
    googleAuthRedirect('Google sign-in needs the OAuth Client Secret. Configure GOOGLE_CLIENT_SECRET in XAMPP and restart Apache.', $tab, $redirect);
}

if (isset($_GET['error'])) {
    googleAuthRedirect('Google sign-in was cancelled or could not be completed.', $tab, $redirect);
}

$state = $_GET['state'] ?? '';
$code = $_GET['code'] ?? '';
if (
    !is_string($expectedState) ||
    $expectedState === '' ||
    !is_string($state) ||
    !hash_equals($expectedState, $state) ||
    !is_string($code) ||
    $code === ''
) {
    googleAuthRedirect('Google sign-in could not be verified. Please try again.', $tab, $redirect);
}

$tokenResponse = googleAuthRequest('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => $redirectUri,
    'grant_type' => 'authorization_code',
]);

$accessToken = $tokenResponse['access_token'] ?? '';
if (!is_string($accessToken) || $accessToken === '') {
    googleAuthRedirect('Google sign-in could not be completed. Please try again.', $tab, $redirect);
}

$profile = googleAuthRequest(
    'https://openidconnect.googleapis.com/v1/userinfo',
    null,
    $accessToken
);

$email = strtolower(trim((string) ($profile['email'] ?? '')));
$emailVerified = ($profile['email_verified'] ?? false) === true
    || ($profile['email_verified'] ?? '') === 'true';
$fullName = trim((string) ($profile['name'] ?? ''));

if (
    !$profile ||
    !$emailVerified ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150
) {
    googleAuthRedirect('Google did not provide a verified, usable email address.', $tab, $redirect);
}

if ($fullName === '') {
    $fullName = strstr($email, '@', true) ?: 'Google Customer';
}
$fullName = mb_substr($fullName, 0, 100, 'UTF-8');

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/notifications/AdminNotificationService.php';

$userStmt = $conn->prepare(
    'SELECT id, full_name, role, status FROM users WHERE email = ? LIMIT 1'
);
if (!$userStmt) {
    error_log('Google sign-in user lookup prepare error: ' . $conn->error);
    googleAuthRedirect('Unable to sign in right now. Please try again.', $tab, $redirect);
}

$userStmt->bind_param('s', $email);
if (!$userStmt->execute()) {
    error_log('Google sign-in user lookup error: ' . $userStmt->error);
    $userStmt->close();
    googleAuthRedirect('Unable to sign in right now. Please try again.', $tab, $redirect);
}

$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();
$isNewUser = !$user;

if ($isNewUser) {
    $randomPassword = bin2hex(random_bytes(32));
    $passwordHash = password_hash($randomPassword, PASSWORD_DEFAULT);
    $insertStmt = $conn->prepare(
        "INSERT INTO users (full_name, email, password, role, status)
         VALUES (?, ?, ?, 'customer', 'active')"
    );

    if (!$insertStmt) {
        error_log('Google sign-in account creation prepare error: ' . $conn->error);
        googleAuthRedirect('Unable to create your account right now. Please try again.', $tab, $redirect);
    }

    $insertStmt->bind_param('sss', $fullName, $email, $passwordHash);
    if (!$insertStmt->execute()) {
        error_log('Google sign-in account creation error: ' . $insertStmt->error);
        $insertStmt->close();
        googleAuthRedirect('Unable to create your account right now. Please try again.', $tab, $redirect);
    }

    $user = [
        'id' => $conn->insert_id,
        'full_name' => $fullName,
        'role' => 'customer',
        'status' => 'active',
    ];
    $insertStmt->close();

    AdminNotificationService::recordCustomerEvent(
        $conn,
        (int) $user['id'],
        $user['full_name'],
        $email,
        'customer_registered'
    );
}

if ($user['role'] !== 'customer' || $user['status'] !== 'active') {
    googleAuthRedirect('This account cannot sign in with Google.', $tab, $redirect);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['user_email'] = $email;
$_SESSION['user_role'] = $user['role'];

$activityStmt = $conn->prepare(
    'INSERT INTO user_activity (user_id, login_time, last_activity, ip_address)
     VALUES (?, NOW(), NOW(), ?)'
);
if ($activityStmt) {
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userId = (int) $user['id'];
    $activityStmt->bind_param('is', $userId, $ipAddress);
    if ($activityStmt->execute()) {
        $_SESSION['activity_id'] = $conn->insert_id;
    } else {
        error_log('Google sign-in activity insert error: ' . $activityStmt->error);
    }
    $activityStmt->close();
} else {
    error_log('Google sign-in activity prepare error: ' . $conn->error);
}

if (!$isNewUser) {
    AdminNotificationService::recordCustomerEvent(
        $conn,
        (int) $user['id'],
        $user['full_name'],
        $email,
        'customer_login'
    );
}

header('Location: ../' . $redirect);
exit;
