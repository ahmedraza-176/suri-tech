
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
$reviewToken = $_SESSION['review_token'] ?? '';
$reviewFlash = $_SESSION['review_flash'] ?? '';

unset($_SESSION['review_flash']);

if ($reviewToken === '') {
    $_SESSION['review_token'] = bin2hex(random_bytes(32));
    $reviewToken = $_SESSION['review_token'];
}

$reviewResult = $conn->query("
    SELECT r.rating, r.review, r.created_at,
           COALESCE(u.full_name, 'Guest Customer') AS customer_name,
           p.id AS product_id,
           p.name AS product_name
    FROM reviews r
    LEFT JOIN users u ON u.id = r.user_id
    LEFT JOIN products p ON p.id = r.product_id
    WHERE r.status = 'approved'
    ORDER BY r.created_at DESC
");

$reviews = [];

while ($review = $reviewResult->fetch_assoc()) {
    $reviews[] = $review;
}

$products = [];

if ($isLoggedIn) {
    $productResult = $conn->query("
        SELECT id, name
        FROM products
        WHERE status IN ('available', 'out_of_stock')
        ORDER BY name ASC
    ");

    while ($product = $productResult->fetch_assoc()) {
        $products[] = $product;
    }
}

function reviewPageEscape($value)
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

    <title>Customer Reviews | Suri's Tech</title>

    <link rel="stylesheet" href="<?php echo reviewPageEscape($storeBase); ?>/css/tailwind.css?v=20261213-1">

    <style>

        /* ==============================
           REVIEWS PAGE
        ============================== */

        .reviews-page {
            min-height: 65vh;
            padding: 48px 20px 64px;
            background: #f7f9fc;
            color: #17243a;
        }

        .reviews-page-inner {
            width: min(100%, 1120px);
            margin: 0 auto;
        }

        .reviews-page-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 28px;
        }

        .reviews-page-heading h1 {
            margin: 0 0 8px;
            color: #17243a;
            font-size: clamp(28px, 4vw, 38px);
        }

        .reviews-page-heading p {
            margin: 0;
            color: #627087;
        }

        /* ==============================
           BUTTONS
        ============================== */

        .review-invite,
        .review-submit {
            border: 0;
            border-radius: 8px;
            padding: 12px 18px;
            background: #1572e8;
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s ease, transform .2s ease;
        }

        .review-invite:hover,
        .review-submit:hover {
            background: #3188f4;
            transform: translateY(-1px);
        }

        /* ==============================
           SUCCESS MESSAGE
        ============================== */

        .reviews-flash {
            margin: 0 0 20px;
            padding: 13px 16px;
            border: 1px solid #a7e1bc;
            border-radius: 9px;
            background: #effbf3;
            color: #176b36;
        }

        /* ==============================
           REVIEWS GRID
        ============================== */

        .reviews-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .review-card {
            min-width: 0;
            padding: 22px;
            border: 1px solid #e1e7ef;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 5px 20px rgba(20, 42, 75, .05);
        }

        /* ==============================
           FIXED STAR DISPLAY
        ============================== */

        .review-card-stars {
            display: inline-flex;
            align-items: center;
            margin-bottom: 10px;
            color: #eda523;
            font-size: 22px;
            letter-spacing: 3px;
            line-height: 1.4;
        }

        .review-card-copy {
            margin: 0 0 18px;
            color: #34435a;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .review-card-product {
            display: inline-block;
            margin-bottom: 9px;
            color: #1265c7;
            font-size: 13px;
            font-weight: 700;
        }

        .review-card-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            color: #68778c;
            font-size: 13px;
        }

        .review-card-author {
            color: #1d2c43;
            font-weight: 700;
        }

        .reviews-empty {
            padding: 32px;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            color: #627087;
            text-align: center;
        }

        /* ==============================
           REVIEW DIALOG
        ============================== */

        .review-dialog {
            width: min(100% - 32px, 520px);
            max-height: min(90vh, 760px);
            padding: 0;
            border: 1px solid #dce4ef;
            border-radius: 16px;
            background: #fff;
            color: #17243a;
            box-shadow: 0 24px 80px rgba(0, 0, 0, .35);
        }

        .review-dialog::backdrop {
            background: rgba(4, 13, 28, .72);
        }

        .review-dialog-inner {
            padding: 26px;
        }

        .review-dialog-head {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 20px;
        }

        .review-dialog-head h2 {
            margin: 0 0 5px;
            color: #17243a;
            font-size: 22px;
        }

        .review-dialog-head p {
            margin: 0;
            color: #627087;
            font-size: 14px;
        }

        .review-dialog-close {
            align-self: flex-start;
            border: 0;
            background: transparent;
            color: #526179;
            font-size: 26px;
            line-height: 1;
            cursor: pointer;
        }

        /* ==============================
           REVIEW FORM
        ============================== */

        .review-form label,
        .review-field-label {
            display: block;
            margin: 0 0 7px;
            color: #25334b;
            font-size: 14px;
            font-weight: 700;
        }

        .review-form select,
        .review-form textarea,
        .review-form input[type="text"] {
            width: 100%;
            margin-bottom: 16px;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            color: #17243a;
            font: inherit;
        }

        .review-form textarea {
            min-height: 130px;
            resize: vertical;
        }

        /* ==============================
           STAR RATING INPUT
        ============================== */

        .review-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 4px;
            margin: 0 0 16px;
        }

        .review-rating input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .review-rating label {
            margin: 0;
            color: #cbd5e1;
            font-size: 32px;
            line-height: 1;
            cursor: pointer;
            transition: color .2s ease;
        }

        .review-rating label:hover,
        .review-rating label:hover ~ label,
        .review-rating input:checked ~ label {
            color: #f5a623;
        }

        .review-rating label.is-selected {
            color: #f5a623 !important;
        }

        .review-rating input:focus-visible + label {
            outline: 2px solid #1572e8;
            outline-offset: 3px;
        }

        .review-approval-note,
        .review-login-note {
            margin: 0 0 16px;
            color: #627087;
            font-size: 13px;
        }

        .review-login-note a {
            color: #1265c7;
            font-weight: 700;
        }

        /* ==============================
           DARK MODE
        ============================== */

        body.store-dark-mode .reviews-page {
            background: #0b1220;
            color: #e6edf7;
        }

        body.store-dark-mode .reviews-page-heading h1,
        body.store-dark-mode .review-card-author {
            color: #f1f5f9;
        }

        body.store-dark-mode .reviews-page-heading p,
        body.store-dark-mode .review-card-copy,
        body.store-dark-mode .review-card-meta {
            color: #a8b7cc;
        }

        body.store-dark-mode .review-card {
            border-color: #293548;
            background: #111c2d;
        }

        body.store-dark-mode .review-card-product,
        body.store-dark-mode .review-login-note a {
            color: #8fc2ff;
        }

        body.store-dark-mode .reviews-empty {
            border-color: #334155;
            color: #a8b7cc;
        }

        body.store-dark-mode .reviews-flash {
            border-color: #276344;
            background: #10291d;
            color: #a9e7bd;
        }

        body.store-dark-mode .review-dialog {
            border-color: #293548;
            background: #111b2e;
            color: #e6edf7;
            color-scheme: dark;
        }

        body.store-dark-mode .review-dialog-head h2,
        body.store-dark-mode .review-form label,
        body.store-dark-mode .review-field-label {
            color: #f1f5f9;
        }

        body.store-dark-mode .review-dialog-head p,
        body.store-dark-mode .review-approval-note,
        body.store-dark-mode .review-login-note {
            color: #a8b7cc;
        }

        body.store-dark-mode .review-dialog-close {
            color: #cbd6e6;
        }

        body.store-dark-mode .review-form select,
        body.store-dark-mode .review-form textarea,
        body.store-dark-mode .review-form input[type="text"] {
            border-color: #334155;
            background: #162033;
            color: #e6edf7;
        }

        body.store-dark-mode .review-form select option {
            background: #162033;
            color: #e6edf7;
        }

        /* ==============================
           BACK TO TOP BUTTON
        ============================== */

        .home-back-to-top {
            position: fixed;
            right: 25px;
            bottom: 25px;
            width: 48px;
            height: 48px;
            display: none;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 50%;
            background: #0866f5;
            color: #ffffff;
            font-size: 26px;
            font-weight: bold;
            cursor: pointer;
            z-index: 999999;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: background .2s ease, transform .2s ease;
        }

        .home-back-to-top.show {
            display: flex;
        }

        .home-back-to-top:hover {
            background: #071b35;
            transform: translateY(-3px);
        }

        body.store-dark-mode .home-back-to-top {
            background: #3188f4;
            color: #ffffff;
        }

        /* ==============================
           RESPONSIVE
        ============================== */

        @media (max-width: 700px) {

            .reviews-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 560px) {

            .reviews-page {
                padding: 34px 15px 48px;
            }

            .reviews-page-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .review-dialog-inner {
                padding: 20px;
            }

            .home-back-to-top {
                right: 16px;
                bottom: 18px;
                width: 44px;
                height: 44px;
            }

        }

    </style>

