
<?php
session_start();

require_once "../config/connection.php";

$storeBase = '/E-commerce-store';

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Database connection not found. Check config/connection.php");
}

if (!function_exists('overviewEscape')) {
    function overviewEscape($value) {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('overviewHasColumn')) {
    function overviewHasColumn($conn, $table, $column) {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $column = $conn->real_escape_string($column);

        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && $result->num_rows > 0;
    }
}

if (!function_exists('overviewImage')) {
    function overviewImage($image, $base) {
        $image = trim((string)$image);

        if ($image === '') {
            return $base . '/images/no-image.png';
        }

        if (preg_match('/^https?:\/\//i', $image)) {
            return $image;
        }

        if (strpos($image, '/') === 0) {
            return $image;
        }

        $image = str_replace('\\', '/', $image);

        $possiblePaths = [
            $base . '/uploads/products/' . $image,
            $base . '/uploads/' . $image,
            $base . '/images/products/' . $image,
            $base . '/images/' . $image,
            $base . '/' . $image
        ];

        return $possiblePaths[0];
    }
}

/* =========================================
   GET PRODUCT ID
========================================= */

$productId = (int)($_GET['product_id'] ?? $_GET['id'] ?? 0);

if ($productId <= 0) {
    die("Invalid product ID.");
}

$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION['review_token'])) {
    $_SESSION['review_token'] = bin2hex(random_bytes(32));
}

$successMessage = '';
$errorMessage = '';

/* =========================================
   FETCH PRODUCT
========================================= */

$productStatement = $conn->prepare(
    "SELECT * FROM products WHERE id = ? LIMIT 1"
);

$productStatement->bind_param("i", $productId);
$productStatement->execute();

$productResult = $productStatement->get_result();
$product = $productResult->fetch_assoc();

$productStatement->close();

if (!$product) {
    die("Product not found.");
}

$productName = $product['name'] ?? 'Product';
$productPrice = (float)($product['price'] ?? 0);

$salePrice = isset($product['sale_price'])
    ? (float)$product['sale_price']
    : 0;

$displayPrice = ($salePrice > 0 && $salePrice < $productPrice)
    ? $salePrice
    : $productPrice;

$productStock = (int)($product['stock'] ?? 0);

$productDescription =
    $product['description']
    ?? $product['short_description']
    ?? 'Product details are available soon.';

$productStatus = $product['status'] ?? 'available';

/* =========================================
   FETCH PRODUCT IMAGE
========================================= */

$productImage = '';

