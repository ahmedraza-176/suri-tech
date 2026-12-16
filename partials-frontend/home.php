<?php
/*
|--------------------------------------------------------------------------
| E-COMMERCE STORE HOMEPAGE
| File: partials-frontend/home.php
| Header and footer are included by root index.php.
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['guest_wishlist']) && !empty($_COOKIE['store_guest_wishlist'])) {
    $savedGuestWishlist = json_decode((string) $_COOKIE['store_guest_wishlist'], true);
    if (is_array($savedGuestWishlist)) {
        $_SESSION['guest_wishlist'] = array_values(array_unique(array_filter(
            array_map('intval', $savedGuestWishlist),
            static fn ($id) => $id > 0
        )));
    }
}

require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/store-contacts.php';

$storeBase = '/E-commerce-store';
$imageFallback = 'https://placehold.co/640x480/f3f6fb/64748b?text=Product';
$categoryFallback = 'https://placehold.co/420x300/f3f6fb/64748b?text=Category';
$whatsappNumber = $storeContactOptions[0]['whatsapp'];
$whatsappURL = 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode(
    'Assalam-o-Alaikum! I want to know more about your products.'
);

if (!function_exists('homeEscape')) {
    function homeEscape($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('homeMoney')) {
    function homeMoney($amount): string
    {
        return 'Rs. ' . number_format((float)$amount, 0);
    }
}

/*
* Resolve image paths against the actual project directory.
* Supports paths such as:
* uploads/products/item.jpg
* /E-commerce-store/uploads/products/item.jpg
* E-commerce-store/uploads/products/item.jpg
* and full http/https URLs.
*/
if (!function_exists('homeImage')) {
    function homeImage($image, string $fallback): string
    {
        $image = trim(str_replace('\\', '/', (string)($image ?? '')));

        if ($image === '') {
            return $fallback;
        }

        // Full external URL
        if (preg_match('~^(https?:)?//~i', $image)) {
            return str_starts_with($image, '//') ? 'https:' . $image : $image;
        }

        // Remove query strings/fragments and project URL prefix
        $image = preg_replace('~[?#].*$~', '', $image);
        $image = preg_replace('~^/?E-commerce-store/~i', '', $image);
        $image = ltrim($image, '/');

        $projectRoot = realpath(__DIR__ . '/..');
        if (!$projectRoot) {
            return $fallback;
        }

        $baseName = basename($image);

        // First try the path saved in the database, then common upload folders.
        $candidates = [
            $image,
            'uploads/categories/' . $baseName,
            'uploads/category/' . $baseName,
            'uploads/category-images/' . $baseName,
            'uploads/products/' . $baseName,
            'uploads/brands/' . $baseName,
            'uploads/' . $baseName,
            'admin/uploads/categories/' . $baseName,
            'admin/uploads/category/' . $baseName,
            'admin/uploads/' . $baseName,
            'images/categories/' . $baseName,
            'images/category/' . $baseName,
            'images/products/' . $baseName,
            'images/brands/' . $baseName,
            'images/' . $baseName,
            'assets/images/categories/' . $baseName,
            'assets/images/products/' . $baseName,
            'assets/images/' . $baseName,
        ];

        foreach (array_unique($candidates) as $candidate) {
            $candidate = ltrim(str_replace('\\', '/', $candidate), '/');
            $filePath = $projectRoot . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $candidate);

            if (is_file($filePath)) {
                return '/E-commerce-store/' . $candidate;
            }
        }

        // If the exact directory is different, search only likely media folders
        // for the filename stored in the database.
        $searchRoots = [
            $projectRoot . '/uploads',
            $projectRoot . '/images',
            $projectRoot . '/assets/images',
            $projectRoot . '/admin/uploads',
        ];

        foreach ($searchRoots as $searchRoot) {
            if (!is_dir($searchRoot)) {
                continue;
            }

            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator(
                        $searchRoot,
                        FilesystemIterator::SKIP_DOTS
                    ),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($iterator as $fileInfo) {
                    if ($fileInfo->isFile() && strcasecmp($fileInfo->getFilename(), $baseName) === 0) {
                        $realFile = str_replace('\\', '/', $fileInfo->getPathname());
                        $relativePath = ltrim(str_replace(str_replace('\\', '/', $projectRoot), '', $realFile), '/');
                        return '/E-commerce-store/' . $relativePath;
                    }
                }
            } catch (Throwable $e) {
                error_log('Homepage image lookup error: ' . $e->getMessage());
            }
        }

        // Avoid showing a broken image if the saved filename cannot be found.
        return $fallback;
    }
}

if (!function_exists('homeFetchAll')) {
    function homeFetchAll(mysqli $conn, string $sql): array
    {
        $rows = [];
        try {
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $rows[] = $row;
                }
                $result->free();
            }
        } catch (Throwable $e) {
            error_log('Homepage query error: ' . $e->getMessage());
        }
        return $rows;
    }
}

/* Active categories */
$homeCategories = homeFetchAll(
    $conn,
    "SELECT id, name, slug, description, image
    FROM categories
    WHERE status = 'active'
    ORDER BY name ASC
    LIMIT 12"
);

/* Active brands */
$homeBrands = homeFetchAll(
    $conn,
    "SELECT *
    FROM brands
    ORDER BY id DESC
    LIMIT 12"
);

/* Latest approved customer reviews */
$homeReviews = homeFetchAll(
    $conn,
    "SELECT r.rating, r.review, r.created_at,
            COALESCE(u.full_name, 'Guest Customer') AS customer_name,
            p.name AS product_name
    FROM reviews r
    LEFT JOIN users u ON u.id = r.user_id
    LEFT JOIN products p ON p.id = r.product_id
    WHERE r.status = 'approved'
    AND r.review IS NOT NULL
    AND TRIM(r.review) <> ''
    ORDER BY r.created_at DESC
    LIMIT 4"
);

/* Active homepage hero slides */
$homeHeroSlides = homeFetchAll(
    $conn,
    "SELECT
        id,
        heading,
        highlight_text,
        description,
        badge_text,
        image,
        primary_button_text,
        primary_button_link,
        secondary_button_text,
        secondary_button_link
    FROM homepage_hero_slides
    WHERE status = 'active'
    ORDER BY sort_order ASC, id DESC"
);

/*
* Product image column is product_images.image (not image_path).
*/
if (!function_exists('getHomeProducts')) {
    function getHomeProducts(mysqli $conn, bool $featured = false): array
    {
        $products = [];

        $sql = "
            SELECT
                p.id,
                p.name,
                p.slug,
                p.description,
                p.price,
                p.sale_price,
                p.stock,
                p.condition_type,
                p.warranty,
                p.featured,
                c.name AS category_name,
                b.name AS brand_name,
                (
                    SELECT pi.image
                    FROM product_images pi
                    WHERE pi.product_id = p.id
                    ORDER BY COALESCE(pi.is_primary, 0) DESC
                    LIMIT 1
                ) AS product_image,
                (
                    SELECT pi.image
                    FROM product_images pi
                    WHERE pi.product_id = p.id
                    ORDER BY COALESCE(pi.is_primary, 0) DESC
                    LIMIT 1 OFFSET 1
                ) AS hover_image,
                COALESCE((
                    SELECT AVG(r.rating)
                    FROM reviews r
                    WHERE r.product_id = p.id
                    AND r.status = 'approved'
                ), 0) AS average_rating,
                (
                    SELECT COUNT(*)
                    FROM reviews r
                    WHERE r.product_id = p.id
                    AND r.status = 'approved'
                ) AS review_count
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands b ON b.id = p.brand_id
            WHERE p.status = 'available'
        ";

        if ($featured) {
            $sql .= " AND p.featured = 1";
        }

        $sql .= " ORDER BY p.created_at DESC LIMIT 8";

        try {
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $products[] = $row;
                }
                $result->free();
            }
        } catch (Throwable $e) {
            error_log('Homepage products query error: ' . $e->getMessage());
        }

        return $products;
    }
}

$featuredProducts = getHomeProducts($conn, true);
$latestProducts = getHomeProducts($conn, false);

$homeWishlistIds = [];
if (!empty($_SESSION['user_id'])) {
    $savedWishlistRows = homeFetchAll(
        $conn,
        'SELECT product_id FROM wishlist WHERE user_id = ' . (int) $_SESSION['user_id']
    );
    $homeWishlistIds = array_map('intval', array_column($savedWishlistRows, 'product_id'));
} else {
    $guestWishlistItems = $_SESSION['guest_wishlist'] ?? [];
    $homeWishlistIds = array_values(array_unique(array_filter(
        array_map('intval', is_array($guestWishlistItems) ? $guestWishlistItems : [])
    )));
}
$homeWishlistLookup = array_fill_keys($homeWishlistIds, true);
foreach ($featuredProducts as &$homeProduct) {
    $homeProduct['is_wishlisted'] = isset($homeWishlistLookup[(int) $homeProduct['id']]);
}
unset($homeProduct);
foreach ($latestProducts as &$homeProduct) {
    $homeProduct['is_wishlisted'] = isset($homeWishlistLookup[(int) $homeProduct['id']]);
}
unset($homeProduct);

/* Product card */
if (!function_exists('homeProductCard')) {
    function homeProductCard(array $product, string $storeBase): void
    {
        $id = (int)($product['id'] ?? 0);
        $name = (string)($product['name'] ?? 'Product');
        $slug = trim((string)($product['slug'] ?? ''));
        $image = homeImage(
            $product['product_image'] ?? '',
            'https://placehold.co/640x480/f3f6fb/64748b?text=Product'
        );
        $hoverImageRaw = trim((string)($product['hover_image'] ?? ''));
        $hoverImage = $hoverImageRaw !== ''
            ? homeImage($hoverImageRaw, $image)
            : $image;
        $hasHoverImage = $hoverImageRaw !== '' && $hoverImage !== $image;

        $price = (float)($product['price'] ?? 0);
        $salePrice = (float)($product['sale_price'] ?? 0);
        $stock = (int)($product['stock'] ?? 0);
        $hasSale = $salePrice > 0 && $salePrice < $price;
        $displayPrice = $hasSale ? $salePrice : $price;
        $discount = $hasSale && $price > 0 ? (int)round((($price - $salePrice) / $price) * 100) : 0;
        $rating = (float)($product['average_rating'] ?? 0);
        $reviews = (int)($product['review_count'] ?? 0);
        $detailURL = $storeBase . '/products/detail.php?id=' . $id;
        if ($slug !== '') {
            $detailURL .= '&slug=' . rawurlencode($slug);
        }
        $cartURL = $storeBase . '/cart/add.php?product_id=' . $id;
        $isWishlisted = !empty($product['is_wishlisted']);

        ?>

        <article class="home-product-card">
            <div class="home-product-image-wrap">
                <a href="<?= homeEscape($detailURL); ?>" class="home-product-image-link" aria-label="View <?= homeEscape($name); ?>">
                    <img
                        src="<?= homeEscape($image); ?>"
                        alt="<?= homeEscape($name); ?>"
                        class="home-product-image home-primary-image"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='https://placehold.co/640x480/f3f6fb/64748b?text=Image+Unavailable';"
                    >
                    <?php if ($hasHoverImage): ?>
                        <img
                            src="<?= homeEscape($hoverImage); ?>"
                            alt="<?= homeEscape($name); ?>"
                            class="home-product-image home-hover-image"
                            loading="lazy"
                            aria-hidden="true"
                            onerror="this.style.display='none';"
                        >
                    <?php endif; ?>
                </a>

                <?php if ($discount > 0): ?>
                    <span class="home-sale-badge">-<?= $discount; ?>%</span>
                <?php endif; ?>

                <?php if (!empty($product['featured'])): ?>
                    <span class="home-featured-badge">Featured</span>
                <?php endif; ?>

                <form action="<?= homeEscape($storeBase); ?>/wishlist/toggle.php" method="post" class="home-wishlist-form" data-wishlist-toggle>
                    <input type="hidden" name="product_id" value="<?= $id; ?>">
                    <button type="button" data-wishlist-button class="home-wishlist-button<?= $isWishlisted ? ' is-saved' : ''; ?>" aria-label="<?= $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist'; ?>" aria-pressed="<?= $isWishlisted ? 'true' : 'false'; ?>" title="<?= $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist'; ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                    </button>
                </form>
            </div>

            <div class="home-product-info">
                <div class="home-product-meta">
                    <span><?= homeEscape($product['brand_name'] ?? 'Tech'); ?></span>
                    <?php if (!empty($product['condition_type'])): ?>
                        <span><?= homeEscape(ucfirst((string)$product['condition_type'])); ?></span>
                    <?php endif; ?>
                </div>

                <h3 class="home-product-title"><a href="<?= homeEscape($detailURL); ?>"><?= homeEscape($name); ?></a></h3>

                <div class="home-product-rating">
                    <span class="home-rating-stars" aria-label="Rating">
                        <?php for ($i = 1; $i <= 5; $i++) { echo $i <= (int)round($rating) ? '★' : '☆'; } ?>
                    </span>
                    <span class="home-rating-count">
                        <?= $reviews > 0 ? number_format($rating, 1) . ' (' . $reviews . ')' : 'No reviews'; ?>
                    </span>
                </div>

                <div class="home-product-pricing">
                    <span class="home-current-price"><?= homeEscape(homeMoney($displayPrice)); ?></span>
                    <?php if ($hasSale): ?><span class="home-old-price"><?= homeEscape(homeMoney($price)); ?></span><?php endif; ?>
                </div>

                <div class="home-stock-status <?= $stock > 0 ? 'is-in-stock' : 'is-out-of-stock'; ?>">
                    <span class="home-stock-dot"></span><?= $stock > 0 ? 'In Stock' : 'Out of Stock'; ?>
                </div>

                <div class="home-product-actions">
                    <a href="<?= homeEscape($detailURL); ?>" class="home-product-details">View Details</a>
                    <?php if ($stock > 0): ?>
                        <a href="<?= homeEscape($cartURL); ?>" class="home-add-cart" aria-label="Add <?= homeEscape($name); ?> to cart">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.5L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                            Add
                        </a>
                    <?php else: ?>
                        <button type="button" class="home-add-cart is-disabled" disabled>Unavailable</button>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php
    }
}
?>

