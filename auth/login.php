
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$allowedRedirects = [
    'account.php',
    'build-pc.php',
    'sell-device.php',
    'checkout/details.php',
    'accounts/index.php',
    'cart/index.php',
    'cart/add.php',
];
$redirect = $_GET['redirect'] ?? '';
if (!in_array($redirect, $allowedRedirects, true)) {
    $redirect = '';
}

if (isset($_GET['error']) || isset($_GET['success'])) {
    $popupQuery = [
        'login_popup' => '1',
        'login_tab' => 'login',
    ];

    if ($redirect !== '') {
        $popupQuery['redirect'] = $redirect;
    }

    if (isset($_GET['error'])) {
        $popupQuery['login_error'] = (string) $_GET['error'];
    }

    if (isset($_GET['success'])) {
        $popupQuery['login_success'] = (string) $_GET['success'];
    }

    header('Location: ../index.php?' . http_build_query($popupQuery));
    exit();
}

/* =========================================
   ALREADY LOGGED IN
========================================= */

if (isset($_SESSION['user_id'])) {
    header("Location: ../" . ($redirect !== '' ? $redirect : 'index.php'));
    exit();
}

if ($redirect !== '') {
    header('Location: ../index.php?' . http_build_query([
        'login_popup' => '1',
        'login_tab' => 'login',
        'redirect' => $redirect,
    ]));
    exit();
}

/* =========================================
   MESSAGES
========================================= */

$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

/* =========================================
   OTP POPUP SESSION
========================================= */

$showOtpPopup = (
    !empty($_SESSION['pending_login_user_id']) &&
    !empty($_SESSION['otp_popup'])
);

if ($showOtpPopup) {
    unset($_SESSION['otp_popup']);
}

/* =========================================
   OTP ERROR / SUCCESS
========================================= */

$otpError = $showOtpPopup ? $error : '';
$otpSuccess = $showOtpPopup ? $success : '';

