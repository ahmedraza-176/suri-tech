<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/store-contacts.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$storeBase = '/E-commerce-store';

$allowedLoginRedirects = [
    'account.php',
    'build-pc.php',
    'sell-device.php',
    'checkout/details.php',
    'accounts/index.php',
    'cart/index.php',
    'cart/add.php',
];
$loginPopupRedirect = $_GET['redirect'] ?? 'account.php';
if (!in_array($loginPopupRedirect, $allowedLoginRedirects, true)) {
    $loginPopupRedirect = 'account.php';
}

$searchValue = trim($_GET['q'] ?? '');
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? (int) $_SESSION['user_id'] : 0;

// Login popup / email OTP state
$showOtpPopup = (
    !$isLoggedIn &&
    !empty($_SESSION['pending_login_user_id']) &&
    !empty($_SESSION['otp_popup'])
);
if ($showOtpPopup) {
    unset($_SESSION['otp_popup']);
}
$loginPopupError = trim($_GET['login_error'] ?? '');
$loginPopupSuccess = trim($_GET['login_success'] ?? '');
if (empty($_SESSION['password_reset_csrf'])) {
    $_SESSION['password_reset_csrf'] = bin2hex(random_bytes(32));
}
$passwordResetCsrf = $_SESSION['password_reset_csrf'];