<style>
/* =========================================
   SURI'S TECH - SMOOTH CARD ANIMATIONS
========================================= */

.home-page .home-product-card,
.home-page .home-category-card,
.home-page .home-journey-card,
.home-page .home-repair-card,
.home-page .home-repair-step,
.home-page .home-brand-card,
.home-page .home-review-card {
    transition:
        transform .3s cubic-bezier(.2,.7,.2,1),
        box-shadow .3s ease,
        border-color .3s ease,
        background-color .3s ease !important;
}

@media (hover: hover) and (pointer: fine) {
    .home-page .home-product-card:hover {
        transform: translateY(-6px);
        border-color: #b8cefa;
        box-shadow: 0 16px 32px rgba(21, 94, 239, .14);
    }

    .home-page .home-category-card:hover {
        transform: translateY(-6px);
        border-color: #9bbaff;
        box-shadow: 0 14px 28px rgba(21, 94, 239, .14);
    }

    .home-page .home-journey-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 18px 36px rgba(20, 40, 80, .18);
    }

    .home-page .home-repair-card:hover {
        transform: translateY(-5px);
        border-color: #8bb5ff;
        box-shadow: 0 14px 28px rgba(21, 94, 239, .13);
    }

    .home-page .home-repair-step:hover {
        transform: translateY(-4px);
        border-color: #8bb5ff;
        box-shadow: 0 10px 24px rgba(21, 94, 239, .12);
    }

    .home-page .home-brand-card:hover {
        transform: translateY(-5px);
        border-color: #9bbaff;
        box-shadow: 0 12px 25px rgba(21, 94, 239, .12);
    }

    .home-page .home-product-card:hover .home-product-image {
        transform: scale(1.06);
    }

    .home-page .home-repair-card:hover .home-repair-icon {
        transform: scale(1.08);
    }
}

.home-page .home-repair-icon {
    transition: transform .3s cubic-bezier(.2,.7,.2,1),
                background-color .3s ease,
                color .3s ease;
}

.home-page .home-journey-link svg {
    transition: transform .3s ease;
}

.home-page .home-button-primary,
.home-page .home-button-secondary,
.home-page .home-repair-btn,
.home-page .home-product-details,
.home-page .home-add-cart,
.home-page .home-category-arrow,
.home-page .home-wishlist-button {
    transition: all .28s cubic-bezier(.2,.7,.2,1) !important;
}

body.store-dark-mode .home-page .home-product-card:hover,
html.dark .home-page .home-product-card:hover {
    border-color: #3b82f6;
    box-shadow: 0 16px 32px rgba(59, 130, 246, .2);
}

body.store-dark-mode .home-page .home-category-card:hover,
html.dark .home-page .home-category-card:hover {
    border-color: #3b82f6;
    box-shadow: 0 14px 28px rgba(59, 130, 246, .18);
}

body.store-dark-mode .home-page .home-repair-card:hover,
body.store-dark-mode .home-page .home-repair-step:hover {
    border-color: #3b82f6;
    box-shadow: 0 12px 28px rgba(59, 130, 246, .18);
}

