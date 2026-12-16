<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: ../account.php');
    exit;
}

$config = require __DIR__ . '/../config/google-auth.php';
$clientId = trim($config['client_id']);
$clientSecret = trim($config['client_secret']);
$redirectUri = trim($config['redirect_uri']);

$tab = ($_GET['tab'] ?? '') === 'register' ? 'register' : 'login';
$redirect = $_GET['redirect'] ?? 'account.php';
$allowedRedirects = ['account.php', 'build-pc.php', 'sell-device.php', 'checkout/details.php', 'accounts/index.php', 'cart/index.php', 'cart/add.php'];
if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = 'account.php';
}

if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
    error_log('Google sign-in is unavailable because its client ID, client secret, or redirect URI is not configured.');
    header('Location: ../index.php?' . http_build_query([
        'login_popup' => '1',
        'login_tab' => $tab,
        'redirect' => $redirect,
        'login_error' => 'Google sign-in needs the OAuth Client Secret. Configure GOOGLE_CLIENT_SECRET in XAMPP and restart Apache.',
    ]));
    exit;
}

$state = bin2hex(random_bytes(32));
$_SESSION['google_oauth_state'] = $state;
$_SESSION['google_oauth_tab'] = $tab;
$_SESSION['google_oauth_redirect'] = $redirect;

$authorizationUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'prompt' => 'select_account',
]);

header('Location: ' . $authorizationUrl);
exit;