</head>

<body class="bg-gray-50">

<?php include __DIR__ . '/../partials-frontend/partials/header.php'; ?>

<main class="reviews-page">

    <div class="reviews-page-inner">

        <div class="reviews-page-heading">

            <div>
                <h1>Customer Reviews</h1>
                <p>Customer feedback about our products and shopping experience.</p>
            </div>

            <button class="review-invite" type="button" data-open-review-dialog>
                Write a Review
            </button>

        </div>

        <?php if ($reviewFlash !== ''): ?>

            <p class="reviews-flash" role="status">
                <?php echo reviewPageEscape($reviewFlash); ?>
            </p>

        <?php endif; ?>

        <?php if (!empty($reviews)): ?>

            <div class="reviews-grid">

                <?php foreach ($reviews as $review): ?>

                    <?php
                        $rating = max(0, min(5, (int) $review['rating']));
                    ?>

                    <article class="review-card">

                        <div
                            class="review-card-stars"
                            aria-label="<?php echo $rating; ?> out of 5 stars"
                        >
                            <?php
                                echo str_repeat('&#9733;', $rating);
                                echo str_repeat('&#9734;', 5 - $rating);
                            ?>
                        </div>

                        <p class="review-card-copy">
                            <?php echo nl2br(reviewPageEscape($review['review'])); ?>
                        </p>

                        <?php if ($review['product_id'] !== null): ?>

                            <a
                                class="review-card-product"
                                href="<?php
                                    echo reviewPageEscape(
                                        $storeBase . '/products/detail.php?id=' . (int) $review['product_id']
                                    );
                                ?>"
                            >
                                <?php echo reviewPageEscape($review['product_name']); ?>
                            </a>

                        <?php else: ?>

                            <span class="review-card-product">
                                Store review
                            </span>

                        <?php endif; ?>

                        <div class="review-card-meta">

                            <span class="review-card-author">
                                <?php echo reviewPageEscape($review['customer_name']); ?>
                            </span>

                            <time datetime="<?php
                                echo reviewPageEscape(date('Y-m-d', strtotime($review['created_at'])));
                            ?>">
                                <?php echo reviewPageEscape(date('M j, Y', strtotime($review['created_at']))); ?>
                            </time>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="reviews-empty">
                No approved reviews yet. Be the first to share your experience.
            </div>

        <?php endif; ?>

    </div>

