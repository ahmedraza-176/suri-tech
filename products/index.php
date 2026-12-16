<?php

session_start();

require_once "../config/connection.php";
require_once "../partials-frontend/partials/product-rating.php";


/*
|--------------------------------------------------------------------------
| Base URL
|--------------------------------------------------------------------------
*/
$storeBase = rtrim(
    dirname(dirname($_SERVER['SCRIPT_NAME'])),
    '/\\'
);


/*
|--------------------------------------------------------------------------
| GET Filters
|--------------------------------------------------------------------------
*/
$search = trim($_GET['q'] ?? '');

$category_id = (int) ($_GET['category'] ?? 0);

$brand_id = (int) ($_GET['brand'] ?? 0);

$spec_value = isset($_GET['spec_value']) && is_string($_GET['spec_value'])
    ? trim($_GET['spec_value'])
    : '';
if (strlen($spec_value) > 255) {
    $spec_value = '';
}

$condition = strtolower(
    trim($_GET['condition'] ?? '')
);

$min_price = trim($_GET['min_price'] ?? '');

$max_price = trim($_GET['max_price'] ?? '');

$sort = trim($_GET['sort'] ?? 'recommended');
$allowedSorts = [
    'recommended',
    'price_asc',
    'price_desc',
    'popularity',
    'name_asc',
    'name_desc',
    'rating_desc',
    'newest',
    'oldest',
];

if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'recommended';
}


/*
|--------------------------------------------------------------------------
| Validate Condition
|--------------------------------------------------------------------------
*/
$allowedConditions = [
    'new',
    'used',
    'refurbished'
];

if (!in_array($condition, $allowedConditions, true)) {
    $condition = '';
}


/*
|--------------------------------------------------------------------------
| Validate Price
|--------------------------------------------------------------------------
*/
if ($min_price !== '' && !is_numeric($min_price)) {
    $min_price = '';
}

if ($max_price !== '' && !is_numeric($max_price)) {
    $max_price = '';
}


/*
|--------------------------------------------------------------------------
| Category Name
|--------------------------------------------------------------------------
*/
$categoryName = '';

if ($category_id > 0) {

    $categoryStmt = mysqli_prepare(
        $conn,
        "SELECT name
         FROM categories
         WHERE id = ?
         LIMIT 1"
    );

    if ($categoryStmt) {

        mysqli_stmt_bind_param(
            $categoryStmt,
            "i",
            $category_id
        );

        mysqli_stmt_execute($categoryStmt);

        $categoryResult = mysqli_stmt_get_result($categoryStmt);

        if ($categoryResult) {

            $categoryRow = mysqli_fetch_assoc($categoryResult);

            $categoryName = $categoryRow['name'] ?? '';
        }

        mysqli_stmt_close($categoryStmt);
    }
}


/*
|--------------------------------------------------------------------------
| Brand Name
|--------------------------------------------------------------------------
*/
$brandName = '';

if ($brand_id > 0) {

    $brandStmt = mysqli_prepare(
        $conn,
        "SELECT name
         FROM brands
         WHERE id = ?
         LIMIT 1"
    );

    if ($brandStmt) {

        mysqli_stmt_bind_param(
            $brandStmt,
            "i",
            $brand_id
        );

        mysqli_stmt_execute($brandStmt);

        $brandResult = mysqli_stmt_get_result($brandStmt);

        if ($brandResult) {

            $brandRow = mysqli_fetch_assoc($brandResult);

            $brandName = $brandRow['name'] ?? '';
        }

        mysqli_stmt_close($brandStmt);
    }
}


/*
|--------------------------------------------------------------------------
| Page Title
|--------------------------------------------------------------------------
*/
$pageTitle = 'Shop All Products';

if ($condition === 'new') {
    $pageTitle = 'New Products';
}

if ($condition === 'used') {
    $pageTitle = 'Used Products';
}

if ($condition === 'refurbished') {
    $pageTitle = 'Refurbished Products';
}

if ($categoryName !== '') {
    $pageTitle = $categoryName;
}

if ($brandName !== '') {
    $pageTitle = $brandName . ' Products';
}

if ($spec_value !== '') {
    $pageTitle = ($categoryName !== '' ? $categoryName : 'Products') . ' - ' . $spec_value;
}


