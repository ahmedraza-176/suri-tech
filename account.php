
<?php

session_start();
require_once __DIR__ . "/config/connection.php";

$storeBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$siteBase = $storeBase . "/";

if (!isset($_SESSION['user_id'])) {
    header("Location: " . $siteBase . "auth/login.php?redirect=account.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

/* =========================================
   GET USER DETAILS
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, full_name, email, phone, address, role, status, created_at
     FROM users
     WHERE id = ?
     LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    exit("Unable to load account information.");
}

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: " . $siteBase . "auth/login.php");
    exit();
}

/* =========================================
   GET SAVED PC BUILDS
========================================= */

$builds = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, build_name, total_price, status, created_at, updated_at
     FROM pc_builds
     WHERE user_id = ?
     ORDER BY id DESC"
);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $builds[] = $row;
    }

    mysqli_stmt_close($stmt);
}

/* =========================================
   GET PC BUILD ITEMS
========================================= */

$build_items = [];

if (!empty($builds)) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            pbi.build_id,
            pbi.product_id,
            pbi.component_type,
            pbi.quantity,
            p.name AS product_name,
            p.price,
            p.sale_price,
            pi.image
         FROM pc_build_items pbi
         INNER JOIN products p ON pbi.product_id = p.id
         LEFT JOIN product_images pi
            ON pi.product_id = p.id
            AND pi.is_primary = 1
         INNER JOIN pc_builds pb ON pbi.build_id = pb.id
         WHERE pb.user_id = ?
         ORDER BY pbi.id ASC"
    );

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $build_items[(int) $row['build_id']][] = $row;
        }

        mysqli_stmt_close($stmt);
    }
}

/* =========================================
   HELPER FUNCTIONS
========================================= */

function accountEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function accountProductPrice($price, $sale_price)
{
    if (
        $sale_price !== null &&
        $sale_price !== '' &&
        (float) $sale_price < (float) $price
    ) {
        return (float) $sale_price;
    }

    return (float) $price;
}

function accountFormatPrice($price)
{
    return number_format((float) $price, 0);
}

