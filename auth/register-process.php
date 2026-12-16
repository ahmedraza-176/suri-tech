
<?php

session_start();

require_once "../config/connection.php";
require_once "../config/mail-sender.php";
require_once __DIR__ . '/../includes/notifications/AdminNotificationService.php';

/* =========================================
   ALLOWED REDIRECTS
========================================= */

$allowedRedirects = [
    'account.php',
    'build-pc.php',
    'sell-device.php',
    'checkout/details.php',
    'accounts/index.php',
    'cart/index.php',
    'cart/add.php',
];

$registrationRedirect = $_POST['redirect'] ?? '';

if (!in_array($registrationRedirect, $allowedRedirects, true)) {
    $registrationRedirect = '';
}


/* =========================================
   REDIRECT FUNCTION
========================================= */

function redirectToRegistrationPopup(
    string $message,
    string $tab = 'register'
): void {

    global $registrationRedirect;

    $queryKey = $tab === 'login'
        ? 'login_success'
        : 'login_error';

    $query = http_build_query([
        'login_popup' => '1',
        'login_tab' => $tab,
        $queryKey => $message,
    ]);

    if ($registrationRedirect !== '') {
        $query .= '&' . http_build_query([
            'redirect' => $registrationRedirect
        ]);
    }

    header("Location: ../index.php?" . $query);
    exit();
}


/* =========================================
   ONLY POST REQUEST
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    redirectToRegistrationPopup(
        'Please submit the registration form.'
    );

}


/* =========================================
   GET FORM DATA
========================================= */

$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';


/* =========================================
   VALIDATION
========================================= */

if (
    empty($full_name) ||
    empty($email) ||
    empty($password) ||
    empty($confirm_password)
) {

    redirectToRegistrationPopup(
        'Please fill all required fields.'
    );

}


if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    redirectToRegistrationPopup(
        'Please enter a valid email.'
    );

}


if (strlen($password) < 6) {

    redirectToRegistrationPopup(
        'Password must be at least 6 characters.'
    );

}


if ($password !== $confirm_password) {

    redirectToRegistrationPopup(
        'Passwords do not match.'
    );

}


/* =========================================
   CHECK EXISTING EMAIL
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM users WHERE email = ? LIMIT 1"
);

if (!$check_stmt) {

    redirectToRegistrationPopup(
        'Database error. Please try again.'
    );

}

mysqli_stmt_bind_param(
    $check_stmt,
    "s",
    $email
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$existing_user = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if ($existing_user) {

    redirectToRegistrationPopup(
        'Email is already registered.'
    );

}


/* =========================================
   HASH PASSWORD
========================================= */

$hashed_password = password_hash(
    $password,
    PASSWORD_DEFAULT
);


/* =========================================
   INSERT USER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users
    (
        full_name,
        email,
        password,
        phone,
        role,
        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        'customer',
        'active'
    )"
);


if (!$stmt) {

    redirectToRegistrationPopup(
        'Database error. Please try again.'
    );

}


mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $full_name,
    $email,
    $hashed_password,
    $phone
);


/* =========================================
   REGISTRATION SUCCESS
========================================= */

if (mysqli_stmt_execute($stmt)) {

    $userId = (int) mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);


    /* =====================================
       SEND WELCOME EMAIL
    ===================================== */

    $welcomeEmailSent = sendWelcomeEmail(
        $email,
        $full_name
    );


    /* =====================================
       ADMIN NOTIFICATION
    ===================================== */

    AdminNotificationService::recordCustomerEvent(
        $conn,
        $userId,
        $full_name,
        $email,
        'customer_registered'
    );


    /* =====================================
       REDIRECT TO LOGIN
    ===================================== */

    redirectToRegistrationPopup(
        'Account created successfully. Please login.',
        'login'
    );

}


/* =========================================
   REGISTRATION FAILED
========================================= */

mysqli_stmt_close($stmt);

redirectToRegistrationPopup(
    'Registration failed. Please try again.'
);

?>