/*
|--------------------------------------------------------------------------
| Product Query
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT
        p.id,
        p.category_id,
        p.brand_id,
        p.name,
        p.slug,
        p.sku,
        p.description,
        p.price,
        p.sale_price,
        p.stock,
        p.condition_type,
        p.warranty,
        p.status,
        p.featured,
        p.created_at,

        c.name AS category_name,

        b.name AS brand_name,

        pi.image AS primary_image,

        (
            SELECT hover_pi.image
            FROM product_images hover_pi
            WHERE hover_pi.product_id = p.id
            ORDER BY COALESCE(hover_pi.is_primary, 0) DESC
            LIMIT 1 OFFSET 1
        ) AS hover_image,

        COALESCE(
            (
                SELECT AVG(r.rating)
                FROM reviews r
                WHERE r.product_id = p.id
                AND r.status = 'approved'
            ),
            0
        ) AS average_rating,

        (
            SELECT COUNT(*)
            FROM reviews r2
            WHERE r2.product_id = p.id
            AND r2.status = 'approved'
        ) AS review_count,

        COALESCE(product_sales.total_sold, 0) AS popularity

    FROM products p

    LEFT JOIN categories c
        ON c.id = p.category_id

    LEFT JOIN brands b
        ON b.id = p.brand_id
        OR (
            p.brand_id IS NULL
            AND LOWER(p.name) LIKE CONCAT(LOWER(b.name), ' %')
        )

    LEFT JOIN product_images pi
        ON pi.product_id = p.id
        AND pi.is_primary = 1

    LEFT JOIN (
        SELECT
            order_items.product_id,
            SUM(order_items.quantity) AS total_sold
        FROM order_items
        INNER JOIN orders
            ON orders.id = order_items.order_id
        WHERE orders.order_status <> 'cancelled'
        GROUP BY order_items.product_id
    ) product_sales
        ON product_sales.product_id = p.id

    WHERE p.status IN ('available', 'out_of_stock')
";


/*
|--------------------------------------------------------------------------
| Dynamic Parameters
|--------------------------------------------------------------------------
*/
$params = [];
$types = '';


/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/
if ($search !== '') {

    $sql .= "
        AND (
            p.name LIKE ?
            OR p.sku LIKE ?
            OR p.description LIKE ?
            OR c.name LIKE ?
            OR b.name LIKE ?
        )
    ";

    $searchValue = '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;

    $types .= 'sssss';
}


/*
|--------------------------------------------------------------------------
| Category Filter
|--------------------------------------------------------------------------
*/
if ($category_id > 0) {

    $sql .= " AND p.category_id = ? ";

    $params[] = $category_id;

    $types .= 'i';
}


/*
|--------------------------------------------------------------------------
| Brand Filter
|--------------------------------------------------------------------------
*/
if ($brand_id > 0) {

    $sql .= "
        AND (
            p.brand_id = ?
            OR (
                p.brand_id IS NULL
                AND LOWER(p.name) LIKE CONCAT(LOWER(?), ' %')
            )
        )
    ";

    $params[] = $brand_id;
    $params[] = $brandName;

    $types .= 'is';
}

if ($spec_value !== '') {
    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM product_specs ps
            WHERE ps.product_id = p.id
              AND TRIM(ps.spec_value) = ?
        )
    ";

    $params[] = $spec_value;
    $types .= 's';
}


/*
|--------------------------------------------------------------------------
| NEW / USED / REFURBISHED Filter
|--------------------------------------------------------------------------
*/
if ($condition !== '') {

    $sql .= " AND p.condition_type = ? ";

    $params[] = $condition;

    $types .= 's';
}

$effectivePriceSql = "CASE
    WHEN p.sale_price IS NOT NULL AND p.sale_price > 0 THEN p.sale_price
    ELSE p.price
END";


/*
|--------------------------------------------------------------------------
| Minimum Price
|--------------------------------------------------------------------------
*/
if ($min_price !== '') {

    $sql .= " AND $effectivePriceSql >= ? ";

    $params[] = (float) $min_price;

    $types .= 'd';
}


/*
|--------------------------------------------------------------------------
| Maximum Price
|--------------------------------------------------------------------------
*/
if ($max_price !== '') {

    $sql .= " AND $effectivePriceSql <= ? ";

    $params[] = (float) $max_price;

    $types .= 'd';
}


/*
|--------------------------------------------------------------------------
| Ordering
|--------------------------------------------------------------------------
*/
$sortOrders = [
    'recommended' => 'p.featured DESC, p.created_at DESC, p.id DESC',
    'price_asc' => $effectivePriceSql . ' ASC, p.id ASC',
    'price_desc' => $effectivePriceSql . ' DESC, p.id DESC',
    'popularity' => 'popularity DESC, p.featured DESC, p.created_at DESC, p.id DESC',
    'name_asc' => 'p.name ASC, p.id ASC',
    'name_desc' => 'p.name DESC, p.id DESC',
    'rating_desc' => 'average_rating DESC, review_count DESC, p.featured DESC, p.created_at DESC, p.id DESC',
    'newest' => 'p.created_at DESC, p.id DESC',
    'oldest' => 'p.created_at ASC, p.id ASC',
];

$sql .= "
    ORDER BY " . $sortOrders[$sort];