if (!function_exists('storeHeaderEscape')) {
    function storeHeaderEscape($value)
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$cartCount = 0;
$wishlistCount = 0;

$cookieWishlist = json_decode((string) ($_COOKIE['store_guest_wishlist'] ?? ''), true);
if (empty($_SESSION['guest_wishlist']) && is_array($cookieWishlist)) {
    $_SESSION['guest_wishlist'] = array_values(array_unique(array_filter(array_map('intval', $cookieWishlist))));
}

// Keep a guest cart in the current session, just like modern stores do.
if (!$isLoggedIn && !empty($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
    $cartCount = (int) array_sum($_SESSION['guest_cart']);
}

if (!$isLoggedIn && !empty($_SESSION['guest_wishlist']) && is_array($_SESSION['guest_wishlist'])) {
    $wishlistCount = count(array_unique(array_filter(array_map('intval', $_SESSION['guest_wishlist']))));
}

if ($isLoggedIn && isset($conn) && $conn instanceof mysqli) {
    // Merge products saved before sign-in into the user's account wishlist.
    if (!empty($_SESSION['guest_wishlist']) && is_array($_SESSION['guest_wishlist'])) {
        $mergeWishlistStmt = $conn->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) SELECT ?, id FROM products WHERE id = ?");
        if ($mergeWishlistStmt) {
            foreach (array_unique(array_filter(array_map('intval', $_SESSION['guest_wishlist']))) as $guestProductId) {
                if ($guestProductId > 0) {
                    $mergeWishlistStmt->bind_param("ii", $userId, $guestProductId);
                    $mergeWishlistStmt->execute();
                }
            }
            $mergeWishlistStmt->close();
            unset($_SESSION['guest_wishlist']);
            setcookie('store_guest_wishlist', '', [
                'expires' => time() - 3600,
                'path' => $storeBase ?: '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    // CART COUNT
    $cartStmt = $conn->prepare(
        "SELECT COUNT(DISTINCT product_id) AS total
         FROM cart
         WHERE user_id = ?"
    );

    if ($cartStmt) {
        $cartStmt->bind_param("i", $userId);
        $cartStmt->execute();
        $cartResult = $cartStmt->get_result()->fetch_assoc();
        $cartCount = (int) ($cartResult['total'] ?? 0);
        $cartStmt->close();
    }

    // WISHLIST COUNT
    $wishlistStmt = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM wishlist
         WHERE user_id = ?"
    );

    if ($wishlistStmt) {
        $wishlistStmt->bind_param("i", $userId);
        $wishlistStmt->execute();
        $wishlistResult = $wishlistStmt->get_result()->fetch_assoc();
        $wishlistCount = (int) ($wishlistResult['total'] ?? 0);
        $wishlistStmt->close();
    }
}

$homeUrl = $storeBase . '/index.php';
$shopUrl = $storeBase . '/products/index.php';
$aboutUrl = $storeBase . '/about.php';
$contactUrl = $storeBase . '/contact.php';
$buildPcUrl = $storeBase . '/build-pc.php';
$sellDeviceUrl = $storeBase . '/sell-device.php';
$myDeviceRequestsUrl = $storeBase . '/my-device-requests.php';
$cartUrl = $storeBase . '/cart/index.php';
$loginUrl = $storeBase . '/auth/login.php';

// Cart and wishlist are available to guests.
$cartAccessUrl = $cartUrl;

$registerUrl = $storeBase . '/auth/register.php';
$logoutUrl = $storeBase . '/auth/logout.php';

$accountUrl = $isLoggedIn
    ? $storeBase . '/account.php'
    : $loginUrl;

$wishlistUrl = $storeBase . '/wishlist/index.php';

$logoUrl = $storeBase . '/images/suristechlogo-Photoroom.png';

/* ---- Display-only helpers (menu data + active link) ---- */

$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

if (!function_exists('storeNavActive')) {
    function storeNavActive($currentScript, $url)
    {
        return $currentScript === parse_url($url, PHP_URL_PATH) ? ' is-active' : '';
    }
}

$shopLink = function ($q) use ($shopUrl) {
    return $q === '' ? $shopUrl : $shopUrl . '?q=' . rawurlencode($q);
};

$exploreLink = function ($condition) use ($shopUrl) {
    return $condition === ''
        ? $shopUrl
        : $shopUrl . '?condition=' . rawurlencode($condition);
};

$megaColumns = [
    [
        'key' => 'laptops',
        'title' => 'Laptops & Computers',
        'icon' => 'i-laptop',
        'links' => [
            ['All Laptops', 'laptop'],
            ['HP Laptops', 'HP'],
            ['Lenovo Laptops', 'Lenovo'],
            ['Dell Laptops', 'Dell'],
            ['ASUS Laptops', 'ASUS'],
            ['Acer Laptops', 'Acer'],
            ['Desktop PCs', 'desktop'],
            ['Gaming Computers', 'gaming'],
        ],
    ],
    [
        'key' => 'components',
        'title' => 'PC Components',
        'icon' => 'i-chip',
        'links' => [
            ['CPU & Processors', 'processor'],
            ['Graphics Cards', 'graphics'],
            ['RAM & Memory', 'ram'],
            ['SSD Storage', 'ssd'],
            ['Hard Drives', 'hard drive'],
            ['Motherboards', 'motherboard'],
            ['Power Supplies', 'power supply'],
            ['PC Cases', 'case'],
        ],
    ],
    [
        'key' => 'accessories',
        'title' => 'Peripherals & Accessories',
        'icon' => 'i-headset',
        'links' => [
            ['Keyboards', 'keyboard'],
            ['Mice', 'mouse'],
            ['Headsets', 'headset'],
            ['Monitors', 'monitor'],
            ['Printers', 'printer'],
            ['Webcams', 'webcam'],
            ['Networking', 'networking'],
            ['Chargers', 'charger'],
            ['All Accessories', 'accessories'],
        ],
    ],
];

$exploreLinks = [
    ['Shop All Products', '', 'i-grid', 'c-blue'],
    ['New Products', 'new', 'i-tag', 'c-green'],
    ['Used Products', 'used', 'i-tag', 'c-orange'],
    ['Refurbished Products', 'refurbished', 'i-tag', 'c-indigo'],
];

$quickCategoryMenus = [
    ['key' => 'laptops', 'label' => 'Laptops', 'links' => $megaColumns[0]['links']],
    ['key' => 'gpu', 'label' => 'GPU', 'links' => [['Graphics Cards', 'graphics']]],
    ['key' => 'monitors', 'label' => 'Monitors', 'links' => [['All Monitors', 'monitor']]],
    ['key' => 'printers', 'label' => 'Printers', 'links' => [['All Printers', 'printer']]],
    ['key' => 'ssd', 'label' => 'SSD', 'links' => [['SSD Storage', 'ssd']]],
    ['key' => 'network', 'label' => 'Network', 'links' => [['Networking', 'networking']]],
    ['key' => 'ram', 'label' => 'RAM', 'links' => [['RAM & Memory', 'ram']]],
    ['key' => 'psu', 'label' => 'PSU', 'links' => [['Power Supplies', 'power supply']]],
    [
        'key' => 'peripherals',
        'label' => 'Peripherals',
        'links' => [
            ['Keyboards', 'keyboard'],
            ['Mice', 'mouse'],
            ['Headsets', 'headset'],
            ['Webcams', 'webcam'],
            ['Chargers', 'charger'],
            ['All Accessories', 'accessories'],
        ],
    ],
];

$productFilterUrl = function ($filters) use ($shopUrl) {
    return $shopUrl . '?' . http_build_query($filters, '', '&', PHP_QUERY_RFC3986);
};

$quickMenuCategorySlugs = [
    'laptops' => ['laptops', 'gaming-laptops', 'desktop-pcs', 'refurbished-pcs'],
    'gpu' => ['graphics-cards'],
    'monitors' => ['monitors'],
    'printers' => ['printers'],
    'ssd' => ['ssd', 'storage'],
    'network' => ['networking'],
    'ram' => ['ram'],
    'psu' => ['power-supplies'],
    'peripherals' => ['accessories', 'keyboards', 'mice', 'headphones', 'webcams', 'speakers', 'cables', 'microphones'],
];

if (isset($conn) && $conn instanceof mysqli) {
    $headerCategories = [];
    $categoryResult = $conn->query(
        "SELECT id, name, slug
         FROM categories
         WHERE status = 'active'"
    );

    if (!$categoryResult) {
        error_log("Store header category query error: " . $conn->error);
    } else {
        while ($category = $categoryResult->fetch_assoc()) {
            $headerCategories[strtolower((string) $category['slug'])] = $category;
        }

        $categoryIdsByMenu = [];
        $categoryById = [];
        $quickMenuIndexByKey = [];

        foreach ($quickCategoryMenus as $menuIndex => $menu) {
            $quickMenuIndexByKey[$menu['key']] = $menuIndex;
            $categoryLinks = [];
            $categoryIdsByMenu[$menu['key']] = [];

            if ($menu['key'] === 'ssd') {
                $ssdCategory = $headerCategories['ssd'] ?? ($headerCategories['storage'] ?? null);
                $menuCategories = $ssdCategory ? [$ssdCategory] : [];
            } else {
                $menuCategories = [];
                foreach ($quickMenuCategorySlugs[$menu['key']] ?? [] as $slug) {
                    if (isset($headerCategories[$slug])) {
                        $menuCategories[] = $headerCategories[$slug];
                    }
                }
            }

            foreach ($menuCategories as $category) {
                $categoryId = (int) $category['id'];
                $categoryIdsByMenu[$menu['key']][] = $categoryId;
                $categoryById[$categoryId] = $category;
                $categoryLinks[] = [
                    'label' => $menu['key'] === 'ssd'
                        ? 'All SSD Storage'
                        : 'All ' . $category['name'],
                    'href' => $productFilterUrl(['category' => $categoryId]),
                ];
            }

            if (!empty($categoryLinks)) {
                $quickCategoryMenus[$menuIndex]['links'] = $categoryLinks;
            }
        }

        $brandResult = $conn->query(
            "SELECT DISTINCT p.category_id, b.id AS brand_id, b.name AS brand_name
             FROM products p
             INNER JOIN categories c
                ON c.id = p.category_id
               AND c.status = 'active'
             INNER JOIN brands b
                ON b.status = 'active'
               AND (
                    b.id = p.brand_id
                    OR (
                        p.brand_id IS NULL
                        AND LOWER(p.name) LIKE CONCAT(LOWER(b.name), ' %')
                    )
               )
             WHERE p.status IN ('available', 'out_of_stock')
             ORDER BY p.category_id, b.name"
        );

        if (!$brandResult) {
            error_log("Store header category-brand query error: " . $conn->error);
        } else {
            $brandsByCategory = [];
            while ($brand = $brandResult->fetch_assoc()) {
                $brandsByCategory[(int) $brand['category_id']][] = $brand;
            }

            foreach ($categoryIdsByMenu as $menuKey => $categoryIds) {
                $menuIndex = $quickMenuIndexByKey[$menuKey];
                foreach ($categoryIds as $categoryId) {
                    foreach ($brandsByCategory[$categoryId] ?? [] as $brand) {
                        $categoryName = $categoryById[$categoryId]['name'];
                        $brandLabelCategory = $menuKey === 'ssd'
                            ? 'SSDs'
                            : $categoryName;
                        $quickCategoryMenus[$menuIndex]['links'][] = [
                            'label' => $brand['brand_name'] . ' ' . $brandLabelCategory,
                            'href' => $productFilterUrl([
                                'category' => $categoryId,
                                'brand' => (int) $brand['brand_id'],
                            ]),
                        ];
                    }
                }
            }
        }

        $ssdCategoryId = !empty($categoryIdsByMenu['ssd'])
            ? $categoryIdsByMenu['ssd'][0]
            : 0;
        if ($ssdCategoryId > 0) {
            $specStmt = $conn->prepare(
                "SELECT DISTINCT TRIM(ps.spec_value) AS spec_value
                 FROM product_specs ps
                 INNER JOIN products p ON p.id = ps.product_id
                 WHERE p.category_id = ?
                   AND p.status IN ('available', 'out_of_stock')
                   AND TRIM(ps.spec_value) <> ''
                   AND (
                       LOWER(TRIM(ps.spec_name)) LIKE '%type%'
                       OR LOWER(TRIM(ps.spec_name)) LIKE '%interface%'
                       OR LOWER(TRIM(ps.spec_name)) LIKE '%form factor%'
                   )
                 ORDER BY spec_value"
            );

            if (!$specStmt) {
                error_log("Store header SSD-attribute prepare error: " . $conn->error);
            } else {
                $specStmt->bind_param("i", $ssdCategoryId);
                if (!$specStmt->execute()) {
                    error_log("Store header SSD-attribute query error: " . $specStmt->error);
                } else {
                    $specResult = $specStmt->get_result();
                    $ssdMenuIndex = $quickMenuIndexByKey['ssd'];
                    while ($spec = $specResult->fetch_assoc()) {
                        $quickCategoryMenus[$ssdMenuIndex]['links'][] = [
                            'label' => $spec['spec_value'],
                            'href' => $productFilterUrl([
                                'category' => $ssdCategoryId,
                                'spec_value' => $spec['spec_value'],
                            ]),
                        ];
                    }
                }
                $specStmt->close();
            }
        }
    }
}

$e = 'storeHeaderEscape';
$quickMenuLinkData = function ($link) use ($shopLink) {
    return [
        'label' => $link['label'] ?? ($link[0] ?? ''),
        'href' => $link['href'] ?? $shopLink($link[1] ?? ''),
    ];
};
?>

<svg xmlns="http://www.w3.org/2000/svg" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></symbol>
        <symbol id="i-headset" viewBox="0 0 24 24"><path d="M4 15v-3a8 8 0 0 1 16 0v3"/><path d="M4 14h3v5H5a1 1 0 0 1-1-1v-4zM20 14h-3v5h2a1 1 0 0 0 1-1v-4z"/></symbol>
        <symbol id="i-phone" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></symbol>
        <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
        <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
        <symbol id="i-heart" viewBox="0 0 24 24"><path d="M20.8 8.8c0 5.5-8.8 10.2-8.8 10.2S3.2 14.3 3.2 8.8A4.8 4.8 0 0 1 8 4a5 5 0 0 1 4 2.2A5 5 0 0 1 16 4a4.8 4.8 0 0 1 4.8 4.8z"/></symbol>
        <symbol id="i-cart" viewBox="0 0 24 24"><path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h8.8a1 1 0 0 0 1-.8L20 8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></symbol>
        <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
        <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
        <symbol id="i-down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
        <symbol id="i-right" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
        <symbol id="i-back" viewBox="0 0 24 24"><path d="M19 12H5m6-6-6 6 6 6"/></symbol>
        <symbol id="i-laptop" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="11" rx="2"/><path d="M2 20h20"/></symbol>
        <symbol id="i-chip" viewBox="0 0 24 24"><rect x="7" y="7" width="10" height="10" rx="1.5"/><path d="M9 3v3M15 3v3M9 18v3M15 18v3M3 9h3M3 15h3M18 9h3M18 15h3"/></symbol>
        <symbol id="i-monitor" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></symbol>
        <symbol id="i-star" viewBox="0 0 24 24"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/></symbol>
        <symbol id="i-tag" viewBox="0 0 24 24"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/></symbol>
        <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
        <symbol id="i-bag" viewBox="0 0 24 24"><path d="M6 8h12l1 12H5L6 8z"/><path d="M9 8a3 3 0 0 1 6 0"/></symbol>
        <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/></symbol>
        <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></symbol>
        <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></symbol>
        <symbol id="i-doc" viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></symbol>
        <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
        <symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></symbol>
        <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
    </defs>
</svg>

<style>
    /* =========================================
   SURI'S TECH - HEADER SMOOTH ANIMATIONS
========================================= */

/* Smooth transitions */
.frontend-header,
.frontend-header *,
.frontend-header *::before,
.frontend-header *::after {
    transition:
        color .25s ease,
        background-color .25s ease,
        border-color .25s ease,
        box-shadow .25s ease,
        transform .25s cubic-bezier(.2, .7, .2, 1),
        opacity .25s ease;
}

/* Header shadow */
.frontend-header {
    box-shadow: 0 3px 16px rgba(10, 26, 51, .09);
}

/* Logo hover */
.store-brand-logo {
    transition: transform .3s ease, opacity .3s ease;
}

.store-brand a:hover .store-brand-logo {
    transform: scale(1.035);
    opacity: .92;
}

/* Search bar */
.store-search-form {
    transition: all .3s ease;
}

.store-search-form:focus-within {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(21, 114, 232, .15);
}

/* Search button */
.store-search-form button {
    transition: background .25s ease, transform .25s ease;
}

.store-search-form button:hover {
    background: var(--blue-d);
}

/* Header action icons */
.store-act {
    transition: background .25s ease, color .25s ease;
}

.store-act .store-ico {
    transition: transform .25s ease, color .25s ease;
}

.store-act:hover .store-ico {
    transform: translateY(-3px) scale(1.08);
}

.store-count {
    transition: transform .25s ease;
}

.store-act:hover .store-count {
    transform: scale(1.12);
}

/* Theme button */
.store-theme {
    transition: transform .25s ease, background .25s ease;
}

.store-theme:hover {
    transform: scale(1.06);
}

.store-theme span {
    transition: transform .3s ease, background .25s ease;
}

.store-theme:hover span {
    transform: rotate(12deg);
}

/* Desktop navigation */
.store-nav-link {
    transition: color .25s ease, background .25s ease;
}

.store-nav-link::before {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 0;
    height: 3px;
    border-radius: 5px;
    background: #3b8cff;
    transform: translateX(-50%);
    transition: width .3s ease;
}

.store-nav-link:hover::before {
    width: 65%;
}

/* Category button */
.store-cat-btn,
.store-sell-btn {
    transition: transform .25s ease, background .25s ease,
                box-shadow .25s ease;
}

.store-cat-btn:hover,
.store-sell-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 14px rgba(0, 0, 0, .16);
}

/* Dropdown animation */
.store-dd {
    opacity: 0;
    transform: translateY(10px);
    visibility: hidden;
    transition: opacity .22s ease, transform .22s ease,
                visibility .22s ease;
}

.store-dd.is-open {
    display: block;
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

/* Dropdown items */
.store-dd-item {
    transition: background .25s ease, transform .25s ease;
}

.store-dd-item:hover {
    transform: translateX(4px);
}

.store-dd-icon {
    transition: transform .25s ease, background .25s ease;
}

.store-dd-item:hover .store-dd-icon {
    transform: scale(1.08);
}

/* Mega menu */
.store-mega {
    transition: opacity .25s ease, transform .25s ease;
}

.store-mega-link {
    transition: color .2s ease, padding-left .2s ease;
}

/* Promo card */
.store-promo {
    transition: transform .3s ease, box-shadow .3s ease;
}

.store-promo:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(0, 0, 0, .2);
}

/* Mobile menu button */
.store-mobile-btn {
    transition: background .25s ease, transform .25s ease;
}

.store-mobile-btn:hover {
    transform: scale(1.05);
}

/* Mobile drawer items */
.store-m-item,
.store-m-quick a,
.store-m-auth a {
    transition: background .25s ease, color .25s ease,
                border-color .25s ease, transform .25s ease;
}

.store-m-item:hover {
    padding-left: 10px;
}

.store-m-quick a:hover {
    transform: translateY(-3px);
}

/* Dark mode */
body.store-dark-mode .frontend-header {
    box-shadow: 0 3px 18px rgba(0, 0, 0, .3);
}

body.store-dark-mode .store-search-form:focus-within {
    box-shadow: 0 5px 20px rgba(59, 130, 246, .18);
}

/* Mobile - disable excessive movement */
@media (max-width: 768px) {
    .store-act:hover .store-ico {
        transform: none;
    }

    .store-promo:hover,
    .store-cat-btn:hover,
    .store-sell-btn:hover {
        transform: none;
    }
}

/* Accessibility */
@media (prefers-reduced-motion: reduce) {
    .frontend-header,
    .frontend-header *,
    .frontend-header *::before,
    .frontend-header *::after {
        transition: none !important;
        animation: none !important;
    }
}
    .frontend-header {
    z-index: 1000 !important;
}
/* Add to Cart Popup */
.cart-popup,
.cart-modal,
.cart-toast,
.cart-drawer {
    z-index: 100000 !important;
}
    
    /* =========================================
   SURIS TECH - FIXED HEADER
========================================= */
.frontend-header {
    --navy: #0a1a33;
    --navy-2: #10294d;
    --blue: #1572e8;
    --blue-d: #0f5cc0;
    --ink: #142033;
    --muted: #667589;
    --line: #e3e9f0;

    position: fixed !important;
    top: 0;
    left: 0;
    right: 0;
    z-index: 99999;
    width: 100%;
   

    background: #fff;
    color: var(--ink);
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
    box-shadow: 0 2px 14px rgba(10, 26, 51, .08);
}
.frontend-header {
    position: sticky;
    top: 0;
}
.frontend-header a { color: inherit; text-decoration: none; }
.frontend-header button { font-family: inherit; }
.frontend-header :focus-visible { outline: 2px solid var(--blue); outline-offset: 2px; }

.store-ico {
    width: 20px; height: 20px; flex: none;
    fill: none; stroke: currentColor;
    stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
}

.frontend-header-container { width: min(100% - 40px, 1320px); margin: 0 auto; }

/* Top bar */
.store-topline { background: var(--navy); color: #dbe7f7; font-size: 12.5px; }
.store-topline-inner { min-height: 38px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
.store-topline-group { display: flex; align-items: center; }
.store-topline-item { display: inline-flex; align-items: center; gap: 8px; padding: 0 16px; border-left: 1px solid rgba(255,255,255,.2); line-height: 1; }
.store-topline-item:first-child { padding-left: 0; border-left: 0; }
.store-topline-item .store-ico { width: 16px; height: 16px; color: #6db1ff; }
.store-topline a.store-topline-item:hover { color: #fff; }

/* Main row */
.store-header-main { display: flex; align-items: center; gap: 28px; padding: 14px 0; }
.store-brand { flex: none; width: 210px; height: 62px; display: flex; align-items: center; }
.store-brand a { display: flex; align-items: center; width: 100%; height: 100%; }
.store-brand-logo { display: block; max-width: 100%; max-height: 100%; object-fit: contain; object-position: left center; }

.store-search { flex: 1; min-width: 0; max-width: 700px; margin: 0 auto; }
.store-search-form { display: flex; align-items: center; height: 48px; overflow: hidden; border: 1px solid var(--line); border-radius: 999px; background: #f5f8fc; transition: border-color .2s, box-shadow .2s, background .2s; }
.store-search-form:focus-within { border-color: var(--blue); background: #fff; box-shadow: 0 0 0 4px rgba(21,114,232,.12); }
.store-search-icon { display: flex; padding-left: 18px; color: #6b7b90; }
.store-search-form input { flex: 1; min-width: 0; height: 100%; padding: 0 14px; border: 0; outline: 0; background: transparent; color: var(--ink); font-size: 14px; }
.store-search-form input::placeholder { color: #8290a2; }
.store-search-form button { align-self: stretch; padding: 0 30px; border: 0; background: var(--blue); color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; transition: background .2s; }
.store-search-form button:hover { background: var(--blue-d); }

.store-actions { display: flex; align-items: center; gap: 4px; flex: none; }
.store-act { position: relative; display: flex; flex-direction: column; align-items: center; gap: 2px; min-width: 70px; padding: 6px 10px; border-radius: 10px; font-size: 13px; font-weight: 600; line-height: 1.25; text-align: center; transition: color .2s, background .2s; }
.store-act .store-ico { width: 26px; height: 26px; }
.store-act small { display: block; color: var(--muted); font-size: 11px; font-weight: 400; white-space: nowrap; }
.store-act:hover { color: var(--blue); background: #f1f6fd; }
.store-count { position: absolute; top: 0; right: 14px; min-width: 19px; height: 19px; padding: 0 5px; display: grid; place-items: center; border: 2px solid #fff; border-radius: 999px; background: var(--blue); color: #fff; font-size: 10.5px; font-weight: 700; line-height: 1; }

.store-theme { flex: none; display: inline-flex; align-items: center; gap: 2px; height: 36px; padding: 3px; border: 0; border-radius: 999px; background: var(--navy); cursor: pointer; }
.store-theme span { width: 30px; height: 30px; display: grid; place-items: center; border-radius: 50%; color: #9fb3cf; transition: background .2s; }
.store-theme .store-ico { width: 16px; height: 16px; }
.store-theme .sun { background: var(--blue); color: #fff; }
body.store-dark-mode .store-theme .sun { background: transparent; color: #9fb3cf; }
body.store-dark-mode .store-theme .moon { background: var(--blue); color: #fff; }

.store-mobile-btn { display: none; flex: none; width: 44px; height: 44px; align-items: center; justify-content: center; border: 1px solid var(--line); border-radius: 10px; background: #fff; color: var(--ink); cursor: pointer; }
.store-mobile-btn .i-x { display: none; }
.store-mobile-btn[aria-expanded="true"] .i-x { display: block; }
.store-mobile-btn[aria-expanded="true"] .i-menu { display: none; }

/* Desktop nav */
.store-nav { background: linear-gradient(90deg, var(--navy), var(--navy-2)); color: #fff; }
.store-nav-inner { position: relative; display: flex; align-items: stretch; min-height: 56px; }
.store-cat-wrap { display: flex; align-items: center; margin-right: 8px; }
.store-cat-btn { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 14px; border: 0; border-radius: 8px; background: var(--blue); color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; transition: background .2s; }
.store-cat-btn:hover, .store-cat-btn[aria-expanded="true"] { background: #2a82f2; }
.store-cat-btn .store-ico:last-child { width: 16px; height: 16px; }
.store-nav-link { position: relative; display: inline-flex; align-items: center; gap: 9px; padding: 0 16px; color: #e7efff; font-size: 15px; font-weight: 600; white-space: nowrap; transition: color .2s; }
.store-nav-quick-link { padding-right: 10px; padding-left: 10px; font-size: 13px; }
.store-category-wrap { position: relative; display: flex; align-items: stretch; }
.store-category-btn {
    gap: 5px;
    padding-right: 8px;
    padding-left: 8px;
    border: 0;
    background: transparent;
    color: inherit;
    font-family: inherit;
    text-align: left;
    white-space: nowrap;
}
.store-category-btn .store-ico { width: 13px; height: 13px; }
.store-category-dropdown {
    top: 100%;
    left: 0;
    width: 230px;
    max-height: calc(100vh - 130px);
    overflow-y: auto;
    padding: 8px 12px;
    border-radius: 0 0 12px 12px;
}
.store-category-dropdown .store-mega-link { min-height: 34px; padding: 7px 4px; font-size: 13px; }
#storeCategoryWrap-peripherals .store-category-dropdown { right: 0; left: auto; }
.store-nav-link:hover, .store-nav-link.is-active { color: #fff; }
.store-nav-link.is-active::after { content: ""; position: absolute; left: 16px; right: 16px; bottom: 9px; height: 3px; border-radius: 3px; background: #3b8cff; }
.store-nav-spacer { flex: 1; }
.store-pill { display: inline-flex; padding: 3px 10px; border-radius: 5px; color: #fff; font-size: 11.5px; font-weight: 800; line-height: 1.4; }
.store-pill.new { background: #19a15f; }
.store-pill.used { background: #f08a1c; }
.store-pill.refurb { background: #5b5bf0; }

.store-sell-wrap { position: relative; display: flex; align-items: center; margin-left: 8px; }
.store-sell-btn { display: inline-flex; align-items: center; gap: 10px; height: 42px; padding: 0 16px; border: 1px solid rgba(255,255,255,.45); border-radius: 8px; background: transparent; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; transition: background .2s, border-color .2s; }
.store-sell-btn:hover, .store-sell-btn[aria-expanded="true"] { border-color: #fff; background: rgba(255,255,255,.1); }
.store-sell-btn .store-ico:last-child { width: 15px; height: 15px; }

/* Dropdown surfaces */
.store-dd { position: absolute; z-index: 1100; display: none; border: 1px solid var(--line); background: #fff; color: var(--ink); box-shadow: 0 20px 48px rgba(10,26,51,.22); }
.store-dd.is-open { display: block; }
.store-sell-dd { top: 100%; right: 0; width: 335px; padding: 8px; border-radius: 0 0 14px 14px; }
.store-dd-item { display: flex; align-items: center; gap: 14px; padding: 12px; border-radius: 10px; transition: background .2s; }
.store-dd-item:hover { background: #f1f6fd; }
.store-dd-icon { flex: none; width: 44px; height: 44px; display: grid; place-items: center; border-radius: 10px; background: #eef4fd; color: var(--blue-d); }
.store-dd-item strong { display: block; font-size: 14px; font-weight: 700; }
.store-dd-item small { display: block; margin-top: 1px; color: var(--muted); font-size: 12px; }
.store-dd-item .chev { margin-left: auto; width: 16px; height: 16px; color: #9aa8ba; }

/* Mega menu */
.store-mega { top: 100%; left: 0; width: 100%; padding: 26px 0 24px; border-radius: 0 0 16px 16px; }
.store-mega.is-open { display: grid; grid-template-columns: repeat(3, 1fr) 1.1fr 245px; align-items: start; }
.store-mega-col { padding: 0 24px; border-right: 1px solid var(--line); }
.store-mega-col h4 { display: flex; align-items: center; gap: 10px; margin: 0 0 12px; color: var(--ink); font-size: 15px; font-weight: 800; }
.store-mega-col h4 .store-ico { width: 24px; height: 24px; color: var(--blue); }
.store-mega-link { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 7px 0; color: #34455b; font-size: 14px; transition: color .2s, padding-left .2s; }
.store-mega-link .store-ico { width: 14px; height: 14px; color: #a2afc0; }
.store-mega-link:hover { color: var(--blue); padding-left: 4px; }
.store-mega-link .c-green { color: #19a15f; } .store-mega-link .c-orange { color: #f08a1c; } .store-mega-link .c-indigo { color: #5b5bf0; } .store-mega-link .c-blue { color: var(--blue); }
.store-mega-link span { display: inline-flex; align-items: center; gap: 10px; }
.store-mega-link span .store-ico { width: 18px; height: 18px; color: inherit; }

.store-build-card { margin-bottom: 14px; padding: 16px; border-radius: 12px; background: linear-gradient(135deg, #eaf3ff, #dcebff); }
.store-build-card strong { display: flex; align-items: center; gap: 8px; font-size: 15px; }
.store-build-card strong .store-ico { color: var(--blue); }
.store-build-card p { margin: 6px 0 12px; color: #4a5f7a; font-size: 12.5px; line-height: 1.5; }
.store-build-card a { display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 8px; background: var(--blue); color: #fff; font-size: 13px; font-weight: 700; transition: background .2s; }
.store-build-card a:hover { background: var(--blue-d); }
.store-build-card a .store-ico { width: 14px; height: 14px; }

.store-promo { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: flex-end; min-height: 300px; margin-left: 24px; padding: 24px; border-radius: 14px; background: linear-gradient(160deg, #0b1f3d, #14407f); color: #fff; }
.store-promo > .store-ico { position: absolute; top: 18px; right: -18px; width: 150px; height: 150px; stroke-width: 1; opacity: .16; }
.store-promo h5 { position: relative; margin: 0 0 8px; font-size: 24px; line-height: 1.15; font-weight: 800; }
.store-promo p { position: relative; margin: 0 0 18px; color: #c5d6ee; font-size: 12.5px; line-height: 1.55; }
.store-promo a { position: relative; align-self: flex-start; display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; border: 1px solid rgba(255,255,255,.7); border-radius: 999px; font-size: 13.5px; font-weight: 700; transition: background .2s, color .2s; }
.store-promo a:hover { background: #fff; color: var(--navy); }
.store-promo a .store-ico { width: 15px; height: 15px; }

/* Mobile drawer */
.store-drawer { display: none; max-height: calc(100vh - 118px); overflow-y: auto; background: var(--navy); color: #fff; }
.store-drawer.is-open { display: block; }
.store-m-panel { display: none; padding: 6px 18px 24px; }
.store-m-panel.is-active { display: block; }
.store-m-head { display: flex; align-items: center; gap: 12px; width: calc(100% + 36px); height: 54px; margin: 0 -18px 6px; padding: 0 18px; border: 0; background: #0e2447; color: #fff; font-size: 16px; font-weight: 700; text-align: left; cursor: pointer; }
.store-m-section-label { padding: 14px 4px 7px; color: #9fb3cf; font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
.store-m-item { display: flex; align-items: center; gap: 14px; width: 100%; min-height: 50px; padding: 10px 4px; border: 0; border-bottom: 1px solid rgba(255,255,255,.1); background: transparent; color: #fff; font-size: 15px; font-weight: 500; text-align: left; cursor: pointer; }
.store-m-item > .store-ico:first-child { color: #6db1ff; }
.store-m-item .chev { margin-left: auto; width: 16px; height: 16px; opacity: .6; }
.store-m-item .c-green { color: #2bd17f; } .store-m-item .c-orange { color: #ffa23d; } .store-m-item .c-indigo { color: #8c8cff; }
.store-m-item.is-new { color: #2bd17f; } .store-m-item.is-used { color: #ffa23d; } .store-m-item.is-refurb { color: #9d9dff; }
.store-m-item small { display: block; margin-top: 1px; color: #9fb3cf; font-size: 12px; }
.store-m-quick { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin: 8px 0 18px; }
.store-m-quick a { position: relative; display: flex; min-width: 0; min-height: 74px; flex-direction: column; align-items: center; justify-content: center; gap: 5px; padding: 10px 5px; border: 1px solid rgba(255,255,255,.14); border-radius: 14px; background: rgba(255,255,255,.04); color: #fff; font-size: 12.5px; font-weight: 650; text-decoration: none; text-align: center; -webkit-tap-highlight-color: transparent; }
.store-m-quick a:hover, .store-m-quick a:focus-visible { border-color: #4b8fff; background: rgba(21,114,232,.16); }
.store-m-quick a .store-ico { width: 24px; height: 24px; color: #d8e7ff; }
.store-m-quick .store-count { top: 5px; right: calc(50% - 21px); }
.store-m-auth { display: flex; gap: 10px; margin-top: 12px; }
.store-m-auth a { flex: 1; padding: 11px; border: 1px solid rgba(255,255,255,.35); border-radius: 10px; color: #fff; font-size: 13px; font-weight: 700; text-align: center; }
.store-m-auth a:first-child { border-color: var(--blue); background: var(--blue); }

/* Dark mode */
body.store-dark-mode .frontend-header { --ink: #e6edf7; --muted: #93a4bb; --line: #243249; background: #0c1424; }
body.store-dark-mode .store-search-form { background: #162033; }
body.store-dark-mode .store-search-form:focus-within { background: #1b2840; }
body.store-dark-mode .store-act:hover { background: #17233a; }
body.store-dark-mode .store-count { border-color: #0c1424; }
body.store-dark-mode .store-mobile-btn { background: #162033; }
body.store-dark-mode .store-m-quick a { border-color: #33445f; background: #17263d; color: #e6edf7; }
body.store-dark-mode .store-m-quick a .store-ico { color: #cbd6e6; }
body.store-dark-mode .store-dd { background: #111b2e; }
body.store-dark-mode .store-dd-item:hover { background: #172641; }
body.store-dark-mode .store-dd-icon { background: #17294a; color: #7db6ff; }
body.store-dark-mode .store-mega-link { color: #cbd6e6; }
body.store-dark-mode .store-build-card { background: linear-gradient(135deg, #14305a, #112649); }
body.store-dark-mode .store-build-card p { color: #a9bdd8; }
body.store-dark-mode .store-header-main { background: #0c1424; }

body.store-dark-mode .home-page {
    --ink: #e6edf7;
    --muted: #a8b7cc;
    --line: #29384f;
    --soft: #0b1220;
    background: #0b1220;
    color: #e6edf7;
}

body.store-dark-mode .home-hero {
    background:
        radial-gradient(circle at 83% 22%, rgba(87, 145, 255, .14), transparent 31%),
        linear-gradient(135deg, #0b1220, #111b2d 55%, #0b1220);
}

body.store-dark-mode .home-hero-title,
body.store-dark-mode .home-section-title,
body.store-dark-mode .home-category-name,
body.store-dark-mode .home-product-title a,
body.store-dark-mode .home-current-price,
body.store-dark-mode .home-empty-state strong { color: #f1f5f9; }

body.store-dark-mode .home-hero-description,
body.store-dark-mode .home-hero-trust,
body.store-dark-mode .home-product-meta,
body.store-dark-mode .home-rating-count,
body.store-dark-mode .home-old-price { color: #a8b7cc; }

body.store-dark-mode .home-hero-pill,
body.store-dark-mode .home-button-secondary,
body.store-dark-mode .home-hero-arrow,
body.store-dark-mode .home-category-arrow,
body.store-dark-mode .home-benefits-grid,
body.store-dark-mode .home-category-card,
body.store-dark-mode .home-product-card,
body.store-dark-mode .home-wishlist-button,
body.store-dark-mode .home-product-details,
body.store-dark-mode .home-empty-state,
body.store-dark-mode .home-brand-card {
    border-color: #29384f;
    background: #111c2d;
    color: #e6edf7;
}

body.store-dark-mode .home-hero-pill { color: #b7d2ff; }
body.store-dark-mode .home-button-secondary:hover,
body.store-dark-mode .home-product-details:hover { background: #1a2b45; }

body.store-dark-mode .home-hero-floating-card,
body.store-dark-mode .home-feature-card.sell {
    border-color: #29384f;
    background: #111c2d;
    color: #e6edf7;
}

body.store-dark-mode .home-hero-floating-icon,
body.store-dark-mode .home-category-image-wrap { background: #17263d; }

body.store-dark-mode .home-product-image-wrap {
    border-color: #29384f;
    background: #172236;
}

body.store-dark-mode .home-products-section,
body.store-dark-mode .home-latest-section,
body.store-dark-mode .home-brands-section { background: #0b1220; }

body.store-dark-mode .home-product-card,
body.store-dark-mode .home-brand-card { color: #e6edf7; }

body.store-dark-mode .contact-content { background: #0b1220; }

body.store-dark-mode .contact-info-card,
body.store-dark-mode .contact-form-card {
    border-color: #293548;
    background: #111c2d;
    color: #e2e8f0;
}

body.store-dark-mode .contact-page .text-slate-900,
body.store-dark-mode .contact-page .text-slate-800,
body.store-dark-mode .contact-page .text-slate-700 { color: #e6edf7; }

body.store-dark-mode .contact-page .text-slate-500 { color: #a8b7cc; }

body.store-dark-mode .contact-form-card input,
body.store-dark-mode .contact-form-card textarea {
    border-color: #374151;
    background: #0b1220;
    color: #f1f5f9;
}

body.store-dark-mode .contact-form-card input::placeholder,
body.store-dark-mode .contact-form-card textarea::placeholder { color: #93a4bb; }

body.store-dark-mode .bg-white { background-color: #111c2d; }

body.store-dark-mode .bg-gray-50,
body.store-dark-mode .bg-slate-50 { background-color: #0b1220; }

body.store-dark-mode .border-gray-200,
body.store-dark-mode .border-gray-300,
body.store-dark-mode .border-slate-200,
body.store-dark-mode .border-slate-300 { border-color: #293548; }

body.store-dark-mode .text-gray-900,
body.store-dark-mode .text-gray-800,
body.store-dark-mode .text-slate-900,
body.store-dark-mode .text-slate-800 { color: #f1f5f9; }

body.store-dark-mode .text-gray-700,
body.store-dark-mode .text-gray-600,
body.store-dark-mode .text-gray-500,
body.store-dark-mode .text-slate-700,
body.store-dark-mode .text-slate-600,
body.store-dark-mode .text-slate-500 { color: #a8b7cc; }

body.store-dark-mode .auth-page {
    background:
        radial-gradient(circle at top right, rgba(37, 99, 235, .16), transparent 38%),
        #0b1220;
    color: #e2e8f0;
}

body.store-dark-mode .auth-card,
body.store-dark-mode .wishlist-heading,
body.store-dark-mode .wishlist-item,
body.store-dark-mode .wishlist-empty {
    border-color: #293548;
    background: #111c2d;
    color: #e2e8f0;
}

body.store-dark-mode .auth-card h1,
body.store-dark-mode .auth-form label,
body.store-dark-mode .wishlist-heading h1,
body.store-dark-mode .wishlist-item-topline > a,
body.store-dark-mode .wishlist-empty h2 { color: #f1f5f9; }

body.store-dark-mode .auth-description,
body.store-dark-mode .auth-switch,
body.store-dark-mode .wishlist-heading > div > p:last-child,
body.store-dark-mode .wishlist-item-image span,
body.store-dark-mode .wishlist-item-details,
body.store-dark-mode .wishlist-empty p { color: #a8b7cc; }

body.store-dark-mode .auth-form input:not([type="hidden"]) {
    border-color: #374151;
    background: #0b1220;
    color: #f1f5f9;
}

body.store-dark-mode .auth-form input::placeholder { color: #93a4bb; }

body.store-dark-mode .wishlist-page {
    background: #0b1220;
    color: #e2e8f0;
}

body.store-dark-mode .wishlist-continue {
    border-color: #294466;
    background: #172a45;
    color: #a9d0ff;
}

body.store-dark-mode .wishlist-item-image {
    border-color: #293548;
    background: #fff;
}

body.store-dark-mode .about-page {
    --about-dark: #e6edf7;
    --about-muted: #a8b7cc;
    --about-border: #29384f;
    --about-bg: #111b2d;
    background: #0b1220;
    color: #e6edf7;
}

body.store-dark-mode .about-hero {
    background:
        radial-gradient(circle at 85% 15%, rgba(37, 99, 235, .14), transparent 32%),
        linear-gradient(135deg, #0b1220, #111b2d);
}

body.store-dark-mode .about-purpose { background: #0b1220; }

body.store-dark-mode .about-brand-visual,
body.store-dark-mode .about-values article {
    border-color: #29384f;
    background: #111b2d;
}

body.store-dark-mode .about-brand-visual > span,
body.store-dark-mode .about-category-links a { color: #cbd6e6; }

body.store-dark-mode .about-category-links a {
    border-color: #29384f;
    background: #111b2d;
}

body.store-dark-mode .about-categories { border-color: #29384f; }

body.store-dark-mode .store-login-modal {
    background: #111c2d;
    color: #e2e8f0;
}

body.store-dark-mode .store-login-title,
body.store-dark-mode .store-auth-tab.is-active { color: #f1f5f9; }

body.store-dark-mode .store-login-subtitle,
body.store-dark-mode .store-login-note { color: #a8b7cc; }

body.store-dark-mode .store-login-form input {
    border-color: #374151;
    background: #0b1220;
    color: #f1f5f9;
}

body.store-dark-mode .store-login-form input::placeholder { color: #93a4bb; }
body.store-dark-mode .store-auth-switch { border-color: #293548; }
body.store-dark-mode .store-login-divider { color: #93a4bb; }

body.store-dark-mode .store-google-auth {
    border-color: #374151;
    background: #111c2d;
    color: #f1f5f9;
}

body.store-dark-mode .store-google-auth:hover { background: #1b2940; }

body.store-dark-mode .store-login-divider::before,
body.store-dark-mode .store-login-divider::after { background: #293548; }

body.store-dark-mode .store-auth-tab { color: #a8b7cc; }

/* Product search suggestions */
.frontend-header .store-search {
    position: relative;
    z-index: 20;
    min-width: 0;
}

.frontend-header .store-search-form {
    position: relative;
    gap: 0;
    padding: 4px;
    border-radius: 14px;
}

.frontend-header .store-search-icon {
    flex: 0 0 42px;
    align-items: center;
    justify-content: center;
    padding: 0;
}

.frontend-header .store-search-form input[type="search"] {
    padding: 0 12px;
    font-size: 14px;
}

.frontend-header .store-header-main .store-search-form button[type="submit"] {
    flex: 0 0 96px;
    min-width: 96px;
    height: auto;
    margin: 0;
    padding: 0 16px;
    border-radius: 10px;
    font-size: 13px;
}

.store-search-suggestions {
    position: absolute;
    z-index: 1200;
    top: calc(100% + 9px);
    right: 0;
    left: 0;
    max-height: min(440px, calc(100vh - 180px));
    overflow: auto;
    border: 1px solid #e1e8f1;
    border-radius: 16px;
    background: #fff;
    color: #142033;
    box-shadow: 0 18px 48px rgba(10, 26, 51, .2);
}

.store-search-suggestions[hidden] { display: none; }
.store-search-suggestions-list { padding: 7px; }

.store-search-suggestion {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding: 10px;
    border-radius: 11px;
    color: #142033;
    text-decoration: none;
    transition: background .16s ease;
}

.store-search-suggestion:hover,
.store-search-suggestion.is-active {
    background: #f1f6fd;
    color: #142033;
}

.store-search-suggestion-image {
    display: grid;
    flex: 0 0 48px;
    width: 48px;
    height: 48px;
    place-items: center;
    overflow: hidden;
    border: 1px solid #e8edf4;
    border-radius: 9px;
    background: #f7f9fc;
    color: #1572e8;
    font-size: 11px;
    font-weight: 800;
}

.store-search-suggestion-image img { width: 100%; height: 100%; object-fit: contain; }
.store-search-suggestion-copy { flex: 1; min-width: 0; }

.store-search-suggestion-name {
    display: block;
    overflow: hidden;
    color: #17243a;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.4;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.store-search-suggestion-meta {
    display: block;
    margin-top: 3px;
    overflow: hidden;
    color: #718096;
    font-size: 11px;
    line-height: 1.4;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.store-search-suggestion-price {
    flex: none;
    color: #125fc5;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.store-search-suggestion-status {
    padding: 20px 14px;
    color: #718096;
    font-size: 13px;
    text-align: center;
}

.store-search-suggestions-footer {
    display: block;
    padding: 12px 16px;
    border-top: 1px solid #edf1f6;
    color: #1766c2;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    text-decoration: none;
}

.store-search-suggestions-footer:hover {
    background: #f7faff;
    color: #0f5cc0;
}

body.store-dark-mode .store-search-suggestions {
    border-color: #29384f;
    background: #111c2d;
    color: #e6edf7;
}

body.store-dark-mode .store-search-suggestion { color: #e6edf7; }

body.store-dark-mode .store-search-suggestion:hover,
body.store-dark-mode .store-search-suggestion.is-active {
    background: #1a2b45;
    color: #f1f5f9;
}

body.store-dark-mode .store-search-suggestion-image {
    border-color: #29384f;
    background: #172236;
}

body.store-dark-mode .store-search-suggestion-name { color: #f1f5f9; }
body.store-dark-mode .store-search-suggestion-meta,
body.store-dark-mode .store-search-suggestion-status { color: #a8b7cc; }
body.store-dark-mode .store-search-suggestions-footer { border-color: #29384f; }

@media (max-width: 1000px) {
    .frontend-header .store-header-main .store-search-form button[type="submit"] {
        flex-basis: 88px;
        min-width: 88px;
    }
}

@media (max-width: 640px) {
    .frontend-header .store-header-main .store-search-form button[type="submit"] {
        flex-basis: 78px;
        min-width: 78px;
        padding: 0 10px;
    }

    .store-search-suggestions {
        top: calc(100% + 7px);
        max-height: min(55vh, 400px);
    }

    .store-search-suggestion { gap: 10px; padding: 9px; }
    .store-search-suggestion-price { font-size: 11px; }
}

/* Tablet & mobile */
@media (max-width: 1100px) {
    .store-mega.is-open { grid-template-columns: repeat(4, 1fr); }
    .store-promo { display: none; }
    .store-mega-col:nth-child(4) { border-right: 0; }
}

@media (max-width: 1000px) {
    .frontend-header-container { width: min(100% - 28px, 1320px); }
    .store-nav { display: none; }
    .store-mobile-btn { display: inline-flex; }
    .store-header-main { gap: 12px; padding: 10px 0; }
    .store-brand { width: 150px; height: 50px; }
    .store-search { margin: 0; }
    .store-search-form { height: 44px; }
    .store-search-form button { padding: 0 20px; }
    .store-act { min-width: 0; padding: 8px; }
    .store-act small, .store-act .lbl { display: none; }
    .store-act .store-ico { width: 24px; height: 24px; }
    .store-count { top: 0; right: 0; }
    .store-actions { gap: 0; }
}

@media (max-width: 640px) {
    .frontend-header-container { width: calc(100% - 24px); }
    .store-topline { font-size: 11px; }
    .store-topline-inner { min-height: 32px; justify-content: center; }
    .store-topline-right { display: none; }
    .store-topline-left .store-topline-item:nth-child(n+3) { display: none; }
    .store-topline-item { padding: 0 10px; }
    .store-header-main { flex-wrap: wrap; row-gap: 10px; }
    .store-brand { width: 125px; height: 42px; margin-right: auto; }
    .store-search { order: 5; flex: 1 1 100%; max-width: none; }
    .store-search-form { height: 42px; }
    .store-search-form button { padding: 0 16px; }
    .store-theme { height: 34px; }
    .store-theme span { width: 28px; height: 28px; }
    .store-mobile-btn { width: 40px; height: 40px; }
}

@media (prefers-reduced-motion: reduce) {
    .frontend-header * { transition: none !important; }
}

/* SURI'S TECH HEADER SEARCH BAR FIX */
.frontend-header .store-header-main {
    display: flex;
    align-items: center;
    gap: 28px;
}

.frontend-header .store-search {
    flex: 1 1 0;
    min-width: 260px;
    max-width: 700px;
    margin: 0 auto;
}

.frontend-header .store-search-form {
    display: flex;
    align-items: stretch;
    width: 100%;
    height: 44px;
    min-width: 0;
    overflow: hidden;
    border: 1px solid #dfe7f2;
    border-radius: 14px;
    background: #f4f7fc;
    box-sizing: border-box;
    transition: border-color .2s, box-shadow .2s, background .2s;
}

.frontend-header .store-search-form:focus-within {
    border-color: #1572e8;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(21, 114, 232, .12);
}

.frontend-header .store-search-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 48px;
    padding: 0;
    color: #718198;
}

.frontend-header .store-search-form input[type="search"] {
    display: block;
    flex: 1 1 auto;
    width: 0;
    min-width: 0;
    height: 100%;
    margin: 0;
    padding: 0 12px 0 0;
    border: 0;
    outline: 0;
    border-radius: 0;
    background: transparent;
    color: #142033;
    font: inherit;
    font-size: 13px;
    box-shadow: none;
    appearance: none;
}

.frontend-header .store-search-form input[type="search"]::placeholder {
    color: #8290a2;
    opacity: 1;
}

.frontend-header .store-search-form button[type="submit"] {
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 112px;
    min-width: 112px;
    height: 100%;
    margin: 0;
    padding: 0 18px;
    border: 0;
    border-radius: 0;
    background: #1572e8;
    color: #fff;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    line-height: 1;
    white-space: nowrap;
    cursor: pointer;
    transition: background .2s;
}

.frontend-header .store-search-form button[type="submit"]:hover { background: #0f5cc0; }

@media (max-width: 1000px) {
    .frontend-header .store-header-main { gap: 12px; }
    .frontend-header .store-search { min-width: 180px; }
    .frontend-header .store-search-form { height: 42px; }
    .frontend-header .store-search-form button[type="submit"] {
        flex-basis: 88px;
        min-width: 88px;
        padding: 0 12px;
    }
}

@media (max-width: 640px) {
    .frontend-header .store-header-main { flex-wrap: wrap; row-gap: 10px; }
    .frontend-header .store-search {
        order: 5;
        flex: 1 1 100%;
        width: 100%;
        min-width: 0;
        max-width: none;
        margin: 0;
    }
    .frontend-header .store-search-form { width: 100%; height: 42px; border-radius: 12px; }
    .frontend-header .store-search-icon { flex-basis: 42px; }
    .frontend-header .store-search-form button[type="submit"] {
        flex-basis: 82px;
        min-width: 82px;
        padding: 0 10px;
    }
}

/* Responsive header layout */
.frontend-header .store-brand {
    flex: 0 1 220px;
    width: clamp(170px, 18vw, 220px);
    height: clamp(56px, 5.5vw, 68px);
    min-width: 0;
    overflow: hidden;
}

.frontend-header .store-brand a {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    width: 100%;
    height: 100%;
}

.frontend-header .store-brand-logo {
    display: block;
    width: 100%;
    height: 100%;
    max-width: 100%;
    max-height: 100%;
    object-fit: cover;
    object-position: center;
}

@media (max-width: 1140px) {
    .frontend-header .store-nav { display: none; }
    .frontend-header .store-mobile-btn { display: inline-flex; }

    .frontend-header .store-header-main {
        display: grid;
        grid-template-areas: "menu brand search actions theme";
        grid-template-columns: 44px minmax(120px, 180px) minmax(0, 1fr) auto auto;
        gap: 12px;
    }

    .frontend-header .store-mobile-btn { grid-area: menu; }
    .frontend-header .store-brand {
        grid-area: brand;
        flex: none;
        width: 100%;
        height: clamp(48px, 6.5vw, 65px);
    }
    .frontend-header .store-search { grid-area: search; min-width: 0; width: 100%; }
    .frontend-header .store-actions { grid-area: actions; }
    .frontend-header .store-theme { grid-area: theme; }
}

@media (max-width: 640px) {
    .frontend-header .store-header-main {
        grid-template-areas:
            "menu brand actions theme"
            "search search search search";
        grid-template-columns: 36px minmax(0, 1fr) auto 36px;
        gap: 8px;
        padding: 10px 0;
    }

    .frontend-header .store-mobile-btn { width: 36px; height: 40px; }
    .frontend-header .store-brand { height: clamp(40px, 14vw, 50px); }
    .frontend-header .store-search { order: 0; flex: none; width: 100%; max-width: none; margin: 0; }
    .frontend-header .store-search-form { height: 42px; border-radius: 12px; }
    .frontend-header .store-search-icon { flex-basis: 42px; }
    .frontend-header .store-search-form button[type="submit"] {
        flex-basis: 82px;
        min-width: 82px;
        padding: 0 10px;
    }
    .frontend-header .store-actions { gap: 0; }
    .frontend-header .store-act { flex: 0 0 34px; width: 34px; height: 40px; padding: 8px 5px; }
    .frontend-header .store-act .store-ico { width: 22px; height: 22px; }
    .frontend-header .store-theme { justify-content: center; width: 36px; height: 34px; overflow: hidden; }
    .frontend-header .store-theme span { flex: 0 0 28px; width: 28px; height: 28px; }
    .frontend-header .store-count { right: 0; }
    .store-drawer {
        max-height: calc(100vh - 150px);
        max-height: calc(100dvh - 150px);
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
}

@media (max-width: 360px) {
    .frontend-header .store-header-main {
        grid-template-columns: 32px minmax(0, 1fr) auto 32px;
        gap: 4px;
    }
    .frontend-header .store-brand { height: 44px; }
    .frontend-header .store-brand-logo { object-fit: cover; object-position: center; }
    .frontend-header .store-act { flex-basis: 32px; width: 32px; padding-right: 4px; padding-left: 4px; }
}

/* Daraz-style login, register and OTP modal */
.store-login-overlay{position:fixed;inset:0;z-index:99999;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(8,18,34,.62);backdrop-filter:blur(3px)}
.store-login-overlay.is-open{display:flex}
.store-login-modal{position:relative;width:min(100%,460px);max-height:calc(100vh - 40px);overflow-y:auto;padding:30px 34px 28px;border-radius:12px;background:#fff;color:#17243a;box-shadow:0 24px 80px rgba(0,0,0,.28);font-family:var(--st-font-sans,"Manrope","Segoe UI",Arial,sans-serif)}
.store-login-close{position:absolute;top:14px;right:16px;width:34px;height:34px;border:0;border-radius:50%;background:transparent;color:#748197;font-size:27px;line-height:1;cursor:pointer}
.store-login-close:hover{background:#f0f4f9;color:#17243a}
.store-login-title{margin:0 34px 8px 0;font-size:23px;font-weight:800;color:#142033}
.store-login-subtitle{margin:0 0 22px;color:#718096;font-size:13px;line-height:1.5}
.store-login-form{display:grid;gap:14px}
.store-login-form input{width:100%;height:48px;padding:0 15px;border:1px solid #d8e0eb;border-radius:8px;background:#fff;color:#142033;font:inherit;font-size:14px;outline:none;box-sizing:border-box}
.store-login-form input:focus{border-color:#1572e8;box-shadow:0 0 0 3px rgba(21,114,232,.12)}
.store-login-submit{width:100%;height:48px;border:0;border-radius:8px;background:#1572e8;color:#fff;font-size:15px;font-weight:800;cursor:pointer;transition:background .2s}
.store-login-submit:hover{background:#0f5cc0}
.store-login-note{margin:16px 0 0;text-align:center;color:#748197;font-size:13px}
.store-login-note a{color:#1572e8;font-weight:700}
.store-login-forgot{display:block;margin:-3px 0 0;text-align:right;font-size:13px;font-weight:700}
.store-login-forgot a,.store-login-back{color:#1572e8;font-weight:700;text-decoration:none}
.store-login-forgot a:hover,.store-login-back:hover{text-decoration:underline}
.store-login-back{display:inline-block;margin-bottom:16px;font-size:13px}
.store-auth-tabs-hidden{display:none!important}
.store-login-alert{margin:0 0 15px;padding:10px 12px;border-radius:7px;background:#fff1f0;color:#bd3028;font-size:13px;line-height:1.45}
.store-login-success{margin:0 0 15px;padding:10px 12px;border-radius:7px;background:#ecfdf3;color:#147a43;font-size:13px;line-height:1.45}
.store-login-divider{display:flex;align-items:center;gap:12px;margin:20px 0;color:#a0aaba;font-size:12px}
.store-login-divider:before,.store-login-divider:after{content:"";height:1px;flex:1;background:#e7edf4}
.store-google-auth{display:flex;align-items:center;justify-content:center;gap:11px;width:100%;height:48px;margin:0 0 18px;padding:0 14px;border:1px solid #d8e0eb;border-radius:8px;background:#fff;color:#26364b;font:inherit;font-size:14px;font-weight:600;text-decoration:none;box-sizing:border-box;transition:background .2s,border-color .2s}
.store-google-auth:hover{background:#f8fafc;border-color:#b9c5d5}
.store-google-auth svg{width:19px;height:19px;flex:none}
.store-auth-switch{display:flex;gap:24px;align-items:center;border-bottom:1px solid #e8edf4;margin:0 30px 23px 0;padding-bottom:13px}
.store-auth-tab{border:0;background:transparent;color:#7b8798;font:inherit;font-size:14px;font-weight:700;cursor:pointer;padding:0 0 5px}
.store-auth-tab.is-active{color:#142033;border-bottom:2px solid #1572e8}
.store-auth-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.store-auth-grid .store-auth-full{grid-column:1/-1}
.store-auth-hidden{display:none!important}
body.store-login-open{overflow:hidden}
@media(max-width:480px){.store-login-modal{padding:27px 20px 23px;border-radius:10px}.store-login-title{font-size:21px}}
/* =====================================
   REGISTER INPUTS - WHITE IN DARK MODE
===================================== */

.store-login-modal .store-login-form input,
.store-login-modal .store-auth-grid input,
.store-login-modal input[type="text"],
.store-login-modal input[type="email"],
.store-login-modal input[type="password"],
.store-login-modal input[type="tel"],
.store-login-modal input[type="number"] {
    background: #fff !important;
    color: #142033 !important;
    border: 1px solid #d8e0eb !important;
}

/* Placeholder */
.store-login-modal input::placeholder {
    color: #8995a5 !important;
    opacity: 1;
}

/* Focus */
.store-login-modal input:focus {
    background: #fff !important;
    color: #142033 !important;
    border-color: #1572e8 !important;
    box-shadow: 0 0 0 3px rgba(21, 114, 232, .12) !important;
}

/* Browser Autofill */
.store-login-modal input:-webkit-autofill,
.store-login-modal input:-webkit-autofill:hover,
.store-login-modal input:-webkit-autofill:focus {
    -webkit-text-fill-color: #142033 !important;
    -webkit-box-shadow: 0 0 0 1000px #fff inset !important;
    transition: background-color 5000s ease-in-out 0s;
}
/* =====================================
   LOGIN & REGISTER PLACEHOLDER FIX
===================================== */

.store-login-modal input::placeholder {
    color: #64748b !important;
    opacity: 1 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    letter-spacing: .1px;
}

/* Chrome, Edge, Safari */
.store-login-modal input::-webkit-input-placeholder {
    color: #64748b !important;
    opacity: 1 !important;
    font-weight: 600 !important;
}

/* Firefox */
.store-login-modal input::-moz-placeholder {
    color: #64748b !important;
    opacity: 1 !important;
    font-weight: 600 !important;
}

/* Focus placeholder */
.store-login-modal input:focus::placeholder {
    color: #94a3b8 !important;
    opacity: 1 !important;
}

/* Input text */
.store-login-modal input {
    color: #142033 !important;
    font-weight: 500 !important;
}
/* Keep the suggestions panel outside the clipped search control. */
.frontend-header .store-header-main .store-search {
    position: relative;
    display: block;
    height: auto;
    overflow: visible;
    padding: 0;
    border-color: transparent;
    background: transparent;
    box-shadow: none;
}

.frontend-header .store-header-main .store-search:focus-within {
    border-color: transparent;
    background: transparent;
    box-shadow: none;
}

.frontend-header .store-header-main .store-search-form {
    width: 100%;
    height: 48px;
    margin: 0;
    overflow: hidden;
    border: 1px solid #d8e1ed;
    border-radius: 12px;
    background: #f5f8fc;
}

.frontend-header .store-header-main .store-search-form button[type="submit"] {
    flex: 0 0 96px;
    min-width: 96px;
    padding: 0 14px;
}

@media (max-width: 1000px) {
    .frontend-header .store-header-main .store-search-form { height: 46px; }
    .frontend-header .store-header-main .store-search-form button[type="submit"] {
        flex-basis: 84px;
        min-width: 84px;
    }
}

@media (max-width: 768px) {
    .frontend-header .store-header-main .store-search {
        grid-column: 1 / -1;
        grid-row: 2;
        height: auto;
        margin: 3px 0 0;
        padding: 0;
    }

    .frontend-header .store-header-main .store-search-form { height: 44px; }

    .frontend-header .store-header-main .store-search-form button[type="submit"] {
        flex-basis: 76px;
        min-width: 76px;
        padding-inline: 10px;
    }
}

:root { --store-motion-ease: cubic-bezier(.2, .7, .2, 1); }

.frontend-header a,
.frontend-header button,
.storefront-home a,
.storefront-home button,
.home-page a,
.home-page button,
.st-btn,
.st-product-card,
.product-card,
.store-product-card,
.home-product-card,
.st-category-card,
.home-category-card,
.home-brand-card,
.home-feature-card {
    transition-timing-function: var(--store-motion-ease);
}

.frontend-header a,
.frontend-header button,
.storefront-home a,
.storefront-home button,
.home-page a,
.home-page button,
.st-btn { -webkit-tap-highlight-color: transparent; }

.frontend-header button:active,
.storefront-home button:active,
.home-page button:active,
.st-btn:active { transform: scale(.98); }

.frontend-header :focus-visible,
.storefront-home :focus-visible,
.home-page :focus-visible {
    outline: 3px solid rgba(21, 114, 232, .48);
    outline-offset: 3px;
}

@media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto !important; }

    .frontend-header *,
    .storefront-home *,
    .home-page * {
        animation-duration: .01ms !important;
        transition-duration: .01ms !important;
    }
}

/* Keep the original navy storefront header and give the logo a matching field. */
.frontend-header,
body.store-dark-mode .frontend-header {
    --ink: #e6edf7;
    --muted: #a8b7cc;
    --line: #30415b;
    background: #0a1a33;
    color: #e6edf7;
    box-shadow: 0 4px 20px rgba(4, 12, 27, .2);
}

.frontend-header .store-topline {
    border-bottom: 1px solid rgba(255, 255, 255, .08);
    background: #0a1a33;
    color: #dbe7f7;
}

.frontend-header .store-header-main,
body.store-dark-mode .frontend-header .store-header-main { background: #0c1c35; }

.frontend-header .store-brand a {
    overflow: visible;
    padding: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}

.frontend-header .store-mobile-btn {
    border-color: #30415b;
    background: #162944;
    color: #e6edf7;
}

.frontend-header .store-act { color: #e6edf7; }
.frontend-header .store-act small { color: #a8b7cc; }
.frontend-header .store-act:hover { color: #8fc1ff; background: #172a46; }

.frontend-header .store-search-form,
body.store-dark-mode .frontend-header .store-header-main .store-search-form {
    border-color: #d6e0ed;
    background: #f7f9fc;
}

.frontend-header .store-search-form:focus-within,
body.store-dark-mode .frontend-header .store-header-main .store-search-form:focus-within {
    border-color: #1572e8;
    background: #fff;
}

.frontend-header .store-search-form input,
body.store-dark-mode .frontend-header .store-header-main .store-search-form input { color: #142033; }

.frontend-header .store-search-form input::placeholder { color: #8290a2; }

/* Give the category mega menu a clear, evenly spaced desktop layout. */
.frontend-header .store-mega.is-open {
    grid-template-columns:
        repeat(3, minmax(0, 1fr))
        minmax(220px, 1.08fr)
        minmax(190px, .95fr);
    align-items: stretch;
    gap: 0;
    padding: 18px;
    border-color: #e2e8f0;
    border-top: 0;
    border-radius: 0 0 18px 18px;
    background: #fff;
    color: #17243a;
    box-shadow: 0 22px 50px rgba(10, 26, 51, .18);
}

.frontend-header .store-mega-col {
    min-width: 0;
    padding: 8px 18px 12px;
    border-right: 1px solid #e8edf4;
}

.frontend-header .store-mega-col h4 {
    min-height: 42px;
    gap: 9px;
    margin-bottom: 8px;
    padding-bottom: 11px;
    border-bottom: 1px solid #e8edf4;
    color: #142033;
    font-size: 14px;
    line-height: 1.35;
}

.frontend-header .store-mega-link {
    min-height: 36px;
    padding: 7px 2px;
    border-bottom: 1px solid #f0f3f7;
    color: #526176;
    font-size: 13px;
    line-height: 1.4;
}

.frontend-header .store-mega-link:last-child { border-bottom: 0; }

.frontend-header .store-mega-link:hover {
    padding-left: 7px;
    border-radius: 6px;
    background: #f3f7fd;
    color: #0f5cc0;
}

.frontend-header .store-mega-link > .store-ico { flex: 0 0 14px; }

.frontend-header .store-mega-col:nth-child(4) {
    padding-right: 16px;
    padding-left: 18px;
    border-right: 0;
}

.frontend-header .store-mega-col:nth-child(4) .store-mega-link { min-height: 34px; font-size: 12px; }

.frontend-header .store-build-card {
    margin-bottom: 10px;
    padding: 13px;
    border: 1px solid #dce8f8;
}

.frontend-header .store-build-card strong { font-size: 13px; }
.frontend-header .store-build-card p { font-size: 12px; }

.frontend-header .store-promo {
    min-width: 0;
    min-height: 300px;
    margin: 0 0 0 12px;
    padding: 22px;
    border: 1px solid rgba(255, 255, 255, .1);
    background:
        radial-gradient(circle at 90% 12%, rgba(74, 144, 255, .35), transparent 38%),
        linear-gradient(160deg, #10294d, #071326);
}

.frontend-header .store-promo h5 { font-size: clamp(20px, 1.7vw, 24px); }
.frontend-header .store-promo p { font-size: 12px; }

body.store-dark-mode .frontend-header .store-mega.is-open {
    border-color: #29384f;
    background: #111b2e;
    color: #e6edf7;
}

body.store-dark-mode .frontend-header .store-mega-col,
body.store-dark-mode .frontend-header .store-mega-col h4 { border-color: #29384f; }

body.store-dark-mode .frontend-header .store-mega-col h4 { color: #f1f5f9; }

body.store-dark-mode .frontend-header .store-mega-link {
    border-color: #223149;
    color: #cbd6e6;
}

body.store-dark-mode .frontend-header .store-mega-link:hover {
    background: #1a2b45;
    color: #8fc1ff;
}

body.store-dark-mode .frontend-header .store-build-card { border-color: #30415b; }

.frontend-header .store-sell-btn {
    border-color: #1572e8;
    background: #1572e8;
    color: #fff;
}

.frontend-header .store-sell-btn:hover,
.frontend-header .store-sell-btn[aria-expanded="true"] {
    border-color: #0f5cc0;
    background: #0f5cc0;
    color: #fff;
}

.frontend-header .store-sell-dd {
    border-color: #e1e8f1;
    background: #fff;
    color: #17243a;
}

.frontend-header .store-sell-dd .store-dd-item,
.frontend-header .store-sell-dd .store-dd-item strong { color: #17243a; }
.frontend-header .store-sell-dd .store-dd-item small { color: #64748b; }
.frontend-header .store-sell-dd .store-dd-icon { background: #eef4fd; color: #0f5cc0; }
.frontend-header .store-sell-dd .store-dd-item:hover { background: #f1f6fd; }

body.store-dark-mode .frontend-header .store-sell-dd {
    border-color: #29384f;
    background: #111b2e;
    color: #e6edf7;
}

body.store-dark-mode .frontend-header .store-sell-dd .store-dd-item,
body.store-dark-mode .frontend-header .store-sell-dd .store-dd-item strong { color: #e6edf7; }
body.store-dark-mode .frontend-header .store-sell-dd .store-dd-item small { color: #a8b7cc; }
body.store-dark-mode .frontend-header .store-sell-dd .store-dd-icon { background: #17294a; color: #7db6ff; }
body.store-dark-mode .frontend-header .store-sell-dd .store-dd-item:hover { background: #172641; }

@media (max-width: 1100px) {
    .frontend-header .store-mega.is-open {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        padding: 14px;
    }
    .frontend-header .store-promo { display: none; }
    .frontend-header .store-mega-col:nth-child(4) { border-right: 0; }
}

.frontend-header#storeHeader { background: #0a1a33; }

@media (min-width: 1001px) {
    .frontend-header .store-cat-btn,
    .frontend-header .store-sell-btn {
        flex-shrink: 0;
        white-space: nowrap;
    }

    .frontend-header .store-nav-link {
        padding-right: 8px;
        padding-left: 8px;
        font-size: 14px;
    }

    .frontend-header .store-pill { padding-right: 7px; padding-left: 7px; }
}

@keyframes storePageEnter {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes storeDropdownEnter {
    from { opacity: 0; transform: translateY(-6px); }
    to { opacity: 1; transform: translateY(0); }
}

body main { animation: storePageEnter .45s cubic-bezier(.16, 1, .3, 1) both; }

.store-dd.is-open {
    animation: storeDropdownEnter .28s cubic-bezier(.16, 1, .3, 1) both;
    transform-origin: top center;
}

body :is(a, button, input, select, textarea, [role="button"]) {
    transition-property: color, background-color, border-color, box-shadow, transform, outline-color, opacity, padding-left;
    transition-duration: .3s;
    transition-timing-function: cubic-bezier(.22, 1, .36, 1);
}

body :is(.store-product-card, .product-card, .st-product-card, .home-product-card, .home-category-card, .home-brand-card, .store-category-link) {
    transition:
        transform .34s cubic-bezier(.22, 1, .36, 1),
        box-shadow .34s cubic-bezier(.22, 1, .36, 1),
        border-color .34s cubic-bezier(.22, 1, .36, 1);
}

@media (hover: hover) and (pointer: fine) {
    body :is(button, input[type="submit"], input[type="button"], [role="button"]):not(:disabled):hover {
        transform: translateY(-2px);
    }

    body :is(.store-product-card, .product-card, .st-product-card, .home-product-card, .home-category-card, .home-brand-card, .store-category-link):hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 32px rgba(15, 35, 65, .12);
    }

    body :is(a, button, input[type="submit"], input[type="button"], [role="button"]):not(:disabled):active {
        transform: translateY(0) scale(.98);
        transition-duration: .14s;
        transition-timing-function: cubic-bezier(.4, 0, .2, 1);
    }
}

body :is(input, select, textarea) {
    transition:
        border-color .26s cubic-bezier(.22, 1, .36, 1),
        box-shadow .26s cubic-bezier(.22, 1, .36, 1),
        background-color .26s cubic-bezier(.22, 1, .36, 1);
}

@media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto; }

    body main,
    .store-dd.is-open { animation: none; }

    body :is(a, button, input, select, textarea, [role="button"]) { transition-duration: .01ms; }

    body :is(button, input[type="submit"], input[type="button"], [role="button"]):hover,
    body :is(.store-product-card, .product-card, .st-product-card, .home-product-card, .home-category-card, .home-brand-card, .store-category-link):hover,
    body :is(a, button, input[type="submit"], input[type="button"], [role="button"]):active { transform: none; }
}

/* ===== MOBILE APP-STYLE HEADER + BOTTOM NAV (<=768px only) ===== */
.store-search-toggle,
.store-bottom-nav,
.store-m-theme { display: none; }

@media (max-width: 768px) {
    body { padding-bottom: calc(68px + env(safe-area-inset-bottom, 0px)); }

    .frontend-header#storeHeader .store-topline { display: none; }

    .frontend-header#storeHeader .store-header-main {
        display: grid;
        grid-template-areas:
            "menu brand searchbtn actions"
            "search search search search";
        grid-template-columns: 40px minmax(0, 1fr) auto auto;
        align-items: center;
        gap: 6px;
        padding: 8px 0;
    }

    .frontend-header#storeHeader .store-mobile-btn {
        grid-area: menu;
        width: 40px; height: 40px;
        border: 0; background: transparent; color: #fff;
    }

    .frontend-header#storeHeader .store-brand {
        grid-area: brand;
        justify-self: start;
        width: 150px; max-width: 100%; height: 44px;
        margin: 4px 0 0;
    }
    .frontend-header#storeHeader .store-brand-logo {
        object-position: center 42%;
        transform: scale(1.4);
        transform-origin: center;
    }

    .frontend-header#storeHeader .store-search-toggle {
        grid-area: searchbtn;
        display: flex; align-items: center; justify-content: center;
        width: 40px; height: 40px;
        border: 0; background: transparent; color: #fff; cursor: pointer;
    }
    .frontend-header#storeHeader .store-search-toggle .store-ico { width: 24px; height: 24px; }

    /* Search bar hidden until icon is tapped */
    .frontend-header#storeHeader .store-header-main .store-search {
        grid-area: search;
        display: none;
        margin: 2px 0 0;
    }
    .frontend-header#storeHeader.is-search-open .store-header-main .store-search { display: block; }

    /* Top actions: only Account + Cart (Wishlist goes to bottom bar) */
    .frontend-header#storeHeader .store-actions { grid-area: actions; gap: 0; }
    .frontend-header#storeHeader .store-actions a[aria-label="Wishlist"] { display: none; }
    .frontend-header#storeHeader .store-act {
        flex: 0 0 40px; width: 40px; height: 40px; min-width: 0; padding: 8px;
    }
    .frontend-header#storeHeader .store-act .store-ico { width: 24px; height: 24px; }
    .frontend-header#storeHeader .store-count { top: 0; right: 0; }

    /* Theme toggle moves into the drawer */
    .frontend-header#storeHeader .store-theme { display: none; }
    .frontend-header#storeHeader .store-m-theme { display: flex; }

    .store-drawer { max-height: calc(100dvh - 58px - 68px); }

    /* Bottom navigation */
    .store-bottom-nav {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        position: fixed; left: 0; right: 0; bottom: 0; z-index: 999;
        padding: 6px 0 calc(6px + env(safe-area-inset-bottom, 0px));
        background: #fff;
        border-top: 1px solid #e3e9f0;
        box-shadow: 0 -4px 16px rgba(10, 26, 51, .1);
        font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
    }
    .store-bottom-nav .store-bn-item {
        position: relative;
        display: flex; flex-direction: column; align-items: center; gap: 3px;
        padding: 4px 2px;
        color: #142033; font-size: 12px; font-weight: 500;
        text-decoration: none;
        -webkit-tap-highlight-color: transparent;
    }
    .store-bottom-nav .store-bn-item .store-ico { width: 24px; height: 24px; }
    .store-bottom-nav .store-bn-item.is-active { color: #1572e8; }
    .store-bottom-nav .store-count {
        top: -3px; right: calc(50% - 22px);
        min-width: 17px; height: 17px;
        background: #e53935; border-color: #fff; font-size: 10px;
    }

    body.store-dark-mode .store-bottom-nav { background: #0c1424; border-color: #243249; }
    body.store-dark-mode .store-bottom-nav .store-bn-item { color: #e6edf7; }
    body.store-dark-mode .store-bottom-nav .store-bn-item.is-active { color: #8fc1ff; }
    body.store-dark-mode .store-bottom-nav .store-count { border-color: #0c1424; }
}
/* WhatsApp button: keep it above mobile bottom navigation */
@media (max-width: 768px) {

    .whatsapp-float,
    .whatsapp-float-btn,
    .whatsapp-button,
    .whatsapp-chat,
    #whatsapp-float,
    #whatsapp-button {
        bottom: calc(82px + env(safe-area-inset-bottom, 0px)) !important;
        right: 14px !important;
        z-index: 998 !important;
    }

    .store-bottom-nav {
        z-index: 999 !important;
    }
}
/* MOBILE: WhatsApp ko Cart ke upar shift karo */
@media (max-width: 768px) {

    .store-bottom-nav {
        display: grid !important;
        grid-template-columns: repeat(5, 1fr) !important;
        z-index: 1000 !important;
    }

    .whatsapp-float,
    .whatsapp-float-btn,
    .whatsapp-button,
    .whatsapp-chat,
    #whatsapp-float,
    #whatsapp-button {
        position: fixed !important;
        right: 14px !important;
        bottom: calc(90px + env(safe-area-inset-bottom, 0px)) !important;
        z-index: 999 !important;
    }
}
/* WhatsApp Contact Us Style - Mobile */
@media (max-width: 600px) {

    .home-whatsapp,
    .home-whatsapp-button,
    .whatsapp-contact,
    .whatsapp-float {

        position: fixed !important;

        right: 14px !important;

        /* Bottom navigation se upar */
        bottom: calc(90px + env(safe-area-inset-bottom, 0px)) !important;

        width: auto !important;
        height: 54px !important;
        min-width: 54px !important;
        min-height: 54px !important;

        padding: 0 20px !important;

        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 10px !important;

        border-radius: 50px !important;

        background: #16a765 !important;
        color: #ffffff !important;

        box-shadow: 0 8px 22px rgba(22, 167, 101, .30) !important;

        z-index: 998 !important;
        box-sizing: border-box !important;
    }

    .home-whatsapp svg,
    .home-whatsapp-button svg,
    .whatsapp-contact svg,
    .whatsapp-float svg {
        width: 25px !important;
        height: 25px !important;
        flex-shrink: 0;
    }

    .home-whatsapp::after,
    .home-whatsapp-button::after,
    .whatsapp-contact::after,
    .whatsapp-float::after {
        content: "WhatsApp";
        font-size: 14px;
        font-weight: 800;
        white-space: nowrap;
    }

    .store-bottom-nav {
        z-index: 1000 !important;
    }
}
/* MOBILE BOTTOM NAVIGATION */
@media (max-width: 768px) {

    body {
        padding-bottom: calc(76px + env(safe-area-inset-bottom, 0px));
    }

    .store-bottom-nav {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1000;
    }

    /* WhatsApp floating button */
    .whatsapp-float,
    .whatsapp-float-btn,
    .whatsapp-button,
    .whatsapp-chat,
    #whatsapp-float,
    #whatsapp-button {
        position: fixed !important;
        right: 14px !important;
        bottom: calc(88px + env(safe-area-inset-bottom, 0px)) !important;
        z-index: 999 !important;
    }
}
/* WhatsApp Floating Button */
.whatsapp-float,
.whatsapp-float-btn,
.whatsapp-button,
#whatsapp-float {
    position: fixed !important;
    right: 16px !important;
    bottom: 90px !important;
    z-index: 998 !important;
    display: flex !important;
    align-items: center;
    justify-content: center;
}

/* Mobile Bottom Navigation */
@media (max-width: 768px) {

    body {
        padding-bottom: 85px !important;
    }

    .store-bottom-nav {
        position: fixed !important;
        left: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        z-index: 1000 !important;
        display: grid !important;
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }

    .store-bottom-nav a {
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    /* WhatsApp icon stays above bottom navigation */
    .whatsapp-float,
    .whatsapp-float-btn,
    .whatsapp-button,
    #whatsapp-float {
        right: 14px !important;
        bottom: calc(85px + env(safe-area-inset-bottom, 0px)) !important;
    }
}

@media (max-width: 768px) {
    .store-bottom-nav {
        position: fixed !important;
        bottom: 0 !important;
        left: 0 !important;
        right: 0 !important;
        z-index: 1000 !important;
        grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    }
}
/* Prevent accidental mobile zoom */
html,
body {
    touch-action: pan-x pan-y;
    -webkit-text-size-adjust: 100%;
}

.home-page {
    touch-action: pan-y;
}

/* Prevent double-tap zoom on buttons and links */
button,
a {
    touch-action: manipulation;
}
/* LOGOUT BUTTON - RED */
.frontend-header .logout-btn,
.frontend-header a[href*="logout"],
.frontend-header button.logout-btn {
    color: #dc2626 !important;
}

.frontend-header .logout-btn svg,
.frontend-header a[href*="logout"] svg {
    stroke: #dc2626 !important;
}

.frontend-header .logout-btn:hover,
.frontend-header a[href*="logout"]:hover {
    color: #b91c1c !important;
    background: #fee2e2 !important;
}
/* MOBILE DARK MODE - REMOVE EXTRA CARD BACKGROUND */
@media (max-width: 768px) {

    body.store-dark-mode .frontend-header .store-act {
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
    }

    body.store-dark-mode .frontend-header .store-act::before,
    body.store-dark-mode .frontend-header .store-act::after {
        display: none !important;
    }


}
/* MOBILE: HIDE ACCOUNT, WISHLIST & CART */
@media screen and (max-width: 768px) {

    .frontend-header .store-account,
    .frontend-header .store-wishlist,
    .frontend-header .store-cart {
        display: none !important;
    }

}
/* HEADER LOGO - DESKTOP */
.store-logo img,
.store-logo-image {
    display: block;
    width: 150px;
    height: 150px;
    max-width: 100%;
    object-fit: contain;
    object-position: center;
}

/* TABLET */
@media (max-width: 1000px) {
    .store-logo img,
    .store-logo-image {
        width: 125px;
        height: 125px;
    }
}

/* MOBILE */
@media (max-width: 768px) {
    .store-logo img,
    .store-logo-image {
        width: 115px;
        height: 115px;

    }
}
@media (max-width: 768px) {

    .store-header-main {
        padding-top: 12px;
        padding-bottom: 12px;
    }

    .store-header-main .frontend-header-container {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .store-logo {
        display: flex;
        align-items: center;
        margin-top: 8px;
        flex-shrink: 0;
    }

}
@media (max-width: 768px) {
    .store-logo {
        margin-top: -10px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .store-logo img {
        display: block;
        margin: 0 auto;
        object-fit: contain;
    }
}
@media (max-width: 768px) {
    .store-logo img {
        width: 150px;
        height: 44px;
        object-fit: contain;
        display: block;
        margin: -10px auto 0;
    }
}
@media (max-width: 768px) {
    .store-logo img {
        width: 190px;
        height: 65px;
        object-fit: contain;
        display: block;
        margin: -10px auto 0;
    }
}
@media (max-width: 768px) {
    .store-header-main .frontend-header-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .store-logo {
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0;
        flex: 1;
        min-width: 0;
    }

    .store-logo img {
        width: 170px;
        max-width: 100%;
        height: 65px;
        object-fit: contain;
    }
}
@media (max-width: 768px) {
    .store-logo {
        display: flex;
        align-items: center;
        margin-top: 15px;
    }

    .store-logo img {
        width: 190px;
        max-width: 100%;
        height: 75px;
        object-fit: contain;
        margin-top: 0;
    }
}
@media screen and (max-width: 768px) {
    .store-logo img {
        width: 200px !important;
        height: 80px !important;
        max-width: none !important;
        object-fit: contain !important;
        margin-top: 20px !important;
        transform: translateY(10px) !important;
    }
}

@media (max-width: 768px) {
    .frontend-header#storeHeader .store-logo {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin-top: 15px !important;
    }

    .frontend-header#storeHeader .store-logo img {
        width: 190px !important;
        max-width: 100% !important;
        height: 75px !important;
        object-fit: contain !important;
        margin: 0 !important;
    }
}

@media (min-width: 1141px) and (max-width: 1320px) {
    .frontend-header .store-nav-inner { gap: 0; }
    .frontend-header .store-category-btn { gap: 3px; padding-right: 4px; padding-left: 4px; font-size: 12px; }
    .frontend-header .store-cat-btn { padding-right: 10px; padding-left: 10px; font-size: 13px; }
    .frontend-header .store-nav-inner > a[href*="build-pc.php"] { display: none; }
    .frontend-header .store-sell-wrap { margin-left: auto; }
}

@media (min-width: 641px) and (max-width: 1140px) {
    .frontend-header .store-nav { display: block !important; }
    .frontend-header .store-mobile-btn { display: none !important; }

    .frontend-header .store-header-main {
        display: grid;
        grid-template-areas: "brand search actions theme";
        grid-template-columns: minmax(125px, 165px) minmax(0, 1fr) auto 38px;
        gap: 10px;
        padding: 10px 0;
    }

    .frontend-header .store-brand {
        grid-area: brand;
        width: 100%;
        height: 58px;
    }

    .frontend-header .store-search {
        grid-area: search;
        width: 100%;
        min-width: 0;
        max-width: none;
        margin: 0;
    }

    .frontend-header .store-actions { grid-area: actions; }
    .frontend-header .store-theme { grid-area: theme; }
    .frontend-header .store-nav-inner { min-height: 50px; gap: 6px; }
    .frontend-header .store-category-wrap { display: none; }
    .frontend-header .store-nav-link { padding: 0 12px; font-size: 14px; }
    .frontend-header .store-sell-wrap { margin-left: auto; }
    .frontend-header .store-sell-btn { height: 40px; padding: 0 12px; font-size: 13px; }
    .frontend-header .store-mega.is-open { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .frontend-header .store-promo { display: none; }
    .frontend-header .store-mega-col:nth-child(4) { border-right: 0; }
}

/* CART PRODUCT CLICKABLE IMAGE AND TITLE */

.store-cart-product-link {
    color: inherit;
    text-decoration: none;
    cursor: pointer;
}

.store-cart-product-link:hover {
    color: #0866f5;
}

.store-cart-row-name .store-cart-product-link {
    display: inline-block;
    transition: color 0.2s ease;
}

.store-cart-row-image .store-cart-product-link {
    display: flex;
    width: 100%;
    height: 100%;
    align-items: center;
    justify-content: center;
}

.store-cart-row-image .store-cart-product-link img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

</style>

<header class="frontend-header" id="storeHeader">

    <div class="store-topline">
        <div class="frontend-header-container store-topline-inner">
            <div class="store-topline-group store-topline-left">
                <span class="store-topline-item">
                    <svg class="store-ico"><use href="#i-shield"/></svg> Trusted Tech Store
                </span>
                <span class="store-topline-item">Genuine Products</span>
                <span class="store-topline-item">Best Prices</span>
            </div>
            <div class="store-topline-group store-topline-right">
                <a class="store-topline-item" href="tel:<?= $e($storeContactOptions[0]['tel']) ?>">
                    <svg class="store-ico"><use href="#i-phone"/></svg> Mohsin: <?= $e($storeContactOptions[0]['display']) ?>
                </a>
                <a class="store-topline-item" href="tel:<?= $e($storeContactOptions[1]['tel']) ?>">
                    <svg class="store-ico"><use href="#i-phone"/></svg> Pervez: <?= $e($storeContactOptions[1]['display']) ?>
                </a>
                <a class="store-topline-item" href="<?= $e($aboutUrl) ?>">
                    <svg class="store-ico"><use href="#i-info"/></svg> About Us
                </a>
                <a class="store-topline-item" href="<?= $e($contactUrl) ?>">
                    <svg class="store-ico"><use href="#i-headset"/></svg> Contact Us
                </a>
            </div>
        </div>
    </div>

    <div class="frontend-header-container">
        <div class="store-header-main">

            <button
                type="button"
                class="store-mobile-btn"
                id="storeMobileBtn"
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="storeDrawer"
            >
                <svg class="store-ico i-menu" style="width:24px;height:24px"><use href="#i-menu"/></svg>
                <svg class="store-ico i-x" style="width:24px;height:24px"><use href="#i-x"/></svg>
            </button>

            <div class="store-brand">
                <a href="<?= $e($homeUrl) ?>" aria-label="Suri's Tech Home">
                    <img
                        class="store-brand-logo"
                        src="<?= $e($logoUrl) ?>"
                        alt="Suri's Tech"
                        width="140"
                        height="85"
                        fetchpriority="high"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                    >
                    <span style="display:none;font-size:22px;font-weight:800;color:#1572e8;white-space:nowrap;">
                        SURI'S TECH
                    </span>
                </a>
            </div>

            <!-- Mobile only: search icon -->
            <button type="button" class="store-search-toggle" id="storeSearchToggle"
                    aria-label="Search products" aria-expanded="false">
                <svg class="store-ico"><use href="#i-search"/></svg>
            </button>

            <div class="store-search">
                <form class="store-search-form" action="<?= $e($shopUrl) ?>" method="GET" role="search">
                    <span class="store-search-icon" aria-hidden="true">
                        <svg class="store-ico"><use href="#i-search"/></svg>
                    </span>

                    <input
                        type="search"
                        name="q"
                        value="<?= $e($searchValue) ?>"
                        placeholder="Search laptops, components, accessories..."
                        aria-label="Search products"
                        aria-autocomplete="list"
                        aria-controls="storeSearchSuggestions"
                        aria-expanded="false"
                        autocomplete="off"
                    >

                    <button type="submit">Search</button>
                </form>

                <div
                    class="store-search-suggestions"
                    id="storeSearchSuggestions"
                    role="listbox"
                    aria-label="Product suggestions"
                    data-endpoint="<?= $e($storeBase . '/products/search-suggestions.php') ?>"
                    hidden
                ></div>
            </div>

            <div class="store-actions">
                <a class="store-act" href="<?= $e($accountUrl) ?>" aria-label="Account">
                    <svg class="store-ico"><use href="#i-user"/></svg>
                    <span class="lbl">Account</span>
                    <small><?= $isLoggedIn ? 'View profile' : 'Sign In / Register' ?></small>
                </a>

                <a class="store-act" href="<?= $e($wishlistUrl) ?>" aria-label="Wishlist">
                    <svg class="store-ico"><use href="#i-heart"/></svg>
                    <span class="lbl">Wishlist</span>
                    <?php if ($wishlistCount > 0): ?>
                        <span class="store-count"><?= $wishlistCount ?></span>
                    <?php endif; ?>
                </a>

                <a class="store-act" href="<?= $e($cartAccessUrl) ?>" aria-label="Shopping cart">
                    <svg class="store-ico"><use href="#i-cart"/></svg>
                    <span class="lbl">Cart</span>
                    <?php if ($cartCount > 0): ?>
                        <span class="store-count"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <button
                type="button"
                class="store-theme"
                id="storeThemeToggle"
                aria-label="Toggle dark mode"
                title="Toggle dark mode"
            >
                <span class="sun"><svg class="store-ico"><use href="#i-sun"/></svg></span>
                <span class="moon"><svg class="store-ico"><use href="#i-moon"/></svg></span>
            </button>

        </div>
    </div>

    <!-- Desktop navigation -->
    <nav class="store-nav" aria-label="Main navigation">
        <div class="frontend-header-container store-nav-inner">

            <a class="store-nav-link<?= storeNavActive($currentScript, $homeUrl) ?>" href="<?= $e($homeUrl) ?>">Home</a>

            <div class="store-cat-wrap" id="storeCatWrap">
                <button
                    type="button"
                    class="store-cat-btn"
                    id="storeCatBtn"
                    aria-expanded="false"
                    aria-controls="storeMega"
                >
                    <svg class="store-ico" style="width:22px;height:22px"><use href="#i-menu"/></svg>
                    Products
                    <svg class="store-ico"><use href="#i-down"/></svg>
                </button>
            </div>

            <div class="store-dd store-mega" id="storeMega">
                <?php foreach ($megaColumns as $column): ?>
                    <div class="store-mega-col">
                        <h4>
                            <svg class="store-ico"><use href="#<?= $e($column['icon']) ?>"/></svg>
                            <?= $e($column['title']) ?>
                        </h4>
                        <?php foreach ($column['links'] as $link): ?>
                            <a class="store-mega-link" href="<?= $e($shopLink($link[1])) ?>">
                                <?= $e($link[0]) ?>
                                <svg class="store-ico"><use href="#i-right"/></svg>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>

                <div class="store-mega-col">
                    <h4>
                        <svg class="store-ico"><use href="#i-star"/></svg>
                        Explore Suris Tech
                    </h4>

                    <div class="store-build-card">
                        <strong>
                            <svg class="store-ico"><use href="#i-chip"/></svg>
                            Build Your Own PC
                        </strong>
                        <p>Choose components, build your dream machine.</p>
                        <a href="<?= $e($buildPcUrl) ?>">
                            Build Your PC
                            <svg class="store-ico"><use href="#i-arrow"/></svg>
                        </a>
                    </div>

                    <?php foreach ($exploreLinks as $link): ?>
                        <a class="store-mega-link" href="<?= $e($exploreLink($link[1])) ?>">
                            <span>
                                <svg class="store-ico <?= $e($link[3]) ?>"><use href="#<?= $e($link[2]) ?>"/></svg>
                                <?= $e($link[0]) ?>
                            </span>
                            <svg class="store-ico"><use href="#i-right"/></svg>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="store-promo">
                    <svg class="store-ico "><use href="#i-laptop"/></svg>
                    <h5 class="text-white">Power<br>Your Passion</h5>
                    <p>Latest laptops &amp; PCs. Best prices. Trusted by gamers &amp; creators.</p>
                    <a href="<?= $e($shopUrl) ?>">
                        Shop Now
                        <svg class="store-ico"><use href="#i-arrow"/></svg>
                    </a>
                </div>
            </div>

            <?php foreach ($quickCategoryMenus as $menu): ?>
                <div class="store-category-wrap" id="storeCategoryWrap-<?= $e($menu['key']) ?>">
                    <button
                        type="button"
                        class="store-nav-link store-nav-quick-link store-category-btn"
                        aria-expanded="false"
                        aria-controls="storeCategoryPanel-<?= $e($menu['key']) ?>"
                    >
                        <?= $e($menu['label']) ?>
                        <svg class="store-ico"><use href="#i-down"/></svg>
                    </button>
                    <div class="store-dd store-category-dropdown" id="storeCategoryPanel-<?= $e($menu['key']) ?>">
                        <?php foreach ($menu['links'] as $link): ?>
                            <?php
                            $linkData = $quickMenuLinkData($link);
                            ?>
                            <a class="store-mega-link" href="<?= $e($linkData['href']) ?>">
                                <?= $e($linkData['label']) ?>
                                <svg class="store-ico"><use href="#i-right"/></svg>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <a class="store-nav-link<?= storeNavActive($currentScript, $buildPcUrl) ?>" href="<?= $e($buildPcUrl) ?>">
                <svg class="store-ico"><use href="#i-monitor"/></svg>
                Build Your PC
            </a>

            <div class="store-sell-wrap" id="storeSellWrap">
                <button
                    type="button"
                    class="store-sell-btn"
                    id="storeSellBtn"
                    aria-expanded="false"
                    aria-controls="storeSellDropdown"
                >
                    <svg class="store-ico"><use href="#i-laptop"/></svg>
                    Sell Your Device
                    <svg class="store-ico"><use href="#i-down"/></svg>
                </button>

                <div class="store-dd store-sell-dd" id="storeSellDropdown">
                <a class="store-dd-item" href="<?= $e($sellDeviceUrl) ?>">
                        <span class="store-dd-icon"><svg class="store-ico" style="width:24px;height:24px"><use href="#i-laptop"/></svg></span>
                        <span>
                            <strong>Sell Your Laptop / PC</strong>
                            <small>Get the best value for your device</small>
                        </span>
                        <svg class="store-ico chev"><use href="#i-right"/></svg>
                    </a>

                    <?php if ($isLoggedIn): ?>
                        <a class="store-dd-item" href="<?= $e($myDeviceRequestsUrl) ?>">
                            <span class="store-dd-icon"><svg class="store-ico" style="width:24px;height:24px"><use href="#i-doc"/></svg></span>
                            <span>
                                <strong>My Device Requests</strong>
                                <small>Track your request status</small>
                            </span>
                            <svg class="store-ico chev"><use href="#i-right"/></svg>
                        </a>
                    <?php else: ?>
                        <a class="store-dd-item guest-tracking-link" href="<?= $e($sellDeviceUrl) ?>">
                            <span class="store-dd-icon"><svg class="store-ico" style="width:24px;height:24px"><use href="#i-doc"/></svg></span>
                            <span>
                                <strong>Sell a Device as Guest</strong>
                                <small>Submit without an account</small>
                            </span>
                            <svg class="store-ico chev"><use href="#i-right"/></svg>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </nav>

    <!-- Mobile drawer (drill-down panels) -->
    <div class="store-drawer" id="storeDrawer">

        <div class="store-m-panel is-active" data-panel="main">
            <div class="store-m-quick" aria-label="Account and shopping shortcuts">
                <a href="<?= $e($isLoggedIn ? $accountUrl : $loginUrl) ?>">
                    <svg class="store-ico"><use href="#i-user"/></svg>
                    <span><?= $isLoggedIn ? 'Account' : 'Sign in' ?></span>
                </a>
                <a href="<?= $e($wishlistUrl) ?>">
                    <svg class="store-ico"><use href="#i-heart"/></svg>
                    <span>Wishlist</span>
                    <?php if ($wishlistCount > 0): ?><span class="store-count"><?= $wishlistCount ?></span><?php endif; ?>
                </a>
                <a href="<?= $e($cartAccessUrl) ?>">
                    <svg class="store-ico"><use href="#i-cart"/></svg>
                    <span>Cart</span>
                    <?php if ($cartCount > 0): ?><span class="store-count"><?= $cartCount ?></span><?php endif; ?>
                </a>
            </div>
            <a class="store-m-item" href="<?= $e($homeUrl) ?>">
                <svg class="store-ico"><use href="#i-home"/></svg> Home
            </a>
            <button type="button" class="store-m-item" data-open-panel="cat">
                <svg class="store-ico"><use href="#i-grid"/></svg> Shop by Category
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </button>
            <a class="store-m-item" href="<?= $e($shopUrl) ?>">
                <svg class="store-ico"><use href="#i-bag"/></svg> Shop All Products
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </a>
            <a class="store-m-item" href="<?= $e($buildPcUrl) ?>">
                <svg class="store-ico"><use href="#i-monitor"/></svg> Build Your PC
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </a>
            <button type="button" class="store-m-item" data-open-panel="sell">
                <svg class="store-ico"><use href="#i-laptop"/></svg> Sell Your Device
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </button>
            <a class="store-m-item" href="<?= $e($aboutUrl) ?>">
                <svg class="store-ico"><use href="#i-info"/></svg> About Us
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </a>
            <a class="store-m-item" href="<?= $e($contactUrl) ?>">
                <svg class="store-ico"><use href="#i-mail"/></svg> Contact
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </a>
            <a class="store-m-item is-new" href="<?= $e($exploreLink('new')) ?>">
                <svg class="store-ico c-green"><use href="#i-tag"/></svg> New
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </a>
            <a class="store-m-item is-used" href="<?= $e($exploreLink('used')) ?>">
                <svg class="store-ico c-orange"><use href="#i-tag"/></svg> Used
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </a>
            <a class="store-m-item is-refurb" href="<?= $e($exploreLink('refurbished')) ?>">
                <svg class="store-ico c-indigo"><use href="#i-tag"/></svg> Refurbished
                <svg class="store-ico chev"><use href="#i-right"/></svg>
            </a>

            <!-- Mobile only: dark / light mode -->
            <button type="button" class="store-m-item store-m-theme" id="storeDrawerTheme">
                <svg class="store-ico"><use href="#i-moon"/></svg> Dark / Light Mode
            </button>

<!-- Premium Mobile Contact Card -->
<div class="store-mobile-contact">

    <div class="store-contact-heading">
        <div>
            <span class="store-contact-eyebrow">WE ARE HERE TO HELP</span>
            <h3>Need Help?</h3>
            <p>Talk to our support team</p>
        </div>
        <span class="store-contact-heading-icon">
            <svg class="store-ico"><use href="#i-headset"/></svg>
        </span>
    </div>

    <div class="store-contact-person">
        <div class="store-contact-person-info">
            <span class="store-contact-avatar">
                <svg class="store-ico"><use href="#i-user"/></svg>
            </span>
            <div>
                <strong>Mohsin Suri</strong>
                <small>Customer Support</small>
            </div>
        </div>

        <div class="store-contact-actions">
            <a href="tel:+923297379333" class="store-contact-call">
                <svg class="store-ico"><use href="#i-phone"/></svg>
                Call
            </a>
            <a href="https://wa.me/923297379333?text=Hello%20Mohsin%20Suri%2C%20I%20need%20help%20with%20a%20product%20or%20order."
               class="store-contact-wa" target="_blank" rel="noopener noreferrer">
                WhatsApp
            </a>
        </div>
    </div>

    <div class="store-contact-person">
        <div class="store-contact-person-info">
            <span class="store-contact-avatar">
                <svg class="store-ico"><use href="#i-user"/></svg>
            </span>
            <div>
                <strong>Pervez Suri</strong>
                <small>Customer Support</small>
            </div>
        </div>

        <div class="store-contact-actions">
            <a href="tel:+923352588831" class="store-contact-call">
                <svg class="store-ico"><use href="#i-phone"/></svg>
                Call
            </a>
            <a href="https://wa.me/923352588831?text=Hello%20Pervez%20Suri%2C%20I%20need%20help%20with%20a%20product%20or%20order."
               class="store-contact-wa" target="_blank" rel="noopener noreferrer">
                WhatsApp
            </a>
        </div>
    </div>

    <a href="<?= $e($contactUrl) ?>" class="store-contact-email">
        <svg class="store-ico"><use href="#i-mail"/></svg>
        <span>Send us a message</span>
        <svg class="store-ico store-contact-arrow"><use href="#i-right"/></svg>
    </a>

    <div class="store-contact-location">
        <svg class="store-ico"><use href="#i-map-pin"/></svg>
        <div>
            <strong>Visit Our Store</strong>
       <p>Sassi Arcade, 1st Floor, Shop No. 70, Karachi, Pakistan, 75500</p>
         <a href="https://www.google.com/maps/search/?api=1&query=Sassi+Arcade+1st+Floor+Shop+No+70+Karachi+Pakistan+75500"
   target="_blank"
   rel="noopener noreferrer">
    Get Directions →
</a>
        </div>
    </div>
</div>

</div> <!-- CLOSE MAIN MOBILE PANEL -->

<div class="store-m-panel" data-panel="cat">
            <button type="button" class="store-m-head" data-back>
                <svg class="store-ico"><use href="#i-back"/></svg> Shop by Category
            </button>

            <div class="store-m-section-label">Categories</div>
            <?php foreach ($quickCategoryMenus as $menu): ?>
                <button
                    type="button"
                    class="store-m-item"
                    data-open-panel="quick-<?= $e($menu['key']) ?>"
                >
                    <?= $e($menu['label']) ?>
                    <svg class="store-ico chev"><use href="#i-right"/></svg>
                </button>
            <?php endforeach; ?>

            <div class="store-m-section-label">Product collections</div>
            <?php foreach ($megaColumns as $column): ?>
                <button type="button" class="store-m-item" data-open-panel="<?= $e($column['key']) ?>">
                    <svg class="store-ico"><use href="#<?= $e($column['icon']) ?>"/></svg>
                    <?= $e($column['title']) ?>
                    <svg class="store-ico chev"><use href="#i-right"/></svg>
                </button>
            <?php endforeach; ?>

            <?php foreach ($exploreLinks as $link): ?>
                <a class="store-m-item" href="<?= $e($exploreLink($link[1])) ?>">
                    <svg class="store-ico <?= $e($link[3]) ?>"><use href="#<?= $e($link[2]) ?>"/></svg>
                    <?= $e($link[0] === 'Shop All Products' ? 'All Products' : $link[0]) ?>
                    <svg class="store-ico chev"><use href="#i-right"/></svg>
                </a>
            <?php endforeach; ?>
        </div>

        <?php foreach ($megaColumns as $column): ?>
            <div class="store-m-panel" data-panel="<?= $e($column['key']) ?>">
                <button type="button" class="store-m-head" data-back>
                    <svg class="store-ico"><use href="#i-back"/></svg> <?= $e($column['title']) ?>
                </button>
                <?php foreach ($column['links'] as $link): ?>
                    <a class="store-m-item" href="<?= $e($shopLink($link[1])) ?>">
                        <?= $e($link[0]) ?>
                        <svg class="store-ico chev"><use href="#i-right"/></svg>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <?php foreach ($quickCategoryMenus as $menu): ?>
            <div class="store-m-panel" data-panel="quick-<?= $e($menu['key']) ?>">
                <button type="button" class="store-m-head" data-back>
                    <svg class="store-ico"><use href="#i-back"/></svg> <?= $e($menu['label']) ?>
                </button>
                <?php foreach ($menu['links'] as $link): ?>
                    <?php $linkData = $quickMenuLinkData($link); ?>
                    <a class="store-m-item" href="<?= $e($linkData['href']) ?>">
                        <?= $e($linkData['label']) ?>
                        <svg class="store-ico chev"><use href="#i-right"/></svg>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

<div class="store-m-panel" data-panel="sell">

    <button type="button" class="store-m-head" data-back>
        <svg class="store-ico"><use href="#i-back"/></svg>
        Sell Your Device
    </button>

    <!-- Sell Device: Available for Everyone -->
    <a class="store-m-item" href="<?= $e($sellDeviceUrl) ?>">
        <svg class="store-ico"><use href="#i-laptop"/></svg>
        <span>
            Sell Your Laptop / PC
            <small>Get the best value for your device</small>
        </span>
        <svg class="store-ico chev"><use href="#i-right"/></svg>
    </a>

    <?php if ($isLoggedIn): ?>

        <!-- Logged-in User Tracking -->
        <a class="store-m-item" href="<?= $e($myDeviceRequestsUrl) ?>">
            <svg class="store-ico"><use href="#i-doc"/></svg>
            <span>
                My Device Requests
                <small>Track your request status</small>
            </span>
            <svg class="store-ico chev"><use href="#i-right"/></svg>
        </a>

    <?php else: ?>

        <!-- Guest User Sale -->
        <a class="store-m-item guest-tracking-link" href="<?= $e($sellDeviceUrl) ?>">
            <svg class="store-ico"><use href="#i-doc"/></svg>
            <span>
                <strong>Sell a Device as Guest</strong>
                <small>Submit your device without login</small>
            </span>
            <svg class="store-ico chev"><use href="#i-right"/></svg>
        </a>

    <?php endif; ?>

</div>

    </div>
</header>
<div id="storeHeaderSpacer" aria-hidden="true"></div>

<script>
(function () {
    var savedTrackingUrl = '';

    try {
        savedTrackingUrl = localStorage.getItem('sellDeviceTrackingUrl') || '';
    } catch (error) {
        savedTrackingUrl = '';
    }

    var isValidTrackingUrl = /^\/E-commerce-store\/my-device-requests\.php\?token=[a-f0-9]{64}$/i.test(savedTrackingUrl);

    document.querySelectorAll('.guest-tracking-link').forEach(function (link) {
        var title = link.querySelector('strong');
        var description = link.querySelector('small');

        if (isValidTrackingUrl) {
            link.href = savedTrackingUrl;
            if (title) title.textContent = 'Track Guest Request';
            if (description) description.textContent = 'View your latest request status';
        }
    });
})();
</script>

<!-- Mobile bottom navigation (shown <=768px only) -->
<nav class="store-bottom-nav" aria-label="Mobile navigation">
    <a class="store-bn-item<?= storeNavActive($currentScript, $homeUrl) ?>" href="<?= $e($homeUrl) ?>">
        <svg class="store-ico"><use href="#i-home"/></svg><span>Home</span>
    </a>
    <a class="store-bn-item" href="<?= $e($accountUrl) ?>">
        <svg class="store-ico"><use href="#i-user"/></svg><span>Account</span>
    </a>
    <a class="store-bn-item<?= storeNavActive($currentScript, $shopUrl) ?>" href="<?= $e($shopUrl) ?>">
        <svg class="store-ico"><use href="#i-bag"/></svg><span>Shop</span>
    </a>
    <a class="store-bn-item" href="<?= $e($wishlistUrl) ?>">
        <svg class="store-ico"><use href="#i-heart"/></svg><span>Wishlist</span>
        <?php if ($wishlistCount > 0): ?><span class="store-count"><?= $wishlistCount ?></span><?php endif; ?>
    </a>
    <a class="store-bn-item" href="<?= $e($cartAccessUrl) ?>" aria-label="Shopping cart">
        <svg class="store-ico"><use href="#i-cart"/></svg><span>Cart</span>
        <?php if ($cartCount > 0): ?><span class="store-count"><?= $cartCount ?></span><?php endif; ?>
    </a>
</nav>

<?php if (!$isLoggedIn): ?>
<div class="store-login-overlay<?= $showOtpPopup ? ' is-open' : '' ?>" id="storeLoginOverlay" aria-hidden="<?= $showOtpPopup ? 'false' : 'true' ?>">
    <section class="store-login-modal" role="dialog" aria-modal="true" aria-labelledby="storeLoginTitle">
        <button type="button" class="store-login-close" id="storeLoginClose" aria-label="Close">&times;</button>

        <?php if ($showOtpPopup): ?>
            <h2 class="store-login-title" id="storeLoginTitle">Verify your email</h2>
            <p class="store-login-subtitle">We sent a 6-digit login code to your email address. Enter it below to continue.</p>
            <?php if ($loginPopupError !== ''): ?><div class="store-login-alert"><?= $e($loginPopupError) ?></div><?php endif; ?>
            <?php if ($loginPopupSuccess !== ''): ?><div class="store-login-success"><?= $e($loginPopupSuccess) ?></div><?php endif; ?>
            <form class="store-login-form" action="<?= $e($storeBase) ?>/auth/verify-otp-check.php" method="POST">
                <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="Enter 6-digit OTP" aria-label="6-digit OTP" required>
                <button class="store-login-submit" type="submit">VERIFY OTP</button>
            </form>
            <p class="store-login-note"><a href="<?= $e($storeBase) ?>/auth/resend-otp.php">Resend OTP</a></p>
        <?php else: ?>
            <div class="store-auth-switch" id="storeAuthTabs" role="tablist" aria-label="Account access">
                <button type="button" class="store-auth-tab is-active" id="storeShowLogin" role="tab" aria-selected="true">Login</button>
                <button type="button" class="store-auth-tab" id="storeShowRegister" role="tab" aria-selected="false">Create Account</button>
            </div>

            <div id="storeLoginPanel">
                <h2 class="store-login-title" id="storeLoginTitle">Welcome to Suri's Tech</h2>
                <p class="store-login-subtitle">Sign in to continue shopping and manage your account.</p>
                <?php if ($loginPopupError !== ''): ?><div class="store-login-alert"><?= $e($loginPopupError) ?></div><?php endif; ?>
                <?php if ($loginPopupSuccess !== ''): ?><div class="store-login-success"><?= $e($loginPopupSuccess) ?></div><?php endif; ?>
                <a class="store-google-auth" href="<?= $e($storeBase) ?>/auth/google-start.php?tab=login">
                    <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                        <path fill="#4285F4" d="M43.6 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h11a9.4 9.4 0 0 1-4.1 6.2v5.1h6.7c3.9-3.6 6-8.9 6-15.3z"/>
                        <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.7-5.1c-1.8 1.2-4 2-6.8 2-5.2 0-9.6-3.5-11.2-8.2H5.9v5.2A20 20 0 0 0 24 44z"/>
                        <path fill="#FBBC05" d="M12.8 27.8a12 12 0 0 1 0-7.6V15H5.9a20 20 0 0 0 0 18z"/>
                        <path fill="#EA4335" d="M24 12.1c3 0 5.7 1 7.8 3.1l5.9-5.9C34.1 6 29.5 4 24 4A20 20 0 0 0 5.9 15l6.9 5.2c1.6-4.7 6-8.1 11.2-8.1z"/>
                    </svg>
                    <span>Continue with Google</span>
                </a>
                <div class="store-login-divider" aria-hidden="true">OR</div>
                <form class="store-login-form" action="<?= $e($storeBase) ?>/auth/login-check.php" method="POST">
                    <input type="hidden" name="redirect" value="<?= $e($loginPopupRedirect) ?>">
                    <input type="email" name="email" placeholder="Please enter your email" autocomplete="email" required>
                    <input type="password" name="password" placeholder="Please enter your password" autocomplete="current-password" required>
                    <p class="store-login-forgot"><a href="#" id="storeForgotPassword">Forgot password?</a></p>
                    <button class="store-login-submit" type="submit">LOGIN</button>
                </form>
                <p class="store-login-note">Don't have an account? <a href="<?= $e($registerUrl) ?>" id="storeInlineRegister">Create account</a></p>
            </div>

            <div id="storeForgotPanel" class="store-auth-hidden">
                <a class="store-login-back" href="#" id="storeForgotBack">&larr; Back to login</a>
                <h2 class="store-login-title">Reset your password</h2>
                <p class="store-login-subtitle">Enter the email for your customer account. We’ll send you a secure, one-time reset link.</p>
                <?php if ($loginPopupError !== ''): ?><div class="store-login-alert" role="alert"><?= $e($loginPopupError) ?></div><?php endif; ?>
                <?php if ($loginPopupSuccess !== ''): ?><div class="store-login-success" role="status"><?= $e($loginPopupSuccess) ?></div><?php endif; ?>
                <form class="store-login-form" action="<?= $e($storeBase) ?>/auth/forgot-password-process.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $e($passwordResetCsrf) ?>">
                    <input type="hidden" name="redirect" value="<?= $e($loginPopupRedirect) ?>">
                    <input type="email" name="email" placeholder="Enter your account email" autocomplete="email" required>
                    <button class="store-login-submit" type="submit">EMAIL RESET LINK</button>
                </form>
                <p class="store-login-note">For your security, we never email your current password.</p>
            </div>

            <div id="storeRegisterPanel" class="store-auth-hidden">
                <h2 class="store-login-title">Create your Suri's Tech account</h2>
                <p class="store-login-subtitle">Register to save your cart, wishlist and PC builds.</p>
                <?php if ($loginPopupError !== ''): ?><div class="store-login-alert"><?= $e($loginPopupError) ?></div><?php endif; ?>
                <a class="store-google-auth" href="<?= $e($storeBase) ?>/auth/google-start.php?tab=register">
                    <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                        <path fill="#4285F4" d="M43.6 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h11a9.4 9.4 0 0 1-4.1 6.2v5.1h6.7c3.9-3.6 6-8.9 6-15.3z"/>
                        <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.7-5.1c-1.8 1.2-4 2-6.8 2-5.2 0-9.6-3.5-11.2-8.2H5.9v5.2A20 20 0 0 0 24 44z"/>
                        <path fill="#FBBC05" d="M12.8 27.8a12 12 0 0 1 0-7.6V15H5.9a20 20 0 0 0 0 18z"/>
                        <path fill="#EA4335" d="M24 12.1c3 0 5.7 1 7.8 3.1l5.9-5.9C34.1 6 29.5 4 24 4A20 20 0 0 0 5.9 15l6.9 5.2c1.6-4.7 6-8.1 11.2-8.1z"/>
                    </svg>
                    <span>Continue with Google</span>
                </a>
                <div class="store-login-divider" aria-hidden="true">OR</div>
                <form class="store-login-form" action="<?= $e($storeBase) ?>/auth/register-process.php" method="POST" autocomplete="on">
                    <input type="hidden" name="redirect" value="<?= $e($loginPopupRedirect) ?>">
                    <div class="store-auth-grid">
                        <input class="store-auth-full" type="text" name="full_name" placeholder="Full name" autocomplete="name" maxlength="100" required>
                        <input class="store-auth-full" type="email" name="email" placeholder="Email address" autocomplete="email" maxlength="150" required>
                        <input class="store-auth-full" type="tel" name="phone" placeholder="Phone number (optional)" autocomplete="tel" maxlength="30">
                        <input type="password" name="password" placeholder="Create password" autocomplete="new-password" minlength="8" required>
                        <input type="password" name="confirm_password" placeholder="Confirm password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <button class="store-login-submit" type="submit">CREATE ACCOUNT</button>
                </form>
                <p class="store-login-note">Already have an account? <a href="<?= $e($loginUrl) ?>" id="storeInlineLogin">Login</a></p>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php endif; ?>

<div class="store-cart-overlay" id="storeCartOverlay" aria-hidden="true"></div>
<aside class="store-cart-drawer" id="storeCartDrawer" aria-label="Shopping cart" aria-hidden="true">
    <div class="store-cart-drawer-header">
        <h2>Shopping Cart</h2>
        <button type="button" class="store-cart-drawer-close" id="storeCartDrawerClose" aria-label="Close cart">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <div class="store-cart-drawer-items" id="storeCartDrawerItems">
        <div class="store-cart-drawer-loading">Loading cart...</div>
    </div>
    <div class="store-cart-drawer-footer" id="storeCartDrawerFooter" hidden>
        <div class="store-cart-subtotal">
            <strong>SubTotal</strong>
            <strong id="storeCartSubtotal">Rs. 0</strong>
        </div>
        <div class="store-cart-drawer-actions">
            <a href="<?= $e($cartUrl) ?>" class="store-cart-view">View Cart</a>
            <a href="<?= $e($storeBase . '/checkout/details.php') ?>" class="store-cart-checkout">Checkout</a>
        </div>
    </div>
</aside>

<style>
.store-cart-overlay{position:fixed;inset:0;background:rgba(15,23,42,.28);z-index:9990;opacity:0;visibility:hidden;transition:opacity .32s ease-in-out,visibility .32s ease-in-out}
.store-cart-overlay.is-open{opacity:1;visibility:visible}
.store-cart-drawer{position:fixed;z-index:9991;top:0;right:0;width:min(430px,92vw);height:100vh;height:100dvh;background:#fff;color:#0f172a;box-shadow:-12px 0 36px rgba(15,23,42,.18);transform:translateX(100%);transition:transform .38s cubic-bezier(.4,0,.2,1),box-shadow .38s ease-in-out;display:flex;flex-direction:column}
.store-cart-drawer.is-open{transform:translateX(0)}
.store-cart-drawer-header{height:86px;min-height:86px;padding:0 28px;border-bottom:1px solid #edf0f4;display:flex;align-items:center;justify-content:space-between}
.store-cart-drawer-header h2{font-size:22px;margin:0;font-weight:800}
.store-cart-drawer-close{width:42px;height:42px;border:0;background:transparent;color:#64748b;display:grid;place-items:center;cursor:pointer;transition:color .22s ease-in-out,transform .22s ease-in-out,background .22s ease-in-out;border-radius:50%}
.store-cart-drawer-close:hover{color:#0f172a;background:#f1f5f9;transform:rotate(90deg)}
.store-cart-drawer-close svg{width:27px;height:27px;fill:none;stroke:currentColor;stroke-width:1.8}
.store-cart-drawer-items{flex:1;overflow-y:auto}
.store-cart-drawer-loading,.store-cart-drawer-empty{padding:50px 24px;text-align:center;color:#64748b}
.store-cart-empty-icon{width:72px;height:72px;margin:0 auto 16px;border-radius:50%;background:#eff4fb;color:#102a63;display:grid;place-items:center}
.store-cart-empty-icon svg{width:34px;height:34px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.store-cart-drawer-empty p{font-size:16px;font-weight:700}
.store-cart-drawer-empty p{margin:0 0 18px}
.store-cart-continue{height:48px;max-width:260px;margin:0 auto;padding:0 22px;border-radius:999px;background:#102a63;color:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;font-weight:800;transition:background .24s ease-in-out,transform .24s ease-in-out,box-shadow .24s ease-in-out}
.store-cart-continue:hover{background:#163b82;transform:translateY(-1px);box-shadow:0 8px 18px rgba(16,42,99,.18)}
.store-cart-row{display:grid;grid-template-columns:90px minmax(0,1fr);gap:18px;padding:22px 28px;border-bottom:1px solid #edf0f4;animation:storeCartRowIn .28s ease-out both}
@keyframes storeCartRowIn{from{opacity:0;transform:translateX(12px)}to{opacity:1;transform:translateX(0)}}
.store-cart-row-image{width:90px;height:90px;border-radius:8px;background:#f8fafc;display:grid;place-items:center;overflow:hidden}
.store-cart-row-image img{width:82px;height:82px;object-fit:contain}
.store-cart-row-copy{min-width:0;display:flex;flex-direction:column}
.store-cart-row-name{font-size:16px;line-height:1.32;font-weight:800;margin:0 0 7px}
.store-cart-row-price{font-size:14px;font-weight:800;color:#334155;margin-bottom:12px}
.store-cart-row-controls{display:flex;align-items:center;justify-content:flex-start;gap:10px}
.store-cart-qty{height:42px;border:1px solid #cbd5e1;border-radius:999px;display:flex;align-items:center;overflow:hidden;background:#fff}
.store-cart-qty button{width:38px;height:40px;border:0;background:transparent;font-size:20px;color:#334155;cursor:pointer;transition:background .22s ease-in-out,color .22s ease-in-out,transform .16s ease-in-out}
.store-cart-qty button:hover{background:#eff4fb;color:#102a63}
.store-cart-qty button:active{transform:scale(.82)}
.store-cart-qty span{min-width:34px;text-align:center;font-size:15px;font-weight:700}
.store-cart-remove{margin-left:auto;width:38px;height:38px;border:0;background:transparent;color:#94a3b8;display:grid;place-items:center;cursor:pointer;border-radius:50%;transition:color .22s ease-in-out,background .22s ease-in-out,transform .22s ease-in-out}
.store-cart-remove:hover{color:#dc2626;background:#fee2e2;transform:scale(1.08)}
.store-cart-remove svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.7}
.store-cart-drawer-footer{padding:18px 28px 24px;border-top:1px solid #edf0f4;background:#fff}
.store-cart-subtotal{display:flex;justify-content:space-between;font-size:18px;margin-bottom:18px}
.store-cart-drawer-actions{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.store-cart-drawer-actions a{height:48px;border-radius:999px;display:flex;align-items:center;justify-content:center;text-decoration:none;font-weight:800;font-size:15px;transition:background .24s ease-in-out,border-color .24s ease-in-out,color .24s ease-in-out,transform .24s ease-in-out,box-shadow .24s ease-in-out}
.store-cart-drawer-actions a:active{transform:scale(.97)}
.store-cart-view:hover{border-color:#102a63;background:#eff4fb}
.store-cart-checkout:hover{background:#163b82;border-color:#163b82;box-shadow:0 8px 18px rgba(16,42,99,.18);transform:translateY(-1px)}
.store-cart-view{border:1px solid #dbe3ef;color:#0f172a;background:#fff}
.store-cart-checkout{border:1px solid #102a63;color:#fff;background:#102a63}
body.store-dark-mode .store-cart-drawer{background:#101827;color:#edf3fb}
body.store-dark-mode .store-cart-drawer-header,body.store-dark-mode .store-cart-drawer-footer,body.store-dark-mode .store-cart-row{border-color:#26344a}
body.store-dark-mode .store-cart-drawer-header h2,body.store-dark-mode .store-cart-row-name,body.store-dark-mode .store-cart-row-price,body.store-dark-mode .store-cart-subtotal{color:#edf3fb}
body.store-dark-mode .store-cart-drawer-close,body.store-dark-mode .store-cart-remove{color:#9fb0c6}
body.store-dark-mode .store-cart-row-image{background:#1a2638}
body.store-dark-mode .store-cart-empty-icon{background:#1a2638;color:#b9cdf0}
body.store-dark-mode .store-cart-qty{background:#182338;border-color:#405170}
body.store-dark-mode .store-cart-qty button{color:#dbe7f7}
body.store-dark-mode .store-cart-drawer-footer{background:#101827}
body.store-dark-mode .store-cart-view{background:#17243a;border-color:#405170;color:#edf3fb}
body.store-dark-mode .store-cart-checkout{background:#1d5cdb;border-color:#1d5cdb}
body.store-cart-open{overflow:hidden}
@media(max-width:600px){.store-cart-drawer{width:100vw}.store-cart-drawer-header{height:74px;min-height:74px;padding:0 20px}.store-cart-row{grid-template-columns:78px minmax(0,1fr);gap:12px;padding:18px 20px}.store-cart-row-image{width:78px;height:78px}.store-cart-row-image img{width:70px;height:70px}.store-cart-drawer-footer{padding:16px 20px 20px}.store-cart-row-name{font-size:14px}}

/* =========================================
   PREMIUM MOBILE CONTACT CARD
========================================= */

.store-mobile-contact {
    display: none;
}

@media (max-width: 768px) {

    .store-mobile-contact {
        display: flex;
        flex-direction: column;
        gap: 10px;

        margin: 10px 0 14px;
        padding: 12px;

        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 15px;

        box-shadow: 0 4px 15px rgba(15, 23, 42, .06);
        color: #071b35;
    }

    /* Heading */

    .store-contact-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;

        padding: 12px;
        margin: -12px -12px 2px;

        background: linear-gradient(120deg, #0866f5, #1647a8);
        border-radius: 14px 14px 10px 10px;
        color: #ffffff;
    }

    .store-contact-eyebrow {
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 1px;
        color: #eaf2ff;
        opacity: .95;
    }

    .store-contact-heading h3 {
        margin: 3px 0;
        font-size: 19px;
        font-weight: 800;
        color: #ffffff;
    }

    .store-contact-heading p {
        margin: 0;
        font-size: 11px;
        color: #eaf2ff;
    }

    .store-contact-heading-icon {
        display: grid;
        place-items: center;
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(255,255,255,.18);
        color: #ffffff;
    }

    .store-contact-heading-icon svg {
        width: 23px;
        height: 23px;
    }

    /* Person Cards */

    .store-contact-person {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;

        padding: 10px 8px;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        background: #f8fafc;
    }

    .store-contact-person-info {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }

    .store-contact-avatar {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #eaf2ff;
        color: #0866f5;
    }

    .store-contact-avatar svg {
        width: 18px;
        height: 18px;
    }

    .store-contact-person-info strong {
        display: block;
        color: #071b35;
        font-size: 12px;
        font-weight: 800;
    }

    .store-contact-person-info small {
        display: block;
        color: #64748b;
        font-size: 10px;
    }

    /* Action Buttons */

    .store-contact-actions {
        display: flex;
        gap: 5px;
        flex-shrink: 0;
    }

    .store-contact-actions a {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;

        min-height: 33px;
        padding: 7px 9px;

        border-radius: 7px;
        font-size: 10px;
        font-weight: 800;
        text-decoration: none;
        transition: .2s ease;
    }

    .store-contact-call {
        background: #eaf2ff;
        color: #0866f5;
    }

    .store-contact-wa {
        background: #16a34a;
        color: #ffffff;
    }

    .store-contact-actions a:active {
        transform: scale(.95);
    }

    .store-contact-actions svg {
        width: 14px;
        height: 14px;
    }

    /* Email */

    .store-contact-email {
        display: flex;
        align-items: center;
        gap: 9px;

        min-height: 40px;
        padding: 9px 11px;

        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 9px;

        color: #0866f5;
        font-size: 11px;
        font-weight: 800;
        text-decoration: none;
    }

    .store-contact-email > svg {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
    }

    .store-contact-arrow {
        margin-left: auto;
    }

    /* Location */

    .store-contact-location {
        display: flex;
        align-items: flex-start;
        gap: 10px;

        padding: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
    }

    .store-contact-location > svg {
        width: 19px;
        height: 19px;
        flex-shrink: 0;
        color: #0866f5;
    }

    .store-contact-location strong {
        display: block;
        color: #071b35;
        font-size: 11px;
    }

    .store-contact-location p {
        margin: 3px 0;
        color: #64748b;
        font-size: 10px;
        line-height: 1.5;
    }

    .store-contact-location a {
        color: #0866f5;
        font-size: 10px;
        font-weight: 800;
        text-decoration: none;
    }

    /* =====================================
       DARK MODE
    ===================================== */

    body.store-dark-mode .store-mobile-contact {
        background: #111c30;
        border-color: #293951;
        box-shadow: 0 4px 15px rgba(0,0,0,.15);
        color: #f1f5f9;
    }

    body.store-dark-mode .store-contact-person,
    body.store-dark-mode .store-contact-location {
        background: #17263d;
        border-color: #30445f;
    }

    body.store-dark-mode .store-contact-person-info strong,
    body.store-dark-mode .store-contact-location strong {
        color: #f1f5f9;
        
    }

    body.store-dark-mode .store-contact-person-info small,
    body.store-dark-mode .store-contact-location p {
        color: #aebed1;
    }

    body.store-dark-mode .store-contact-avatar {
        background: #203b60;
        color: #93c5fd;
    }

    body.store-dark-mode .store-contact-call,
    body.store-dark-mode .store-contact-email {
        background: #203b60;
        border-color: #304f76;
        color: #93c5fd;
    }

    body.store-dark-mode .store-contact-wa {
        background: #15803d;
        color: #ffffff;
    }
}


</style>


    <script>
    (function () {
        'use strict';   

        var body = document.body;
        var hoverCapable = window.matchMedia('(hover: hover)').matches;
        var dropdowns = [];

        function $(selector, context) {
            return (context || document).querySelector(selector);
        }

        function $$(selector, context) {
            return Array.prototype.slice.call(
                (context || document).querySelectorAll(selector)
            );
        }

        /* =========================================
        PRODUCT SEARCH SUGGESTIONS
        ========================================= */

        var searchForm = $('.store-search-form');
        var searchInput = $('input[type="search"]', searchForm || document);
        var searchSuggestions = $('#storeSearchSuggestions');
        var searchTimer = null;
        var searchRequest = null;
        var activeSuggestion = -1;

        function closeSearchSuggestions() {
            clearTimeout(searchTimer);

            if (searchRequest) {
                searchRequest.abort();
                searchRequest = null;
            }

            if (!searchSuggestions || !searchInput) return;

            searchSuggestions.hidden = true;
            searchSuggestions.replaceChildren();
            searchInput.setAttribute('aria-expanded', 'false');
            searchInput.removeAttribute('aria-activedescendant');
            activeSuggestion = -1;
        }

        function showSearchStatus(message) {
            if (!searchSuggestions || !searchInput) return;

            searchSuggestions.replaceChildren();

            var status = document.createElement('div');
            status.className = 'store-search-suggestion-status';
            status.setAttribute('role', 'status');
            status.textContent = message;
            searchSuggestions.appendChild(status);
            searchSuggestions.hidden = false;
            searchInput.setAttribute('aria-expanded', 'true');
            searchInput.removeAttribute('aria-activedescendant');
            activeSuggestion = -1;
        }

        function renderSearchSuggestions(products, query) {
            if (!searchSuggestions || !searchInput) return;

            searchSuggestions.replaceChildren();
            activeSuggestion = -1;

        if (products.length === 0) {
            showSearchStatus('No matching products found. Press Enter to view all results.');
            return;
        }

        var list = document.createElement('div');
        list.className = 'store-search-suggestions-list';

        products.forEach(function (product, index) {
            var link = document.createElement('a');
            link.className = 'store-search-suggestion';
            link.href = product.url;
            link.id = 'storeSearchOption' + index;
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', 'false');

            var imageWrap = document.createElement('span');
            imageWrap.className = 'store-search-suggestion-image';

            if (product.image) {
                var image = document.createElement('img');
                image.src = product.image;
                image.alt = '';
                image.loading = 'lazy';
                image.onerror = function () {
                    image.remove();
                    imageWrap.textContent = 'TECH';
                };
                imageWrap.appendChild(image);
            } else {
                imageWrap.textContent = 'TECH';
            }

            var copy = document.createElement('span');
            copy.className = 'store-search-suggestion-copy';

            var name = document.createElement('span');
            name.className = 'store-search-suggestion-name';
            name.textContent = product.name;
            copy.appendChild(name);

            var details = [product.brand, product.category]
                .filter(Boolean)
                .join(' · ');

            if (details) {
                var meta = document.createElement('span');
                meta.className = 'store-search-suggestion-meta';
                meta.textContent = details;
                copy.appendChild(meta);
            }

            var price = document.createElement('span');
            price.className = 'store-search-suggestion-price';
            price.textContent = product.price;

            link.appendChild(imageWrap);
            link.appendChild(copy);
            link.appendChild(price);
            list.appendChild(link);
        });

        searchSuggestions.appendChild(list);
        searchSuggestions.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
        searchInput.dataset.suggestionQuery = query;
    }

    function loadSearchSuggestions() {
        if (!searchInput || !searchSuggestions) return;

        var query = searchInput.value.trim();

        if (query.length < 2) {
            closeSearchSuggestions();
            return;
        }

        if (
            !searchSuggestions.hidden &&
            searchInput.dataset.suggestionQuery === query
        ) {
            return;
        }

        if (searchRequest) searchRequest.abort();

        var requestController = new AbortController();
        searchRequest = requestController;
        showSearchStatus('Searching products...');

        var endpoint = searchSuggestions.getAttribute('data-endpoint');

        fetch(endpoint + '?q=' + encodeURIComponent(query), {
            headers: { Accept: 'application/json' },
            signal: requestController.signal
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Search suggestions request failed.');
                }

                return response.json();
            })
            .then(function (data) {
                if (!data || !Array.isArray(data.results)) {
                    throw new Error('Invalid search suggestions response.');
                }

                if (searchInput.value.trim() === query) {
                    renderSearchSuggestions(data.results, query);
                }
            })
            .catch(function (error) {
                if (error.name === 'AbortError') return;

                console.error('Unable to load product suggestions.', error);

                if (searchInput.value.trim() === query) {
                    showSearchStatus(
                        'Suggestions are unavailable. Press Enter to search.'
                    );
                }
            })
            .then(function () {
                if (searchRequest === requestController) {
                    searchRequest = null;
                }
            });
    }

    if (searchForm && searchInput && searchSuggestions) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchInput.dataset.suggestionQuery = '';

            if (searchRequest) {
                searchRequest.abort();
                searchRequest = null;
            }

            if (searchInput.value.trim().length < 2) {
                closeSearchSuggestions();
                return;
            }

            searchTimer = setTimeout(loadSearchSuggestions, 220);
        });

        searchInput.addEventListener('focus', function () {
            if (searchInput.value.trim().length >= 2) {
                loadSearchSuggestions();
            }
        });

        searchInput.addEventListener('keydown', function (event) {
            if (searchSuggestions.hidden) return;

            var options = $$('.store-search-suggestion[role="option"]', searchSuggestions);

            if (event.key === 'ArrowDown' && options.length > 0) {
                event.preventDefault();
                activeSuggestion = (activeSuggestion + 1) % options.length;
            } else if (event.key === 'ArrowUp' && options.length > 0) {
                event.preventDefault();
                activeSuggestion =
                    (activeSuggestion - 1 + options.length) % options.length;
            } else if (event.key === 'Escape') {
                closeSearchSuggestions();
                return;
            } else if (
                event.key === 'Enter' &&
                activeSuggestion >= 0 &&
                options[activeSuggestion]
            ) {
                event.preventDefault();
                window.location.href = options[activeSuggestion].href;
                return;
            } else {
                return;
            }

            options.forEach(function (option, index) {
                var isActive = index === activeSuggestion;
                option.classList.toggle('is-active', isActive);
                option.setAttribute('aria-selected', String(isActive));
            });

            if (options[activeSuggestion]) {
                searchInput.setAttribute(
                    'aria-activedescendant',
                    options[activeSuggestion].id
                );
            }
        });

        searchForm.addEventListener('submit', closeSearchSuggestions);

        document.addEventListener('click', function (event) {
            if (!searchForm.parentElement.contains(event.target)) {
                closeSearchSuggestions();
            }
        });
    }

    /* =========================================
       LOGIN / REGISTER POPUP
    ========================================= */

    var loginOverlay = $('#storeLoginOverlay');
    var loginClose = $('#storeLoginClose');
    var loginPanel = $('#storeLoginPanel');
    var forgotPanel = $('#storeForgotPanel');
    var registerPanel = $('#storeRegisterPanel');
    var authTabs = $('#storeAuthTabs');
    var showLoginTab = $('#storeShowLogin');
    var showRegisterTab = $('#storeShowRegister');

    function setAuthTab(tab) {
        if (!loginPanel || !registerPanel || !forgotPanel) return;

        var isRegister = tab === 'register';

        loginPanel.classList.toggle('store-auth-hidden', isRegister);
        registerPanel.classList.toggle('store-auth-hidden', !isRegister);
        forgotPanel.classList.add('store-auth-hidden');
        if (authTabs) authTabs.classList.remove('store-auth-tabs-hidden');

        if (showLoginTab) {
            showLoginTab.classList.toggle('is-active', !isRegister);
            showLoginTab.setAttribute('aria-selected', String(!isRegister));
        }

        if (showRegisterTab) {
            showRegisterTab.classList.toggle('is-active', isRegister);
            showRegisterTab.setAttribute('aria-selected', String(isRegister));
        }

        var target = isRegister ? registerPanel : loginPanel;
        var firstInput = $('input', target);

        if (firstInput) firstInput.focus();
    }

    function showForgotPassword() {
        if (!loginPanel || !registerPanel || !forgotPanel) return;
        loginPanel.classList.add('store-auth-hidden');
        registerPanel.classList.add('store-auth-hidden');
        forgotPanel.classList.remove('store-auth-hidden');
        if (authTabs) authTabs.classList.add('store-auth-tabs-hidden');

        var loginEmail = $('input[name="email"]', loginPanel);
        var forgotEmail = $('input[name="email"]', forgotPanel);
        if (loginEmail && forgotEmail && loginEmail.value) {
            forgotEmail.value = loginEmail.value;
        }
        if (forgotEmail) forgotEmail.focus();
    }

    function openLoginPopup(tab) {

        if (!loginOverlay) {
            window.location.href =
                tab === 'register'
                    ? '<?= $e($registerUrl) ?>'
                    : '<?= $e($loginUrl) ?>';
            return;
        }

        loginOverlay.classList.add('is-open');
        loginOverlay.setAttribute('aria-hidden', 'false');

        body.classList.add('store-login-open');

        if (!<?= $showOtpPopup ? 'true' : 'false' ?>) {
            setAuthTab(tab || 'login');
        }

        var target =
            (tab === 'register' && registerPanel)
                ? registerPanel
                : (loginPanel || loginOverlay);

        var firstInput = $('input', target);

        if (firstInput) {
            setTimeout(function () {
                firstInput.focus();
            }, 30);
        }
    }

    function closeLoginPopup() {

        if (!loginOverlay) return;

        loginOverlay.classList.remove('is-open');
        loginOverlay.setAttribute('aria-hidden', 'true');

        body.classList.remove('store-login-open');
    }

    if (showLoginTab) {
        showLoginTab.addEventListener('click', function () {
            setAuthTab('login');
        });
    }

    if (showRegisterTab) {
        showRegisterTab.addEventListener('click', function () {
            setAuthTab('register');
        });
    }

    var inlineRegister = $('#storeInlineRegister');
    var inlineLogin = $('#storeInlineLogin');
    var forgotLink = $('#storeForgotPassword');
    var forgotBack = $('#storeForgotBack');

    if (forgotLink) {
        forgotLink.addEventListener('click', function (event) {
            event.preventDefault();
            showForgotPassword();
        });
    }

    if (forgotBack) {
        forgotBack.addEventListener('click', function (event) {
            event.preventDefault();
            setAuthTab('login');
        });
    }

    if (inlineRegister) {
        inlineRegister.addEventListener('click', function (event) {
            event.preventDefault();
            setAuthTab('register');
        });
    }

    if (inlineLogin) {
        inlineLogin.addEventListener('click', function (event) {
            event.preventDefault();
            setAuthTab('login');
        });
    }

    if (loginOverlay && loginOverlay.classList.contains('is-open')) {
        body.classList.add('store-login-open');
    }

    /* =========================================
       LOGIN / REGISTER / SELL DEVICE LINKS
    ========================================= */

    document.addEventListener('click', function (event) {

        var link = event.target.closest('a[href]');

        if (!link || !loginOverlay) return;

        var href = link.getAttribute('href') || '';

        if (link.dataset.authPopup === 'login') {
            event.preventDefault();

            var redirectField = $('input[name="redirect"]', loginPanel);
            if (redirectField) {
                redirectField.value = link.dataset.authRedirect || 'account.php';
            }

            openLoginPopup('login');
            return;
        }

        if (link.classList.contains('store-google-auth')) {
            var redirectField = $('input[name="redirect"]', loginPanel);
            if (redirectField) {
                var googleUrl = new URL(link.href, window.location.href);
                googleUrl.searchParams.set('redirect', redirectField.value);
                link.href = googleUrl.toString();
            }
            return;
        }

        // Login
        if (
            href === '<?= $e($loginUrl) ?>' ||
            href.endsWith('/auth/login.php')
        ) {
            event.preventDefault();
            openLoginPopup('login');
            return;
        }

        // Register
        if (
            href === '<?= $e($registerUrl) ?>' ||
            href.endsWith('/auth/register.php')
        ) {
            event.preventDefault();
            openLoginPopup('register');
        }
    });

    if (loginClose) {
        loginClose.addEventListener('click', closeLoginPopup);
    }

    if (loginOverlay) {
        loginOverlay.addEventListener('click', function (event) {
            if (event.target === loginOverlay) {
                closeLoginPopup();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (
            event.key === 'Escape' &&
            loginOverlay &&
            loginOverlay.classList.contains('is-open')
        ) {
            closeLoginPopup();
        }
    });

    /* =========================================
       WISHLIST LOGIN POPUP
    ========================================= */

    document.addEventListener('submit', function (event) {

        var wishlistForm = event.target;

        if (
            !wishlistForm ||
            !wishlistForm.matches('form[data-requires-login="wishlist"]')
        ) {
            return;
        }

        // Logged-in user: allow normal wishlist submission
        if (<?= $isLoggedIn ? 'true' : 'false' ?>) {
            return;
        }

        // Guest user: prevent submission
        event.preventDefault();

        // Open existing login popup
        openLoginPopup('login');

    });

    document.addEventListener('click', async function (event) {
        var button = event.target.closest('form[data-wishlist-toggle] button[data-wishlist-button]');
        if (!button) return;
        var wishlistForm = button.closest('form[data-wishlist-toggle]');
        event.preventDefault();
        if (button.disabled) return;

        button.disabled = true;
        try {
            var response = await fetch(wishlistForm.action, {
                method: 'POST',
                body: new FormData(wishlistForm),
                headers: { 'Accept': 'application/json' }
            });
            var result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Could not update your wishlist.');
            }

            button.classList.toggle('is-saved', result.saved);
            button.setAttribute('aria-pressed', result.saved ? 'true' : 'false');
            var label = result.saved ? 'Remove from wishlist' : 'Add to wishlist';
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            var buttonText = button.querySelector('span');
            if (buttonText && button.classList.contains('detail-wishlist-button')) {
                buttonText.textContent = result.saved ? 'Saved to Wishlist' : 'Save to Wishlist';
            }
        } catch (error) {
            console.error('Wishlist update failed:', error);
        } finally {
            button.disabled = false;
        }
    });

    /* =========================================
       OPEN POPUP FROM URL
       ?login_popup=1
    ========================================= */

    var params = new URLSearchParams(window.location.search);

    if (params.get('login_popup') === '1') {
        openLoginPopup(params.get('login_tab') === 'register' ? 'register' : 'login');
        if (params.get('auth_view') === 'forgot') {
            showForgotPassword();
        }
    }

    /* =========================================
       DESKTOP DROPDOWNS
    ========================================= */

    function setupDropdown(wrap, button, panel) {

        if (!wrap || !button || !panel) return;

        var timer;

        function open() {

            clearTimeout(timer);

            dropdowns.forEach(function (item) {
                if (item.wrap !== wrap) {
                    item.close();
                }
            });

            panel.classList.add('is-open');
            button.setAttribute('aria-expanded', 'true');
        }

        function close() {

            panel.classList.remove('is-open');
            button.setAttribute('aria-expanded', 'false');
        }

        dropdowns.push({
            wrap: wrap,
            close: close
        });

        button.addEventListener('click', function (event) {

            event.stopPropagation();

            if (hoverCapable) {
                open();
                return;
            }

            if (panel.classList.contains('is-open')) {
                close();
            } else {
                open();
            }
        });

        if (hoverCapable) {

            wrap.addEventListener('mouseenter', open);

            wrap.addEventListener('mouseleave', function () {
                timer = setTimeout(close, 150);
            });

            panel.addEventListener('mouseenter', open);

            panel.addEventListener('mouseleave', function () {
                timer = setTimeout(close, 150);
            });
        }

        wrap.addEventListener('keydown', function (event) {

            if (event.key === 'Escape') {
                close();
                button.focus();
            }
        });

        document.addEventListener('click', function (event) {

            if (!wrap.contains(event.target)) {
                close();
            }
        });
    }

    setupDropdown(
        $('#storeCatWrap'),
        $('#storeCatBtn'),
        $('#storeMega')
    );

    setupDropdown(
        $('#storeSellWrap'),
        $('#storeSellBtn'),
        $('#storeSellDropdown')
    );

    $$('.store-category-wrap').forEach(function (wrap) {
        setupDropdown(
            wrap,
            $('.store-category-btn', wrap),
            $('.store-category-dropdown', wrap)
        );
    });

    /* =========================================
       MOBILE DRAWER
    ========================================= */

    var drawer = $('#storeDrawer');
    var menuButton = $('#storeMobileBtn');
    var stack = ['main'];

    function showPanel(name) {

        if (!drawer) return;

        $$('.store-m-panel', drawer).forEach(function (panel) {

            panel.classList.toggle(
                'is-active',
                panel.getAttribute('data-panel') === name
            );
        });

        drawer.scrollTop = 0;
    }

    function resetDrawer() {

        stack = ['main'];
        showPanel('main');
    }

    function setDrawer(isOpen) {

        if (!drawer || !menuButton) return;

        drawer.classList.toggle('is-open', isOpen);

        menuButton.setAttribute(
            'aria-expanded',
            String(isOpen)
        );

        menuButton.setAttribute(
            'aria-label',
            isOpen
                ? 'Close navigation menu'
                : 'Open navigation menu'
        );

        if (!isOpen) resetDrawer();
    }

    if (drawer && menuButton) {

        menuButton.addEventListener('click', function () {

            setDrawer(!drawer.classList.contains('is-open'));
        });

        $$('[data-open-panel]', drawer).forEach(function (item) {

            item.addEventListener('click', function () {

                var name = item.getAttribute('data-open-panel');

                stack.push(name);
                showPanel(name);
            });
        });

        $$('[data-back]', drawer).forEach(function (item) {

            item.addEventListener('click', function () {

                if (stack.length > 1) {
                    stack.pop();
                }

                showPanel(stack[stack.length - 1]);
            });
        });

        window.addEventListener('resize', function () {

            if (
                window.innerWidth > 1140 &&
                drawer.classList.contains('is-open')
            ) {
                setDrawer(false);
            }
        });

        document.addEventListener('keydown', function (event) {

            if (
                event.key === 'Escape' &&
                drawer.classList.contains('is-open')
            ) {
                setDrawer(false);
            }
        });
    }

    
/* =========================================
   SHOPPING CART DRAWER
========================================= */

var cartOverlay = $('#storeCartOverlay');
var cartDrawer = $('#storeCartDrawer');
var cartDrawerClose = $('#storeCartDrawerClose');
var cartDrawerItems = $('#storeCartDrawerItems');
var cartDrawerFooter = $('#storeCartDrawerFooter');
var cartSubtotal = $('#storeCartSubtotal');

var cartLinks = document.querySelectorAll(
    '.store-actions .store-act[aria-label="Shopping cart"], ' +
    '.store-bottom-nav .store-bn-item[aria-label="Shopping cart"]'
);

function openCartDrawer() {
    if (!cartDrawer || !cartOverlay) return;

    cartDrawer.classList.add('is-open');
    cartOverlay.classList.add('is-open');

    cartDrawer.setAttribute('aria-hidden', 'false');
    cartOverlay.setAttribute('aria-hidden', 'false');

    body.classList.add('store-cart-open');

    loadCartDrawer();
}

function closeCartDrawer() {
    if (!cartDrawer || !cartOverlay) return;

    cartDrawer.classList.remove('is-open');
    cartOverlay.classList.remove('is-open');

    cartDrawer.setAttribute('aria-hidden', 'true');
    cartOverlay.setAttribute('aria-hidden', 'true');

    body.classList.remove('store-cart-open');
}

function escapeCartHtml(value) {
    var element = document.createElement('div');

    element.textContent = value == null ? '' : String(value);

    return element.innerHTML;
}

function formatCartPrice(amount) {
    return 'Rs. ' + Number(amount || 0).toLocaleString('en-PK', {
        maximumFractionDigits: 0
    });
}

/* PRODUCT DETAIL URL */

function getCartProductUrl(productId) {
    var id = Number(productId);

    if (!Number.isInteger(id) || id <= 0) {
        return '';
    }

    return '<?= $e($storeBase . "/products/detail.php?id=") ?>' +
        encodeURIComponent(String(id));
}

/* RENDER CART ITEMS */

function renderCartDrawer(data) {
    if (!cartDrawerItems) return;

    if (!data || !Array.isArray(data.items) || data.items.length === 0) {

        cartDrawerItems.innerHTML =
            '<div class="store-cart-drawer-empty">' +
                '<div class="store-cart-empty-icon" aria-hidden="true">' +
                    '<svg viewBox="0 0 24 24">' +
                        '<path d="M6 8h12l1 12H5L6 8z"/>' +
                        '<path d="M9 8a3 3 0 0 1 6 0"/>' +
                    '</svg>' +
                '</div>' +
                '<p>Your cart is empty.</p>' +
                '<a href="<?= $e($shopUrl) ?>" class="store-cart-continue">' +
                    'Continue Shopping' +
                '</a>' +
            '</div>';

        if (cartDrawerFooter) {
            cartDrawerFooter.hidden = true;
        }

        return;
    }

    cartDrawerItems.replaceChildren();

    data.items.forEach(function (item) {

        var row = document.createElement('div');

        row.className = 'store-cart-row';
        row.dataset.cartId = item.cart_id;

        var productUrl = getCartProductUrl(item.product_id);

        /* PRODUCT IMAGE */

        var imageContent = item.image
            ? '<img src="' + escapeCartHtml(item.image) +
                '" alt="' + escapeCartHtml(item.name) +
                '" onerror="this.style.display=\'none\';this.parentElement.textContent=\'TECH\';">'
            : '<span>TECH</span>';

        var image;

        if (productUrl) {
            image =
                '<a href="' + escapeCartHtml(productUrl) +
                '" class="store-cart-product-link" aria-label="View ' +
                escapeCartHtml(item.name) + '">' +
                    imageContent +
                '</a>';
        } else {
            image = imageContent;
        }

        /* PRODUCT TITLE */

        var productName;

        if (productUrl) {
            productName =
                '<a href="' + escapeCartHtml(productUrl) +
                '" class="store-cart-product-link">' +
                    escapeCartHtml(item.name) +
                '</a>';
        } else {
            productName = escapeCartHtml(item.name);
        }

        /* CART ROW */

        row.innerHTML =
            '<div class="store-cart-row-image">' +
                image +
            '</div>' +

            '<div class="store-cart-row-copy">' +

                '<h3 class="store-cart-row-name">' +
                    productName +
                '</h3>' +

                '<div class="store-cart-row-price">' +
                    formatCartPrice(item.price) +
                '</div>' +

                '<div class="store-cart-row-controls">' +

                    '<div class="store-cart-qty">' +

                        '<button type="button" ' +
                            'data-cart-action="decrease" ' +
                            'aria-label="Decrease quantity">−</button>' +

                        '<span>' + Number(item.quantity || 1) + '</span>' +

                        '<button type="button" ' +
                            'data-cart-action="increase" ' +
                            'aria-label="Increase quantity">+</button>' +

                    '</div>' +

                    '<button type="button" ' +
                        'class="store-cart-remove" ' +
                        'data-cart-action="remove" ' +
                        'aria-label="Remove item">' +

                        '<svg viewBox="0 0 24 24" aria-hidden="true">' +
                            '<path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5"/>' +
                        '</svg>' +

                    '</button>' +

                '</div>' +

            '</div>';

        cartDrawerItems.appendChild(row);
    });

    if (cartSubtotal) {
        cartSubtotal.textContent = formatCartPrice(data.subtotal);
    }

    if (cartDrawerFooter) {
        cartDrawerFooter.hidden = false;
    }
}

/* LOAD CART */

function loadCartDrawer() {
    if (!cartDrawerItems) return;

    cartDrawerItems.innerHTML =
        '<div class="store-cart-drawer-loading">Loading cart...</div>';

    fetch('<?= $e($storeBase . "/cart/drawer.php") ?>', {
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(function (response) {
        if (!response.ok) {
            throw new Error('Unable to load cart.');
        }

        return response.json();
    })
    .then(renderCartDrawer)
    .catch(function () {

        cartDrawerItems.innerHTML =
            '<div class="store-cart-drawer-empty">' +
                'Unable to load your cart.' +
            '</div>';

        if (cartDrawerFooter) {
            cartDrawerFooter.hidden = true;
        }
    });
}

/* OPEN / CLOSE EVENTS */

if (cartDrawerClose) {
    cartDrawerClose.addEventListener('click', closeCartDrawer);
}

if (cartOverlay) {
    cartOverlay.addEventListener('click', closeCartDrawer);
}

cartLinks.forEach(function (cartLink) {

    cartLink.addEventListener('click', function (event) {

        event.preventDefault();

        openCartDrawer();
    });
});

document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {
        closeCartDrawer();
    }
});

/* ADD TO CART */

document.addEventListener('click', function (event) {

    var addLink = event.target.closest('a[href*="cart/add.php"]');

    if (
        !addLink ||
        addLink.hasAttribute('data-quantity-checkout-link') ||
        addLink.classList.contains('is-disabled')
    ) {
        return;
    }

    event.preventDefault();

    var actionPanel = addLink.closest('.detail-action-panel');

    var addFeedback = actionPanel
        ? actionPanel.querySelector('[data-cart-feedback]')
        : null;

    function showAddFeedback(message) {

        if (addFeedback) {
            addFeedback.textContent = message;
            addFeedback.hidden = !message;
        } else if (message) {
            window.alert(message);
        }
    }

    fetch(addLink.href, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(function (response) {
        return response.json();
    })
    .then(function (data) {

        if (data.success) {

            showAddFeedback('');

            openCartDrawer();

        } else {

            showAddFeedback(
                data.message || 'Could not add product to cart.'
            );
        }
    })
    .catch(function () {

        window.location.href = addLink.href;
    });
});

/* CART QUANTITY AND REMOVE */

if (cartDrawerItems) {

    cartDrawerItems.addEventListener('click', function (event) {

        var actionButton = event.target.closest('[data-cart-action]');

        if (!actionButton) return;

        var row = actionButton.closest('.store-cart-row');

        if (!row) return;

        var action = actionButton.dataset.cartAction;
        var cartId = row.dataset.cartId;

        var quantityElement = row.querySelector('.store-cart-qty span');

        var quantity = parseInt(
            quantityElement ? quantityElement.textContent : '1',
            10
        ) || 1;

        /* REMOVE ITEM */

        if (action === 'remove') {

            var removeForm = new FormData();

            removeForm.append(
                <?= $isLoggedIn ? json_encode('cart_id') : json_encode('product_id') ?>,
                cartId
            );

            removeForm.append(
                'csrf_token',
                <?= json_encode((string) $_SESSION['csrf_token']) ?>
            );

            fetch('<?= $e($storeBase . "/cart/remove.php") ?>', {
                method: 'POST',
                body: removeForm,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (response) {
                return response.json();
            })
            .then(loadCartDrawer)
            .catch(loadCartDrawer);

            return;
        }

        /* UPDATE QUANTITY */

        var nextQuantity = action === 'increase'
            ? quantity + 1
            : quantity - 1;

        if (nextQuantity < 1) {
            nextQuantity = 1;
        }

        var updateForm = new FormData();

        updateForm.append(
            <?= $isLoggedIn ? json_encode('cart_id') : json_encode('product_id') ?>,
            cartId
        );

        updateForm.append('quantity', String(nextQuantity));

        updateForm.append(
            'csrf_token',
            <?= json_encode((string) $_SESSION['csrf_token']) ?>
        );

        fetch('<?= $e($storeBase . "/cart/update.php") ?>', {
            method: 'POST',
            body: updateForm,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function (response) {
            return response.json();
        })
        .then(loadCartDrawer)
        .catch(loadCartDrawer);
    });
}

    /* =========================================
       LIGHT / DARK THEME
    ========================================= */

    var themeButton = $('#storeThemeToggle');

    function applyTheme(isDark) {

        body.classList.toggle('store-dark-mode', isDark);
        document.documentElement.classList.toggle('dark', isDark);

        if (themeButton) {

            themeButton.setAttribute(
                'aria-label',
                isDark
                    ? 'Switch to light mode'
                    : 'Switch to dark mode'
            );
        }
    }

    var savedTheme = null;

    try {
        savedTheme = localStorage.getItem('store-theme');
    } catch (error) {
        savedTheme = null;
    }

    applyTheme(savedTheme === 'dark');

    if (themeButton) {

        themeButton.addEventListener('click', function () {

            var isDark =
                !body.classList.contains('store-dark-mode');

            applyTheme(isDark);

            try {
                localStorage.setItem(
                    'store-theme',
                    isDark ? 'dark' : 'light'
                );
            } catch (error) {
                // Theme still works for this page.
            }
        });
    }

    /* =========================================
       MOBILE SEARCH TOGGLE + DRAWER THEME BUTTON
    ========================================= */

    var headerEl = $('#storeHeader');
    var searchToggle = $('#storeSearchToggle');

    if (headerEl && searchToggle) {
        searchToggle.addEventListener('click', function () {
            var open = headerEl.classList.toggle('is-search-open');
            searchToggle.setAttribute('aria-expanded', String(open));
            if (open && searchInput) {
                searchInput.focus();
            } else {
                closeSearchSuggestions();
            }
        });
    }

    var drawerTheme = $('#storeDrawerTheme');
    if (drawerTheme && themeButton) {
        drawerTheme.addEventListener('click', function () {
            themeButton.click();
        });
    }

})();
(function () {
    'use strict';

    const header = document.getElementById('storeHeader');
    const spacer = document.getElementById('storeHeaderSpacer');

    if (!header || !spacer) return;

    function updateHeaderSpacer() {
        const topLine = header.querySelector('.store-topline');
        const mainHeader = header.querySelector('.store-header-main');
        const navigation = header.querySelector('.store-nav');

        let height = 0;

        if (topLine) height += topLine.offsetHeight;
        if (mainHeader) height += mainHeader.offsetHeight;

        if (navigation && getComputedStyle(navigation).display !== 'none') {
            height += navigation.offsetHeight;
        }

        spacer.style.height = height + 'px';
    }

    // Pehle header ki height calculate karein
    updateHeaderSpacer();

    // Browser layout complete hone par dobara update
    window.addEventListener('load', updateHeaderSpacer);
    window.addEventListener('resize', updateHeaderSpacer);

    if (window.ResizeObserver) {
        const observer = new ResizeObserver(updateHeaderSpacer);
        observer.observe(header);
    }

})();


</script>
