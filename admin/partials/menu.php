
<?php

$adminBase = "/E-commerce-store/admin/";
$currentPath = str_replace('\\', '/', $_SERVER['PHP_SELF']);
$unreadAdminNotifications = 0;

if (isset($conn) && $conn instanceof mysqli) {
    $notificationCountResult = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM admin_notifications WHERE read_at IS NULL"
    );

    if ($notificationCountResult) {
        $unreadAdminNotifications = (int) mysqli_fetch_assoc($notificationCountResult)['total'];
    } else {
        error_log("Admin notification count query error: " . mysqli_error($conn));
    }
}

?>

<!-- =====================================================
     ADMIN SIDEBAR
===================================================== -->

<aside class="admin-sidebar" id="adminSidebar">

    <!-- HEADER -->

    <div class="sidebar-header">

        <a href="<?php echo $adminBase; ?>index.php" class="admin-logo">

            <span class="logo-icon">
                <img
                    src="/E-commerce-store/images/suristechlogo-photoroom.png"
                    alt="Suri's Tech Logo"
                >
            </span>

            <span class="logo-text">Suri's Tech</span>

        </a>

        <button
            class="sidebar-close"
            id="sidebarClose"
            type="button"
            aria-label="Close navigation"
        >
            &times;
        </button>

    </div>


    <!-- STORE PROFILE -->

    <div class="sidebar-store">

        <div class="store-avatar">S</div>

        <div class="store-info">

            <strong>Store Admin</strong>
            <span>Online Store</span>

        </div>

        <span class="online-dot"></span>

    </div>


    <!-- NAVIGATION -->

    <nav class="sidebar-nav">

        <!-- MAIN -->

        <div class="nav-section">

            <span class="nav-title">MAIN</span>

            <a
                href="<?php echo $adminBase; ?>index.php"
                class="nav-link <?php echo ($currentPath === '/E-commerce-store/admin/index.php') ? 'active' : ''; ?>"
            >
                <span class="nav-icon">⌂</span>
                <span>Dashboard</span>
            </a>

        </div>


        <!-- STORE MANAGEMENT -->

        <div class="nav-section">

            <span class="nav-title">STORE MANAGEMENT</span>

            <!-- PRODUCTS -->

            <a
                href="<?php echo $adminBase; ?>products/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/products/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">▣</span>
                <span>Products</span>
            </a>


            <!-- CATEGORIES -->

            <a
                href="<?php echo $adminBase; ?>categories/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/categories/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">▦</span>
                <span>Categories</span>
            </a>


            <!-- BRANDS -->

            <a
                href="<?php echo $adminBase; ?>brands/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/brands/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">B</span>
                <span>Brands</span>
            </a>


            <!-- ORDERS -->

            <a
                href="<?php echo $adminBase; ?>orders/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/orders/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">◫</span>
                <span>Orders</span>
                <span class="nav-badge">0</span>
            </a>


            <!-- CUSTOMERS -->

            <a
                href="<?php echo $adminBase; ?>customers/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/customers/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">♙</span>
                <span>Customers</span>
            </a>

            <a
                href="<?php echo $adminBase; ?>notifications/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/notifications/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">●</span>
                <span>Notifications</span>
                <?php if ($unreadAdminNotifications > 0): ?>
                    <span class="nav-badge"><?php echo $unreadAdminNotifications > 99 ? '99+' : $unreadAdminNotifications; ?></span>
                <?php endif; ?>
            </a>

            <a
                href="<?php echo $adminBase; ?>admins/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/admins/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">♟</span>
                <span>Admin Accounts</span>
            </a>


            <!-- BUILD YOUR PC -->

            <a
                href="<?php echo $adminBase; ?>PC-Builds/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/PC-Builds/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">⚙</span>
                <span>Build Your PC</span>
            </a>
            <!-- HERO SLIDES -->

<a
    href="<?php echo $adminBase; ?>homepage-hero.php"
    class="nav-link <?php echo (
        $currentPath === '/E-commerce-store/admin/homepage-hero.php'
    ) ? 'active' : ''; ?>"
>
    <span class="nav-icon">🖼</span>
    <span>Hero Slides</span>
