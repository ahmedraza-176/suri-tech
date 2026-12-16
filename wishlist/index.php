
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';

$storeBase = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');

if ($storeBase === '.' || $storeBase === '/') {
    $storeBase = '';
}

$isLoggedIn = isset($_SESSION['user_id']);
$user_id = $isLoggedIn ? (int) $_SESSION['user_id'] : 0;

$cookieWishlist = json_decode((string) ($_COOKIE['store_guest_wishlist'] ?? ''), true);

if (!$isLoggedIn && empty($_SESSION['guest_wishlist']) && is_array($cookieWishlist)) {
    $_SESSION['guest_wishlist'] = array_values(array_unique(array_filter(
        array_map('intval', $cookieWishlist),
        static fn ($id) => $id > 0
    )));
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

$wishlist_items = [];

if ($isLoggedIn) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            w.id AS wishlist_id,
            p.id,
            p.name,
            p.price,
            p.sale_price,
            p.stock,
            p.status,
            p.condition_type,
            p.warranty,
            c.name AS category_name,
            b.name AS brand_name,
            pi.image
        FROM wishlist w
        INNER JOIN products p ON p.id = w.product_id
        LEFT JOIN product_images pi
            ON pi.product_id = p.id
            AND pi.is_primary = 1
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN brands b ON b.id = p.brand_id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($item = mysqli_fetch_assoc($result)) {
            $wishlist_items[] = $item;
        }

        mysqli_stmt_close($stmt);
    }

} else {

    $guestItems = $_SESSION['guest_wishlist'] ?? [];

    $guestWishlist = array_values(array_unique(array_filter(
        array_map('intval', is_array($guestItems) ? $guestItems : []),
        static fn ($id) => $id > 0
    )));

    if ($guestWishlist) {

        $productIds = implode(',', $guestWishlist);

        $result = $conn->query(
            "SELECT
                p.id,
                p.name,
                p.price,
                p.sale_price,
                p.stock,
                p.status,
                p.condition_type,
                p.warranty,
                c.name AS category_name,
                b.name AS brand_name,
                NULL AS wishlist_id,
                pi.image
            FROM products p
            LEFT JOIN product_images pi
                ON pi.product_id = p.id
                AND pi.is_primary = 1
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN brands b ON b.id = p.brand_id
            WHERE p.id IN ($productIds)
            ORDER BY FIELD(p.id, $productIds)"
        );

        if ($result) {

            while ($item = $result->fetch_assoc()) {
                $wishlist_items[] = $item;
            }

            $result->free();
        }
    }
}