if ($showOtpPopup) {
    $error = '';
    $success = '';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="../css/tailwind.css?v=20261203-2">

    <style>

        /* =========================================
           LOGIN PAGE
        ========================================= */

        .auth-shell {
            width: 100%;
            max-width: 480px;
            margin: 55px auto;
            padding: 20px;
        }

        .auth-brand {
            display: flex;
            justify-content: center;
            margin-bottom: 25px;
        }

        .auth-brand-logo {
            width: 170px;
            height: auto;
            object-fit: contain;
        }

        .auth-card {
            background: #ffffff;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }

        .auth-eyebrow {
            color: #1572e8;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .auth-card h1 {
            color: #10294d;
            font-size: 29px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .auth-description {
            color: #718096;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .auth-form label {
            display: block;
            color: #26364b;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .auth-form input {
            width: 100%;
            height: 48px;
            border: 1px solid #dce3ed;
            border-radius: 8px;
            padding: 0 14px;
            outline: none;
            font-size: 14px;
            background: #fff;
        }

        .auth-form input:focus {
            border-color: #1572e8;
            box-shadow: 0 0 0 3px rgba(21,114,232,0.10);
        }

        .auth-form button {
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 8px;
            background: #1572e8;
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .auth-form button:hover {
            background: #105dbf;
        }

        .auth-switch {
            text-align: center;
            margin-top: 22px;
            color: #718096;
            font-size: 14px;
        }

        .auth-switch a {
            color: #1572e8;
            font-weight: 700;
            text-decoration: none;
        }

        .auth-forgot-link {
            display: block;
            margin-top: -8px;
            text-align: right;
            color: #1572e8;
            font-size: 13px;
            font-weight: 700;
        }

        .auth-message {
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .auth-message-error {
            background: #fff0f0;
            color: #c62828;
        }

        .auth-message-success {
            background: #e8f8ee;
            color: #16733a;
        }


        /* =========================================
           OTP MODAL
        ========================================= */

        .otp-modal-overlay {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            background: rgba(5,20,45,0.70);
            backdrop-filter: blur(5px);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            z-index: 999999;
        }

        .otp-modal {
            position: relative;
            background: #ffffff;
            width: 100%;
            max-width: 440px;
            padding: 38px 30px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.20);
            animation: otpPopup 0.25s ease;
        }

        @keyframes otpPopup {

            from {
                opacity: 0;
                transform: translateY(20px) scale(0.96);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }

        }

        .otp-close {
            position: absolute;
            top: 12px;
            right: 17px;
            background: transparent;
            border: none;
            color: #64748b;
            font-size: 29px;
            cursor: pointer;
            line-height: 1;
        }

        .otp-modal-icon {
            font-size: 45px;
            margin-bottom: 14px;
        }

        .otp-modal h2 {
            color: #10294d;
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .otp-modal-description {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .otp-modal-input {
            display: block;
            width: 100%;
            height: 58px;
            padding: 10px;
            border: 1px solid #d5dce8;
            border-radius: 9px;
            text-align: center;
            font-size: 25px;
            letter-spacing: 10px;
            outline: none;
            margin-bottom: 18px;
            background: #fff;
        }

        .otp-modal-input:focus {
            border-color: #1572e8;
            box-shadow: 0 0 0 3px rgba(21,114,232,0.10);
        }

        .otp-verify-btn {
            width: 100%;
            height: 49px;
            background: #1572e8;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        .otp-verify-btn:hover {
            background: #105dbf;
        }

        .otp-resend {
            margin-top: 22px;
            color: #64748b;
            font-size: 13px;
        }

        .otp-resend a {
            color: #1572e8;
            font-weight: 700;
            text-decoration: none;
        }

        .otp-modal-message {
            padding: 11px;
            border-radius: 7px;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .otp-modal-error {
            background: #fff0f0;
            color: #c62828;
        }

        .otp-modal-success {
            background: #e8f8ee;
            color: #16733a;
        }

        body.otp-open {
            overflow: hidden;
        }


        /* =========================================
           RESPONSIVE
        ========================================= */

        @media (max-width: 480px) {

            .auth-shell {
                margin: 30px auto;
                padding: 15px;
            }

            .auth-card {
                padding: 25px 20px;
            }

            .auth-card h1 {
                font-size: 25px;
            }

            .otp-modal {
                padding: 35px 20px;
            }

            .otp-modal-input {
                letter-spacing: 7px;
            }

        }

    </style>

</head>

<body class="store-subpage auth-page">

<?php include __DIR__ . '/../partials-frontend/partials/header.php'; ?>


<!-- =========================================
     LOGIN SECTION
========================================= -->

<main class="auth-shell">

    <a class="auth-brand" href="../index.php">

        <img
            src="../images/suristechlogo-photoroom.png"
            alt="Suri's Tech"
            class="auth-brand-logo"
        >

    </a>


    <section class="auth-card">

        <p class="auth-eyebrow">
            ACCOUNT ACCESS
        </p>

        <h1>
            Welcome back
        </h1>

        <p class="auth-description">
            Sign in to continue shopping.
        </p>


        <?php if (!empty($error)): ?>

            <div class="auth-message auth-message-error" role="alert">

                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($success)): ?>

            <div class="auth-message auth-message-success" role="status">

                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>


        <form
            action="login-check.php"
            method="POST"
            class="auth-form"
        >

            <?php if ($redirect !== ''): ?>

                <input
                    type="hidden"
                    name="redirect"
                    value="<?= htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') ?>"
                >

            <?php endif; ?>


            <div>

                <label for="loginEmail">
                    Email address
                </label>

                <input
                    id="loginEmail"
                    type="email"
                    name="email"
                    autocomplete="email"
                    required
                    placeholder="you@example.com"
                >

            </div>


            <div>

                <label for="loginPassword">
                    Password
                </label>

                <input
                    id="loginPassword"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required
                    placeholder="Enter your password"
                >

            </div>

            <a class="auth-forgot-link" href="../index.php?login_popup=1&amp;login_tab=login&amp;auth_view=forgot<?= $redirect !== '' ? '&amp;redirect=' . rawurlencode($redirect) : '' ?>">
                Forgot password?
            </a>

            <button type="submit">
                Sign in
            </button>

        </form>


        <p class="auth-switch">

            New here?

            <a href="register.php">
                Create an account
            </a>

        </p>

    </section>

</main>


<!-- =========================================
     OTP VERIFICATION POPUP
========================================= -->

<?php if ($showOtpPopup): ?>

<div class="otp-modal-overlay" id="otpModal">

    <div class="otp-modal">

        <button
            type="button"
            class="otp-close"
            onclick="closeOtpModal()"
            aria-label="Close OTP popup"
        >
            &times;
        </button>


        <div class="otp-modal-icon">
            âœ‰ï¸
        </div>


        <h2>
            Verify Your Email
        </h2>


        <p class="otp-modal-description">
            We have sent a 6-digit verification code to your registered email address.
            Enter the code below to complete your login.
        </p>


        <?php if (!empty($otpError)): ?>

            <div class="otp-modal-message otp-modal-error" role="alert">

                <?= htmlspecialchars($otpError, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($otpSuccess)): ?>

            <div class="otp-modal-message otp-modal-success" role="status">

                <?= htmlspecialchars($otpSuccess, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>


        <form
            action="verify-otp-check.php"
            method="POST"
        >

            <input
                type="text"
                name="otp"
                class="otp-modal-input"
                placeholder="000000"
                maxlength="6"
                pattern="[0-9]{6}"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
                autofocus
            >


            <button
                type="submit"
                class="otp-verify-btn"
            >
                Verify & Continue
            </button>

        </form>


        <div class="otp-resend">

            Didn't receive the code?

            <a href="resend-otp.php">
                Resend OTP
            </a>

        </div>

    </div>

</div>

<?php endif; ?>


<!-- =========================================
     FOOTER
========================================= -->

<?php include __DIR__ . '/../partials-frontend/partials/footer.php'; ?>


<!-- =========================================
     JAVASCRIPT
========================================= -->

<script>

function closeOtpModal() {

    const modal = document.getElementById('otpModal');

    if (modal) {

        modal.style.display = 'none';

        document.body.classList.remove('otp-open');

    }

}


<?php if ($showOtpPopup): ?>

document.body.classList.add('otp-open');

<?php endif; ?>

</script>

</body>

</html>