$imageStatement = $conn->prepare("
    SELECT image
    FROM product_images
    WHERE product_id = ?
    ORDER BY is_primary DESC
    LIMIT 1
");

if ($imageStatement) {
    $imageStatement->bind_param("i", $productId);
    $imageStatement->execute();

    $imageResult = $imageStatement->get_result();
    $imageRow = $imageResult->fetch_assoc();

    if ($imageRow) {
        $productImage = $imageRow['image'] ?? '';
    }

    $imageStatement->close();
}

if ($productImage === '') {
    $productImage = $product['image'] ?? '';
}

$productImageUrl = overviewImage($productImage, $storeBase);

/* =========================================
   SUBMIT CUSTOMER REVIEW
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_review'])) {

    if (!$isLoggedIn) {
        $errorMessage = "Please login before submitting a review.";
    } else {

        $token = $_POST['review_token'] ?? '';

        if (!hash_equals($_SESSION['review_token'], $token)) {
            $errorMessage = "Invalid request. Please refresh the page.";
        } else {

            $rating = (int)($_POST['rating'] ?? 0);
            $reviewTitle = trim($_POST['review_title'] ?? '');
            $reviewText = trim($_POST['review_text'] ?? '');

            if ($rating < 1 || $rating > 5) {
                $errorMessage = "Please select a rating between 1 and 5.";
            } elseif ($reviewTitle === '' || $reviewText === '') {
                $errorMessage = "Please enter your review title and message.";
            } elseif (strlen($reviewTitle) > 255) {
                $errorMessage = "Review title must be 255 characters or less.";
            } else {

                try {
                    $reviewStatement = $conn->prepare("
                        INSERT INTO reviews
                        (
                            user_id,
                            product_id,
                            rating,
                            review_title,
                            review_text,
                            status
                        )
                        VALUES (?, ?, ?, ?, ?, 'pending')
                    ");

                    $reviewStatement->bind_param(
                        "iiiss",
                        $userId,
                        $productId,
                        $rating,
                        $reviewTitle,
                        $reviewText
                    );

                    if ($reviewStatement->execute()) {
                        $successMessage =
                            "Thank you! Your review has been submitted and is waiting for admin approval.";

                        $_SESSION['review_token'] = bin2hex(random_bytes(32));
                    } else {
                        $errorMessage = "Unable to submit your review.";
                    }

                    $reviewStatement->close();

                } catch (mysqli_sql_exception $e) {
                    $errorMessage =
                        "Review could not be submitted. Please check your reviews table.";
                }
            }
        }
    }
}

/* =========================================
   FETCH APPROVED REVIEWS
========================================= */

$reviews = [];
$averageRating = 0;
$totalReviews = 0;

try {
    $reviewFetch = $conn->prepare("
        SELECT *
        FROM reviews
        WHERE product_id = ?
        AND status = 'approved'
        ORDER BY created_at DESC
    ");

    $reviewFetch->bind_param("i", $productId);
    $reviewFetch->execute();

    $reviewResult = $reviewFetch->get_result();

    while ($reviewRow = $reviewResult->fetch_assoc()) {
        $reviews[] = $reviewRow;
    }

    $reviewFetch->close();

    $totalReviews = count($reviews);

    if ($totalReviews > 0) {
        $ratingTotal = 0;

        foreach ($reviews as $review) {
            $ratingTotal += (int)$review['rating'];
        }

        $averageRating = $ratingTotal / $totalReviews;
    }

} catch (mysqli_sql_exception $e) {
    $reviews = [];
}

/* =========================================
   FETCH RELATED PRODUCTS
========================================= */

$relatedProducts = [];

try {

    $hasCategory = overviewHasColumn(
        $conn,
        'products',
        'category_id'
    );

    $hasStatus = overviewHasColumn(
        $conn,
        'products',
        'status'
    );

    if ($hasCategory && !empty($product['category_id'])) {

        $relatedSql = "
            SELECT *
            FROM products
            WHERE category_id = ?
            AND id != ?
        ";

        if ($hasStatus) {
            $relatedSql .= " AND status = 'available'";
        }

        $relatedSql .= " ORDER BY id DESC LIMIT 4";

        $relatedStatement = $conn->prepare($relatedSql);

        $categoryId = (int)$product['category_id'];

        $relatedStatement->bind_param(
            "ii",
            $categoryId,
            $productId
        );

    } else {

        $relatedSql = "
            SELECT *
            FROM products
            WHERE id != ?
        ";

        if ($hasStatus) {
            $relatedSql .= " AND status = 'available'";
        }

        $relatedSql .= " ORDER BY id DESC LIMIT 4";

        $relatedStatement = $conn->prepare($relatedSql);
        $relatedStatement->bind_param("i", $productId);
    }

    $relatedStatement->execute();

    $relatedResult = $relatedStatement->get_result();

    while ($relatedRow = $relatedResult->fetch_assoc()) {
        $relatedProducts[] = $relatedRow;
    }

    $relatedStatement->close();

} catch (mysqli_sql_exception $e) {
    $relatedProducts = [];
}

/* =========================================
   HEADER
========================================= */

$headerPath = __DIR__ . '/../partials-frontend/partials/header.php';

if (file_exists($headerPath)) {
    require_once $headerPath;
}

?>

<style>
.overview-wrapper {
    max-width: 1250px;
    margin: 35px auto;
    padding: 0 20px;
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
    color: #172b4d;
}

.product-overview {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    background: #fff;
    border: 1px solid #e9edf4;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 8px 30px rgba(0,0,0,.04);
}

.product-image-box {
    min-height: 350px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f5f8fc;
    border-radius: 14px;
    padding: 20px;
}

.product-image-box img {
    max-width: 100%;
    max-height: 390px;
    object-fit: contain;
}

.product-details h1 {
    font-size: 30px;
    margin: 10px 0 15px;
    color: #10294d;
}

.product-price {
    font-size: 27px;
    color: #1572e8;
    font-weight: 800;
    margin: 20px 0;
}

.old-price {
    font-size: 17px;
    color: #929dad;
    text-decoration: line-through;
    margin-left: 10px;
}

.product-description {
    color: #65738a;
    line-height: 1.8;
    margin: 18px 0;
    white-space: pre-line;
}

.stock-status {
    color: #198754;
    font-weight: 700;
}

.stock-out {
    color: #dc3545;
}

.review-summary {
    margin: 18px 0;
    color: #66758b;
}

.stars {
    color: #f5a623;
    letter-spacing: 2px;
    font-size: 19px;
}

.overview-btn {
    border: 0;
    background: #1572e8;
    color: white;
    padding: 13px 22px;
    border-radius: 9px;
    cursor: pointer;
    font-weight: 700;
    transition: .2s;
}

.overview-btn:hover {
    background: #0b55b5;
    transform: translateY(-2px);
}

.message-box {
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 20px;
}

.success-message {
    background: #e8f8ef;
    color: #14733d;
}

.error-message {
    background: #fff0f0;
    color: #bd2929;
}

/* Reviews */

.reviews-section {
    margin-top: 55px;
}

.section-heading {
    font-size: 25px;
    color: #10294d;
    margin-bottom: 22px;
}

.review-card {
    background: white;
    border: 1px solid #e8edf4;
    padding: 22px;
    border-radius: 13px;
    margin-bottom: 15px;
}

.review-card h3 {
    margin: 8px 0;
    color: #183456;
}

.review-card p {
    color: #64748b;
    line-height: 1.7;
}

.review-date {
    font-size: 12px;
    color: #929dad;
}

/* Related Products */

.related-section {
    margin: 55px 0;
}

.related-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.related-card {
    border: 1px solid #e8edf4;
    background: white;
    border-radius: 13px;
    padding: 15px;
    text-decoration: none;
    color: #183456;
    transition: .2s;
}

.related-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,.08);
}

