<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../config/password-reset.php';
require_once __DIR__ . '/../includes/notifications/EmailService.php';

function forgotPasswordRedirect(string $message, string $type = 'success'): void
{
    $query = [
        'login_popup' => '1',
        'login_tab' => 'login',
        'auth_view' => 'forgot',
        $type === 'error' ? 'login_error' : 'login_success' => $message,
    ];

    $allowedRedirects = [
        'account.php',
        'build-pc.php',
        'sell-device.php',
        'checkout/details.php',
        'accounts/index.php',
        'cart/index.php',
        'cart/add.php',
    ];
    $redirect = $_POST['redirect'] ?? '';
    if (in_array($redirect, $allowedRedirects, true)) {
        $query['redirect'] = $redirect;
    }

    header('Location: ../index.php?' . http_build_query($query));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    forgotPasswordRedirect('Please submit the password recovery form.', 'error');
}

$csrf = (string) ($_POST['csrf_token'] ?? '');
$sessionCsrf = (string) ($_SESSION['password_reset_csrf'] ?? '');
if ($csrf === '' || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrf)) {
    forgotPasswordRedirect('Your session expired. Please try again.', 'error');
}

if (!empty($_SESSION['password_reset_request_at']) &&
    time() - (int) $_SESSION['password_reset_request_at'] < 60) {
    forgotPasswordRedirect('If an active account uses that email, a password reset link will be sent shortly.');
}
$_SESSION['password_reset_request_at'] = time();

if (!ensurePasswordResetTable($conn)) {
    forgotPasswordRedirect('Password recovery is temporarily unavailable. Please try again later.', 'error');
}

$email = trim((string) ($_POST['email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    forgotPasswordRedirect('Enter a valid email address.', 'error');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, full_name, email
     FROM users
     WHERE email = ? AND role = 'customer' AND status = 'active'
     LIMIT 1"
);
if (!$stmt) {
    error_log("Password reset user query prepare failed: " . mysqli_error($conn));
    forgotPasswordRedirect('Password recovery is temporarily unavailable. Please try again later.', 'error');
}

mysqli_stmt_bind_param($stmt, 's', $email);
if (!mysqli_stmt_execute($stmt)) {
    error_log("Password reset user query failed: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    forgotPasswordRedirect('Password recovery is temporarily unavailable. Please try again later.', 'error');
}

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($user) {
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', time() + 1800);

    $saveStmt = mysqli_prepare(
        $conn,
        "INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
            token_hash = VALUES(token_hash),
            expires_at = VALUES(expires_at),
            created_at = CURRENT_TIMESTAMP"
    );
    if (!$saveStmt) {
        error_log("Password reset token prepare failed: " . mysqli_error($conn));
        forgotPasswordRedirect('Password recovery is temporarily unavailable. Please try again later.', 'error');
    }

    mysqli_stmt_bind_param($saveStmt, 'iss', $user['id'], $tokenHash, $expiresAt);
    if (!mysqli_stmt_execute($saveStmt)) {
        error_log("Password reset token save failed: " . mysqli_stmt_error($saveStmt));
        mysqli_stmt_close($saveStmt);
        forgotPasswordRedirect('Password recovery is temporarily unavailable. Please try again later.', 'error');
    }
    mysqli_stmt_close($saveStmt);

    $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/auth/forgot-password-process.php'));
    $basePath = rtrim(dirname(dirname($scriptPath)), '/.');
    $basePath = $basePath === '' ? '' : $basePath;
    $host = (string) ($_SERVER['SERVER_NAME'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9.-]+$/', $host)) {
        error_log('Password reset email not sent: invalid configured server name.');
        forgotPasswordRedirect('Password recovery is temporarily unavailable. Please try again later.', 'error');
    }

    $scheme = (
        (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
        (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
    ) ? 'https' : 'http';
    $port = (int) ($_SERVER['SERVER_PORT'] ?? ($scheme === 'https' ? 443 : 80));
    $portSuffix = (($scheme === 'https' && $port !== 443) || ($scheme === 'http' && $port !== 80)
        ? ':' . $port
        : '');
    $resetUrl = $scheme . '://' . $host . $portSuffix . $basePath .
        '/auth/reset-password.php?token=' . urlencode($token);
    $safeName = htmlspecialchars((string) $user['full_name'], ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

    try {
        $emailService = new EmailService();
        $emailResult = $emailService->sendEmail(
            $user['email'],
            $user['full_name'],
            "Reset your Suri's Tech password",
            "Hello " . $user['full_name'] . ",\n\nUse this secure, one-time link to reset your Suri's Tech password:\n" .
                $resetUrl . "\n\nThis link expires in 30 minutes. If you did not request this, ignore this email.",
            '<p style="color:#475569;font-size:15px;line-height:1.7;">Hello ' . $safeName .
                ', we received a request to reset your Suri\'s Tech password.</p>' .
                '<p style="color:#475569;font-size:14px;line-height:1.7;">' .
                'Choose a new password using the secure link below. This link expires in 30 minutes and can only be used once.</p>' .
                '<p style="margin:24px 0;text-align:center;"><a href="' . $safeUrl .
                '" style="display:inline-block;padding:13px 22px;border-radius:8px;background:#0866f5;color:#fff;text-decoration:none;font-weight:bold;">Reset password</a></p>' .
                '<p style="color:#64748b;font-size:13px;line-height:1.7;">If you did not request this, you can ignore this email. Your password will not change.</p>'
        );

        if (empty($emailResult['success'])) {
            error_log(
                'Password reset email failed for user ID ' . (int) $user['id'] .
                ': ' . ($emailResult['message'] ?? 'Unknown email error')
            );
        }
    } catch (Throwable $e) {
        error_log(
            'Password reset email exception for user ID ' . (int) $user['id'] .
            ': ' . $e->getMessage()
        );
    }
}

forgotPasswordRedirect('If an active account uses that email, a password reset link will be sent shortly.');