</a>


            <!-- DEVICE REQUESTS -->

            <a
                href="<?php echo $adminBase; ?>Device-Requests/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/Device-Requests/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">💻</span>
                <span>Device Requests</span>
            </a>

        </div>


        <!-- SALES CHANNELS -->

        <div class="nav-section">

            <span class="nav-title">SALES CHANNELS</span>

            <!-- WHATSAPP ORDERS -->

            <a
                href="<?php echo $adminBase; ?>whatsapp/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/whatsapp/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">☏</span>
                <span>WhatsApp Orders</span>
            </a>


            <!-- DISCOUNTS -->

            <a
                href="<?php echo $adminBase; ?>coupons/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/coupons/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">%</span>
                <span>Discounts</span>
            </a>

        </div>


        <!-- STORE CONTENT -->

        <div class="nav-section">

            <span class="nav-title">STORE CONTENT</span>

            <!-- BANNERS -->

            <a
                href="<?php echo $adminBase; ?>banners/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/banners/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">▤</span>
                <span>Banners</span>
            </a>


            <!-- REVIEWS -->

            <a
                href="<?php echo $adminBase; ?>reviews/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/reviews/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">★</span>
                <span>Reviews</span>
            </a>

            <a
                href="<?php echo $adminBase; ?>product-questions/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/product-questions/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">?</span>
                <span>Product Questions</span>
            </a>


            <!-- MESSAGES -->

            <a
                href="<?php echo $adminBase; ?>contact-messages/index.php"
                class="nav-link <?php echo (strpos($currentPath, '/admin/contact-messages/') !== false) ? 'active' : ''; ?>"
            >
                <span class="nav-icon">✉</span>
                <span>Messages</span>
            </a>

        </div>


        <!-- SETTINGS -->

        <div class="nav-section">

            <span class="nav-title">SETTINGS</span>

            <a
                href="<?php echo $adminBase; ?>profile.php"
                class="nav-link <?php echo ($currentPath === '/E-commerce-store/admin/profile.php') ? 'active' : ''; ?>"
            >
                <span class="nav-icon">⚿</span>
                <span>Change Password</span>
            </a>

            <a
                href="<?php echo $adminBase; ?>settings/index.php"
                class="nav-link <?php echo ($currentPath === '/E-commerce-store/admin/settings/index.php') ? 'active' : ''; ?>"
            >
                <span class="nav-icon">⚙</span>
                <span>Shipping Settings</span>
            </a>

            <a
                href="<?php echo $adminBase; ?>settings/payments.php"
                class="nav-link <?php echo ($currentPath === '/E-commerce-store/admin/settings/payments.php') ? 'active' : ''; ?>"
            >
                <span class="nav-icon">৳</span>
                <span>Payment Settings</span>
            </a>

        </div>

    </nav>


    <!-- LOGOUT -->

    <div class="sidebar-bottom">

        <a
            href="<?php echo $adminBase; ?>auth/logout.php"
            class="logout-link"
        >
            <span class="nav-icon">↪</span>
            <span>Logout</span>
        </a>

    </div>

</aside>


<!-- SIDEBAR OVERLAY -->

<div
    class="sidebar-overlay"
    id="sidebarOverlay"
></div>


<!-- MOBILE HEADER -->

<header class="admin-mobile-header">

    <button
        class="menu-toggle"
        id="menuToggle"
        type="button"
        aria-label="Open navigation"
    >
        ☰
    </button>

    <a href="<?php echo $adminBase; ?>index.php" class="mobile-logo">
        Suri's Tech
    </a>

    <div class="mobile-admin">S</div>

</header>


<style>

/* =====================================================
   GLOBAL
===================================================== */

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: "Manrope", "Segoe UI", Arial, sans-serif;
    background: #f6f7f8;
    color: #202223;
}


/* =====================================================
   SIDEBAR
===================================================== */

.admin-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 260px;
    height: 100vh;
    background: #ffffff;
    border-right: 1px solid #e1e3e5;
    display: flex;
    flex-direction: column;
    z-index: 1000;
    transition: transform .25s ease;
}


/* =====================================================
   SIDEBAR HEADER
===================================================== */

.sidebar-header {
    min-height: 70px;
    padding: 0 18px;
    display: flex;
    align-items: center;
    border-bottom: 1px solid #eeeeee;
}

.admin-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: #202223;
    font-size: 17px;
    font-weight: 700;
    min-width: 0;
}

.logo-icon {
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 9px;
    background: #ffffff;
}

.logo-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}

.logo-text {
    white-space: nowrap;
}

.sidebar-close {
    display: none;
    margin-left: auto;
    border: 0;
    background: transparent;
    font-size: 26px;
    cursor: pointer;
}