@media (max-width: 600px) {
    .home-page .home-product-card:hover,
    .home-page .home-category-card:hover,
    .home-page .home-repair-card:hover,
    .home-page .home-repair-step:hover {
        transform: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .home-page .home-product-card,
    .home-page .home-category-card,
    .home-page .home-journey-card,
    .home-page .home-repair-card,
    .home-page .home-repair-step,
    .home-page .home-brand-card,
    .home-page .home-review-card,
    .home-page .home-product-image {
        transition: none !important;
        animation: none !important;
    }
}

/* DATABASE HERO SLIDER */
.home-hero{
    position:relative;
    padding:55px 0 35px;
    background:linear-gradient(120deg,#f3f7ff,#eaf1ff 55%,#f9fbff);
    overflow:hidden;
}

.home-hero-slider{
    position:relative;
    min-height:410px;
}

.home-hero-slide{
    display:none;
    grid-template-columns:1.04fr .96fr;
    align-items:center;
    gap:38px;
    min-height:410px;
}

.home-hero-slide.active{
    display:grid;
    animation:homeHeroFade .55s ease both;
}

@keyframes homeHeroFade{
    from{opacity:1;transform:translateY(8px)}
    to{opacity:1;transform:translateY(0)}
}

.home-hero-content{
    position:relative;
    z-index:2;
    padding:16px 0;
}

.home-hero-pill{
    display:inline-flex;
    align-items:center;
    gap:9px;
    padding:9px 14px;
    border:1px solid #dbe7ff;
    border-radius:999px;
    background:#fff;
    color:#3158a9;
    font-size:11px;
    font-weight:850;
    letter-spacing:.5px;
}

.home-hero-pill-dot{
    width:7px;
    height:7px;
    border-radius:50%;
    background:#1dce88;
    box-shadow:0 0 0 4px #d8f8e9;
}

.home-hero-title{
    max-width:650px;
    margin:22px 0 18px;
    color:#101b31;
    font-size:clamp(40px,5vw,65px);
    line-height:1.06;
    font-weight:950;
    letter-spacing:-2.5px;
}

.home-hero-title span{
    display:block;
    color:var(--blue);
}

.home-hero-description{
    max-width:550px;
    margin:0;
    color:#59677e;
    font-size:16px;
    line-height:1.85;
}

.home-hero-actions{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin-top:27px;
}

.home-hero-visual{
    position:relative;
    min-width:0;
    display:flex;
    align-items:center;
    justify-content:center;
}

.home-hero-visual img{
    display:block;
    width:100%;
    height:380px;
    object-fit:contain;
    filter:drop-shadow(0 24px 32px #2a48731f);
}

.home-hero-controls{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:16px;
    margin-top:12px;
}

.home-hero-arrow{
    width:39px;
    height:39px;
    display:grid;
    place-items:center;
    border:1px solid #dce5f1;
    border-radius:50%;
    color:#25344c;
    background:#fff;
    cursor:pointer;
    transition:.2s;
}

.home-hero-arrow:hover{
    color:#fff;
    background:var(--blue);
    border-color:var(--blue);
}

.home-hero-arrow svg{
    width:18px;
    height:18px;
    fill:none;
    stroke:currentColor;
    stroke-width:2;
    stroke-linecap:round;
    stroke-linejoin:round;
}

.home-hero-dots{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:7px;
}

.home-hero-dot{
    width:8px;
    height:8px;
    padding:0;
    border:0;
    border-radius:20px;
    background:#cbd5e1;
    cursor:pointer;
    transition:.25s;
}

.home-hero-dot.active{
    width:23px;
    background:var(--blue);
}

.home-hero-empty{
    padding:35px 0;
    color:#64748b;
}

.home-hero-empty h1{
    color:#101b31;
    font-size:clamp(38px,5vw,60px);
    line-height:1.1;
    font-weight:950;
}

@media(max-width:760px){
    .home-hero{padding-top:32px}

    .home-hero-slider,
    .home-hero-slide{
        min-height:0;
    }

    .home-hero-slide{
        grid-template-columns:1fr;
        gap:12px;
    }

    .home-hero-content{padding:8px 0 0}

    .home-hero-title{
        font-size:clamp(38px,9vw,55px);
        letter-spacing:-2px;
    }

    .home-hero-description{font-size:14px}

    .home-hero-visual img{height:270px}

    .home-hero-controls{margin-top:15px}
}

@media(prefers-reduced-motion:reduce){
    .home-hero-slide.active{animation:none}
}

.home-hero-slide {
    display: none;
}

.home-hero-slide.active {
    display: grid;
}

/* =========================================
   PREMIUM PRODUCT CARD HOVER ANIMATION
========================================= */

.home-product-card {
    position: relative;
    overflow: hidden;
    transition:
        transform .35s ease,
        box-shadow .35s ease,
        border-color .35s ease;
}

.home-product-card:hover {
    transform: translateY(-8px);
    border-color: #b8d0ff;
    box-shadow: 0 22px 45px rgba(21, 94, 239, 0.16);
}

.home-product-image-wrap {
    position: relative;
    overflow: hidden;
    background: linear-gradient(145deg, #ffffff, #f0f5ff);
}

.home-product-image {
    transition:
        transform .55s cubic-bezier(.2,.8,.2,1),
        opacity .4s ease,
        filter .4s ease;
    will-change: transform;
}

@media (hover: hover) and (pointer: fine) {

    .home-product-card:hover .home-primary-image {
        opacity: 1;
        transform: scale(1.09) rotate(1deg);
        filter: brightness(1.04);
    }

    .home-product-card:has(.home-hover-image):hover .home-primary-image {
        opacity: 0;
    }

    .home-product-card:has(.home-hover-image):hover .home-hover-image {
        opacity: 1;
        transform: scale(1.09) rotate(1deg);
        filter: brightness(1.04);
    }

}

.home-product-image-wrap::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        120deg,
        transparent 30%,
        rgba(255,255,255,.30) 50%,
        transparent 70%
    );
    transform: translateX(-120%);
    pointer-events: none;
    transition: transform .8s ease;
}

.home-product-card:hover .home-product-image-wrap::after {
    transform: translateX(120%);
}

.home-product-title a {
    transition: color .3s ease;
}

.home-product-card:hover .home-product-title a {
    color: #155eef;
}

.home-product-details,
.home-add-cart {
    transition: all .3s ease;
}

.home-product-card:hover .home-add-cart {
    box-shadow: 0 5px 15px rgba(21, 94, 239, .20);
}

@media (max-width: 760px) {
    .home-product-card:hover {
        transform: none;
        box-shadow: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .home-product-card,
    .home-product-image,
    .home-product-image-wrap::after {
        transition: none !important;
    }
}

.home-page{--blue:#155eef;--blue-dark:#1048c5;--ink:#111827;--muted:#64748b;--line:#e6ebf2;--soft:#f6f8fc;color:var(--ink);background:#fff;overflow:hidden}
.home-page *,.home-page *:before,.home-page *:after{box-sizing:border-box}
.home-container{width:min(100% - 36px,1240px);margin-inline:auto}
.home-section{padding:72px 0}
.home-section-heading{display:flex;align-items:end;justify-content:space-between;gap:20px;margin-bottom:28px}
.home-eyebrow{display:flex;align-items:center;gap:8px;margin:0 0 10px;color:var(--blue);font-size:12px;font-weight:850;letter-spacing:1.5px;text-transform:uppercase}
.home-eyebrow:before{content:"";width:22px;height:2px;background:currentColor}
.home-section-title{margin:0;font-size:clamp(27px,3vw,39px);line-height:1.15;font-weight:900;letter-spacing:-1.2px;color:#101827}
.home-section-description{max-width:600px;margin:12px 0 0;color:var(--muted);font-size:15px;line-height:1.8}
.home-section-link{display:inline-flex;align-items:center;gap:8px;flex-shrink:0;color:var(--blue);font-size:14px;font-weight:800;text-decoration:none}
.home-section-link:hover{color:var(--blue-dark)}
.home-hero{padding:58px 0 35px;background:radial-gradient(circle at 83% 22%,rgba(87,145,255,.2),transparent 31%),linear-gradient(135deg,#f3f7ff,#edf4ff 55%,#f9fbff)}
.home-hero-grid{display:grid;grid-template-columns:1.04fr .96fr;align-items:center;gap:38px;min-height:400px}
.home-hero-content{position:relative;z-index:2;padding:16px 0}
.home-hero-pill{display:inline-flex;align-items:center;gap:9px;padding:9px 13px;border:1px solid #dbe7ff;border-radius:999px;background:#fff;color:#3158a9;font-size:11px;font-weight:850;letter-spacing:.5px}
.home-hero-pill-dot{width:7px;height:7px;border-radius:50%;background:#1dce88;box-shadow:0 0 0 4px #d8f8e9}
.home-hero-title{max-width:650px;margin:22px 0 18px;color:#101b31;font-size:clamp(42px,5vw,66px);line-height:1.04;font-weight:950;letter-spacing:-2.8px}
.home-hero-title span{display:block;color:var(--blue)}
.home-hero-description{max-width:550px;margin:0;color:#59677e;font-size:16px;line-height:1.85}
.home-hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:27px}
.home-button-primary,.home-button-secondary{min-height:49px;display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:0 20px;border-radius:11px;font-size:13px;font-weight:850;text-decoration:none;transition:.2s}
.home-button-primary{color:#fff;background:var(--blue);box-shadow:0 8px 22px #155eef30}
.home-button-primary:hover{color:#fff;background:var(--blue-dark);transform:translateY(-2px)}
.home-button-secondary{color:#1e293b;background:#fff;border:1px solid #dce5f1}
.home-button-secondary:hover{background:#f8fbff;transform:translateY(-2px)}
.home-button-primary svg,.home-button-secondary svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.home-hero-trust{display:flex;flex-wrap:wrap;gap:17px;margin-top:28px;color:#53627a;font-size:11px;font-weight:750}
.home-hero-trust span{display:flex;align-items:center;gap:6px}.home-hero-trust b{color:#0f9b68;font-size:15px}
.home-hero-visual{position:relative;min-width:0}
.home-hero-visual img{display:block;width:100%;max-height:430px;object-fit:contain;filter:drop-shadow(0 24px 32px #2a48731f)}
.home-hero-floating-card{position:absolute;right:0;bottom:16px;display:flex;align-items:center;gap:12px;padding:14px 17px;border:1px solid #ffffffd9;border-radius:15px;background:#ffffffed;box-shadow:0 12px 34px #1b335c1f;backdrop-filter:blur(12px)}
.home-hero-floating-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;color:var(--blue);background:#eaf1ff;font-size:21px}
.home-hero-floating-card strong{display:block;font-size:12px}.home-hero-floating-card small{display:block;margin-top:4px;color:var(--muted);font-size:10px}
.home-benefits{position:relative;z-index:2;margin-top:24px}
.home-benefits-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 10px 30px #0f172a09}
.home-benefit{display:flex;align-items:center;gap:12px;padding:19px}
.home-benefit+.home-benefit{border-left:1px solid var(--line)}
.home-benefit-icon{width:43px;height:43px;flex:0 0 43px;display:grid;place-items:center;border-radius:13px;background:#edf3ff;color:var(--blue);font-size:20px}
.home-benefit strong{display:block;font-size:12px;font-weight:850}.home-benefit small{display:block;margin-top:5px;color:var(--muted);font-size:10px;line-height:1.5}
.home-category-carousel-wrap{position:relative}.store-category-carousel{width:100%;overflow:hidden}.store-category-carousel .swiper-wrapper{align-items:stretch}.store-category-carousel .swiper-slide{height:auto}
.home-category-card{height:100%;display:flex;flex-direction:column;align-items:center;padding:20px 14px;border:1px solid var(--line);border-radius:16px;background:#fff;color:var(--ink);text-align:center;text-decoration:none;transition:.22s}
.home-category-card:hover{transform:translateY(-4px);border-color:#c4d6ff;box-shadow:0 14px 28px #1e40af14}
.home-category-image-wrap{width:100%;height:120px;display:grid;place-items:center;margin-bottom:15px;border-radius:13px;background:linear-gradient(145deg,#f8faff,#edf3ff);overflow:hidden}
.home-category-image{width:100%;height:100%;padding:13px;object-fit:contain;object-position:center;transition:transform .25s}
.home-category-card:hover .home-category-image{transform:scale(1.06)}
.home-category-name{display:block;color:#1f2937;font-size:13px;font-weight:850;line-height:1.45}.home-category-action{display:flex;gap:5px;margin-top:8px;color:var(--blue);font-size:11px;font-weight:800}
.home-category-controls{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:22px}
.home-category-arrow{width:37px;height:37px;display:grid;place-items:center;border:1px solid #dfe6f0;border-radius:50%;background:#fff;color:#25344c;cursor:pointer;transition:.2s}
.home-category-arrow:hover{color:#fff;background:var(--blue);border-color:var(--blue)}
.home-category-arrow svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.home-category-pagination{position:static;width:auto!important}.home-category-pagination .swiper-pagination-bullet{width:7px;height:7px;opacity:1;background:#cbd5e1}.home-category-pagination .swiper-pagination-bullet-active{width:22px;border-radius:9px;background:var(--blue)}
.home-products-section{background:var(--soft)}.home-latest-section{background:#fff}
.home-product-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px}
.home-product-card{min-width:0;display:flex;flex-direction:column;border:1px solid #e5eaf1;border-radius:18px;background:#fff;overflow:hidden;transition:transform .22s,border-color .22s,box-shadow .22s}
.home-product-card:hover{transform:translateY(-4px);border-color:#d5e1f5;box-shadow:0 16px 35px #0f172a12}
.home-product-image-wrap{position:relative;height:230px;padding:17px;display:flex;align-items:center;justify-content:center;background:linear-gradient(145deg,#fff,#f7f9fd);border-bottom:1px solid #edf0f5;overflow:hidden}
.home-product-image-link{position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:center}
.home-product-image{display:block;width:100%;height:100%;object-fit:contain;object-position:center;transition:opacity .4s ease,transform .55s cubic-bezier(.2,.7,.2,1),filter .4s ease}
.home-hover-image{position:absolute;inset:0;opacity:0}
@media (hover:hover) and (pointer:fine){.home-product-card:has(.home-hover-image):hover .home-primary-image{opacity:0}.home-product-card:has(.home-hover-image):hover .home-hover-image{opacity:1}.home-product-card:hover .home-product-image{transform:translateY(-3px) scale(1.075);filter:drop-shadow(0 8px 8px rgba(16,36,63,.12))}}
.home-sale-badge,.home-featured-badge{position:absolute;z-index:2;top:12px;left:12px;padding:6px 9px;border-radius:7px;color:#fff;background:#e5484d;font-size:10px;font-weight:900}
.home-featured-badge{top:auto;bottom:11px;color:#1648a0;background:#eaf1ff}
.home-wishlist-form{position:absolute;top:11px;right:11px;z-index:3;margin:0}
.home-wishlist-button{width:36px;height:36px;display:grid;place-items:center;border:1px solid #e5eaf1;border-radius:50%;background:#fff;color:#64748b;cursor:pointer}
.home-wishlist-button:hover{color:#e5484d;border-color:#ffc9cc}.home-wishlist-button svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.7}
.home-wishlist-button.is-saved{color:#e5484d;border-color:#ffc9cc;background:#fff5f5}.home-wishlist-button.is-saved svg{fill:currentColor}
.home-product-info{flex:1;display:flex;flex-direction:column;padding:15px}
.home-product-meta{display:flex;align-items:center;justify-content:space-between;gap:7px;color:#77849a;font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.45px}
.home-product-title{min-height:43px;margin:10px 0 8px;font-size:13px;line-height:1.55;font-weight:850}
.home-product-title a{color:#172033;text-decoration:none}.home-product-title a:hover{color:var(--blue)}
.home-product-rating{display:flex;align-items:center;gap:7px;margin-bottom:11px}.home-rating-stars{color:#f4a623;font-size:14px;letter-spacing:1px;white-space:nowrap}.home-rating-count{color:#7b8798;font-size:10px}
.home-product-pricing{display:flex;flex-wrap:wrap;align-items:baseline;gap:8px;margin-bottom:10px}
.home-current-price{color:#111827;font-size:16px;font-weight:950}.home-old-price{color:#9aa3b2;font-size:11px;text-decoration:line-through}
.home-stock-status{display:flex;align-items:center;gap:7px;margin-bottom:15px;font-size:10px;font-weight:800}
.home-stock-dot{width:7px;height:7px;border-radius:50%;background:#16a36a}.home-stock-status.is-in-stock{color:#148455}.home-stock-status.is-out-of-stock{color:#dc4545}.home-stock-status.is-out-of-stock .home-stock-dot{background:#dc4545}
.home-product-actions{display:grid;grid-template-columns:1fr auto;gap:7px;margin-top:auto}
.home-product-details,.home-add-cart{min-height:38px;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:0 10px;border:1px solid #dce5f1;border-radius:9px;color:#344256;background:#fff;font-size:10px;font-weight:850;text-decoration:none;cursor:pointer;transition:color .24s ease-in-out,background .24s ease-in-out,border-color .24s ease-in-out,box-shadow .24s ease-in-out,transform .24s ease-in-out}
.home-product-details:hover{color:var(--blue);border-color:#b9ceff;background:#f7f9ff}
.home-add-cart{color:#fff;border-color:var(--blue);background:var(--blue)}.home-add-cart:hover{color:#fff;border-color:var(--blue-dark);background:var(--blue-dark)}
.home-add-cart svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.home-add-cart:not(.is-disabled):hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(21,94,239,.22)}
.home-add-cart:not(.is-disabled):active{transform:scale(.96)}
.home-add-cart.is-disabled{color:#8c96a5;border-color:#e5e7eb;background:#f3f4f6;cursor:not-allowed}
.home-empty-state{grid-column:1/-1;padding:38px 20px;border:1px dashed #d7e0ec;border-radius:16px;color:#66758b;background:#fff;text-align:center}.home-empty-state strong{display:block;margin-bottom:8px;color:#1f2937;font-size:16px}
.home-feature-section{padding:68px 0}.home-feature-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px}
.home-feature-card{position:relative;min-height:270px;display:flex;align-items:center;padding:31px;border-radius:20px;overflow:hidden}
.home-feature-card.builder{color:#fff;background:linear-gradient(125deg,#123b91,#1768e8)}.home-feature-card.sell{color:#172033;background:linear-gradient(125deg,#eff7ff,#e4edff)}
.home-feature-content{position:relative;z-index:2;max-width:345px}.home-feature-label{display:inline-block;margin-bottom:12px;font-size:10px;font-weight:900;letter-spacing:1.3px;text-transform:uppercase;opacity:.82}
.home-feature-title{margin:0 0 12px;font-size:clamp(25px,3vw,34px);line-height:1.15;font-weight:950;letter-spacing:-.8px}
.home-feature-description{margin:0;font-size:12px;line-height:1.8;opacity:.88}
.home-feature-link{display:inline-flex;align-items:center;gap:8px;margin-top:21px;padding:11px 15px;border-radius:9px;color:#1648a0;background:#fff;font-size:11px;font-weight:900;text-decoration:none}
.home-feature-card.sell .home-feature-link{color:#fff;background:var(--blue)}
.home-feature-decoration{position:absolute;right:-10px;bottom:-30px;font-size:145px;line-height:1;opacity:.14;transform:rotate(-12deg);user-select:none}
.home-brands-section{background:#f7f9fc}.home-brands-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px}
.home-brand-card{min-height:105px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;padding:15px 12px;border:1px solid #e6ebf2;border-radius:14px;color:#334155;background:#fff;text-align:center;text-decoration:none;transition:.2s}
.home-brand-card:hover{transform:translateY(-3px);border-color:#c9d8fa;box-shadow:0 10px 24px #0f172a0d}
.home-brand-card img{width:100%;max-width:110px;height:38px;object-fit:contain}.home-brand-placeholder{color:var(--blue);font-size:20px;font-weight:950}.home-brand-card strong{font-size:11px;font-weight:850}
.home-reviews-section{background:#fff}.home-reviews-carousel{width:100%;overflow:hidden}.home-reviews-carousel .swiper-wrapper{align-items:stretch}.home-review-slide{height:auto}.home-review-card{height:100%;padding:22px;border:1px solid #e6ebf2;border-radius:16px;background:#fff;box-shadow:0 8px 24px #0f172a08}.home-review-stars{color:#f4a623;font-size:16px;letter-spacing:2px}.home-review-text{margin:12px 0 18px;color:#46546a;font-size:14px;line-height:1.75;white-space:pre-line;overflow-wrap:anywhere}.home-review-customer{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#172033;font-size:12px;font-weight:850}.home-review-product{color:#77849a;font-size:11px;font-weight:600}.home-reviews-controls{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:22px}.home-reviews-pagination{position:static;width:auto!important}.home-reviews-pagination .swiper-pagination-bullet{width:7px;height:7px;opacity:1;background:#cbd5e1}.home-reviews-pagination .swiper-pagination-bullet-active{width:22px;border-radius:9px;background:var(--blue)}.home-reviews-more{display:flex;justify-content:center;margin-top:24px}.home-reviews-more a{min-height:44px;display:inline-flex;align-items:center;justify-content:center;padding:0 20px;border:1px solid #cbd8ef;border-radius:10px;color:var(--blue);background:#fff;font-size:13px;font-weight:850;text-decoration:none;transition:.2s}.home-reviews-more a:hover{color:#fff;border-color:var(--blue);background:var(--blue)}
.home-bottom-cta{padding:62px 0}.home-cta-inner{position:relative;display:flex;align-items:center;justify-content:space-between;gap:28px;padding:38px 42px;border-radius:22px;color:#fff;background:radial-gradient(circle at 90% 20%,#ffffff26,transparent 30%),linear-gradient(120deg,#123c92,#155eef);overflow:hidden}
.home-cta-title{margin:0;font-size:clamp(25px,3vw,35px);font-weight:950;letter-spacing:-.8px}.home-cta-description{max-width:650px;margin:12px 0 0;color:#e0eaff;font-size:13px;line-height:1.8}
.home-cta-button{min-height:47px;display:inline-flex;align-items:center;justify-content:center;gap:8px;flex-shrink:0;padding:0 19px;border-radius:10px;color:#1748a5;background:#fff;font-size:12px;font-weight:900;text-decoration:none}.home-cta-button:hover{color:#0c357f;background:#eff5ff}
@media(max-width:1050px){.home-hero-grid{gap:24px}.home-benefit{padding:15px 12px}.home-product-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.home-brands-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:760px){.home-section{padding:52px 0}.home-container{width:min(100% - 28px,1240px)}.home-hero{padding-top:34px}.home-hero-grid{grid-template-columns:1fr;gap:15px;min-height:0}.home-hero-content{padding:8px 0 0}.home-hero-title{font-size:clamp(40px,9vw,57px);letter-spacing:-2px}.home-hero-description{font-size:14px}.home-hero-visual{max-width:560px;width:100%;margin:auto}.home-hero-visual img{max-height:290px}.home-hero-floating-card{right:3px;bottom:7px;padding:10px 12px}.home-benefits-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.home-benefit+.home-benefit{border-left:0}.home-benefit:nth-child(even){border-left:1px solid var(--line)}.home-benefit:nth-child(n+3){border-top:1px solid var(--line)}.home-section-heading{align-items:flex-start}.home-section-title{font-size:29px}.home-product-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.home-product-image-wrap{height:175px;padding:11px}.home-product-info{padding:11px}.home-product-title{min-height:42px;font-size:12px}.home-current-price{font-size:14px}.home-product-details,.home-add-cart{font-size:9px;padding-inline:7px}.home-feature-grid{grid-template-columns:1fr}.home-feature-card{min-height:240px;padding:24px}.home-brands-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.home-cta-inner{align-items:flex-start;flex-direction:column;padding:28px 23px}}
@media(max-width:420px){.home-product-grid{gap:9px}.home-product-image-wrap{height:145px;padding:8px}.home-product-info{padding:9px}.home-product-meta{font-size:8px}.home-product-title{font-size:11px}.home-rating-stars{font-size:12px}.home-rating-count{font-size:9px}.home-current-price{font-size:12px}.home-old-price{font-size:9px}.home-product-actions{grid-template-columns:1fr}.home-product-details,.home-add-cart{min-height:34px}.home-benefit{gap:8px;padding:12px 8px}.home-benefit-icon{width:34px;height:34px;flex-basis:34px;font-size:16px}.home-benefit strong{font-size:10px}.home-benefit small{font-size:9px}.home-section-heading{flex-direction:column;gap:12px}.home-brands-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(prefers-reduced-motion:reduce){.home-page *,.home-page *:before,.home-page *:after{scroll-behavior:auto!important;transition-duration:.01ms!important;animation-duration:.01ms!important}}

.home-page .home-hero-visual img{animation:homeHeroFloat 6s ease-in-out infinite}
@keyframes homeHeroFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)}}
.home-page .home-section-link,.home-page .home-feature-link,.home-page .home-cta-button{transition:color .2s,background-color .2s,border-color .2s,box-shadow .2s,transform .2s,gap .2s}
.home-page .home-section-link:hover{gap:12px}
.home-page .home-product-actions a,.home-page .home-product-actions button,.home-page .home-wishlist-button,.home-page .home-category-arrow{min-height:44px}
.home-page .home-product-actions a,.home-page .home-product-actions button{font-size:11px}
.home-page .home-product-title{line-height:1.45}
.home-page .home-wishlist-button{transition:color .2s,border-color .2s,transform .2s}
.home-page .home-product-card:hover .home-wishlist-button{transform:scale(1.06)}
.home-page a:focus-visible,.home-page button:focus-visible{outline:3px solid #155eef80;outline-offset:3px}
.home-page .home-motion-item.is-visible{animation:homeScrollReveal .55s cubic-bezier(.2,.7,.2,1)}
@keyframes homeScrollReveal{from{transform:translateY(14px)}to{transform:translateY(0)}}
@media(max-width:760px){.home-page .home-product-actions a,.home-page .home-product-actions button{min-height:44px;font-size:10px}.home-page .home-product-title{font-size:12px}.home-page .home-current-price{font-size:13px}}
@media(prefers-reduced-motion:reduce){.home-page .home-hero-visual img,.home-page .home-motion-item.is-visible{animation:none}}

.home-journey-section{padding:42px 0 30px;background:#fff}
.home-journey-heading{margin-bottom:20px}
.home-journey-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
.home-journey-card{position:relative;min-height:208px;display:flex;flex-direction:column;align-items:flex-start;justify-content:space-between;gap:14px;padding:24px;border:1px solid transparent;border-radius:20px;color:#14233d;text-decoration:none;overflow:hidden;isolation:isolate;transition:transform .24s ease,box-shadow .24s ease}
.home-journey-card::before{position:absolute;z-index:-1;right:-42px;bottom:-76px;width:210px;height:210px;border:1px solid currentColor;border-radius:50%;content:"";opacity:.08;transition:transform .35s ease}
.home-journey-card:hover{transform:translateY(-5px);box-shadow:0 18px 34px rgba(20,40,80,.14)}
.home-journey-card:hover::before{transform:scale(1.16)}
.home-journey-card.work{border-color:#dbeafe;background:linear-gradient(135deg,#eff6ff,#dbeafe)}
.home-journey-card.gaming{border-color:#263e72;background:radial-gradient(circle at 85% 20%,#2d4d8b 0,transparent 36%),linear-gradient(135deg,#101b32,#172b50);color:#fff}
.home-journey-card.build{border-color:#ccebdc;background:linear-gradient(135deg,#f0fdf7,#dcfce9)}
.home-journey-copy{position:relative;z-index:1;max-width:76%}
.home-journey-kicker{display:block;margin-bottom:9px;color:#2563eb;font-size:10px;font-weight:900;letter-spacing:1.2px;text-transform:uppercase}
.home-journey-card.gaming .home-journey-kicker{color:#93c5fd}
.home-journey-card.build .home-journey-kicker{color:#16834f}
.home-journey-title{margin:0;color:inherit;font-size:clamp(19px,2vw,25px);font-weight:900;letter-spacing:-.6px;line-height:1.15}
.home-journey-description{margin:9px 0 0;color:#52627b;font-size:12px;line-height:1.6}
.home-journey-card.gaming .home-journey-description{color:#c1d0e8}
.home-journey-link{position:relative;z-index:1;display:inline-flex;align-items:center;gap:8px;color:#155eef;font-size:12px;font-weight:900}
.home-journey-card.gaming .home-journey-link{color:#bfdbfe}
.home-journey-card.build .home-journey-link{color:#137747}
.home-journey-link svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;transition:transform .2s ease}
.home-journey-card:hover .home-journey-link svg{transform:translateX(4px)}
.home-journey-art{position:absolute;right:20px;bottom:25px;width:72px;height:72px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.55);border-radius:22px;background:rgba(255,255,255,.72);color:#2563eb;box-shadow:0 12px 24px rgba(23,55,110,.12);transform:rotate(5deg);transition:transform .3s ease}
.home-journey-card.gaming .home-journey-art{border-color:#ffffff20;background:#ffffff12;color:#bfdbfe}
.home-journey-card.build .home-journey-art{border-color:#ffffffb0;background:#ffffffb8;color:#16834f}
.home-journey-art svg{width:38px;height:38px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.home-journey-card:hover .home-journey-art{transform:rotate(0) scale(1.06)}
html.dark .home-journey-section{background:#0b1220}
html.dark .home-journey-section .home-section-title{color:#f1f5f9}
html.dark .home-journey-section .home-section-description{color:#a8b5c8}
html.dark .home-journey-card.work{border-color:#263d62;background:linear-gradient(135deg,#14233b,#1a3153);color:#f1f5f9}
html.dark .home-journey-card.work .home-journey-description{color:#bfcee2}
html.dark .home-journey-card.build{border-color:#24533c;background:linear-gradient(135deg,#132b23,#19402f);color:#f1f5f9}
html.dark .home-journey-card.build .home-journey-description{color:#c1d8cb}
html.dark .home-journey-card.work .home-journey-art{border-color:#ffffff1a;background:#ffffff10;color:#93c5fd}
html.dark .home-journey-card.build .home-journey-art{border-color:#ffffff1a;background:#ffffff10;color:#86efac}
@media(max-width:900px){.home-journey-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.home-journey-card:last-child{grid-column:1/-1;min-height:180px}}
@media(max-width:600px){.home-journey-section{padding:34px 0 20px}.home-journey-grid{grid-template-columns:1fr;gap:12px}.home-journey-card,.home-journey-card:last-child{grid-column:auto;min-height:176px;padding:20px;border-radius:16px}.home-journey-copy{max-width:74%}.home-journey-art{right:16px;bottom:20px;width:62px;height:62px;border-radius:18px}.home-journey-art svg{width:32px;height:32px}}
@media(prefers-reduced-motion:reduce){.home-journey-card,.home-journey-card::before,.home-journey-art,.home-journey-link svg{transition:none}}

/* =========================================
   SURI'S TECH - MOBILE PRODUCT DESIGN
========================================= */

@media (max-width: 600px) {

    .home-page {
        overflow-x: hidden;
        width: 100%;
    }

    .home-container {
        width: calc(100% - 28px);
        margin-inline: auto;
    }

    .home-section {
        padding: 28px 0;
    }

    .home-products-section {
        background: #fff;
    }

    .home-section-heading {
        margin-bottom: 18px;
        gap: 10px;
    }

    .home-section-title {
        font-size: 23px;
        letter-spacing: -.6px;
    }

    .home-section-description {
        font-size: 12px;
        line-height: 1.5;
    }

    .home-product-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        align-items: start;
    }

    .home-product-card {
        min-width: 0;
        border: 0;
        border-radius: 0;
        background: #fff;
        box-shadow: none;
        overflow: hidden;
        transform: none;
    }

    .home-product-card:hover {
        transform: none;
        box-shadow: none;
    }

    .home-product-image-wrap {
        width: 100%;
        height: 170px;
        padding: 8px;
        border: 0;
        background: #fff;
    }

    .home-product-image-link {
        width: 100%;
        height: 100%;
    }

    .home-product-image {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .home-sale-badge {
        top: 5px;
        left: 5px;
        padding: 4px 6px;
        font-size: 9px;
        border-radius: 5px;
    }

    .home-featured-badge {
        left: 5px;
        bottom: 5px;
        font-size: 8px;
        padding: 4px 6px;
    }

    .home-wishlist-form {
        top: 5px;
        right: 5px;
    }

    .home-wishlist-button {
        width: 30px;
        height: 30px;
    }

    .home-wishlist-button svg {
        width: 15px;
        height: 15px;
    }

    .home-product-info {
        padding: 7px 5px 12px;
    }

    .home-product-meta {
        display: none;
    }

    .home-product-title {
        min-height: 38px;
        margin: 3px 0 5px;
        font-size: 12px;
        line-height: 1.45;
        font-weight: 600;

        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
    }

    .home-product-title a {
        color: #292929;
    }

    .home-product-rating {
        display: flex;
        align-items: center;
        gap: 3px;
        margin-bottom: 5px;
    }

    .home-rating-stars {
        color: #ff9418;
        font-size: 13px;
        letter-spacing: 0;
        white-space: nowrap;
    }

    .home-rating-count {
        display: none;
    }

    .home-product-pricing {
        display: flex;
        align-items: baseline;
        gap: 5px;
        margin: 0;
    }

    .home-current-price {
        color: #3b3b3b;
        font-size: 19px;
        font-weight: 500;
        line-height: 1.4;
    }

    .home-old-price {
        font-size: 10px;
    }

    .home-stock-status,
    .home-product-actions {
        display: none;
    }

    .home-category-image-wrap {
        height: 105px;
    }

    .home-hero {
        padding: 25px 0;
    }

    .home-hero-title {
        font-size: 36px;
        letter-spacing: -1.5px;
    }

    .home-hero-description {
        font-size: 13px;
    }

    .home-hero-visual img {
        max-height: 220px;
    }

    .home-benefits {
        margin-top: 15px;
    }

    .home-brands-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

}

@media (max-width: 380px) {

    .home-product-grid {
        gap: 8px;
    }

    .home-product-image-wrap {
        height: 145px;
    }

    .home-product-info {
        padding: 6px 3px 10px;
    }

    .home-product-title {
        font-size: 11px;
    }

    .home-current-price {
        font-size: 17px;
    }

}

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

    .store-bottom-nav a,
    .store-bottom-nav .store-bn-item {
        min-width: 0 !important;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .home-product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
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

button,
a {
    touch-action: manipulation;
}

/* MOBILE - SHOW VIEW DETAILS & ADD TO CART */
@media (max-width: 600px) {

    .home-product-card .home-stock-status {
        display: flex !important;
        margin: 5px 0 8px;
        font-size: 10px;
    }

    .home-product-card .home-product-actions {
        display: grid !important;
        grid-template-columns: 1fr 1fr !important;
        gap: 6px !important;
        margin-top: 8px;
    }

    .home-product-card .home-product-details,
    .home-product-card .home-add-cart {
        display: flex !important;
        min-height: 44px !important;
        padding: 0 5px !important;
        font-size: 10px !important;
        border-radius: 7px !important;
        white-space: nowrap;
    }
}

@media (max-width: 380px) {

    .home-product-card .home-product-actions {
        grid-template-columns: 1fr !important;
    }

}

.store-category-carousel .swiper-wrapper {
    transition-timing-function: linear !important;
}

/* =====================================
   REPAIR SERVICES SECTION
===================================== */
.home-repair-section{padding:64px 0;background:#fff}
.home-repair-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:24px;align-items:stretch}
.home-repair-main{position:relative;padding:34px;border-radius:22px;color:#fff;overflow:hidden;background:radial-gradient(circle at 88% 12%,rgba(120,175,255,.28),transparent 34%),linear-gradient(125deg,#0a1a33,#0d3b7a)}
.home-repair-main::after{content:"";position:absolute;right:-70px;bottom:-120px;width:300px;height:300px;border:1px solid rgba(255,255,255,.14);border-radius:50%;box-shadow:0 0 0 28px rgba(255,255,255,.035),0 0 0 58px rgba(255,255,255,.025)}
.home-repair-badge{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid rgba(255,255,255,.22);border-radius:999px;background:rgba(255,255,255,.07);color:#c8e1ff;font-size:10px;font-weight:850;letter-spacing:.12em;text-transform:uppercase}
.home-repair-title{position:relative;z-index:1;margin:18px 0 12px;font-size:clamp(27px,3.2vw,38px);line-height:1.12;font-weight:950;letter-spacing:-1px;color:#fff}
.home-repair-text{position:relative;z-index:1;max-width:470px;margin:0;color:#d6e4f6;font-size:14px;line-height:1.85}
.home-repair-actions{position:relative;z-index:1;display:flex;flex-wrap:wrap;gap:12px;margin-top:24px}
.home-repair-btn{min-height:48px;display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:0 20px;border-radius:11px;font-size:13px;font-weight:850;text-decoration:none;transition:transform .2s,box-shadow .2s,background .2s}
.home-repair-btn:hover{transform:translateY(-2px)}
.home-repair-btn.whatsapp{color:#fff;background:#16a765;box-shadow:0 8px 20px rgba(22,167,101,.3)}
.home-repair-btn.whatsapp:hover{background:#12905a;color:#fff}
.home-repair-btn.ghost{color:#fff;border:1px solid rgba(255,255,255,.4);background:rgba(255,255,255,.08)}
.home-repair-btn.ghost:hover{background:rgba(255,255,255,.16);color:#fff}
.home-repair-btn svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.home-repair-services{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;align-content:start}
.home-repair-list-title{grid-column:1/-1;margin:0 0 2px;color:#172033;font-size:16px;font-weight:850}
.home-repair-card{display:flex;align-items:flex-start;gap:13px;padding:17px;border:1px solid #e6ebf2;border-radius:16px;background:#f8fbff;transition:transform .22s,box-shadow .22s,border-color .22s}
.home-repair-card:hover{transform:translateY(-3px);border-color:#c4d6ff;box-shadow:0 12px 26px rgba(30,64,175,.09)}
.home-repair-icon{flex:0 0 42px;width:42px;height:42px;display:grid;place-items:center;border-radius:12px;background:#eaf2ff;color:#155eef}
.home-repair-icon svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.home-repair-card h3{margin:2px 0 5px;color:#172033;font-size:13px;font-weight:850}
.home-repair-card p{margin:0;color:#64748b;font-size:11.5px;line-height:1.65}
.home-repair-process{grid-column:1/-1;margin-top:4px}
.home-repair-process-title{margin:0 0 12px;color:#172033;font-size:18px;font-weight:850}
.home-repair-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:0;padding:0;list-style:none}
.home-repair-step{display:flex;align-items:center;gap:12px;padding:15px 16px;border:1px solid #e6ebf2;border-radius:14px;background:#fff}
.home-repair-step-number{flex:0 0 32px;width:32px;height:32px;display:grid;place-items:center;border-radius:10px;background:#155eef;color:#fff;font-size:12px;font-weight:900}
.home-repair-step strong{display:block;color:#172033;font-size:12px;font-weight:850}
.home-repair-step small{display:block;margin-top:2px;color:#64748b;font-size:10.5px}
body.store-dark-mode .home-repair-section{background:#0b1220}
body.store-dark-mode .home-repair-section .home-section-title{color:#f1f5f9}
body.store-dark-mode .home-repair-section .home-section-description{color:#a8b5c8}
body.store-dark-mode .home-repair-card,
body.store-dark-mode .home-repair-step{background:#10223b;border-color:#263b56}
body.store-dark-mode .home-repair-card h3,
body.store-dark-mode .home-repair-step strong,
body.store-dark-mode .home-repair-list-title,
body.store-dark-mode .home-repair-process-title{color:#f1f5f9}
body.store-dark-mode .home-repair-card p,
body.store-dark-mode .home-repair-step small{color:#a9b8cc}
body.store-dark-mode .home-repair-icon{background:#193b65;color:#8fc0ff}
body.store-dark-mode .home-reviews-section{background:#0b1220}
body.store-dark-mode .home-reviews-section .home-section-title{color:#f1f5f9}
body.store-dark-mode .home-reviews-section .home-section-description{color:#a8b5c8}
body.store-dark-mode .home-review-card{border-color:#263b56;background:#10223b;box-shadow:0 8px 24px #0003}
body.store-dark-mode .home-review-text{color:#c5d1e2}
body.store-dark-mode .home-review-customer{color:#f1f5f9}
body.store-dark-mode .home-review-product{color:#9aacc3}
body.store-dark-mode .home-reviews-section .home-empty-state{border-color:#263b56;background:#10223b;color:#a9b8cc}
body.store-dark-mode .home-reviews-section .home-empty-state strong{color:#f1f5f9}
body.store-dark-mode .home-reviews-more a{border-color:#35517a;background:#10223b;color:#a9c7ff}
body.store-dark-mode .home-reviews-more a:hover{border-color:#155eef;background:#155eef;color:#fff}
@media(max-width:900px){
    .home-repair-grid{grid-template-columns:1fr}
    .home-repair-steps{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:600px){
    .home-repair-section{padding:40px 0}
    .home-repair-main{padding:24px 20px;border-radius:18px}
    .home-repair-actions{flex-direction:column}
    .home-repair-btn{width:100%}
    .home-repair-services{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .home-repair-card{min-width:0;min-height:150px;flex-direction:column;gap:9px;padding:13px;border-radius:14px}
    .home-repair-icon{width:38px;height:38px;flex-basis:38px;border-radius:11px}
    .home-repair-card h3{margin:0 0 4px;font-size:12px;line-height:1.35}
    .home-repair-card p{font-size:11px;line-height:1.5}
    .home-repair-process-title{font-size:16px}
    .home-repair-steps{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .home-repair-step{min-width:0;align-items:flex-start;gap:9px;padding:12px}
    .home-repair-step-number{flex-basis:28px;width:28px;height:28px;border-radius:9px}
    .home-repair-step strong{font-size:11.5px}
    .home-repair-step small{font-size:10px;line-height:1.4}
}

/* =========================================
   REPAIR SECTION - SLOW & SOFT ANIMATION
========================================= */

.home-repair-card {
    transition:
        transform .65s cubic-bezier(.22, 1, .36, 1),
        box-shadow .65s ease,
        border-color .65s ease,
        background-color .65s ease !important;
}

@media (hover: hover) and (pointer: fine) {
    .home-repair-card:hover {
        transform: translateY(-4px);
        border-color: #3b82f6 !important;
        box-shadow: 0 12px 28px rgba(37, 99, 235, .12);
    }
}

.home-repair-card .home-repair-icon {
    transition:
        transform .7s cubic-bezier(.22, 1, .36, 1),
        background-color .6s ease,
        color .6s ease;
}

@media (hover: hover) and (pointer: fine) {
    .home-repair-card:hover .home-repair-icon {
        transform: scale(1.07);
    }
}

.home-repair-step {
    transition:
        transform .65s cubic-bezier(.22, 1, .36, 1),
        box-shadow .65s ease,
        border-color .65s ease,
        background-color .65s ease !important;
}

@media (hover: hover) and (pointer: fine) {
    .home-repair-step:hover {
        transform: translateX(4px);
        border-color: #3b82f6 !important;
        box-shadow: 0 8px 20px rgba(37, 99, 235, .10);
    }
}

.home-repair-step-number {
    transition:
        transform .65s ease,
        background-color .65s ease,
        color .65s ease;
}

@media (hover: hover) and (pointer: fine) {
    .home-repair-step:hover .home-repair-step-number {
        transform: scale(1.08);
    }
}

.home-repair-btn {
    transition:
        transform .6s cubic-bezier(.22, 1, .36, 1),
        box-shadow .6s ease,
        background-color .6s ease !important;
}

.home-repair-btn svg {
    transition: transform .6s ease;
}

@media (hover: hover) and (pointer: fine) {
    .home-repair-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, .12);
    }

    .home-repair-btn:hover svg {
        transform: scale(1.06);
    }
}

body.store-dark-mode .home-repair-card:hover,
body.store-dark-mode .home-repair-step:hover {
    background: #17263d !important;
    border-color: #3b82f6 !important;
}

@media (prefers-reduced-motion: reduce) {
    .home-repair-card,
    .home-repair-step,
    .home-repair-btn,
    .home-repair-icon,
    .home-repair-step-number {
        transition: none !important;
        transform: none !important;
    }
}

/* =====================================================
   FLOATING BUTTONS  (WhatsApp + Back to Top)
   Ye SIRF EK block hai. WhatsApp neeche, Back-to-top uske upar.
   Bottom navigation (mobile) ke upar dono rehte hain.
===================================================== */

/* ---- WhatsApp (sab possible class / id names) ---- */
.sf-whatsapp-float,
.whatsapp-float,
.whatsapp-float-btn,
.whatsapp-button,
.whatsapp-chat,
.home-whatsapp,
.home-whatsapp-button,
.whatsapp-contact,
#whatsapp-float,
#whatsapp-button {
    position: fixed !important;
    right: 16px !important;
    left: auto !important;
    top: auto !important;
    bottom: 24px !important;
    z-index: 999 !important;
}

/* ---- Back to Top: WhatsApp ke upar ---- */
#homeBackToTop {
    position: fixed !important;
    right: 20px !important;
    left: auto !important;
    top: auto !important;
    bottom: 96px !important;

    width: 46px;
    height: 46px;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 0;
    margin: 0;

    border: none;
    border-radius: 50%;

    background: #0866f5;
    color: #fff;

    font-size: 25px;
    font-weight: 700;
    line-height: 1;

    cursor: pointer;

    z-index: 998 !important;

    opacity: 0;
    visibility: hidden;
    pointer-events: none;

    transform: translateY(10px);

    transition:
        opacity .25s ease,
        transform .25s ease,
        background-color .25s ease,
        visibility .25s ease;
}

#homeBackToTop.is-visible {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transform: translateY(0);
}

#homeBackToTop:hover {
    background: #071b35;
    transform: translateY(-4px);
}

#homeBackToTop:active {
    transform: scale(.94);
}

/* ---- Mobile: bottom navigation ke upar ---- */
@media (max-width: 768px) {

    .sf-whatsapp-float,
    .whatsapp-float,
    .whatsapp-float-btn,
    .whatsapp-button,
    .whatsapp-chat,
    .home-whatsapp,
    .home-whatsapp-button,
    .whatsapp-contact,
    #whatsapp-float,
    #whatsapp-button {
        right: 14px !important;
        bottom: calc(90px + env(safe-area-inset-bottom, 0px)) !important;
    }

    #homeBackToTop {
        right: 17px !important;
        bottom: calc(160px + env(safe-area-inset-bottom, 0px)) !important;
        width: 42px;
        height: 42px;
    }

    /* Repair section dikh raha ho to dono floating buttons chhup jayen */
    body.home-repair-in-view .home-back-to-top,
    body.home-repair-in-view #homeBackToTop,
    body.home-repair-in-view .sf-whatsapp-float {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
}
#homeBackToTop {
    right: 14px !important;
    bottom: calc(155px + env(safe-area-inset-bottom, 0px)) !important;
    width: 42px;
    height: 42px;
    z-index: 1002 !important;
}
</style>

<main class="home-page">

<section class="home-hero">
    <div class="home-container">

        <?php if (!empty($homeHeroSlides)): ?>

            <div class="home-hero-slider" id="homeHeroSlider">

                <?php foreach ($homeHeroSlides as $index => $slide): ?>

                    <?php
                    $heroHeading = trim((string)($slide['heading'] ?? ''));
                    $heroHighlight = trim((string)($slide['highlight_text'] ?? ''));
                    $heroDescription = trim((string)($slide['description'] ?? ''));
                    $heroBadge = trim((string)($slide['badge_text'] ?? ''));

                    $heroImage = homeImage(
                        $slide['image'] ?? '',
                        'https://placehold.co/760x560/eaf1ff/3158a9?text=Technology'
                    );

                    $primaryText = trim((string)($slide['primary_button_text'] ?? ''));
                    $primaryLink = trim((string)($slide['primary_button_link'] ?? ''));

                    $secondaryText = trim((string)($slide['secondary_button_text'] ?? ''));
                    $secondaryLink = trim((string)($slide['secondary_button_link'] ?? ''));
                    ?>

                    <div
                        class="home-hero-slide <?= $index === 0 ? 'active' : ''; ?>"
                        data-hero-slide="<?= (int)$index; ?>"
                    >

                        <div class="home-hero-content">

                            <?php if ($heroBadge !== ''): ?>
                                <div class="home-hero-pill">
                                    <span class="home-hero-pill-dot"></span>
                                    <?= homeEscape($heroBadge); ?>
                                </div>
                            <?php endif; ?>

                            <h1 class="home-hero-title">
                                <?= homeEscape($heroHeading); ?>

                                <?php if ($heroHighlight !== ''): ?>
                                    <span><?= homeEscape($heroHighlight); ?></span>
                                <?php endif; ?>
                            </h1>

                            <?php if ($heroDescription !== ''): ?>
                                <p class="home-hero-description">
                                    <?= homeEscape($heroDescription); ?>
                                </p>
                            <?php endif; ?>

                            <div class="home-hero-actions">

                                <?php if ($primaryText !== '' && $primaryLink !== ''): ?>
                                    <a
                                        href="<?= homeEscape($primaryLink); ?>"
                                        class="home-button-primary"
                                    >
                                        <?= homeEscape($primaryText); ?>

                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M5 12h14M13 6l6 6-6 6"/>
                                        </svg>
                                    </a>
                                <?php endif; ?>

                                <?php if ($secondaryText !== '' && $secondaryLink !== ''): ?>
                                    <a
                                        href="<?= homeEscape($secondaryLink); ?>"
                                        class="home-button-secondary"
                                    >
                                        <?= homeEscape($secondaryText); ?>

                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M5 12h14M13 6l6 6-6 6"/>
                                        </svg>
                                    </a>
                                <?php endif; ?>

                            </div>

                            <div class="home-hero-trust">
                                <span><b>✓</b> Quality tech products</span>
                                <span><b>✓</b> Helpful support</span>
                                <span><b>✓</b> Easy ordering</span>
                            </div>

                        </div>

                        <div class="home-hero-visual">
                            <img
                                src="<?= homeEscape($heroImage); ?>"
                                alt="<?= homeEscape($heroHeading . ' ' . $heroHighlight); ?>"
                                <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?>
                                onerror="this.onerror=null;this.src='https://placehold.co/760x560/eaf1ff/3158a9?text=Technology';"
                            >
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if (count($homeHeroSlides) > 1): ?>

                <div class="home-hero-controls">
                    <div class="home-hero-dots" id="homeHeroDots">

                        <?php foreach ($homeHeroSlides as $index => $slide): ?>
                            <button
                                type="button"
                                class="home-hero-dot <?= $index === 0 ? 'active' : ''; ?>"
                                data-hero-dot="<?= (int)$index; ?>"
                                aria-label="Go to slide <?= (int)$index + 1; ?>"
                            ></button>
                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endif; ?>

        <?php else: ?>

            <div class="home-hero-empty">
                <div class="home-hero-grid">

                    <div class="home-hero-content">

                        <div class="home-hero-pill">
                            <span class="home-hero-pill-dot"></span>
                            YOUR EVERYDAY TECH DESTINATION
                        </div>

                        <h1 class="home-hero-title">
                            Better tech.
                            <span>Better days.</span>
                        </h1>

                        <p class="home-hero-description">
                            Discover laptops, PCs, components and everyday tech essentials.
                            Find the right products for work, study, gaming and your everyday needs.
                        </p>

                        <div class="home-hero-actions">
                            <a
                                href="<?= homeEscape($storeBase); ?>/products/index.php"
                                class="home-button-primary"
                            >
                                Explore Products
                            </a>

                            <a
                                href="<?= homeEscape($storeBase); ?>/build-pc.php"
                                class="home-button-secondary"
                            >
                                Build Your PC
                            </a>
                        </div>

                    </div>

                    <div class="home-hero-visual">
                        <img
                            src="https://placehold.co/760x560/eaf1ff/3158a9?text=Laptops+%26+PC+Components"
                            alt="Laptops and PC components"
                            fetchpriority="high"
                        >
                    </div>

                </div>
            </div>

        <?php endif; ?>

        <!-- Benefits -->
        <div class="home-benefits">
            <div class="home-benefits-grid">

                <div class="home-benefit">
                    <div class="home-benefit-icon">✓</div>
                    <div>
                        <strong>Quality Products</strong>
                        <small>Shop with confidence</small>
                    </div>
                </div>

                <div class="home-benefit">
                    <div class="home-benefit-icon">↗</div>
                    <div>
                        <strong>PC Components</strong>
                        <small>Build your own setup</small>
                    </div>
                </div>

                <div class="home-benefit">
                    <div class="home-benefit-icon">♡</div>
                    <div>
                        <strong>Wishlist</strong>
                        <small>Save your favourites</small>
                    </div>
                </div>

                <div class="home-benefit">
                    <div class="home-benefit-icon">☏</div>
                    <div>
                        <strong>Customer Support</strong>
                        <small>Contact us on WhatsApp</small>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<section class="home-journey-section" aria-labelledby="homeJourneyTitle">
    <div class="home-container">
        <div class="home-section-heading home-journey-heading">
            <div>
                <p class="home-eyebrow">Choose your next upgrade</p>
                <h2 class="home-section-title" id="homeJourneyTitle">Find the right tech for you</h2>
                <p class="home-section-description">Start with what you need—we’ll help you find the right setup.</p>
            </div>
        </div>
        <div class="home-journey-grid">
            <a class="home-journey-card work" href="<?= homeEscape($storeBase); ?>/products/index.php?q=laptop">
                <span class="home-journey-copy">
                    <span class="home-journey-kicker">Work &amp; study</span>
                    <h3 class="home-journey-title">Your everyday laptop</h3>
                    <span class="home-journey-description">Explore laptops for work, classes and everything in between.</span>
                </span>
                <span class="home-journey-link">Explore laptops
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </span>
                <span class="home-journey-art" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><rect x="9" y="9" width="30" height="22" rx="3"/><path d="M5 37h38l-3-6H8l-3 6Z"/><path d="M19 36h10"/></svg>
                </span>
            </a>
            <a class="home-journey-card gaming" href="<?= homeEscape($storeBase); ?>/products/index.php?q=gaming">
                <span class="home-journey-copy">
                    <span class="home-journey-kicker">Level up</span>
                    <h3 class="home-journey-title">Built for gaming</h3>
                    <span class="home-journey-description">Find gaming laptops, graphics and gear for your setup.</span>
                </span>
                <span class="home-journey-link">Explore gaming
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </span>
                <span class="home-journey-art" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><path d="M15 16h18a8 8 0 0 1 7.7 6l2 8a4 4 0 0 1-6.5 4l-5.2-4H17l-5.2 4a4 4 0 0 1-6.5-4l2-8A8 8 0 0 1 15 16Z"/><path d="M15 22v8m-4-4h8m12-2h.01M36 28h.01"/></svg>
                </span>
            </a>
            <a class="home-journey-card build" href="<?= homeEscape($storeBase); ?>/build-pc.php">
                <span class="home-journey-copy">
                    <span class="home-journey-kicker">Make it yours</span>
                    <h3 class="home-journey-title">Build your own PC</h3>
                    <span class="home-journey-description">Choose components and plan a PC around your needs.</span>
                </span>
                <span class="home-journey-link">Start building
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </span>
                <span class="home-journey-art" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><rect x="12" y="6" width="24" height="36" rx="4"/><path d="M18 12h12v17H18z"/><circle cx="24" cy="35" r="2"/><path d="M20 16h8m-8 4h8"/></svg>
                </span>
            </a>
        </div>
    </div>
</section>

<section class="home-section">
    <div class="home-container">
        <div class="home-section-heading"><div><p class="home-eyebrow">Explore Categories</p><h2 class="home-section-title">Shop by category</h2><p class="home-section-description">Explore the tech you need, all in one place.</p></div><a href="<?= homeEscape($storeBase); ?>/products/index.php" class="home-section-link">All Products →</a></div>
        <?php if ($homeCategories): ?>
            <div class="home-category-carousel-wrap">
                <div class="swiper store-category-carousel"><div class="swiper-wrapper">
                    <?php foreach ($homeCategories as $category): ?>
                        <?php
                        $categoryId = (int)$category['id'];
                        $categoryName = (string)$category['name'];
                        $categoryImage = homeImage($category['image'] ?? '', $categoryFallback);
                        $categoryURL = $storeBase . '/products/index.php?category=' . $categoryId;
                        ?>
                        <div class="swiper-slide"><a href="<?= homeEscape($categoryURL); ?>" class="home-category-card">
                            <div class="home-category-image-wrap"><img src="<?= homeEscape($categoryImage); ?>" alt="<?= homeEscape($categoryName); ?>" class="home-category-image" loading="lazy" onerror="this.onerror=null;this.src='<?= homeEscape($categoryFallback); ?>';"></div>
                            <span class="home-category-name"><?= homeEscape($categoryName); ?></span><span class="home-category-action">Explore →</span>
                        </a></div>
                    <?php endforeach; ?>
                </div></div>
                <div class="home-category-controls"><button type="button" class="home-category-arrow store-category-prev" aria-label="Previous categories"><svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button><div class="swiper-pagination home-category-pagination store-category-pagination"></div><button type="button" class="home-category-arrow store-category-next" aria-label="Next categories"><svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button></div>
            </div>
        <?php else: ?><div class="home-empty-state"><strong>Categories are coming soon</strong>Add active categories through your admin panel.</div><?php endif; ?>
    </div>
</section>

<section class="home-section home-products-section">
    <div class="home-container">
        <div class="home-section-heading"><div><p class="home-eyebrow">Handpicked for You</p><h2 class="home-section-title">Featured products</h2><p class="home-section-description">Products highlighted by our store.</p></div><a href="<?= homeEscape($storeBase); ?>/products/index.php" class="home-section-link">View all →</a></div>
        <div class="home-product-grid">
            <?php if ($featuredProducts): foreach ($featuredProducts as $product) { homeProductCard($product, $storeBase); } else: ?><div class="home-empty-state"><strong>No featured products yet</strong>Set products as featured and available in your admin panel.</div><?php endif; ?>
        </div>
    </div>
</section>

<!-- <section class="home-feature-section"><div class="home-container"><div class="home-feature-grid">
    <article class="home-feature-card builder"><div class="home-feature-content"><span class="home-feature-label">Your setup, your choice</span><h2 class="home-feature-title">Build your dream PC</h2><p class="home-feature-description">Choose components for your needs and plan your own PC setup.</p><a href="<?= homeEscape($storeBase); ?>/build-pc.php" class="home-feature-link">Start Building →</a></div><div class="home-feature-decoration" aria-hidden="true">⚙</div></article>
    <article class="home-feature-card sell"><div class="home-feature-content"><span class="home-feature-label">Give your device a new journey</span><h2 class="home-feature-title">Sell your device</h2><p class="home-feature-description">Have a laptop or computer you no longer need? Submit your device details for review.</p><a href="<?= homeEscape($storeBase); ?>/sell-device.php" class="home-feature-link">Submit Your Device →</a></div><div class="home-feature-decoration" aria-hidden="true">↗</div></article>
</div></div></section> -->

<?php
$repairWhatsappURL = 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode(
    "Assalam-o-Alaikum! I need help with laptop/PC repair.\n\nDevice: \nProblem: "
);
?>
<section class="home-repair-section" id="repair" aria-labelledby="homeRepairTitle">
    <div class="home-container">
        <div class="home-section-heading">
            <div>
                <p class="home-eyebrow">Repair &amp; Support</p>
                <h2 class="home-section-title" id="homeRepairTitle">Laptop &amp; PC repair, made simple</h2>
                <p class="home-section-description">From a cracked screen to slow performance, tell us the problem and we'll guide you through the next steps.</p>
            </div>
        </div>
        <div class="home-repair-grid">
            <div class="home-repair-main">
                <span class="home-repair-badge">Laptop &amp; PC repair</span>
                <h3 class="home-repair-title">What's going on with your device?</h3>
                <p class="home-repair-text">Tell us the device and issue. We'll check it, explain the repair, and only start once you approve.</p>
                <div class="home-repair-actions">
                    <a href="<?= homeEscape($repairWhatsappURL); ?>" class="home-repair-btn whatsapp" target="_blank" rel="noopener noreferrer">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20.5l1.7-5A8.5 8.5 0 1 1 21 11.5Z"/></svg>
                        WhatsApp Mohsin about a repair
                    </a>
                    <a href="<?= homeEscape($storeBase); ?>/contact.php?subject=<?= rawurlencode('Laptop / PC Repair'); ?>" class="home-repair-btn ghost">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/></svg>
                        Send a repair request
                    </a>
                </div>
            </div>
            <div class="home-repair-services">
                <h3 class="home-repair-list-title">Repair &amp; upgrade services</h3>
                <div class="home-repair-card"><span class="home-repair-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="11" rx="2"/><path d="M2 19h20"/></svg></span><div><h3>Laptop Repair</h3><p>Power, keyboard, battery, charging, and hardware issues.</p></div></div>
                <div class="home-repair-card"><span class="home-repair-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="3" width="10" height="18" rx="2"/><path d="M10 7h4M12 17h.01"/></svg></span><div><h3>Desktop PC Repair</h3><p>PC won't turn on, keeps restarting, or freezes.</p></div></div>
                <div class="home-repair-card"><span class="home-repair-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="m9 9 6 6M15 9l-6 6M8 20h8"/></svg></span><div><h3>Screen Replacement</h3><p>Replace a cracked or faulty display.</p></div></div>
                <div class="home-repair-card"><span class="home-repair-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9h12v6H6zM9 9V6m3 3V6m3 3V6M9 15v3m3-3v3m3-3v3"/></svg></span><div><h3>RAM &amp; SSD Upgrade</h3><p>Upgrade your device for faster performance.</p></div></div>
                <div class="home-repair-card"><span class="home-repair-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v3m0 12v3M3 12h3m12 0h3"/><circle cx="12" cy="12" r="4"/></svg></span><div><h3>Cleaning &amp; Overheating</h3><p>Get dust buildup and cooling issues taken care of.</p></div></div>
                <div class="home-repair-card"><span class="home-repair-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v6c0 4.5 3.2 7.6 8 9 4.8-1.4 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg></span><div><h3>Windows &amp; Software</h3><p>Windows installation, virus removal, and software issues.</p></div></div>
            </div>
            <div class="home-repair-process">
                <h3 class="home-repair-process-title">A simple 4-step repair process</h3>
                <ol class="home-repair-steps">
                    <li class="home-repair-step"><span class="home-repair-step-number">1</span><div><strong>Contact us</strong><small>Share your device and issue</small></div></li>
                    <li class="home-repair-step"><span class="home-repair-step-number">2</span><div><strong>Device check</strong><small>We diagnose it and explain options</small></div></li>
                    <li class="home-repair-step"><span class="home-repair-step-number">3</span><div><strong>Repair</strong><small>We proceed only with your approval</small></div></li>
                    <li class="home-repair-step"><span class="home-repair-step-number">4</span><div><strong>Pickup</strong><small>Collect your repaired device</small></div></li>
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="home-section home-latest-section">
    <div class="home-container">
        <div class="home-section-heading"><div><p class="home-eyebrow">Fresh Finds</p><h2 class="home-section-title">Latest products</h2><p class="home-section-description">Explore the latest products added to our store.</p></div><a href="<?= homeEscape($storeBase); ?>/products/index.php" class="home-section-link">Browse store →</a></div>
        <div class="home-product-grid">
            <?php if ($latestProducts): foreach ($latestProducts as $product) { homeProductCard($product, $storeBase); } else: ?><div class="home-empty-state"><strong>Products are coming soon</strong>Add available products through your admin panel.</div><?php endif; ?>
        </div>
    </div>
</section>

<section class="home-section home-brands-section"><div class="home-container">
    <div class="home-section-heading"><div><p class="home-eyebrow">Explore Your Favourites</p><h2 class="home-section-title">Shop by brand</h2><p class="home-section-description">Browse products from your favourite technology brands.</p></div><a href="<?= homeEscape($storeBase); ?>/products/index.php" class="home-section-link">All brands →</a></div>
    <?php if ($homeBrands): ?><div class="home-brands-grid">
        <?php foreach ($homeBrands as $brand): ?>
            <?php $brandId=(int)$brand['id']; $brandName=(string)$brand['name']; $brandLogo=trim((string)($brand['logo']??'')); $brandURL=$storeBase.'/products/index.php?brand='.$brandId; ?>
            <a href="<?= homeEscape($brandURL); ?>" class="home-brand-card">
                <?php if ($brandLogo !== ''): ?><img src="<?= homeEscape(homeImage($brandLogo, '')); ?>" alt="<?= homeEscape($brandName); ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='block';"><span class="home-brand-placeholder" style="display:none"><?= homeEscape(strtoupper(substr($brandName,0,1))); ?></span>
                <?php else: ?><span class="home-brand-placeholder"><?= homeEscape(strtoupper(substr($brandName,0,1))); ?></span><?php endif; ?>
                <strong><?= homeEscape($brandName); ?></strong>
            </a>
        <?php endforeach; ?>
    </div><?php else: ?><div class="home-empty-state"><strong>Brands are coming soon</strong>Add active brands through your admin panel.</div><?php endif; ?>
</div></section>

<section class="home-section home-reviews-section"><div class="home-container">
    <div class="home-section-heading"><div><p class="home-eyebrow">Real customer feedback</p><h2 class="home-section-title">What our customers say</h2><p class="home-section-description">A few recent thoughts from customers who shopped with us.</p></div></div>
    <?php if ($homeReviews): ?><div class="swiper home-reviews-carousel"><div class="swiper-wrapper">
        <?php foreach ($homeReviews as $review): $rating = max(0, min(5, (int)($review['rating'] ?? 0))); ?>
            <div class="swiper-slide home-review-slide"><article class="home-review-card">
                <div class="home-review-stars" aria-label="<?= $rating; ?> out of 5 stars"><?= str_repeat('&#9733;', $rating) . str_repeat('&#9734;', 5 - $rating); ?></div>
                <p class="home-review-text"><?= homeEscape($review['review'] ?? ''); ?></p>
                <div class="home-review-customer"><span><?= homeEscape($review['customer_name'] ?? 'Guest Customer'); ?></span><?php if (!empty($review['product_name'])): ?><span class="home-review-product"><?= homeEscape($review['product_name']); ?></span><?php endif; ?></div>
            </article></div>
        <?php endforeach; ?>
    </div></div><div class="home-reviews-controls"><button type="button" class="home-category-arrow home-review-prev" aria-label="Previous reviews"><svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button><div class="swiper-pagination home-reviews-pagination"></div><button type="button" class="home-category-arrow home-review-next" aria-label="Next reviews"><svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button></div><?php else: ?><div class="home-empty-state"><strong>No customer reviews yet</strong>Approved customer feedback will appear here.</div><?php endif; ?>
    <div class="home-reviews-more"><a href="<?= homeEscape($storeBase); ?>/reviews/index.php">More reviews &rarr;</a></div>
</div></section>

<section class="home-bottom-cta"><div class="home-container"><div class="home-cta-inner">
    <div><h2 class="home-cta-title">Need help choosing the right tech?</h2><p class="home-cta-description">Contact Mohsin Suri on WhatsApp for product questions and help with your next purchase.</p></div>
    <a href="<?= homeEscape($whatsappURL); ?>" class="home-cta-button" target="_blank" rel="noopener noreferrer">WhatsApp Mohsin →</a>
</div></div></section>

</main>

<button type="button" id="homeBackToTop" aria-label="Back to top">
    ↑
</button>

<script>
(function () {

    // =====================================
    // SHOP BY CATEGORY CONTINUOUS AUTO SLIDER
    // =====================================
    function initHomeCategoryCarousel() {

        const carousel = document.querySelector('.store-category-carousel');

        if (!carousel || typeof Swiper === 'undefined') return;

        if (carousel.swiper) {
            carousel.swiper.destroy(true, true);
        }

        const categorySwiper = new Swiper(carousel, {

            slidesPerView: 2,
            spaceBetween: 12,

            loop: true,
            loopAdditionalSlides: 5,

            speed: 1000,

            autoplay: {
                delay: 1800,
                disableOnInteraction: false,
                pauseOnMouseEnter: false,
                waitForTransition: false
            },

            watchOverflow: false,
            grabCursor: true,

            navigation: {
                nextEl: '.store-category-next',
                prevEl: '.store-category-prev'
            },

            pagination: {
                el: '.store-category-pagination',
                clickable: true
            },

            breakpoints: {
                520: {
                    slidesPerView: 2,
                    spaceBetween: 14
                },
                640: {
                    slidesPerView: 3,
                    spaceBetween: 16
                },
                850: {
                    slidesPerView: 4,
                    spaceBetween: 18
                },
                1100: {
                    slidesPerView: 5,
                    spaceBetween: 20
                }
            }

        });

        categorySwiper.autoplay.start();
    }

    function initHomeReviewsCarousel() {
        const carousel = document.querySelector('.home-reviews-carousel');
        if (!carousel || typeof Swiper === 'undefined') return;
        if (carousel.swiper) carousel.swiper.destroy(true, true);

        const reviewsSwiper = new Swiper(carousel, {
            slidesPerView: 1,
            spaceBetween: 12,
            loop: true,
            loopAdditionalSlides: 4,
            speed: 700,
            autoplay: {
                delay: 3500,
                disableOnInteraction: false,
                pauseOnMouseEnter: false,
                waitForTransition: false
            },
            watchOverflow: false,
            grabCursor: true,
            navigation: {
                nextEl: '.home-review-next',
                prevEl: '.home-review-prev'
            },
            pagination: {
                el: '.home-reviews-pagination',
                clickable: true
            },
            breakpoints: {
                640: { slidesPerView: 2, spaceBetween: 16 },
                1000: { slidesPerView: 3, spaceBetween: 18 }
            }
        });

        reviewsSwiper.autoplay.start();
    }

    // =====================================
    // HOMEPAGE HERO AUTO SLIDER
    // =====================================
    function initHomeHeroSlider() {

        const slider = document.getElementById('homeHeroSlider');

        if (!slider || slider.dataset.initialized === 'true') {
            return;
        }

        const slides = Array.from(
            slider.querySelectorAll('.home-hero-slide')
        );

        const dots = Array.from(
            document.querySelectorAll('.home-hero-dot')
        );

        const prevButton = document.getElementById('homeHeroPrev');
        const nextButton = document.getElementById('homeHeroNext');

        if (slides.length === 0) return;

        slider.dataset.initialized = 'true';

        let currentIndex = 0;
        let autoplayTimer = null;

        function showSlide(index) {

            currentIndex = (index + slides.length) % slides.length;

            slides.forEach(function (slide, i) {
                slide.classList.toggle('active', i === currentIndex);
            });

            dots.forEach(function (dot, i) {
                dot.classList.toggle('active', i === currentIndex);
            });
        }

        function stopAutoplay() {

            if (autoplayTimer !== null) {
                clearInterval(autoplayTimer);
                autoplayTimer = null;
            }
        }

        function startAutoplay() {

            stopAutoplay();

            if (slides.length <= 1) return;

            autoplayTimer = setInterval(function () {
                showSlide(currentIndex + 1);
            }, 4000);
        }

        if (nextButton) {
            nextButton.addEventListener('click', function () {
                showSlide(currentIndex + 1);
                startAutoplay();
            });
        }

        if (prevButton) {
            prevButton.addEventListener('click', function () {
                showSlide(currentIndex - 1);
                startAutoplay();
            });
        }

        dots.forEach(function (dot, index) {
            dot.addEventListener('click', function () {
                showSlide(index);
                startAutoplay();
            });
        });

        slider.addEventListener('mouseenter', stopAutoplay);
        slider.addEventListener('mouseleave', startAutoplay);

        slider.addEventListener('touchstart', stopAutoplay, {
            passive: true
        });

        slider.addEventListener('touchend', startAutoplay, {
            passive: true
        });

        showSlide(0);
        startAutoplay();
    }

    // =====================================
    // HOMEPAGE SCROLL ANIMATIONS
    // =====================================
    function initScrollReveals() {

        const homePage = document.querySelector('.home-page');

        if (!homePage) return;

        const motionPreference = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        );

        if (
            motionPreference.matches ||
            !('IntersectionObserver' in window)
        ) {
            return;
        }

        const items = Array.from(
            homePage.querySelectorAll(
                '.home-section-heading, ' +
                '.home-benefit, ' +
                '.home-category-card, ' +
                '.home-product-card, ' +
                '.home-feature-card, ' +
                '.home-brand-card, ' +
                '.home-journey-card, ' +
                '.home-cta-inner'
            )
        );

        if (items.length === 0) return;

        items.forEach(function (item) {

            const siblings = item.parentElement
                ? Array.from(item.parentElement.children)
                : [];

            const index = siblings.indexOf(item);

            item.classList.add('home-motion-item');

            item.style.animationDelay =
                Math.min(index, 4) * 55 + 'ms';
        });

        const observer = new IntersectionObserver(
            function (entries, currentObserver) {

                entries.forEach(function (entry) {

                    if (!entry.isIntersecting) return;

                    const item = entry.target;

                    item.classList.add('is-visible');

                    item.addEventListener(
                        'animationend',
                        function () {
                            item.style.animationDelay = '';
                        },
                        { once: true }
                    );

                    currentObserver.unobserve(item);
                });
            },
            {
                threshold: 0.12,
                rootMargin: '0px 0px -24px 0px'
            }
        );

        items.forEach(function (item) {
            observer.observe(item);
        });

        // Fallback
        window.setTimeout(function () {
            items.forEach(function (item) {
                item.classList.add('is-visible');
            });
        }, 3000);
    }

    // =====================================
    // INITIALIZE ALL HOMEPAGE FUNCTIONS
    // =====================================
    function initializeHomepage() {

        initHomeCategoryCarousel();
        initHomeReviewsCarousel();
        initHomeHeroSlider();
        initScrollReveals();

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initializeHomepage,
            { once: true }
        );

    } else {

        initializeHomepage();

    }

})();

// =====================================
// HIDE FLOATING BUTTONS WHEN REPAIR SECTION IS IN VIEW (MOBILE)
// =====================================
(function () {
    const repairSection = document.getElementById('repair');
    if (!repairSection || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver(function (entries) {
        document.body.classList.toggle(
            'home-repair-in-view',
            entries.some(function (entry) {
                return entry.isIntersecting;
            })
        );
    });

    observer.observe(repairSection);
})();

// =====================================
// BACK TO TOP BUTTON
// =====================================
(function () {

    const button = document.getElementById('homeBackToTop');

    if (!button) return;

    // Move button directly inside BODY so no parent transform/overflow
    // can break position: fixed
    document.body.appendChild(button);

    function updateButton() {

        button.classList.toggle(
            'is-visible',
            window.scrollY > 250
        );
    }

    window.addEventListener(
        'scroll',
        updateButton,
        { passive: true }
    );

    button.addEventListener('click', function () {

        window.scrollTo({
            top: 0,
            behavior: window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches ? 'auto' : 'smooth'
        });

    });

    updateButton();

})();
</script>