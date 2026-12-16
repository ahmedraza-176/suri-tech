
<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/connection.php";

// CSRF TOKEN
$csrf_token = $_SESSION['change_password_csrf'] ?? '';

if ($csrf_token === '') {
    $csrf_token = bin2hex(random_bytes(32));
    $_SESSION['change_password_csrf'] = $csrf_token;
}

// USER ID
$user_id = (int) $_SESSION['user_id'];

// FETCH USER
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        full_name,
        email,
        phone,
        address,
        role,
        status,
        created_at
     FROM users
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// USER NOT FOUND
if (!$user) {
    session_unset();
    session_destroy();

    header("Location: ../auth/login.php?error=User+account+not+found");
    exit();
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <link rel="icon" type="image/png"
        href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Account - Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="../css/tailwind.css?v=20261203-2">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
/* Search Input - White Background, Black Text */
body.store-dark-mode .frontend-header .store-search-form input[type="search"],
body.store-dark-mode .frontend-header .store-search input[type="search"] {
    background: #ffffff !important;
    background-color: #ffffff !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
    caret-color: #000000 !important;
}

/* Input Focus */
body.store-dark-mode .frontend-header .store-search-form input[type="search"]:focus {
    background: #ffffff !important;
    color: #000000 !important;
    -webkit-text-fill-color: #000000 !important;
}

/* Placeholder */
body.store-dark-mode .frontend-header .store-search-form input[type="search"]::placeholder {
    color: #666666 !important;
    -webkit-text-fill-color: #666666 !important;
}

/* =====================================
   GENERAL
===================================== */

html,
body {
    width: 100%;
    max-width: 100%;
    margin: 0;
    overflow-x: hidden !important;
    -webkit-text-size-adjust: 100%;
}

.account-page {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden !important;
}

.account-page *,
.account-page *::before,
.account-page *::after {
    box-sizing: border-box;
}

/* =====================================
   ACCOUNT SECTIONS
===================================== */

.account-section {
    border: 1px solid #e8edf3;
    min-width: 0;
    transition: box-shadow .25s ease;
}

.account-section:hover {
    box-shadow: 0 10px 30px rgba(15, 23, 42, .05);
}

.account-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    flex-shrink: 0;
}

.account-feature {
    border: 1px solid #edf0f4;
    background: #f8fafc;
    min-width: 0;
    transition: .2s ease;
}

.account-feature:hover {
    border-color: #bfdbfe;
    background: #eff6ff;
}

/* =====================================
   ACCOUNT BUTTONS
===================================== */

.account-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 44px;
    padding: 0 20px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    transition: .2s ease;
    max-width: 100%;
}

/* =====================================
   INPUT BASE STYLING
===================================== */

.account-page input,
.account-page textarea,
.account-page select {
    max-width: 100%;
    box-sizing: border-box;
}

/* =====================================
   DESKTOP RESPONSIVE
===================================== */

@media (min-width: 769px) {

    .account-main {
        width: 100%;
        max-width: 896px;
        margin-left: auto;
        margin-right: auto;
        padding-left: 24px;
        padding-right: 24px;
    }

    body {
        padding-bottom: 0 !important;
    }

    .store-bottom-nav {
        display: none !important;
    }
}

/* =====================================
   MOBILE RESPONSIVE
===================================== */

@media (max-width: 768px) {

    .account-main {
        width: 100%;
        max-width: 100%;
        padding-left: 16px;
        padding-right: 16px;
    }

    body {
        padding-bottom: calc(80px + env(safe-area-inset-bottom, 0px)) !important;
    }

    .store-bottom-nav {
        position: fixed !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100% !important;
        z-index: 1000 !important;
        display: grid !important;
        grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    }

    .store-bottom-nav .store-bn-item {
        min-width: 0 !important;
    }

    .account-section {
        padding: 20px !important;
    }

    .account-btn {
        padding-left: 14px;
        padding-right: 14px;
    }

    .sf-whatsapp-float,
    .whatsapp-float,
    .whatsapp-float-btn,
    .whatsapp-button,
    #whatsapp-float,
    #whatsapp-button {
        position: fixed !important;
        right: 14px !important;
        bottom: calc(90px + env(safe-area-inset-bottom, 0px)) !important;
        z-index: 999 !important;
    }
}

@media (max-width: 420px) {

    .account-main {
        padding-left: 12px;
        padding-right: 12px;
    }

    .account-section {
        padding: 16px !important;
    }
}