.related-card img {
    width: 100%;
    height: 170px;
    object-fit: contain;
    background: #f5f8fc;
    border-radius: 9px;
}

.related-card h3 {
    font-size: 15px;
    margin: 14px 0 8px;
}

.related-price {
    color: #1572e8;
    font-size: 18px;
    font-weight: 800;
}

/* Review Modal */

.review-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(10, 25, 45, .68);
    align-items: center;
    justify-content: center;
    padding: 15px;
}

.review-modal.active {
    display: flex;
}

.review-modal-content {
    background: white;
    width: 100%;
    max-width: 520px;
    padding: 28px;
    border-radius: 17px;
    position: relative;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 15px 55px rgba(0,0,0,.2);
}

.review-modal-content h2 {
    color: #10294d;
    margin: 0 0 20px;
}

.review-close {
    position: absolute;
    right: 18px;
    top: 13px;
    border: none;
    background: transparent;
    font-size: 27px;
    cursor: pointer;
    color: #64748b;
}

.review-field {
    margin-bottom: 17px;
}

.review-field label {
    display: block;
    font-weight: 700;
    margin-bottom: 8px;
    color: #263b58;
}

.review-field input,
.review-field textarea {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #dce3ed;
    border-radius: 9px;
    padding: 13px;
    outline: none;
    font-family: inherit;
    font-size: 14px;
}

.review-field input:focus,
.review-field textarea:focus {
    border-color: #1572e8;
    box-shadow: 0 0 0 3px rgba(21,114,232,.1);
}

.review-field textarea {
    min-height: 120px;
    resize: vertical;
}

.rating-select {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 5px;
}

.rating-select input {
    display: none;
}

.rating-select label {
    font-size: 35px;
    color: #d5dce6;
    cursor: pointer;
    margin: 0;
}

.rating-select label:hover,
.rating-select label:hover ~ label,
.rating-select input:checked ~ label {
    color: #f5a623;
}

.review-submit {
    width: 100%;
    border: none;
    background: #1572e8;
    color: white;
    padding: 14px;
    border-radius: 9px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
}

.review-submit:hover {
    background: #0b55b5;
}

.empty-reviews {
    padding: 25px;
    background: #f5f8fc;
    border-radius: 12px;
    color: #718096;
}