</main>

<!-- ==============================
     WRITE REVIEW DIALOG
============================== -->

<dialog class="review-dialog" aria-labelledby="review-dialog-title">

    <div class="review-dialog-inner">

        <div class="review-dialog-head">

            <div>
                <h2 id="review-dialog-title">Write a Review</h2>
                <p>Your review will appear after admin approval.</p>
            </div>

            <button
                class="review-dialog-close"
                type="button"
                aria-label="Close review form"
                data-close-review-dialog
            >
                &times;
            </button>

        </div>

        <form
            class="review-form"
            method="POST"
            action="<?php echo reviewPageEscape($storeBase); ?>/reviews/submit.php"
        >

            <input
                type="hidden"
                name="review_token"
                value="<?php echo reviewPageEscape($reviewToken); ?>"
            >

            <input
                type="hidden"
                name="return_to"
                value="<?php echo reviewPageEscape((string) ($_SERVER['REQUEST_URI'] ?? '/reviews/index.php')); ?>"
            >

            <label for="review-product">
                Product (optional)
            </label>

            <select id="review-product" name="product_id">

                <option value="">
                    Store / overall experience
                </option>

                <?php foreach ($products as $product): ?>

                    <option value="<?php echo (int) $product['id']; ?>">
                        <?php echo reviewPageEscape($product['name']); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <span class="review-field-label">
                Rating
            </span>

            <div class="review-rating" role="radiogroup" aria-label="Choose a rating">

                <?php for ($star = 1; $star <= 5; $star++): ?>

                    <input
                        id="review-star-<?php echo $star; ?>"
                        type="radio"
                        name="rating"
                        value="<?php echo $star; ?>"
                        required
                    >

                    <label
                        for="review-star-<?php echo $star; ?>"
                        aria-label="<?php echo $star; ?> stars"
                    >
                        &#9733;
                    </label>

                <?php endfor; ?>

            </div>

            <label for="review-title">
                Review title
            </label>

            <input
                id="review-title"
                type="text"
                name="review_title"
                maxlength="255"
                required
            >

            <label for="review-text">
                Your review
            </label>

            <textarea
                id="review-text"
                name="review_text"
                maxlength="4000"
                required
            ></textarea>

            <p class="review-approval-note">
                Reviews are checked by our team before they are shown publicly.
            </p>

            <button class="review-submit" type="submit">
                Submit Review
            </button>

        </form>

    </div>