/* =====================================
   ACCOUNT PAGE - DARK MODE
===================================== */

body.store-dark-mode.account-page {
    background: #081426 !important;
    color: #e5edf8 !important;
}

/* Headings */

body.store-dark-mode.account-page h1,
body.store-dark-mode.account-page h2,
body.store-dark-mode.account-page h3 {
    color: #e5edf8 !important;
}

/* Paragraphs */

body.store-dark-mode.account-page p {
    color: #a9bad0;
}

/* Labels */

body.store-dark-mode.account-page main.account-main label {
    color: #d5e1f0 !important;
}

/* Account Sections */

body.store-dark-mode.account-page .account-section,
body.store-dark-mode.account-page .store-page-panel {
    background: #101f35 !important;
    border-color: #263a55 !important;
    color: #e5edf8 !important;
    box-shadow: 0 8px 25px rgba(0, 0, 0, .18);
}

/* Feature Boxes */

body.store-dark-mode.account-page .account-feature {
    background: #0b192c !important;
    border-color: #263a55 !important;
}

body.store-dark-mode.account-page .account-feature:hover {
    background: #172b45 !important;
    border-color: #4389ef !important;
}

/* =====================================
   PERSONAL INFORMATION INPUTS
===================================== */

body.store-dark-mode.account-page main.account-main input:not([type="hidden"]),
body.store-dark-mode.account-page main.account-main textarea,
body.store-dark-mode.account-page main.account-main select {
    background-color: #172b45 !important;
    color: #f1f5f9 !important;
    -webkit-text-fill-color: #f1f5f9 !important;
    border: 1px solid #405875 !important;
    opacity: 1 !important;
    box-shadow: none !important;
}

/* Disabled Inputs */

body.store-dark-mode.account-page main.account-main input:disabled {
    background-color: #263a55 !important;
    color: #bdcce0 !important;
    -webkit-text-fill-color: #bdcce0 !important;
    border-color: #405875 !important;
    opacity: 1 !important;
    cursor: not-allowed;
}

/* Placeholder */

body.store-dark-mode.account-page main.account-main input::placeholder,
body.store-dark-mode.account-page main.account-main textarea::placeholder {
    color: #9aacc2 !important;
    -webkit-text-fill-color: #9aacc2 !important;
    opacity: 1 !important;
}

/* Focus */

body.store-dark-mode.account-page main.account-main input:focus,
body.store-dark-mode.account-page main.account-main textarea:focus {
    background-color: #1c3554 !important;
    color: #ffffff !important;
    -webkit-text-fill-color: #ffffff !important;
    border-color: #4389ef !important;
    outline: none !important;
    box-shadow: 0 0 0 3px rgba(67, 137, 239, .18) !important;
}

/* =====================================
   HEADER SEARCH - DARK MODE
===================================== */

body.store-dark-mode.account-page .frontend-header input {
    background-color: #172b45 !important;
    color: #f1f5f9 !important;
    -webkit-text-fill-color: #f1f5f9 !important;
    border-color: #405875 !important;
}

body.store-dark-mode.account-page .frontend-header input::placeholder {
    color: #9aacc2 !important;
    -webkit-text-fill-color: #9aacc2 !important;
    opacity: 1 !important;
}

/* =====================================
   ACCOUNT BUTTONS - DARK MODE
===================================== */

body.store-dark-mode.account-page a.account-btn:not(.bg-blue-600) {
    background: #172b45 !important;
    color: #e5edf8 !important;
    border-color: #344a66 !important;
}

body.store-dark-mode.account-page a.account-btn:not(.bg-blue-600):hover {
    background: #243c5a !important;
}

/* Blue Buttons */

body.store-dark-mode.account-page .bg-blue-600 {
    background: #1764d8 !important;
    color: #ffffff !important;
}

/* Account Icons */

body.store-dark-mode.account-page .account-icon {
    background: #19365b !important;
    color: #83b7ff !important;
}

/* =====================================
   SUCCESS AND ERROR MESSAGES
===================================== */

body.store-dark-mode.account-page .bg-green-50 {
    background: #123d2b !important;
    color: #72e3a5 !important;
    border-color: #246344 !important;
}

body.store-dark-mode.account-page .bg-red-50 {
    background: #4a2028 !important;
    color: #ffabb3 !important;
    border-color: #79323d !important;
}

body.store-dark-mode.account-page .bg-green-100 {
    background: #123d2b !important;
    color: #72e3a5 !important;
}