/* =====================================================
   STORE PROFILE
===================================================== */

.sidebar-store {
    margin: 14px;
    padding: 12px;
    border: 1px solid #e1e3e5;
    border-radius: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.store-avatar {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 8px;
    background: #e9f5ee;
    color: #008060;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}

.store-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
    flex: 1;
}

.store-info strong {
    font-size: 13px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.store-info span {
    font-size: 11px;
    color: #6d7175;
    margin-top: 3px;
}

.online-dot {
    width: 8px;
    height: 8px;
    flex-shrink: 0;
    background: #008060;
    border-radius: 50%;
}


/* =====================================================
   NAVIGATION
===================================================== */

.sidebar-nav {
    flex: 1;
    overflow-y: auto;
    padding: 4px 12px 15px;
    scrollbar-width: thin;
    scrollbar-color: #d1d5db transparent;
}

.nav-section {
    margin-bottom: 18px;
}

.nav-title {
    display: block;
    padding: 0 10px 8px;
    font-size: 10px;
    font-weight: 700;
    color: #8c9196;
    letter-spacing: .7px;
}

.nav-link {
    min-height: 42px;
    padding: 9px 10px;
    margin-bottom: 3px;
    border-radius: 7px;
    display: flex;
    align-items: center;
    gap: 11px;
    text-decoration: none;
    color: #42474c;
    font-size: 13px;
    font-weight: 500;
    transition: background .2s ease, color .2s ease;
}

.nav-link:hover {
    background: #f1f2f3;
    color: #202223;
}

.nav-link.active {
    background: #e8f5ef;
    color: #006e52;
    font-weight: 600;
}

.nav-icon {
    width: 20px;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    font-size: 17px;
}

.nav-link > span:last-child {
    min-width: 0;
}

.nav-badge {
    margin-left: auto;
    min-width: 21px;
    height: 21px;
    padding: 0 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: #f1f2f3;
    color: #61666a;
    font-size: 10px;
}


/* =====================================================
   SIDEBAR BOTTOM
===================================================== */

.sidebar-bottom {
    flex-shrink: 0;
    padding: 12px;
    border-top: 1px solid #eeeeee;
    background: #ffffff;
}

.logout-link {
    min-height: 42px;
    padding: 0 10px;
    display: flex;
    align-items: center;
    gap: 11px;
    border-radius: 7px;
    text-decoration: none;
    color: #d72c0d;
    font-size: 13px;
    font-weight: 500;
}

.logout-link:hover {
    background: #fff4f4;
}


/* =====================================================
   MOBILE HEADER
===================================================== */

.admin-mobile-header {
    display: none;
}

.mobile-logo {
    color: #202223;
    text-decoration: none;
    font-size: 15px;
    font-weight: 700;
}

.mobile-admin {
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #e9f5ee;
    color: #008060;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}


/* =====================================================
   MAIN CONTENT
===================================================== */

.admin-main {
    margin-left: 260px;
    min-height: 100vh;
}


/* =====================================================
   OVERLAY
===================================================== */

.sidebar-overlay {
    display: none;
}


/* =====================================================
   CONTENT ANIMATION
===================================================== */

@media (prefers-reduced-motion: no-preference) {
    .admin-main,
    .admin-content {
        animation: admin-content-in .32s ease-out both;
    }
}

@keyframes admin-content-in {
    from {
        opacity: 0;
        transform: translateY(8px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 900px) {

    .admin-sidebar {
        width: 270px;
        transform: translateX(-100%);
    }

    .admin-sidebar.open {
        transform: translateX(0);
    }

    .sidebar-close {
        display: block;
    }

    .admin-mobile-header {
        height: 60px;
        background: #ffffff;
        border-bottom: 1px solid #e1e3e5;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 0 16px;
        position: sticky;
        top: 0;
        z-index: 900;
    }

    .menu-toggle {
        border: 0;
        background: transparent;
        font-size: 22px;
        cursor: pointer;
    }

    .sidebar-overlay.active {
        display: block;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .35);
        z-index: 950;
    }

    .admin-main {
        margin-left: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    *,
    *::before,
    *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .01ms !important;
    }
}

/* Match the storefront's navy, blue and white visual theme. */
:root {
    --admin-primary: #0866f5;
    --admin-primary-dark: #034bb9;
    --admin-primary-soft: #eaf3ff;
    --admin-navy: #071b35;
    --admin-text: #172b45;
    --admin-muted: #64748b;
    --admin-background: #f5f8fc;
    --admin-border: #e2e8f0;
    --admin-ease: .25s cubic-bezier(.22, 1, .36, 1);
}

body {
    background: var(--admin-background);
    color: var(--admin-text);
    font-family: "Manrope", "Segoe UI", Arial, sans-serif;
}

.admin-sidebar {
    background: var(--admin-navy);
    border-color: #183554;
    box-shadow: 8px 0 28px rgba(7, 27, 53, .12);
}

.sidebar-header,
.sidebar-bottom {
    border-color: rgba(255, 255, 255, .1);
    background: var(--admin-navy);
}

.admin-logo,
.mobile-logo {
    color: #fff;
}

.admin-logo:hover,
.mobile-logo:hover {
    color: #8cc1ff;
}

.logo-icon {
    border-radius: 10px;
    background: #fff;
}

.sidebar-close {
    color: #d7e6f8;
}

.sidebar-store {
    border-color: rgba(255, 255, 255, .12);
    background: rgba(255, 255, 255, .06);
}

.store-info strong {
    color: #fff;
}

.store-info span {
    color: #a9bdd5;
}

.store-avatar,
.mobile-admin {
    background: rgba(8, 102, 245, .2);
    color: #8cc1ff;
}

.online-dot {
    background: #4ade80;
    box-shadow: 0 0 0 4px rgba(74, 222, 128, .12);
}

.sidebar-nav {
    scrollbar-color: #355575 transparent;
}

.nav-title {
    color: #7f9ab9;
}

.nav-link {
    border-radius: 9px;
    color: #d2deed;
    transition: background var(--admin-ease), color var(--admin-ease), transform var(--admin-ease);
}

.nav-link:hover {
    transform: translateX(2px);
    background: rgba(255, 255, 255, .08);
    color: #fff;
}

.nav-link.active {
    background: var(--admin-primary);
    color: #fff;
    box-shadow: 0 5px 16px rgba(8, 102, 245, .24);
}

.nav-icon {
    color: #8cc1ff;
}

.nav-link.active .nav-icon {
    color: #fff;
}

.nav-badge {
    border-radius: 999px;
    background: rgba(255, 255, 255, .12);
    color: #e9f3ff;
}

.logout-link {
    border: 1px solid rgba(255, 255, 255, .12);
    color: #ffb4b4;
    transition: background var(--admin-ease), color var(--admin-ease), border-color var(--admin-ease);
}

.logout-link:hover {
    border-color: rgba(248, 113, 113, .4);
    background: rgba(220, 38, 38, .14);
    color: #fff;
}

.admin-main {
    background: var(--admin-background);
}

.page-header h1,
.dashboard-header h1,
.card-header h2,
.form-section-title h2 {
    color: var(--admin-navy);
}

.page-header p,
.dashboard-header p,
.card-header p,
.form-section-title p {
    color: var(--admin-muted);
}

.admin-card,
.stat-card,
.small-stat,
.sales-period-card,
.filter-bar,
.dashboard-card {
    border: 1px solid var(--admin-border);
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 8px 25px rgba(7, 27, 53, .06);
}

.stat-icon {
    border-radius: 12px;
    background: var(--admin-primary-soft);
    color: var(--admin-primary);
}

.btn,
.action-btn {
    min-height: 40px;
    padding: 9px 16px;
    border: 1px solid transparent;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    font: 700 13px/1.3 Inter, "Segoe UI", Arial, sans-serif;
    text-decoration: none;
    cursor: pointer;
    transition: background var(--admin-ease), border-color var(--admin-ease), color var(--admin-ease), box-shadow var(--admin-ease), transform var(--admin-ease);
}

.btn:hover,
.action-btn:hover {
    transform: translateY(-1px);
}

.btn-primary {
    border-color: var(--admin-primary);
    background: var(--admin-primary);
    color: #fff;
    box-shadow: 0 4px 12px rgba(8, 102, 245, .16);
}

.btn-primary:hover {
    border-color: var(--admin-primary-dark);
    background: var(--admin-primary-dark);
    color: #fff;
    box-shadow: 0 7px 18px rgba(8, 102, 245, .22);
}

.btn-secondary {
    border-color: var(--admin-border);
    background: #fff;
    color: var(--admin-text);
}

.btn-secondary:hover {
    border-color: var(--admin-primary);
    background: var(--admin-primary-soft);
    color: var(--admin-primary);
}

.btn-danger,
.action-btn.delete-btn {
    border-color: #dc2626;
    background: #dc2626;
    color: #fff;
}

.btn-danger:hover,
.action-btn.delete-btn:hover {
    border-color: #b91c1c;
    background: #b91c1c;
    color: #fff;
}

.btn-success {
    border-color: #16a34a;
    background: #16a34a;
    color: #fff;
}

.btn-success:hover {
    border-color: #15803d;
    background: #15803d;
    color: #fff;
}

.action-btn.edit-btn {
    border-color: var(--admin-primary);
    background: var(--admin-primary-soft);
    color: var(--admin-primary);
}

.action-btn.edit-btn:hover {
    background: #d7e9ff;
}

.form-group input,
.form-group select,
.form-group textarea,
.search-box input,
input[type="text"],
input[type="email"],
input[type="password"],
input[type="number"],
input[type="date"],
select,
textarea {
    border-color: #d7e1ee;
    border-radius: 8px;
    color: var(--admin-text);
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus,
.search-box input:focus,
input:focus,
select:focus,
textarea:focus {
    border-color: var(--admin-primary);
    box-shadow: 0 0 0 3px rgba(8, 102, 245, .12);
}

.form-group label,
label {
    color: #334b68;
}

.admin-table th {
    background: #f0f6ff;
    color: #526782;
}

.admin-table td {
    color: #334b68;
}

.admin-table tbody tr:hover {
    background: #f7faff;
}

.admin-footer {
    border-color: var(--admin-border);
    color: var(--admin-muted);
}

.admin-mobile-header {
    background: rgba(255, 255, 255, .96);
    border-bottom: 1px solid var(--admin-border);
    box-shadow: 0 4px 18px rgba(7, 27, 53, .06);
    backdrop-filter: blur(12px);
}

.menu-toggle {
    width: 40px;
    height: 40px;
    border: 1px solid var(--admin-border);
    border-radius: 9px;
    background: var(--admin-primary-soft);
    color: var(--admin-primary);
}

.sidebar-overlay.active {
    background: rgba(7, 27, 53, .55);
    backdrop-filter: blur(2px);
}

.admin-main,
.admin-content,
.nav-link,
.logout-link {
    transition-timing-function: cubic-bezier(.22, 1, .36, 1);
}

button,
input,
select,
textarea {
    font-family: "Manrope", "Segoe UI", Arial, sans-serif;
}

button {
    transition: background var(--admin-ease), border-color var(--admin-ease), color var(--admin-ease), box-shadow var(--admin-ease), transform var(--admin-ease);
}

button:focus-visible,
a:focus-visible,
input:focus-visible,
select:focus-visible,
textarea:focus-visible {
    outline: 3px solid rgba(8, 102, 245, .4);
    outline-offset: 2px;
}

@media (max-width: 900px) {
    .admin-sidebar {
        box-shadow: 16px 0 36px rgba(7, 27, 53, .2);
    }

    .sidebar-close:hover,
    .menu-toggle:hover {
        color: var(--admin-primary-dark);
    }
}

@media (max-width: 600px) {
    .btn,
    .action-btn {
        min-height: 42px;
        padding-inline: 13px;
    }

    .admin-card,
    .stat-card,
    .small-stat,
    .sales-period-card,
    .filter-bar {
        border-radius: 10px;
    }
}

</style>

<script>
(function () {

    const sidebar = document.getElementById("adminSidebar");
    const menuToggle = document.getElementById("menuToggle");
    const sidebarClose = document.getElementById("sidebarClose");
    const sidebarOverlay = document.getElementById("sidebarOverlay");

    if (!sidebar || !sidebarOverlay) {
        return;
    }

    function openSidebar() {
        sidebar.classList.add("open");
        sidebarOverlay.classList.add("active");
        document.body.style.overflow = "hidden";
    }

    function closeSidebar() {
        sidebar.classList.remove("open");
        sidebarOverlay.classList.remove("active");
        document.body.style.overflow = "";
    }

    menuToggle?.addEventListener("click", openSidebar);
    sidebarClose?.addEventListener("click", closeSidebar);
    sidebarOverlay.addEventListener("click", closeSidebar);

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeSidebar();
        }
    });

    window.addEventListener("resize", function () {
        if (window.innerWidth > 900) {
            closeSidebar();
        }
    });

})();
</script>