function accountBuildStatusClass($status)
{
    switch ($status) {
        case 'ready':
            return 'bg-green-100 text-green-700';

        case 'ordered':
            return 'bg-blue-100 text-blue-700';

        case 'draft':
        default:
            return 'bg-yellow-100 text-yellow-700';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Account | Suri's Tech</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="css/tailwind.css?v=20261203-2">

    <style>

/* =====================================
   RESPONSIVE LAYOUT FIX
===================================== */

html,
body {
    max-width: 100%;
    overflow-x: clip;
}

.home-page {
    width: 100%;
    max-width: 100%;
    overflow-x: clip;
}

/* Desktop */

@media (min-width: 769px) {

    body {
        padding-bottom: 0 !important;
    }

    .store-bottom-nav {
        display: none !important;
    }

    .home-product-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

}

/* Mobile */

@media (max-width: 768px) {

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

    .home-product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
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

/* =====================================
   PC BUILD PRODUCT LINKS
===================================== */

.account-product-link {
    color: #142033;
    text-decoration: none;
    transition: color 0.2s ease;
}

.account-product-link:hover {
    color: #0866f5;
}

.account-product-image-link img {
    transition: transform 0.2s ease;
}

.account-product-image-link:hover img {
    transform: scale(1.06);
}
/* =====================================
   PC BUILDS - WHITE TEXT
===================================== */

.account-product-link {
    color: #ffffff !important;
}

.account-product-link:hover {
    color: #60a5fa !important;
}

/* Product Price */
.account-product-link ~ p {
    color: #ffffff !important;
}

/* Build Card Text */
main section article h3,
main section article h4,
main section article p,
main section article a {
    color: #ffffff;
}

/* Build Card Background */
main section article {
    background: #0f172a !important;
    border-color: #334155 !important;
}

/* Build Card Footer */
main section article .border-t {
    border-color: #334155 !important;
}
/* =========================================
   QUICK LINKS - SMOOTH DARK MODE ANIMATION
========================================= */

body.store-dark-mode section a.group,
body.store-dark-mode section a.border {
    background: #111827 !important;
    border: 1px solid #374151 !important;
    color: #ffffff !important;

    transition:
        background-color 0.3s ease,
        border-color 0.3s ease,
        box-shadow 0.3s ease,
        transform 0.3s ease !important;

    transform: translateY(0);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
}

/* Smooth Hover */
body.store-dark-mode section a.group:hover,
body.store-dark-mode section a.border:hover {
    background: #1e3a5f !important;
    border-color: #3b82f6 !important;

    transform: translateY(-4px);

    box-shadow: 0 8px 22px rgba(37, 99, 235, 0.22);
}

/* Heading Animation */
body.store-dark-mode section a.group span,
body.store-dark-mode section a.border span {
    transition: color 0.3s ease !important;
}

body.store-dark-mode section a.group:hover span,
body.store-dark-mode section a.border:hover span {
    color: #ffffff !important;
}

/* Description Hover */
body.store-dark-mode section a.group:hover .text-gray-500,
body.store-dark-mode section a.border:hover .text-gray-500 {
    color: #bfdbfe !important;
}

/* My Orders Icon */
body.store-dark-mode section a.group .w-11 {
    transition:
        background-color 0.3s ease,
        color 0.3s ease,
        transform 0.3s ease !important;
}

body.store-dark-mode section a.group:hover .w-11 {
    background: #2563eb !important;
    color: #ffffff !important;
    transform: scale(1.08);
}

/* Keyboard Focus */
body.store-dark-mode section a.group:focus-visible,
body.store-dark-mode section a.border:focus-visible {
    outline: 2px solid #60a5fa;
    outline-offset: 3px;
}
    </style>

</head>

<body class="bg-gray-50 text-gray-800">

<?php include __DIR__ . "/partials-frontend/partials/header.php"; ?>

<!-- =====================================
     ACCOUNT HERO
===================================== -->

<section class="bg-slate-900 text-white">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">

            <div>

                <p class="text-sm text-gray-400 mb-2">
                    My Account
                </p>

                <h1 class="text-3xl sm:text-4xl font-bold text-white">
                    Welcome, <?php echo accountEscape($user['full_name']); ?>
                </h1>

                <p class="text-gray-300 mt-2">
                    Manage your account and saved PC builds.
                </p>

            </div>

            <a
                href="<?php echo accountEscape($siteBase); ?>auth/logout.php"
                class="inline-flex items-center justify-center bg-red-600 text-white px-5 py-3 rounded-xl font-semibold hover:bg-red-700 transition"
            >
                Sign out
            </a>

        </div>

    </div>

</section>

<!-- =====================================
     MAIN ACCOUNT CONTENT
===================================== -->

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- ACCOUNT DETAILS -->

        <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">

            <div class="px-6 py-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                <div>

                    <h2 class="text-xl font-bold text-gray-900">
                        Account Details
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Your personal information
                    </p>

                </div>

                <a
                    href="<?php echo accountEscape($siteBase); ?>accounts/index.php#personal-information"
                    class="inline-flex items-center justify-center gap-2 self-start sm:self-auto px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:border-green-700 hover:bg-green-50 hover:text-green-800 transition"
                    aria-label="Edit account details"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.5 3.5 4 4M4 20l4.2-.8L20 7.4a2.1 2.1 0 0 0-3-3L5.2 16.2 4 20Z"></path>
                    </svg>

                    <span>Edit Profile</span>
                </a>

            </div>

            <dl class="p-6 space-y-5">

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Full Name</dt>
                    <dd class="mt-1 text-gray-900 font-medium">
                        <?php echo accountEscape($user['full_name']); ?>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Email</dt>
                    <dd class="mt-1 text-gray-900 font-medium break-all">
                        <?php echo accountEscape($user['email']); ?>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Phone</dt>
                    <dd class="mt-1 text-gray-900 font-medium">
                        <?php echo !empty($user['phone']) ? accountEscape($user['phone']) : 'Not added'; ?>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Address</dt>
                    <dd class="mt-1 text-gray-900 font-medium leading-relaxed">
                        <?php echo !empty($user['address']) ? nl2br(accountEscape($user['address'])) : 'Not added'; ?>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Account Type</dt>
                    <dd>
                        <span class="inline-flex mt-2 px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                            <?php echo accountEscape(ucfirst($user['role'])); ?>
                        </span>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Account Status</dt>
                    <dd>
                        <span class="inline-flex mt-2 px-3 py-1 rounded-full text-xs font-semibold <?php echo $user['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                            <?php echo accountEscape(ucfirst($user['status'])); ?>
                        </span>
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400">Member Since</dt>
                    <dd class="mt-1 text-gray-900 font-medium">
                        <?php echo accountEscape(date('d M Y', strtotime($user['created_at']))); ?>
                    </dd>
                </div>

            </dl>

        </section>

        <!-- RIGHT SIDE -->

        <div class="lg:col-span-2 space-y-6">

            <!-- ACCOUNT STATS -->

            <section class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">

                    <p class="text-sm text-gray-500">
                        Saved PC Builds
                    </p>

                    <p class="text-3xl font-bold text-gray-900 mt-2">
                        <?php echo count($builds); ?>
                    </p>

                </div>

                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm">

                    <p class="text-sm text-gray-500">
                        Account Status
                    </p>

                    <p class="text-xl font-bold text-green-700 mt-2">
                        <?php echo accountEscape(ucfirst($user['status'])); ?>
                    </p>

                </div>

            </section>

            <!-- QUICK LINKS -->

            <section class="bg-white border border-gray-200 rounded-xl shadow-sm">

                <div class="px-6 py-5 border-b border-gray-200">

                    <h2 class="text-xl font-bold text-gray-900">
                        Quick Links
                    </h2>

                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-3">

                    <a href="<?php echo accountEscape($siteBase); ?>my-orders.php"
                       class="group border border-gray-200 rounded-lg p-4 hover:border-green-700 hover:bg-green-50 transition">

                        <div class="flex items-center gap-3">

                          

                            <div>

                                <span class="font-semibold text-gray-900 block">
                                    My Orders
                                </span>

                                <span class="block text-sm text-gray-500 mt-1">
                                    Track orders and view purchase history
                                </span>

                            </div>

                        </div>

                    </a>

                    <a href="<?php echo accountEscape($siteBase); ?>build-pc.php"
                       class="border border-gray-200 rounded-lg p-4 hover:border-green-700 hover:bg-green-50 transition">

                        <span class="font-semibold text-gray-900">Build Your PC</span>

                        <span class="block text-sm text-gray-500 mt-1">
                            Create a custom PC configuration
                        </span>

                    </a>

                    <a href="<?php echo accountEscape($siteBase); ?>products/index.php"
                       class="border border-gray-200 rounded-lg p-4 hover:border-green-700 hover:bg-green-50 transition">

                        <span class="font-semibold text-gray-900">Browse Products</span>

                        <span class="block text-sm text-gray-500 mt-1">
                            Explore available products
                        </span>

                    </a>

                    <a href="<?php echo accountEscape($siteBase); ?>cart/index.php"
                       class="border border-gray-200 rounded-lg p-4 hover:border-green-700 hover:bg-green-50 transition">

                        <span class="font-semibold text-gray-900">My Cart</span>

                        <span class="block text-sm text-gray-500 mt-1">
                            View your shopping cart
                        </span>

                    </a>

                    <a href="<?php echo accountEscape($siteBase); ?>accounts/index.php"
                       class="border border-gray-200 rounded-lg p-4 hover:border-green-700 hover:bg-green-50 transition">

                        <span class="font-semibold text-gray-900">Account Settings</span>

                        <span class="block text-sm text-gray-500 mt-1">
                            Edit your profile or change password
                        </span>

                    </a>

                    <a href="<?php echo accountEscape($siteBase); ?>contact.php"
                       class="border border-gray-200 rounded-lg p-4 hover:border-green-700 hover:bg-green-50 transition">

                        <span class="font-semibold text-gray-900">Contact Us</span>

                        <span class="block text-sm text-gray-500 mt-1">
                            Get help or send a message
                        </span>

                    </a>

                </div>

            </section>

        </div>

    </div>

    <!-- =====================================
         MY PC BUILDS
    ====================================== -->

    <section class="mt-12">

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">

            <div>

                <p class="text-sm font-semibold text-green-700">
                    CUSTOM BUILDS
                </p>

                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 mt-1">
                    My PC Builds
                </h2>

                <p class="text-gray-500 mt-2">
                    Your saved custom PC configurations.
                </p>

            </div>

            <a href="<?php echo accountEscape($siteBase); ?>build-pc.php"
               class="inline-flex items-center justify-center bg-slate-900 text-white px-5 py-3 rounded-lg font-semibold hover:bg-slate-800 transition">

                Build New PC

            </a>

        </div>

        <?php if (empty($builds)): ?>

            <div class="bg-white border border-gray-200 rounded-xl p-10 text-center shadow-sm">

                <h3 class="text-xl font-bold text-gray-900">
                    No Saved Builds Yet
                </h3>

                <p class="text-gray-500 mt-2 max-w-md mx-auto">
                    Create a custom PC configuration and save it to your account.
                </p>

                <a href="<?php echo accountEscape($siteBase); ?>build-pc.php"
                   class="inline-flex mt-6 bg-green-800 text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-900 transition">

                    Build Your PC

                </a>

            </div>

        <?php else: ?>

            <div class="space-y-6">

                <?php foreach ($builds as $build): ?>

                    <?php
                    $build_id = (int) $build['id'];
                    $items = $build_items[$build_id] ?? [];
                    ?>

                    <article class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">

                        <!-- BUILD HEADER -->

                        <div class="px-6 py-5 border-b border-gray-200">

                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

                                <div>

                                    <div class="flex flex-wrap items-center gap-3">

                                        <h3 class="text-xl font-bold text-gray-900">
                                            <?php echo accountEscape($build['build_name']); ?>
                                        </h3>

                                        <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo accountBuildStatusClass($build['status']); ?>">
                                            <?php echo accountEscape(ucfirst($build['status'])); ?>
                                        </span>

                                    </div>

                                    <p class="text-sm text-gray-500 mt-2">
                                        Build #<?php echo $build_id; ?>
                                        &middot;
                                        Saved <?php echo accountEscape(date('d M Y', strtotime($build['created_at']))); ?>
                                    </p>

                                </div>

                                <div class="md:text-right">

                                    <p class="text-sm text-gray-500">
                                        Total Price
                                    </p>

                                    <p class="text-2xl font-bold text-gray-900">
                                        Rs. <?php echo accountFormatPrice($build['total_price']); ?>
                                    </p>

                                </div>

                            </div>

                        </div>

                        <!-- BUILD ITEMS -->

                        <div class="p-6">

                            <?php if (empty($items)): ?>

                                <p class="text-gray-500 text-sm">
                                    No components found for this build.
                                </p>

                            <?php else: ?>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                    <?php foreach ($items as $item): ?>

                                        <?php
                                        $product_price = accountProductPrice(
                                            $item['price'],
                                            $item['sale_price']
                                        );

                                        $product_url = $siteBase . 'products/detail.php?id=' . (int) $item['product_id'];
                                        ?>

                                        <div class="border border-gray-200 rounded-lg p-4">

                                            <div class="flex gap-4">

                                                <!-- CLICKABLE PRODUCT IMAGE -->

                                                <div class="w-20 h-20 flex-shrink-0 bg-gray-50 border border-gray-200 rounded-md flex items-center justify-center overflow-hidden">

                                                    <a
                                                        href="<?php echo accountEscape($product_url); ?>"
                                                        class="account-product-image-link w-full h-full flex items-center justify-center"
                                                        aria-label="View <?php echo accountEscape($item['product_name']); ?>"
                                                    >

                                                        <?php if (!empty($item['image'])): ?>

                                                            <img
                                                                src="<?php echo accountEscape($siteBase . 'uploads/products/' . rawurlencode($item['image'])); ?>"
                                                                alt="<?php echo accountEscape($item['product_name']); ?>"
                                                                class="w-full h-full object-contain p-2"
                                                            >

                                                        <?php else: ?>

                                                            <span class="text-gray-400 text-xs text-center">
                                                                No Image
                                                            </span>

                                                        <?php endif; ?>

                                                    </a>

                                                </div>

                                                <!-- PRODUCT INFORMATION -->

                                                <div class="min-w-0 flex-1">

                                                    <p class="text-xs font-semibold uppercase text-green-700">
                                                        <?php echo accountEscape($item['component_type']); ?>
                                                    </p>

                                                    <!-- CLICKABLE PRODUCT TITLE -->

                                                    <a
                                                        href="<?php echo accountEscape($product_url); ?>"
                                                        class="account-product-link font-semibold mt-1 leading-snug block"
                                                    >
                                                        <?php echo accountEscape($item['product_name']); ?>
                                                    </a>

                                                    <!-- PRODUCT PRICE -->

                                                    <p class="text-sm font-semibold text-gray-700 mt-2">
                                                        Rs. <?php echo accountFormatPrice($product_price); ?>
                                                    </p>

                                                </div>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>

                            <!-- BUILD FOOTER -->

                            <div class="mt-6 pt-5 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                                <div>

                                    <p class="text-sm text-gray-500">
                                        Components
                                    </p>

                                    <p class="font-semibold text-gray-900">
                                        <?php echo count($items); ?> selected
                                    </p>

                                </div>

                                <a
                                    href="<?php echo accountEscape($siteBase); ?>build-pc.php"
                                    class="inline-flex items-center justify-center border border-gray-300 text-gray-800 px-5 py-2.5 rounded-lg font-semibold hover:bg-gray-50 transition"
                                >
                                    Build Another PC
                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . "/partials-frontend/partials/footer.php"; ?>

</body>
</html>