body.store-dark-mode.account-page .bg-red-100 {
    background: #4a2028 !important;
    color: #ffabb3 !important;
}

/* =====================================
   TEXT COLORS
===================================== */

body.store-dark-mode.account-page .text-gray-500,
body.store-dark-mode.account-page .text-gray-600,
body.store-dark-mode.account-page .text-gray-700 {
    color: #a9bad0 !important;
}

/* Borders */

body.store-dark-mode.account-page .border-gray-200,
body.store-dark-mode.account-page .border-gray-300 {
    border-color: #344a66 !important;
}

/* =====================================
   MOBILE TOUCH FIX
===================================== */

.home-page {
    touch-action: pan-y;
}

button,
a {
    touch-action: manipulation;
}

    </style>

</head>

<body class="store-subpage account-page">

<?php
include __DIR__ . "/../partials-frontend/partials/header.php";
?>

<main class="max-w-4xl mx-auto px-6 py-10 account-main store-subpage-main">

    <!-- PAGE HEADER -->

    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">

        <div>

            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">
                Customer Dashboard
            </span>

            <h1 class="text-3xl font-extrabold text-gray-900 mt-2">
                My Account
            </h1>

            <p class="text-gray-500 mt-2">
                Manage your profile, orders and account security.
            </p>

        </div>

        <div class="flex flex-wrap gap-2">

            <a href="../wishlist/index.php"
                class="account-btn border border-gray-200 text-gray-700 hover:bg-gray-50">

                <i class="far fa-heart"></i>
                Wishlist

            </a>

            <a href="../auth/logout.php"
                class="inline-flex items-center justify-center bg-red-600 text-white px-5 py-3 rounded-xl font-semibold hover:bg-red-700 transition">

                <i class="fas fa-sign-out-alt"></i>
                Sign Out

            </a>

        </div>

    </div>

    <!-- SUCCESS MESSAGE -->

    <?php if (!empty($success)): ?>

        <div class="bg-green-50 text-green-700 border border-green-200 px-4 py-3 rounded-xl mb-6">

            <i class="fas fa-check-circle mr-2"></i>

            <?php echo htmlspecialchars($success); ?>

        </div>

    <?php endif; ?>

    <!-- ERROR MESSAGE -->

    <?php if (!empty($error)): ?>

        <div class="bg-red-50 text-red-700 border border-red-200 px-4 py-3 rounded-xl mb-6">

            <i class="fas fa-exclamation-circle mr-2"></i>

            <?php echo htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>

    <!-- MY ORDERS -->

    <section id="personal-information"
        class="bg-white rounded-2xl shadow-sm p-6 md:p-8 mb-8 account-section store-page-panel">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">

            <div class="flex items-center gap-4">

                <div class="account-icon bg-blue-50 text-blue-600">
                    <i class="fas fa-box-open text-2xl"></i>
                </div>

                <div>

                    <h2 class="text-xl font-extrabold text-gray-900">
                        My Orders
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Track orders and manage your purchases.
                    </p>

                </div>

            </div>

            <a href="../my-orders.php"
                class="account-btn bg-blue-600 hover:bg-blue-700 text-white">

                View My Orders
                <i class="fas fa-arrow-right"></i>

            </a>

        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-7">

            <div class="account-feature rounded-xl p-5">

                <i class="fas fa-receipt text-blue-600 text-xl"></i>

                <h3 class="font-bold text-gray-800 mt-3">
                    Order History
                </h3>

                <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                    View your previous purchases and order records.
                </p>

            </div>

            <div class="account-feature rounded-xl p-5">

                <i class="fas fa-truck-fast text-blue-600 text-xl"></i>

                <h3 class="font-bold text-gray-800 mt-3">
                    Track Orders
                </h3>

                <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                    Check the current status of your orders.
                </p>

            </div>

            <div class="account-feature rounded-xl p-5">

                <i class="fas fa-file-invoice-dollar text-blue-600 text-xl"></i>

                <h3 class="font-bold text-gray-800 mt-3">
                    Order Details
                </h3>

                <p class="text-sm text-gray-500 mt-2 leading-relaxed">
                    Review products, quantities and payment details.
                </p>

            </div>

        </div>

    </section>

    <!-- PERSONAL INFORMATION -->

    <section class="bg-white rounded-2xl shadow-sm p-6 md:p-8 mb-8 account-section store-page-panel">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

            <div class="flex items-center gap-4">

                <div class="account-icon bg-green-50 text-green-600">
                    <i class="fas fa-user text-xl"></i>
                </div>

                <div>

                    <h2 class="text-xl font-bold text-gray-900">
                        Personal Information
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Update your account details.
                    </p>

                </div>

            </div>

            <span class="px-3 py-1 rounded-full text-xs font-bold
                <?php echo $user['status'] === 'active'
                    ? 'bg-green-100 text-green-700'
                    : 'bg-red-100 text-red-700'; ?>">

                <i class="fas fa-circle text-xs mr-1"></i>

                <?php echo htmlspecialchars(ucfirst($user['status'])); ?>

            </span>

        </div>

        <form action="update.php" method="POST" class="space-y-6">

            <!-- FULL NAME -->

            <div>

                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Full Name
                </label>

                <input
                    type="text"
                    name="full_name"
                    value="<?php echo htmlspecialchars($user['full_name']); ?>"
                    required
                    maxlength="100"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500"
                >

            </div>

            <!-- EMAIL -->

            <div>

                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Email Address
                </label>

                <input
                    type="email"
                    value="<?php echo htmlspecialchars($user['email']); ?>"
                    disabled
                    class="w-full px-4 py-3 border border-gray-200 bg-gray-100 text-gray-500 rounded-lg"
                >

                <p class="text-xs text-gray-500 mt-2">
                    Email address cannot be changed here.
                </p>

            </div>

            <!-- PHONE -->

            <div>

                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Phone Number
                </label>

                <input
                    type="text"
                    name="phone"
                    value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                    maxlength="20"
                    placeholder="03XXXXXXXXX"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500"
                >

            </div>

            <!-- ADDRESS -->

            <div>

                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Address
                </label>

                <textarea
                    name="address"
                    rows="4"
                    placeholder="Enter your address"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500"
                ><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>

            </div>

            <!-- ROLE -->

            <div>

                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Account Type
                </label>

                <input
                    type="text"
                    value="<?php echo htmlspecialchars(ucfirst($user['role'])); ?>"
                    disabled
                    class="w-full px-4 py-3 border border-gray-200 bg-gray-100 text-gray-500 rounded-lg"
                >

            </div>

            <button type="submit"
                class="account-btn bg-blue-600 hover:bg-blue-700 text-white">

                <i class="fas fa-save"></i>
                Update Account

            </button>

        </form>

    </section>

    <!-- CHANGE PASSWORD -->

    <section class="bg-white rounded-2xl shadow-sm p-6 md:p-8 account-section store-page-panel">

        <div class="flex items-center gap-4 mb-8">

            <div class="account-icon bg-purple-50 text-purple-600">
                <i class="fas fa-lock text-xl"></i>
            </div>

            <div>

                <h2 class="text-xl font-bold text-gray-900">
                    Change My Password
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Keep your account secure with a strong password.
                </p>

            </div>

        </div>

        <form action="change-password.php" method="POST" class="space-y-6">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($csrf_token); ?>"
            >

            <!-- CURRENT PASSWORD -->

            <div>

                <label for="current_password"
                    class="block text-sm font-semibold text-gray-700 mb-2">

                    Current Password

                </label>

                <input
                    id="current_password"
                    type="password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500"
                >

            </div>

            <!-- NEW PASSWORD -->

            <div>

                <label for="new_password"
                    class="block text-sm font-semibold text-gray-700 mb-2">

                    New Password

                </label>

                <input
                    id="new_password"
                    type="password"
                    name="new_password"
                    required
                    minlength="6"
                    autocomplete="new-password"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500"
                >

                <p class="text-xs text-gray-500 mt-2">
                    Use at least 6 characters.
                </p>

            </div>

            <!-- CONFIRM PASSWORD -->

            <div>

                <label for="confirm_password"
                    class="block text-sm font-semibold text-gray-700 mb-2">

                    Confirm New Password

                </label>

                <input
                    id="confirm_password"
                    type="password"
                    name="confirm_password"
                    required
                    minlength="6"
                    autocomplete="new-password"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500"
                >

            </div>

            <button type="submit"
                class="account-btn bg-blue-600 hover:bg-blue-700 text-white">

                <i class="fas fa-key"></i>
                Change My Password

            </button>

        </form>

    </section>

</main>

<!-- FOOTER -->

<?php
include __DIR__ . "/../partials-frontend/partials/footer.php";
?>

</body>
</html>