function wishlistEscape($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">

    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

    <title>Wishlist - Suri's Tech</title>

    <link rel="stylesheet" href="<?php echo wishlistEscape($storeBase); ?>/css/tailwind.css?v=20261213-1">

    <style>

        /* =====================================
           RESPONSIVE LAYOUT
        ===================================== */

        html,
        body {
            max-width: 100%;
            overflow-x: clip;
            -webkit-text-size-adjust: 100%;
        }

        .home-page {
            width: 100%;
            max-width: 100%;
            overflow-x: clip;
        }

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

        html,
        body {
            touch-action: pan-x pan-y;
        }

        .home-page {
            touch-action: pan-y;
        }

        button,
        a {
            touch-action: manipulation;
        }

        /* =====================================
           GUEST WISHLIST MESSAGE
        ===================================== */

        .wishlist-guest-note {
            margin: 0 0 22px;
            padding: 16px 18px;
            border: 1px solid #cfe0ff;
            border-radius: 14px;
            background: #f2f7ff;
            color: #34445c;
            line-height: 1.6;
        }

        .wishlist-guest-note a {
            color: #155eef;
            font-weight: 800;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        /* =====================================
           PRODUCT META
        ===================================== */

        .wishlist-product-meta {
            margin: 2px 0 8px;
            color: #718096;
            font-size: 12px;
        }

        .wishlist-product-meta span + span::before {
            content: ' \00B7 ';
            color: #a0aec0;
        }

        /* =====================================
           SUCCESS / ERROR MESSAGES
        ===================================== */

        .wishlist-message {
            margin: 0 0 20px;
            padding: 13px 16px;
            border-radius: 9px;
            font-size: 14px;
        }

        .wishlist-message-success {
            border: 1px solid #a7e1bc;
            background: #effbf3;
            color: #176b36;
        }

        .wishlist-message-error {
            border: 1px solid #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }

        /* =====================================
           DARK MODE
        ===================================== */

        body.store-dark-mode .wishlist-guest-note {
            border-color: #30415b;
            background: #111c2d;
            color: #cbd6e6;
        }

        body.store-dark-mode .wishlist-guest-note a {
            color: #8fc1ff;
        }

        body.store-dark-mode .wishlist-product-meta {
            color: #a8b7cc;
        }

        body.store-dark-mode .wishlist-message-success {
            border-color: #276344;
            background: #10291d;
            color: #a9e7bd;
        }

        body.store-dark-mode .wishlist-message-error {
            border-color: #7f1d1d;
            background: #351515;
            color: #fecaca;
        }

    </style>

</head>

<body class="store-subpage wishlist-page">

<?php include __DIR__ . "/../partials-frontend/partials/header.php"; ?>

<main class="store-subpage-main wishlist-main">

    <div class="wishlist-heading">

        <div>

            <p class="wishlist-eyebrow">
                SAVED FOR LATER
            </p>

            <h1>
                <?php echo $isLoggedIn ? 'My Wishlist' : 'Your wishlist'; ?>
            </h1>

            <p>
                <?php echo $isLoggedIn
                    ? 'Keep the products you have your eye on in one place.'
                    : 'Products you have saved on this device.'; ?>
            </p>

        </div>

        <a class="wishlist-continue" href="<?php echo wishlistEscape($storeBase); ?>/products/index.php">
            Continue shopping
        </a>

    </div>

    <?php if (!$isLoggedIn && !empty($wishlist_items)): ?>

        <div class="wishlist-guest-note">

            Want your wishlist on every device?

            <a href="../auth/login.php">Sign in</a>
            or
            <a href="../auth/register.php">create an account</a>
            to save it to your account.

        </div>

    <?php endif; ?>

    <?php if ($success !== ''): ?>

        <div class="wishlist-message wishlist-message-success" role="status">
            <?php echo wishlistEscape($success); ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="wishlist-message wishlist-message-error" role="alert">
            <?php echo wishlistEscape($error); ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($wishlist_items)): ?>

        <div class="wishlist-items-grid">

            <?php foreach ($wishlist_items as $item): ?>

                <?php

                $price = (float) $item['price'];

                if (
                    $item['sale_price'] !== null &&
                    $item['sale_price'] > 0 &&
                    $item['sale_price'] < $price
                ) {
                    $price = (float) $item['sale_price'];
                }

                ?>

                <article class="wishlist-item">

                    <a
                        class="wishlist-item-image"
                        href="<?php echo wishlistEscape($storeBase); ?>/products/detail.php?id=<?php echo (int) $item['id']; ?>"
                    >

                        <?php if (!empty($item['image'])): ?>

                            <img
                                src="<?php echo wishlistEscape($storeBase); ?>/uploads/products/<?php echo rawurlencode($item['image']); ?>"
                                alt="<?php echo wishlistEscape($item['name']); ?>"
                            >

                        <?php else: ?>

                            <span>No image</span>

                        <?php endif; ?>

                    </a>

                    <div class="wishlist-item-details">

                        <?php if (
                            !empty($item['brand_name']) ||
                            !empty($item['category_name']) ||
                            !empty($item['condition_type']) ||
                            !empty($item['warranty'])
                        ): ?>

                            <div class="wishlist-product-meta">

                                <?php if (!empty($item['brand_name'])): ?>

                                    <span>
                                        <?php echo wishlistEscape($item['brand_name']); ?>
                                    </span>

                                <?php endif; ?>

                                <?php if (!empty($item['category_name'])): ?>

                                    <span>
                                        <?php echo wishlistEscape($item['category_name']); ?>
                                    </span>

                                <?php endif; ?>

                                <?php if (!empty($item['condition_type'])): ?>

                                    <span>
                                        <?php echo wishlistEscape(ucfirst($item['condition_type'])); ?>
                                    </span>

                                <?php endif; ?>

                                <?php if (!empty($item['warranty'])): ?>

                                    <span>
                                        <?php echo wishlistEscape($item['warranty']); ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                        <?php endif; ?>

                        <div class="wishlist-item-topline">

                            <a href="<?php echo wishlistEscape($storeBase); ?>/products/detail.php?id=<?php echo (int) $item['id']; ?>">

                                <?php echo wishlistEscape($item['name']); ?>

                            </a>

                            <form action="remove.php" method="post">

                                <?php if ($isLoggedIn): ?>

                                    <input
                                        type="hidden"
                                        name="wishlist_id"
                                        value="<?php echo (int) $item['wishlist_id']; ?>"
                                    >

                                <?php else: ?>

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?php echo (int) $item['id']; ?>"
                                    >

                                <?php endif; ?>

                                <button
                                    type="submit"
                                    aria-label="Remove <?php echo wishlistEscape($item['name']); ?> from wishlist"
                                >
                                    Remove
                                </button>

                            </form>

                        </div>

                        <strong class="wishlist-item-price">
                            Rs. <?php echo number_format($price, 2); ?>
                        </strong>

                        <?php if ($item['status'] === 'available' && (int) $item['stock'] > 0): ?>

                            <span class="wishlist-stock">
                                In stock
                            </span>

                            <a
                                class="wishlist-add-cart"
                                href="<?php echo wishlistEscape($storeBase); ?>/cart/add.php?product_id=<?php echo (int) $item['id']; ?>"
                            >
                                Add to cart
                            </a>

                        <?php else: ?>

                            <span class="wishlist-stock wishlist-stock-unavailable">
                                Currently unavailable
                            </span>

                            <a
                                class="wishlist-view-product"
                                href="<?php echo wishlistEscape($storeBase); ?>/products/detail.php?id=<?php echo (int) $item['id']; ?>"
                            >
                                View product
                            </a>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <section class="wishlist-empty">

            <span class="wishlist-empty-icon" aria-hidden="true">
                &#9825;
            </span>

            <h2>Your wishlist is waiting</h2>

            <p>
                Save products from the shop and they will be collected here.
            </p>

            <a href="<?php echo wishlistEscape($storeBase); ?>/products/index.php">
                Explore products
            </a>

        </section>

    <?php endif; ?>

</main>

<?php include __DIR__ . "/../partials-frontend/partials/footer.php"; ?>

</body>
</html>