/*
|--------------------------------------------------------------------------
| Execute Query
|--------------------------------------------------------------------------
*/
$products = [];

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {

    if (!empty($params)) {

        mysqli_stmt_bind_param(
            $stmt,
            $types,
            ...$params
        );
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($result) {

        while ($row = mysqli_fetch_assoc($result)) {

            $products[] = $row;
        }
    }

    mysqli_stmt_close($stmt);
}

// Load the saved product IDs once so search and category cards show the
// correct heart state before the user interacts with them.
$wishlistProductIds = [];
if (isset($_SESSION['user_id'])) {
    $wishlistStmt = mysqli_prepare($conn, 'SELECT product_id FROM wishlist WHERE user_id = ?');
    if ($wishlistStmt) {
        $wishlistUserId = (int) $_SESSION['user_id'];
        mysqli_stmt_bind_param($wishlistStmt, 'i', $wishlistUserId);
        mysqli_stmt_execute($wishlistStmt);
        $wishlistResult = mysqli_stmt_get_result($wishlistStmt);
        if ($wishlistResult) {
            while ($wishlistRow = mysqli_fetch_assoc($wishlistResult)) {
                $wishlistProductIds[(int) $wishlistRow['product_id']] = true;
            }
        }
        mysqli_stmt_close($wishlistStmt);
    }
} else {
    $guestWishlist = $_SESSION['guest_wishlist'] ?? [];
    if (!$guestWishlist && !empty($_COOKIE['store_guest_wishlist'])) {
        $guestWishlist = json_decode((string) $_COOKIE['store_guest_wishlist'], true) ?: [];
    }
    if (is_array($guestWishlist)) {
        foreach ($guestWishlist as $guestProductId) {
            $wishlistProductIds[(int) $guestProductId] = true;
        }
    }
}


/*
|--------------------------------------------------------------------------
| Categories
|--------------------------------------------------------------------------
*/
$categories = [];

$categoryQuery = mysqli_query(
    $conn,
    "
    SELECT
        id,
        name
    FROM categories
    WHERE status = 'active'
    ORDER BY name ASC
    "
);

if ($categoryQuery) {

    while ($row = mysqli_fetch_assoc($categoryQuery)) {

        $categories[] = $row;
    }
}


/*
|--------------------------------------------------------------------------
| Brands
|--------------------------------------------------------------------------
|
| Important:
| If New / Used / Refurbished is selected,
| only brands having products of that condition
| are shown.
|
|--------------------------------------------------------------------------
*/
$brands = [];

$brandSql = "
    SELECT DISTINCT
        b.id,
        b.name

    FROM brands b

    INNER JOIN products p
        ON p.brand_id = b.id
        OR (
            p.brand_id IS NULL
            AND LOWER(p.name) LIKE CONCAT(LOWER(b.name), ' %')
        )

    WHERE b.status = 'active'
    AND p.status IN ('available', 'out_of_stock')
";


if ($condition !== '') {

    $brandSql .= "
        AND p.condition_type = ?
    ";
}


$brandSql .= "
    ORDER BY b.name ASC
";


$brandStmt = mysqli_prepare(
    $conn,
    $brandSql
);

if ($brandStmt) {

    if ($condition !== '') {

        mysqli_stmt_bind_param(
            $brandStmt,
            "s",
            $condition
        );
    }

    mysqli_stmt_execute($brandStmt);

    $brandResult = mysqli_stmt_get_result($brandStmt);

    if ($brandResult) {

        while ($row = mysqli_fetch_assoc($brandResult)) {

            $brands[] = $row;
        }
    }

    mysqli_stmt_close($brandStmt);
}


/*
|--------------------------------------------------------------------------
| Active Filter Count
|--------------------------------------------------------------------------
*/
$activeFilters = 0;

if ($search !== '') {
    $activeFilters++;
}

if ($category_id > 0) {
    $activeFilters++;
}

if ($brand_id > 0) {
    $activeFilters++;
}

if ($condition !== '') {
    $activeFilters++;
}

if ($min_price !== '') {
    $activeFilters++;
}

if ($max_price !== '') {
    $activeFilters++;
}

if ($spec_value !== '') {
    $activeFilters++;
}


/*
|--------------------------------------------------------------------------
| Helper for Product Image
|--------------------------------------------------------------------------
*/
function productImageUrl($image)
{
    if (!empty($image)) {
        return '../uploads/products/' . $image;
    }

    return '../images/product-placeholder.png';
}


/*
|--------------------------------------------------------------------------
| Price Helper
|--------------------------------------------------------------------------
*/
function productFinalPrice($product)
{
    if (
        isset($product['sale_price']) &&
        $product['sale_price'] !== null &&
        $product['sale_price'] !== '' &&
        (float) $product['sale_price'] > 0
    ) {
        return (float) $product['sale_price'];
    }

    return (float) $product['price'];
}


/*
|--------------------------------------------------------------------------
| Header
|--------------------------------------------------------------------------
*/

?>

<!DOCTYPE html>

<html lang="en">
    
<head>      
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <meta charset="UTF-8">
    
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
        >

    <title>
        <?php echo htmlspecialchars($pageTitle); ?> | Suris Tech
    </title>

    
    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>


    <!-- Existing Frontend CSS -->
<link rel="stylesheet" href="/E-commerce-store/css/tailwind.css?v=20261203-2">
<style>
    /* Back to Top button */
.home-back-to-top {
    position: fixed !important;
    right: 14px !important;
    bottom: 155px !important;
    z-index: 998 !important;
}

/* WhatsApp floating button */
.sf-whatsapp-float {
    position: fixed !important;
    right: 14px !important;
    bottom: 90px !important;
    z-index: 999 !important;
}

/* Mobile bottom navigation */
@media (max-width: 768px) {
    .home-back-to-top {
        right: 14px !important;
        bottom: 155px !important;
    }

    .sf-whatsapp-float {
        right: 14px !important;
        bottom: 90px !important;
    }
}

/* =====================================
   RESPONSIVE LAYOUT FIX
===================================== */

/* Prevent horizontal scrolling */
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

/* Desktop / PC */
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

</style>
</head>


<body class="bg-gray-50">
    <?php include __DIR__ . "/../partials-frontend/partials/header.php"; ?>


<main class="min-h-screen">


    <!-- =========================================================
         PAGE HEADER
    ========================================================== -->

    <section class="catalog-page-heading bg-white border-b border-gray-200">

        <div class="catalog-page-heading-inner max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5">

                <div>

                    <div class="text-sm text-gray-500 mb-2">

                        <a
                            href="<?php echo htmlspecialchars($storeBase); ?>/index.php"
                            class="hover:text-gray-900"
                        >
                            Home
                        </a>

                        <span class="mx-2">/</span>

                        <span>Products</span>

                    </div>


                    <h1 class="text-3xl md:text-4xl font-bold text-gray-900">

                        <?php echo htmlspecialchars($pageTitle); ?>

                    </h1>


                    <?php if ($condition !== ''): ?>

                        <p class="mt-2 text-gray-600">

                            Showing
                            <strong>
                                <?php echo ucfirst($condition); ?>
                            </strong>
                            products only.

                        </p>

                    <?php else: ?>

                        <p class="mt-2 text-gray-600">

                            Explore laptops, desktops, components and accessories.

                        </p>

                    <?php endif; ?>

                </div>


                <!-- Condition Quick Links -->

                <div class="catalog-condition-links flex flex-wrap gap-2" aria-label="Filter by product condition">

                    <a
                        href="<?php echo htmlspecialchars($storeBase); ?>/products/index.php"
                        aria-current="<?php echo $condition === '' ? 'page' : 'false'; ?>"
                        class="px-4 py-2 rounded-lg border text-sm font-medium
                        <?php echo $condition === '' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300'; ?>"
                    >
                        All
                    </a>


                    <a
                        href="<?php echo htmlspecialchars($storeBase); ?>/products/index.php?condition=new"
                        aria-current="<?php echo $condition === 'new' ? 'page' : 'false'; ?>"
                        class="px-4 py-2 rounded-lg border text-sm font-medium
                        <?php echo $condition === 'new' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300'; ?>"
                    >
                        New
                    </a>


                    <a
                        href="<?php echo htmlspecialchars($storeBase); ?>/products/index.php?condition=used"
                        aria-current="<?php echo $condition === 'used' ? 'page' : 'false'; ?>"
                        class="px-4 py-2 rounded-lg border text-sm font-medium
                        <?php echo $condition === 'used' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300'; ?>"
                    >
                        Used
                    </a>


                    <a
                        href="<?php echo htmlspecialchars($storeBase); ?>/products/index.php?condition=refurbished"
                        aria-current="<?php echo $condition === 'refurbished' ? 'page' : 'false'; ?>"
                        class="px-4 py-2 rounded-lg border text-sm font-medium
                        <?php echo $condition === 'refurbished' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-300'; ?>"
                    >
                        Refurbished
                    </a>

                </div>

            </div>

        </div>

    </section>



    <!-- =========================================================
         SHOP AREA
    ========================================================== -->

    <section class="catalog-shop-area max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <div class="catalog-shop-layout grid grid-cols-1 lg:grid-cols-4 gap-8">


            <!-- =================================================
                 FILTER SIDEBAR
            ================================================== -->

            <aside class="catalog-filter-aside lg:col-span-1">

                <div class="catalog-filter-panel store-filter-panel is-collapsed bg-white border border-gray-200 rounded-2xl p-5 sticky top-5">

                    <div class="flex items-center justify-between mb-5">

                        <h2 class="text-lg font-bold text-gray-900">
                            Filters
                        </h2>

                        <div class="catalog-filter-heading-actions">
                            <button
                                type="button"
                                class="catalog-filter-toggle"
                                aria-expanded="false"
                                aria-controls="catalogFilterForm"
                            >
                                Show filters
                            </button>

                            <?php if ($activeFilters > 0): ?>
                                <a
                                    href="<?php echo htmlspecialchars($storeBase); ?>/products/index.php"
                                    class="text-sm text-gray-500 hover:text-gray-900"
                                >
                                    Clear All
                                </a>
                            <?php endif; ?>
                        </div>

                    </div>


                    <form
                        id="catalogFilterForm"
                        action="<?php echo htmlspecialchars($storeBase); ?>/products/index.php"
                        method="get"
                    >


                        <!-- Keep condition when filtering -->
                        <?php if ($condition !== ''): ?>

                            <input
                                type="hidden"
                                name="condition"
                                value="<?php echo htmlspecialchars($condition); ?>"
                            >

                        <?php endif; ?>

                        <?php if ($spec_value !== ''): ?>
                            <input
                                type="hidden"
                                name="spec_value"
                                value="<?php echo htmlspecialchars($spec_value, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                        <?php endif; ?>

                            <input
                                type="hidden"
                                name="sort"
                                value="<?php echo htmlspecialchars($sort, ENT_QUOTES, 'UTF-8'); ?>"
                            >


                        <!-- Search -->

                        <div class="mb-6">

                            <label class="store-filter-label block text-sm font-semibold mb-2">
                                Search
                            </label>

                            <input
                                type="text"
                                name="q"
                                value="<?php echo htmlspecialchars($search); ?>"
                                placeholder="Search products..."
                                class="store-filter-field w-full rounded-lg border px-3 py-2.5 text-sm"
                            >

                        </div>



                        <!-- Category -->

                        <div class="mb-6">

                            <label class="store-filter-label block text-sm font-semibold mb-2">
                                Category
                            </label>

                            <select
                                name="category"
                                class="store-filter-field w-full rounded-lg border px-3 py-2.5 text-sm bg-white"
                            >

                                <option value="0">
                                    All Categories
                                </option>

                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?php echo (int) $category['id']; ?>"
                                        <?php echo $category_id === (int) $category['id'] ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>



                        <!-- Brand -->

                        <div class="mb-6">

                            <label class="store-filter-label block text-sm font-semibold mb-2">
                                Brand
                            </label>

                            <select
                                name="brand"
                                class="store-filter-field w-full rounded-lg border px-3 py-2.5 text-sm bg-white"
                            >

                                <option value="0">
                                    All Brands
                                </option>

                                <?php foreach ($brands as $brand): ?>

                                    <option
                                        value="<?php echo (int) $brand['id']; ?>"
                                        <?php echo $brand_id === (int) $brand['id'] ? 'selected' : ''; ?>
                                    >
                                        <?php echo htmlspecialchars($brand['name']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>



                        <!-- Condition -->

                        <div class="mb-6">

                            <label class="store-filter-label block text-sm font-semibold mb-2">
                                Condition
                            </label>

                            <select
                                name="condition"
                                class="store-filter-field w-full rounded-lg border px-3 py-2.5 text-sm bg-white"
                            >

                                <option
                                    value=""
                                    <?php echo $condition === '' ? 'selected' : ''; ?>
                                >
                                    All Conditions
                                </option>

                                <option
                                    value="new"
                                    <?php echo $condition === 'new' ? 'selected' : ''; ?>
                                >
                                    New
                                </option>

                                <option
                                    value="used"
                                    <?php echo $condition === 'used' ? 'selected' : ''; ?>
                                >
                                    Used
                                </option>

                                <option
                                    value="refurbished"
                                    <?php echo $condition === 'refurbished' ? 'selected' : ''; ?>
                                >
                                    Refurbished
                                </option>

                            </select>

                        </div>



                        <!-- Price -->

                        <div class="mb-6">

                            <label class="store-filter-label block text-sm font-semibold mb-2">
                                Price Range
                            </label>

                            <div class="grid grid-cols-2 gap-2">

                                <input
                                    type="number"
                                    name="min_price"
                                    value="<?php echo htmlspecialchars($min_price); ?>"
                                    placeholder="Min"
                                    min="0"
                                    class="store-filter-field w-full rounded-lg border px-3 py-2.5 text-sm"
                                >

                                <input
                                    type="number"
                                    name="max_price"
                                    value="<?php echo htmlspecialchars($max_price); ?>"
                                    placeholder="Max"
                                    min="0"
                                    class="store-filter-field w-full rounded-lg border px-3 py-2.5 text-sm"
                                >

                            </div>

                        </div>



                        <button
                            type="submit"
                            class="store-filter-submit w-full rounded-lg py-3 font-semibold text-sm"
                        >
                            Apply Filters
                        </button>

                    </form>

                </div>

            </aside>



            <!-- =================================================
                 PRODUCTS
            ================================================== -->

            <div class="catalog-results lg:col-span-3">


                <!-- Results Top -->

                <div class="catalog-results-top flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">

                    <div>

                        <p class="text-sm text-gray-500">

                            <?php echo count($products); ?>

                            product<?php echo count($products) === 1 ? '' : 's'; ?>

                            found

                        </p>

                    </div>


                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <?php if ($condition !== ''): ?>
                            <div class="text-sm">
                                <span class="text-gray-500">Condition:</span>
                                <strong class="text-gray-900"><?php echo ucfirst($condition); ?></strong>
                            </div>
                        <?php endif; ?>

                        <form
                            id="catalogSortForm"
                            action="<?php echo htmlspecialchars($storeBase); ?>/products/index.php"
                            method="get"
                            class="flex items-center gap-2"
                        >
                            <input type="hidden" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="category" value="<?php echo $category_id; ?>">
                            <input type="hidden" name="brand" value="<?php echo $brand_id; ?>">
                            <?php if ($spec_value !== ''): ?>
                                <input
                                    type="hidden"
                                    name="spec_value"
                                    value="<?php echo htmlspecialchars($spec_value, ENT_QUOTES, 'UTF-8'); ?>"
                                >
                            <?php endif; ?>
                            <input type="hidden" name="condition" value="<?php echo htmlspecialchars($condition, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="min_price" value="<?php echo htmlspecialchars($min_price, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="max_price" value="<?php echo htmlspecialchars($max_price, ENT_QUOTES, 'UTF-8'); ?>">

                            <label for="catalogSort" class="text-sm font-semibold text-gray-700 whitespace-nowrap">
                                Sort by
                            </label>
                            <select
                                id="catalogSort"
                                name="sort"
                                class="store-filter-field rounded-lg border px-3 py-2 text-sm bg-white"
                                onchange="this.form.submit()"
                            >
                                <option value="recommended" <?php echo $sort === 'recommended' ? 'selected' : ''; ?>>Recommended</option>
                                <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="popularity" <?php echo $sort === 'popularity' ? 'selected' : ''; ?>>Popularity</option>
                                <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                                <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                                <option value="rating_desc" <?php echo $sort === 'rating_desc' ? 'selected' : ''; ?>>Highest Rated</option>
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Recently Added</option>
                                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                            </select>
                        </form>
                    </div>

                </div>



                <!-- Product Grid -->

                <?php if (!empty($products)): ?>

                    <div class="catalog-product-grid grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">


                        <?php foreach ($products as $product): ?>

                            <?php

                            $productId = (int) $product['id'];

                            $productName = $product['name'];

                            $finalPrice = productFinalPrice($product);

                            $oldPrice = (float) $product['price'];

                            $salePrice = $product['sale_price'];

                            $imageUrl = productImageUrl(
                                $product['primary_image'] ?? ''
                            );

                            $hoverImage = $product['hover_image'] ?? '';
                            $hoverImageUrl = $hoverImage !== ''
                                ? productImageUrl($hoverImage)
                                : '';

                            $conditionType = strtolower(
                                $product['condition_type']
                            );

                            $averageRating = (float) $product['average_rating'];

                            $reviewCount = (int) $product['review_count'];

                            ?>


                            <article class="catalog-product-card store-product-card bg-white border border-gray-200 rounded-2xl overflow-hidden group">


                                <!-- Product Image -->

                                <div class="relative bg-gray-100 aspect-square overflow-hidden">


                                    <a
                                        href="<?php echo htmlspecialchars($storeBase); ?>/products/detail.php?id=<?php echo $productId; ?>"
                                        class="catalog-product-image-link relative block w-full h-full"
                                    >

                                        <img
                                            src="<?php echo htmlspecialchars($imageUrl); ?>"
                                            alt="<?php echo htmlspecialchars($productName); ?>"
                                            class="catalog-product-image catalog-product-primary-image w-full h-full object-contain p-5"
                                            loading="lazy"
                                            onerror="this.src='<?php echo htmlspecialchars($storeBase); ?>/images/product-placeholder.png';"
                                        >

                                        <?php if ($hoverImageUrl !== '' && $hoverImage !== ($product['primary_image'] ?? '')): ?>
                                            <img
                                                src="<?php echo htmlspecialchars($hoverImageUrl); ?>"
                                                alt="<?php echo htmlspecialchars($productName); ?>"
                                                class="catalog-product-image catalog-product-hover-image w-full h-full object-contain p-5"
                                                loading="lazy"
                                                aria-hidden="true"
                                                onerror="this.style.display='none';"
                                            >
                                        <?php endif; ?>

                                    </a>



                                    <!-- Featured -->

                                    <?php if ((int) $product['featured'] === 1): ?>

                                        <span class="absolute top-3 left-3 bg-gray-900 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                                            Featured
                                        </span>

                                    <?php endif; ?>



                                    <!-- Condition Badge -->

                                    <?php if ($conditionType === 'used'): ?>

                                        <span class="absolute top-3 right-3 bg-gray-800 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                                            Used
                                        </span>

                                    <?php elseif ($conditionType === 'refurbished'): ?>

                                        <span class="absolute top-3 right-3 bg-gray-700 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                                            Refurbished
                                        </span>

                                    <?php else: ?>

                                        <span class="absolute top-3 right-3 bg-white text-gray-900 border border-gray-200 text-xs font-bold px-2.5 py-1 rounded-full">
                                            New
                                        </span>

                                    <?php endif; ?>


                                </div>



                                <!-- Product Content -->

                                <div class="p-5">


                                    <!-- Category / Brand -->

                                    <div class="catalog-product-meta flex items-center gap-2 text-xs text-gray-500 mb-2">

                                        <?php if (!empty($product['brand_name'])): ?>

                                            <span>
                                                <?php echo htmlspecialchars($product['brand_name']); ?>
                                            </span>

                                        <?php endif; ?>


                                        <?php if (!empty($product['category_name'])): ?>

                                            <?php if (!empty($product['brand_name'])): ?>

                                                <span>&#8226;</span>

                                            <?php endif; ?>

                                            <span>
                                                <?php echo htmlspecialchars($product['category_name']); ?>
                                            </span>

                                        <?php endif; ?>

                                    </div>



                                    <!-- Product Name -->

                                    <h2 class="catalog-product-name text-base font-bold text-gray-900 line-clamp-2 min-h-[48px]">

                                        <a
                                            href="<?php echo htmlspecialchars($storeBase); ?>/products/detail.php?id=<?php echo $productId; ?>"
                                            class="hover:text-gray-600 transition"
                                        >

                                            <?php echo htmlspecialchars($productName); ?>

                                        </a>

                                    </h2>



                                    <!-- Rating -->

                                    <?php if ($reviewCount > 0): ?>

                                        <div class="flex items-center gap-2 mt-3">

                                            <div class="flex items-center">

                                                <?php

                                                $roundedRating = (int) round(
                                                    $averageRating
                                                );

                                                for (
                                                    $star = 1;
                                                    $star <= 5;
                                                    $star++
                                                ):

                                                ?>

                                                    <span
                                                        class="<?php echo $star <= $roundedRating ? 'text-yellow-500' : 'text-gray-300'; ?>"
                                                    >
                                                        &#9733;
                                                    </span>

                                                <?php endfor; ?>

                                            </div>

                                            <span class="text-xs text-gray-500">

                                                <?php echo number_format($averageRating, 1); ?>

                                                (<?php echo $reviewCount; ?>)

                                            </span>

                                        </div>

                                    <?php endif; ?>



                                    <!-- Price -->

                                    <div class="mt-4">

                                        <?php if (
                                            $salePrice !== null &&
                                            $salePrice !== '' &&
                                            (float) $salePrice > 0 &&
                                            (float) $salePrice < $oldPrice
                                        ): ?>

                                            <div class="flex items-center gap-2 flex-wrap">

                                                <span class="text-xl font-bold text-gray-900">

                                                    Rs.
                                                    <?php echo number_format($finalPrice); ?>

                                                </span>

                                                <span class="text-sm text-gray-400 line-through">

                                                    Rs.
                                                    <?php echo number_format($oldPrice); ?>

                                                </span>

                                            </div>

                                        <?php else: ?>

                                            <span class="text-xl font-bold text-gray-900">

                                                Rs.
                                                <?php echo number_format($finalPrice); ?>

                                            </span>

                                        <?php endif; ?>

                                    </div>



                                    <!-- Stock -->

                                    <div class="mt-2 text-sm">

                                        <?php if ((int) $product['stock'] > 0): ?>

                                            <span class="text-gray-600">

                                                <?php echo (int) $product['stock']; ?>
                                                in stock

                                            </span>

                                        <?php else: ?>

                                            <span class="text-red-600 font-medium">
                                                Out of stock
                                            </span>

                                        <?php endif; ?>

                                    </div>



                                    <!-- Warranty -->

                                    <?php if (!empty($product['warranty'])): ?>

                                        <div class="mt-2 text-xs text-gray-500">

                                            Warranty:
                                            <?php echo htmlspecialchars($product['warranty']); ?>

                                        </div>

                                    <?php endif; ?>



                                    <!-- Actions -->

                                    <div class="catalog-product-actions mt-5 flex gap-2">


                                        <!-- View Product -->

                                        <a
                                            href="<?php echo htmlspecialchars($storeBase); ?>/products/detail.php?id=<?php echo $productId; ?>"
                                            class="catalog-view-product flex-1 text-center rounded-lg border border-gray-300 px-3 py-2.5 text-sm font-semibold text-gray-800 hover:bg-gray-50 transition"
                                        >
                                            View Details
                                        </a>



                                        <!-- Wishlist -->

                                        <?php if ($productId > 0): ?>

                                            <form
                                                action="<?php echo htmlspecialchars($storeBase); ?>/wishlist/toggle.php"
                                                method="post"
                                                class="catalog-wishlist-form"
                                                data-wishlist-toggle
                                            >

                                                <input
                                                    type="hidden"
                                                    name="product_id"
                                                    value="<?php echo $productId; ?>"
                                                >

                                                <button
                                                    type="button"
                                                    data-wishlist-button
                                                    aria-label="<?php echo isset($wishlistProductIds[$productId]) ? 'Remove from wishlist' : 'Add to wishlist'; ?>"
                                                    aria-pressed="<?php echo isset($wishlistProductIds[$productId]) ? 'true' : 'false'; ?>"
                                                    title="<?php echo isset($wishlistProductIds[$productId]) ? 'Remove from wishlist' : 'Add to wishlist'; ?>"
                                                    class="w-11 h-11 rounded-lg border border-gray-300 flex items-center justify-center text-gray-700 hover:bg-gray-50 transition<?php echo isset($wishlistProductIds[$productId]) ? ' is-saved' : ''; ?>"
                                                >
                                                    &#9825;
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <a
                                                href="<?php echo htmlspecialchars($storeBase); ?>/auth/login.php"
                                                aria-label="Login to add to wishlist"
                                                class="w-11 h-11 rounded-lg border border-gray-300 flex items-center justify-center text-gray-700 hover:bg-gray-50 transition"
                                            >
                                                &#9825;
                                            </a>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>


                <?php else: ?>


                    <!-- =================================================
                         NO PRODUCTS
                    ================================================== -->

                    <div class="bg-white border border-gray-200 rounded-2xl p-10 text-center">

                        <!-- SVG search icon: no emoji encoding issue -->
                        <div class="flex justify-center mb-4" aria-hidden="true">
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                width="56"
                                height="56"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="#9ca3af"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                role="img"
                                aria-label="Search"
                            >
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-4-4"></path>
                            </svg>
                        </div>

                        <h2 class="text-xl font-bold text-gray-900">
                            No products found
                        </h2>

                        <p class="text-gray-500 mt-2 max-w-md mx-auto">

                            We couldn't find any products matching your
                            current filters.

                        </p>


                        <?php if ($condition !== ''): ?>

                            <p class="text-sm text-gray-500 mt-2">

                                Try checking another condition such as
                                New, Used or Refurbished.

                            </p>

                        <?php endif; ?>


                        <a
                            href="<?php echo htmlspecialchars($storeBase); ?>/products/index.php"
                            class="inline-block mt-6 bg-gray-900 text-white px-5 py-3 rounded-lg font-semibold hover:bg-gray-800 transition"
                        >
                            View All Products
                        </a>

                    </div>


                <?php endif; ?>

            </div>

        </div>

    </section>

</main>
<button
    type="button"
    class="home-back-to-top"
    id="homeBackToTop"
    aria-label="Back to top"
    title="Back to top">
    &#8593;
</button>
<script>
(function () {
    var filterPanel = document.querySelector(".catalog-filter-panel");
    var filterToggle = document.querySelector(".catalog-filter-toggle");
    var filterForm = document.getElementById("catalogFilterForm");

    if (filterPanel && filterToggle && filterForm) {
        document.documentElement.classList.add("js");

        filterToggle.addEventListener("click", function () {
            var isExpanded = filterToggle.getAttribute("aria-expanded") === "true";
            filterToggle.setAttribute("aria-expanded", String(!isExpanded));
            filterToggle.textContent = isExpanded ? "Show filters" : "Hide filters";
            filterPanel.classList.toggle("is-collapsed", isExpanded);
        });
    }

    const button = document.getElementById("homeBackToTop");

    if (!button) return;

    function updateButton() {
        button.classList.toggle(
            "is-visible",
            window.scrollY > 200
        );
    }

    window.addEventListener("scroll", updateButton, {
        passive: true
    });

    button.addEventListener("click", function () {
        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    });

    updateButton();
})();

</script>

<?php

/*
|--------------------------------------------------------------------------
| Footer
|--------------------------------------------------------------------------
*/
include "../partials-frontend/partials/footer.php";

?>

</body>

</html>