@media(max-width: 800px) {
    .product-overview {
        grid-template-columns: 1fr;
        padding: 18px;
    }

    .related-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .product-details h1 {
        font-size: 24px;
    }
}

@media(max-width: 450px) {
    .related-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="overview-wrapper">

    <?php if ($successMessage): ?>
        <div class="message-box success-message">
            <?= overviewEscape($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="message-box error-message">
            <?= overviewEscape($errorMessage) ?>
        </div>
    <?php endif; ?>

    <!-- PRODUCT DETAILS -->

    <section class="product-overview">

        <div class="product-image-box">
            <img
                src="<?= overviewEscape($productImageUrl) ?>"
                alt="<?= overviewEscape($productName) ?>"
                onerror="this.onerror=null;this.src='<?= overviewEscape($storeBase) ?>/images/no-image.png';"
            >
        </div>

        <div class="product-details">

            <h1><?= overviewEscape($productName) ?></h1>

            <div class="review-summary">
                <span class="stars">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= round($averageRating) ? '★' : '☆';
                    }
                    ?>
                </span>

                <?= number_format($averageRating, 1) ?>/5
                (<?= $totalReviews ?> customer reviews)
            </div>

            <div class="product-price">

                Rs. <?= number_format($displayPrice, 0) ?>

                <?php if ($salePrice > 0 && $salePrice < $productPrice): ?>
                    <span class="old-price">
                        Rs. <?= number_format($productPrice, 0) ?>
                    </span>
                <?php endif; ?>

            </div>

            <p class="product-description">
                <?= overviewEscape($productDescription) ?>
            </p>

            <p class="<?= $productStock > 0 ? 'stock-status' : 'stock-out' ?>">
                <?= $productStock > 0
                    ? 'In Stock (' . $productStock . ' available)'
                    : 'Out of Stock' ?>
            </p>

            <?php if ($isLoggedIn): ?>

                <button
                    type="button"
                    class="overview-btn"
                    onclick="openReviewModal()"
                >
                    ★ Write a Review
                </button>

            <?php else: ?>

                <a
                    href="<?= overviewEscape($storeBase) ?>/auth/login.php"
                    class="overview-btn"
                    style="display:inline-block;text-decoration:none;"
                >
                    Login to Write a Review
                </a>

            <?php endif; ?>

        </div>

    </section>

    <!-- CUSTOMER REVIEWS -->

    <section class="reviews-section">

        <h2 class="section-heading">
            Customer Reviews (<?= $totalReviews ?>)
        </h2>

        <?php if (!empty($reviews)): ?>

            <?php foreach ($reviews as $review): ?>

                <div class="review-card">

                    <div class="stars">
                        <?php
                        $reviewRating = (int)$review['rating'];

                        for ($i = 1; $i <= 5; $i++) {
                            echo $i <= $reviewRating ? '★' : '☆';
                        }
                        ?>
                    </div>

                    <h3>
                        <?= overviewEscape($review['review_title'] ?? 'Customer Review') ?>
                    </h3>

                    <p>
                        <?= nl2br(overviewEscape($review['review_text'] ?? '')) ?>
                    </p>

                    <div class="review-date">
                        Customer #<?= (int)$review['user_id'] ?>

                        <?php if (!empty($review['created_at'])): ?>
                            | <?= overviewEscape(date(
                                'd M Y',
                                strtotime($review['created_at'])
                            )) ?>
                        <?php endif; ?>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-reviews">
                No approved reviews yet. Be the first customer to review this product!
            </div>

        <?php endif; ?>

    </section>

    <!-- RELATED PRODUCTS -->

    <section class="related-section">

        <h2 class="section-heading">
            Related Products
        </h2>

        <?php if (!empty($relatedProducts)): ?>

            <div class="related-grid">

                <?php foreach ($relatedProducts as $related): ?>

                    <?php

                    $relatedId = (int)$related['id'];

                    $relatedImage = '';

                    $relatedImageStatement = $conn->prepare("
                        SELECT image
                        FROM product_images
                        WHERE product_id = ?
                        ORDER BY is_primary DESC
                        LIMIT 1
                    ");

                    if ($relatedImageStatement) {
                        $relatedImageStatement->bind_param("i", $relatedId);
                        $relatedImageStatement->execute();

                        $relatedImageResult =
                            $relatedImageStatement->get_result();

                        $relatedImageRow =
                            $relatedImageResult->fetch_assoc();

                        $relatedImage =
                            $relatedImageRow['image'] ?? '';

                        $relatedImageStatement->close();
                    }

                    if ($relatedImage === '') {
                        $relatedImage = $related['image'] ?? '';
                    }

                    $relatedPrice = (float)($related['price'] ?? 0);
                    $relatedSale = (float)($related['sale_price'] ?? 0);

                    $relatedDisplayPrice =
                        ($relatedSale > 0 && $relatedSale < $relatedPrice)
                        ? $relatedSale
                        : $relatedPrice;

                    ?>

                    <a
                        class="related-card"
                        href="overview.php?id=<?= $relatedId ?>"
                    >

                        <img
                            src="<?= overviewEscape(
                                overviewImage($relatedImage, $storeBase)
                            ) ?>"
                            alt="<?= overviewEscape($related['name'] ?? 'Product') ?>"
                            onerror="this.onerror=null;this.src='<?= overviewEscape($storeBase) ?>/images/no-image.png';"
                        >

                        <h3>
                            <?= overviewEscape($related['name'] ?? 'Product') ?>
                        </h3>

                        <div class="related-price">
                            Rs. <?= number_format($relatedDisplayPrice, 0) ?>
                        </div>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-reviews">
                No related products available right now.
            </div>

        <?php endif; ?>

    </section>

</div>

<!-- REVIEW POPUP -->

<div class="review-modal" id="reviewModal">

    <div class="review-modal-content">

        <button
            type="button"
            class="review-close"
            onclick="closeReviewModal()"
        >
            &times;
        </button>

        <h2>Write Your Review</h2>

        <p style="color:#718096;margin-bottom:20px;">
            Share your experience with <?= overviewEscape($productName) ?>.
        </p>

        <form method="POST">

            <input
                type="hidden"
                name="review_token"
                value="<?= overviewEscape($_SESSION['review_token']) ?>"
            >

            <div class="review-field">

                <label>Choose Your Rating</label>

                <div class="rating-select">

                    <input type="radio" name="rating" id="star5" value="5" required>
                    <label for="star5">★</label>

                    <input type="radio" name="rating" id="star4" value="4">
                    <label for="star4">★</label>

                    <input type="radio" name="rating" id="star3" value="3">
                    <label for="star3">★</label>

                    <input type="radio" name="rating" id="star2" value="2">
                    <label for="star2">★</label>

                    <input type="radio" name="rating" id="star1" value="1">
                    <label for="star1">★</label>

                </div>

            </div>

            <div class="review-field">

                <label for="review_title">
                    Review Title
                </label>

                <input
                    type="text"
                    name="review_title"
                    id="review_title"
                    maxlength="255"
                    placeholder="Example: Excellent Product"
                    required
                >

            </div>

            <div class="review-field">

                <label for="review_text">
                    Your Review
                </label>

                <textarea
                    name="review_text"
                    id="review_text"
                    placeholder="Write your experience..."
                    required
                ></textarea>

            </div>

            <button
                type="submit"
                name="submit_review"
                class="review-submit"
            >
                Submit Review
            </button>

            <p style="font-size:12px;color:#8793a5;margin-top:12px;text-align:center;">
                Your review will appear after admin approval.
            </p>

        </form>

    </div>

</div>

<script>

function openReviewModal() {
    document.getElementById('reviewModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeReviewModal() {
    document.getElementById('reviewModal').classList.remove('active');
    document.body.style.overflow = '';
}

document.getElementById('reviewModal').addEventListener('click', function(event) {
    if (event.target === this) {
        closeReviewModal();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeReviewModal();
    }
});

<?php if ($errorMessage && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])): ?>
openReviewModal();
<?php endif; ?>

</script>

<?php

/* =========================================
   FOOTER
========================================= */

$footerPath = __DIR__ . '/../partials-frontend/partials/footer.php';

if (file_exists($footerPath)) {
    require_once $footerPath;
}

?>