</dialog>

<!-- BACK TO TOP BUTTON -->

<button
    type="button"
    class="home-back-to-top"
    id="homeBackToTop"
    aria-label="Back to top"
    title="Back to top">
    ↑
</button>

<!-- ==============================
     JAVASCRIPT
============================== -->

<script>

    // Review star selection
    (function setupReviewStarRating() {

        var ratingInputs = document.querySelectorAll(
            '.review-rating input[name="rating"]'
        );

        ratingInputs.forEach(function (input) {

            input.addEventListener('change', function () {

                var selectedRating = Number(input.value);

                ratingInputs.forEach(function (starInput) {

                    var starLabel = document.querySelector(
                        'label[for="' + starInput.id + '"]'
                    );

                    if (starLabel) {

                        starLabel.classList.toggle(
                            'is-selected',
                            Number(starInput.value) <= selectedRating
                        );

                    }

                });

            });

        });

    }());

    // Review popup open and close
    (function () {

        var dialog = document.querySelector('.review-dialog');

        if (!dialog || typeof dialog.showModal !== 'function') {
            return;
        }

        // Open popup
        document.querySelectorAll('[data-open-review-dialog]').forEach(function (button) {

            button.addEventListener('click', function () {

                dialog.showModal();

            });

        });

        // Close popup
        dialog.querySelectorAll('[data-close-review-dialog]').forEach(function (button) {

            button.addEventListener('click', function () {

                dialog.close();

            });

        });

        // Close popup when clicking outside
        dialog.addEventListener('click', function (event) {

            if (event.target === dialog) {

                dialog.close();

            }

        });

    }());

    // BACK TO TOP SYSTEM
    (function setupBackToTop() {

        var backToTopButton = document.getElementById('homeBackToTop');

        if (!backToTopButton) {
            return;
        }

        // Show button after 300px scrolling
        function toggleBackToTop() {

            if (window.scrollY > 300) {
                backToTopButton.classList.add('show');
            } else {
                backToTopButton.classList.remove('show');
            }

        }

        // Detect scrolling
        window.addEventListener('scroll', toggleBackToTop, {
            passive: true
        });

        // Scroll to page top on click
        backToTopButton.addEventListener('click', function () {

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

        });

        // Initial check
        toggleBackToTop();

    }());

</script>

<?php include __DIR__ . '/../partials-frontend/partials/footer.php'; ?>

</body>
</html>
