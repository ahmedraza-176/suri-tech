

<?php

session_start();



require_once "../config/connection.php";
require_once __DIR__ . '/../includes/store-contacts.php';



$storeBase = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\\\');



if (!isset($conn) || !($conn instanceof mysqli)) {

    die("Database connection not found.");

}



if (!function_exists('detailEscape')) {

    function detailEscape($value) {

        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');

    }

}



/* =========================================

   GET PRODUCT ID

========================================= */



$product_id = (int)($_GET['id'] ?? 0);



if ($product_id <= 0) {

    header("Location: index.php");

    exit();

}



$isLoggedIn = isset($_SESSION['user_id']);

$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;



/* =========================================

   CSRF TOKEN

========================================= */



if (empty($_SESSION['review_token'])) {

    $_SESSION['review_token'] = bin2hex(random_bytes(32));

}

if (empty($_SESSION['product_question_token'])) {
    $_SESSION['product_question_token'] = bin2hex(random_bytes(32));
}

$successMessage = (($_GET['review_status'] ?? '') === 'submitted')
    ? 'Thank you! Your review has been submitted and is waiting for admin approval.'
    : '';

$errorMessage = (($_GET['review_status'] ?? '') === 'expired')
    ? 'This review form expired or was already submitted. Please write your review again.'
    : '';
$questionSuccessMessage = '';
$questionErrorMessage = '';
$profileName = '';
$profileEmail = '';
$questionName = '';
$questionEmail = '';
$questionText = '';
$questionIsPrivate = false;



/* =========================================

   FETCH PRODUCT

========================================= */



$stmt = $conn->prepare("

    SELECT

        p.id,

        p.category_id,

        p.name,

        p.slug,

        p.sku,

        p.description,

        p.price,

        p.sale_price,

        p.stock,

        p.status,

        p.condition_type,

        p.warranty,

        p.featured,

        c.name AS category_name,

        b.name AS brand_name



    FROM products p



    LEFT JOIN categories c ON p.category_id = c.id

    LEFT JOIN brands b ON p.brand_id = b.id



    WHERE p.id = ?

    AND p.status IN ('available', 'out_of_stock')



    LIMIT 1

");



$stmt->bind_param("i", $product_id);

$stmt->execute();



$result = $stmt->get_result();

$product = $result->fetch_assoc();



$stmt->close();



if (!$product) {

    header("Location: index.php");

    exit();

}

if ($isLoggedIn) {
    try {
        $profile_stmt = $conn->prepare(
            "SELECT full_name, email FROM users WHERE id = ? LIMIT 1"
        );
        $profile_stmt->bind_param("i", $userId);
        $profile_stmt->execute();
        $profile_result = $profile_stmt->get_result();
        $profile = $profile_result->fetch_assoc();
        $profile_stmt->close();

        if ($profile) {
            $profileName = (string) $profile['full_name'];
            $profileEmail = (string) $profile['email'];
        }
    } catch (mysqli_sql_exception $e) {
        error_log("Product question profile lookup failed: " . $e->getMessage());
    }
}

$questionName = $profileName;
$questionEmail = $profileEmail;
$questionSuccessMessage = (
    ($_GET['question_status'] ?? '') === 'submitted'
) ? 'Thanks! Your question was sent to our team for review.' : '';


/* =========================================

   FETCH PRODUCT IMAGES

========================================= */



$image_stmt = $conn->prepare("

    SELECT id, image, is_primary

    FROM product_images

    WHERE product_id = ?

    ORDER BY is_primary DESC, id ASC

");



$image_stmt->bind_param("i", $product_id);

$image_stmt->execute();



$image_result = $image_stmt->get_result();



$images = [];



while ($image = $image_result->fetch_assoc()) {

    $images[] = $image;

}



$image_stmt->close();



$primary_image = !empty($images) ? $images[0]['image'] : '';



/* =========================================

   FETCH PRODUCT SPECS

========================================= */



$spec_stmt = $conn->prepare("

    SELECT spec_name, spec_value

    FROM product_specs

    WHERE product_id = ?

    ORDER BY id ASC

");



$spec_stmt->bind_param("i", $product_id);

$spec_stmt->execute();



$spec_result = $spec_stmt->get_result();



$specs = [];



while ($spec = $spec_result->fetch_assoc()) {

    $specs[] = $spec;

}



$spec_stmt->close();



/* =========================================

   SUBMIT PRODUCT QUESTION

========================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_product_question'])
) {
    $questionName = trim((string) ($_POST['question_name'] ?? ''));
    $questionEmail = trim((string) ($_POST['question_email'] ?? ''));
    $questionText = trim((string) ($_POST['question_text'] ?? ''));
    $questionIsPrivate = isset($_POST['is_private'])
        && $_POST['is_private'] === '1';
    $postedProductId = (int) ($_POST['product_id'] ?? 0);
    $postedQuestionToken = (string) ($_POST['product_question_token'] ?? '');

    if (
        empty($_SESSION['product_question_token']) ||
        !hash_equals($_SESSION['product_question_token'], $postedQuestionToken)
    ) {
        $questionErrorMessage = 'Please refresh the page and submit your question again.';
    } elseif ($postedProductId !== $product_id) {
        $questionErrorMessage = 'The selected product could not be verified.';
    } elseif ($questionName === '' || strlen($questionName) > 100) {
        $questionErrorMessage = 'Enter your name (up to 100 characters).';
    } elseif (
        $questionEmail !== '' &&
        (!filter_var($questionEmail, FILTER_VALIDATE_EMAIL) || strlen($questionEmail) > 150)
    ) {
        $questionErrorMessage = 'Enter a valid email address.';
    } elseif ($questionText === '' || strlen($questionText) > 4000) {
        $questionErrorMessage = 'Enter your question (up to 4,000 characters).';
    } else {
        try {
            $question_stmt = $conn->prepare(
                "INSERT INTO product_questions
                    (product_id, user_id, name, email, question, is_private, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending')"
            );
            $questionUserId = $isLoggedIn ? $userId : null;
            $privateValue = $questionIsPrivate ? 1 : 0;
            $question_stmt->bind_param(
                "iisssi",
                $product_id,
                $questionUserId,
                $questionName,
                $questionEmail,
                $questionText,
                $privateValue
            );

            if ($question_stmt->execute()) {
                $question_stmt->close();
                $_SESSION['product_question_token'] = bin2hex(random_bytes(32));
                header(
                    "Location: detail.php?id={$product_id}&question_status=submitted#product-questions"
                );
                exit();
            }

            $question_stmt->close();
            $questionErrorMessage = 'Unable to send your question. Please try again.';
        } catch (mysqli_sql_exception $e) {
            error_log("Product question submission error: " . $e->getMessage());
            $questionErrorMessage = 'Unable to send your question. Please try again.';
        }
    }
}


/* =========================================

   SUBMIT CUSTOMER REVIEW

========================================= */



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {



    {



        $token = $_POST['review_token'] ?? '';



        if (!is_string($token) || !hash_equals((string) $_SESSION['review_token'], $token)) {
            header("Location: detail.php?id={$product_id}&review_status=expired#customer-reviews", true, 303);
            exit();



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

                    // The reviews table has one `review` column; combine title and message.
                    $reviewContent = $reviewTitle . "\n\n" . $reviewText;

                    if ($isLoggedIn) {
                        $review_stmt = $conn->prepare("INSERT INTO reviews (user_id, product_id, rating, review, status) VALUES (?, ?, ?, ?, 'pending')");
                        $review_stmt->bind_param("iiis", $userId, $product_id, $rating, $reviewContent);
                    } else {
                        $review_stmt = $conn->prepare("INSERT INTO reviews (user_id, product_id, rating, review, status) VALUES (NULL, ?, ?, ?, 'pending')");
                        $review_stmt->bind_param("iis", $product_id, $rating, $reviewContent);
                    }

                    if ($review_stmt->execute()) {
                        $successMessage = "Thank you! Your review has been submitted and is waiting for admin approval.";
                        $_SESSION['review_token'] = bin2hex(random_bytes(32));
                    } else {
                        $errorMessage = "Unable to submit your review.";
                    }

                    $review_stmt->close();

                    if ($successMessage !== '') {
                        header("Location: detail.php?id={$product_id}&review_status=submitted#customer-reviews", true, 303);
                        exit();
                    }

                } catch (mysqli_sql_exception $e) {
                    error_log("Review submission error: " . $e->getMessage());
                    $errorMessage = "Review could not be submitted. Please try again.";
                }

            }

        }

    }

}



/* =========================================

   FETCH APPROVED REVIEWS

========================================= */



$reviews = [];

$totalReviews = 0;

$averageRating = 0;



try {



    $review_stmt = $conn->prepare("

        SELECT *

        FROM reviews

        WHERE product_id = ?

        AND status = 'approved'

        ORDER BY created_at DESC

    ");



    $review_stmt->bind_param("i", $product_id);

    $review_stmt->execute();



    $review_result = $review_stmt->get_result();



    $ratingTotal = 0;



    while ($review = $review_result->fetch_assoc()) {



        $reviews[] = $review;

        $ratingTotal += (int)$review['rating'];



    }



    $review_stmt->close();



    $totalReviews = count($reviews);



    if ($totalReviews > 0) {

        $averageRating = $ratingTotal / $totalReviews;

    }



} catch (mysqli_sql_exception $e) {



    $reviews = [];



}



/* =========================================

   FETCH PUBLIC PRODUCT ANSWERS

========================================= */

$publicProductQuestions = [];

try {
    $question_list_stmt = $conn->prepare(
        "SELECT question, answer, created_at
         FROM product_questions
         WHERE product_id = ?
           AND status = 'answered'
           AND is_private = 0
           AND answer IS NOT NULL
           AND answer <> ''
         ORDER BY created_at DESC
         LIMIT 5"
    );
    $question_list_stmt->bind_param("i", $product_id);
    $question_list_stmt->execute();
    $question_list_result = $question_list_stmt->get_result();

    while ($answeredQuestion = $question_list_result->fetch_assoc()) {
        $publicProductQuestions[] = $answeredQuestion;
    }

    $question_list_stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log("Product question list query failed: " . $e->getMessage());
}



/* =========================================

   PRODUCT PRICE

========================================= */



$productPrice = (float)$product['price'];

$salePrice = (float)($product['sale_price'] ?? 0);



$displayPrice = (

    $salePrice > 0 &&

    $salePrice < $productPrice

) ? $salePrice : $productPrice;



$whatsappNumber = $storeContactOptions[0]['whatsapp'];

$requestHost = (string)($_SERVER['HTTP_HOST'] ?? '');
if (!preg_match('/\A[a-z0-9.-]+(?::[0-9]{1,5})?\z/i', $requestHost)) {
    $requestHost = 'localhost';
}

$siteProtocol = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off'
    ? 'https'
    : 'http';
$siteOrigin = $siteProtocol . '://' . $requestHost;
$productPageUrl = $siteOrigin . $storeBase . '/products/detail.php?id=' . $product_id;
$productImageUrl = !empty($primary_image)
    ? $siteOrigin . $storeBase . '/uploads/products/' . rawurlencode(basename((string)$primary_image))
    : '';

$productShareDescription = trim(preg_replace(
    '/\s+/',
    ' ',
    strip_tags((string)($product['description'] ?? ''))
));
$productShareDescription = substr($productShareDescription, 0, 240);
if ($productShareDescription === '') {
    $productShareDescription = 'Ask us about this product at Suri\'s Tech.';
}

$productAvailability = ($product['status'] === 'out_of_stock' || (int)$product['stock'] <= 0)
    ? 'Out of stock'
    : 'In stock';

$whatsappMessageLines = [
    "Assalam o Alaikum, I'm interested in this product:",
    'Product: ' . $product['name'],
    'Price: Rs. ' . number_format($displayPrice, 2),
    'Availability: ' . $productAvailability,
];

if (!empty($product['sku'])) {
    $whatsappMessageLines[] = 'SKU: ' . $product['sku'];
}

if (!empty($product['condition_type'])) {
    $whatsappMessageLines[] = 'Condition: ' . ucfirst((string)$product['condition_type']);
}

if (!empty($product['warranty'])) {
    $whatsappMessageLines[] = 'Warranty: ' . $product['warranty'];
}

$whatsappSpecLines = [];
foreach (array_slice($specs, 0, 5) as $spec) {
    $specName = trim((string)($spec['spec_name'] ?? ''));
    $specValue = trim((string)($spec['spec_value'] ?? ''));
    if ($specName !== '' && $specValue !== '') {
        $whatsappSpecLines[] = $specName . ': ' . $specValue;
    }
}

if ($whatsappSpecLines) {
    $whatsappMessageLines[] = "Key specifications:\n" . implode("\n", $whatsappSpecLines);
}

$whatsappMessageLines[] = 'Product page: ' . $productPageUrl;
if ($productImageUrl !== '') {
    $whatsappMessageLines[] = 'Product photo: ' . $productImageUrl;
}

$whatsappMessage = implode("\n", $whatsappMessageLines);

$productWhatsappUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode($whatsappMessage);
$productPervezWhatsappUrl = 'https://wa.me/' . $storeContactOptions[1]['whatsapp'] . '?text=' . rawurlencode($whatsappMessage);

$supportPhone = '+' . $whatsappNumber;

$supportPhoneDisplay = $storeContactOptions[0]['display'];



/* =========================================

   FETCH RELATED PRODUCTS

========================================= */



$relatedProducts = [];



if (!empty($product['category_id'])) {



    $related_stmt = $conn->prepare("

        SELECT

            p.id,

            p.name,

            p.price,

            p.sale_price,

            p.stock,

            p.status,



            (

                SELECT pi.image

                FROM product_images pi

                WHERE pi.product_id = p.id

                ORDER BY pi.is_primary DESC, pi.id ASC

                LIMIT 1

            ) AS primary_image



        FROM products p



        WHERE p.category_id = ?

        AND p.id != ?

        AND p.status = 'available'



        ORDER BY p.featured DESC, p.created_at DESC



        LIMIT 8

    ");



    $categoryId = (int)$product['category_id'];



    $related_stmt->bind_param(

        "ii",

        $categoryId,

        $product_id

    );



    $related_stmt->execute();



    $related_result = $related_stmt->get_result();



    while ($related = $related_result->fetch_assoc()) {

        $relatedProducts[] = $related;

    }



    $related_stmt->close();

}



?>



<!DOCTYPE html>

<html lang="en">



<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">



    <meta charset="UTF-8">



    <meta name="viewport" content="width=device-width, initial-scale=1.0">



    <title>
        <?= detailEscape($product['name']) ?> - Suri's Tech
    </title>

    <link rel="canonical" href="<?= detailEscape($productPageUrl) ?>">
    <meta name="description" content="<?= detailEscape($productShareDescription) ?>">
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="Suri's Tech">
    <meta property="og:title" content="<?= detailEscape($product['name']) ?> - Suri's Tech">
    <meta property="og:description" content="<?= detailEscape($productShareDescription) ?>">
    <meta property="og:url" content="<?= detailEscape($productPageUrl) ?>">
    <meta property="product:price:amount" content="<?= detailEscape(number_format($displayPrice, 2, '.', '')) ?>">
    <meta property="product:price:currency" content="PKR">
    <meta name="twitter:card" content="<?= $productImageUrl !== '' ? 'summary_large_image' : 'summary' ?>">
    <meta name="twitter:title" content="<?= detailEscape($product['name']) ?> - Suri's Tech">
    <meta name="twitter:description" content="<?= detailEscape($productShareDescription) ?>">
    <?php if ($productImageUrl !== ''): ?>
        <meta property="og:image" content="<?= detailEscape($productImageUrl) ?>">
        <meta property="og:image:alt" content="<?= detailEscape($product['name']) ?>">
        <meta name="twitter:image" content="<?= detailEscape($productImageUrl) ?>">
    <?php endif; ?>



    <script src="https://cdn.tailwindcss.com"></script>



    <link rel="stylesheet" href="../css/tailwind.css?v=20261203-2">



    <style>



/* =========================================

   REVIEW SECTION

========================================= */



.detail-product-tabs {
    display: flex;
    justify-content: center;
    margin-top: 56px;
    border-bottom: 1px solid #e5e7eb;
}

.detail-product-tab {
    position: relative;
    min-width: 108px;
    padding: 16px 24px;
    border: 0;
    background: transparent;
    color: #64748b;
    font: inherit;
    cursor: pointer;
}

.detail-product-tab:hover,
.detail-product-tab[aria-selected="true"] {
    color: #10294d;
}

.detail-product-tab[aria-selected="true"] {
    font-weight: 700;
}

.detail-product-tab[aria-selected="true"]::after {
    position: absolute;
    right: 0;
    bottom: -1px;
    left: 0;
    height: 4px;
    border-radius: 4px 4px 0 0;
    background: #f6b900;
    content: "";
}

.detail-product-tab:focus-visible {
    outline: 3px solid rgba(21, 94, 239, .3);
    outline-offset: -3px;
}

.detail-tab-panel {
    padding-top: 24px;
}

.detail-tab-panel[hidden] {
    display: none !important;
}

.detail-review-section {
    margin-top: 0;

    padding: 30px;

    background: #fff;

    border: 1px solid #e5eaf1;

    border-radius: 18px;
}

.detail-questions-section {
    padding: 30px;
    border: 1px solid #e5eaf1;
    border-radius: 18px;
    background: #fff;
}

.detail-questions-heading h2 {
    margin: 0;
    color: #10294d;
    font-size: 24px;
    font-weight: 800;
}

.detail-questions-heading p {
    margin: 8px 0 20px;
    color: #64748b;
    font-size: 14px;
    line-height: 1.5;
}

.detail-question-form {
    display: grid;
    gap: 16px;
}

.detail-question-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.detail-question-field {
    display: grid;
    gap: 7px;
}

.detail-question-field label {
    color: #334155;
    font-size: 13px;
    font-weight: 700;
}

.detail-question-field label span,
.detail-question-field > small {
    color: #718096;
    font-size: 12px;
    font-weight: 400;
}

.detail-question-field input,
.detail-question-field textarea {
    width: 100%;
    min-width: 0;
    padding: 11px 12px;
    border: 1px solid #d6deea;
    border-radius: 9px;
    background: #fff;
    color: #17243a;
    font: inherit;
    font-size: 14px;
}

.detail-question-field textarea {
    min-height: 105px;
    resize: vertical;
}

.detail-question-field input:focus,
.detail-question-field textarea:focus {
    border-color: #155eef;
    outline: 3px solid rgba(21, 94, 239, .13);
}

.detail-private-question {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    color: #334155;
    cursor: pointer;
}

.detail-private-question input {
    width: 17px;
    height: 17px;
    margin: 2px 0 0;
    accent-color: #155eef;
}

.detail-private-question span {
    display: grid;
    gap: 3px;
}

.detail-private-question strong {
    font-size: 13px;
}

.detail-private-question small {
    color: #718096;
    font-size: 12px;
    line-height: 1.4;
}

.detail-question-submit {
    min-height: 45px;
    padding: 10px 16px;
    border: 0;
    border-radius: 9px;
    background: #155eef;
    color: #fff;
    font-size: 14px;
    font-weight: 750;
    cursor: pointer;
}

.detail-question-submit:hover {
    background: #104bc2;
}

.detail-public-questions {
    margin-top: 24px;
}

.detail-public-questions > h3 {
    margin: 0 0 12px;
    color: #183456;
    font-size: 16px;
    font-weight: 750;
}

.detail-question-answer {
    padding: 14px 0;
    border-top: 1px solid #e8edf4;
}

.detail-question-answer h4 {
    margin: 0 0 8px;
    color: #334155;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.55;
}

.detail-question-answer p {
    margin: 0;
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
}

.detail-question-answer time {
    display: block;
    margin-top: 8px;
    color: #929dad;
    font-size: 11px;
}

.detail-questions-empty {
    margin: 0;
    padding: 12px;
    border-radius: 9px;
    background: #f5f8fc;
    color: #718096;
    font-size: 13px;
}

.detail-specialist-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 18px;
    padding: 14px 18px;
    border: 1px solid #e5eaf1;
    border-radius: 14px;
    background: #f8fafc;
}

.detail-specialist-copy {
    display: grid;
    gap: 4px;
}

.detail-specialist-copy strong {
    color: #183456;
    font-size: 14px;
}

.detail-specialist-copy > a {
    color: #536176;
    font-size: 13px;
    text-decoration: none;
}

.detail-specialist-links {
    display: flex;
    gap: 8px;
}

.detail-specialist-links a {
    padding: 8px 12px;
    border-radius: 8px;
    background: #e8f3ff;
    color: #155eef;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.detail-specialist-links a:first-child {
    background: #e8f8ef;
    color: #14733d;
}

.detail-specialist-links a:hover {
    filter: brightness(.96);
}



.detail-review-heading {

    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 15px;

    flex-wrap: wrap;

    margin-bottom: 25px;

}



.detail-review-heading h2 {

    font-size: 26px;

    font-weight: 800;

    color: #10294d;

}



.detail-review-summary {

    display: flex;

    align-items: center;

    gap: 12px;

    flex-wrap: wrap;

    color: #64748b;

}



.detail-stars {

    color: #f5a623;

    letter-spacing: 2px;

    font-size: 19px;

}



.detail-review-open {

    border: none;

    background: #1572e8;

    color: white;

    padding: 12px 20px;

    border-radius: 9px;

    font-weight: 700;

    cursor: pointer;

    transition: .2s;

}



.detail-review-open:hover {

    background: #0b55b5;

    transform: translateY(-2px);

}



.detail-review-card {

    border: 1px solid #e8edf4;

    padding: 22px;

    border-radius: 13px;

    margin-bottom: 15px;

    background: #fff;

}



.detail-review-card h3 {

    margin: 8px 0;

    color: #183456;

    font-size: 17px;

    font-weight: 700;

}



.detail-review-card p {

    color: #64748b;

    line-height: 1.7;

}



.detail-review-date {

    margin-top: 12px;

    font-size: 12px;

    color: #929dad;

}



.detail-review-empty {

    padding: 25px;

    background: #f5f8fc;

    border-radius: 12px;

    color: #718096;

    text-align: center;

}



/* =========================================

   MESSAGES

========================================= */



.detail-message {

    padding: 14px 17px;

    border-radius: 9px;

    margin: 20px 0;

}



.detail-message-success {

    background: #e8f8ef;

    color: #14733d;

}



.detail-message-error {

    background: #fff0f0;

    color: #bd2929;

}



/* =========================================

   REVIEW POPUP

========================================= */



.detail-review-modal {

    display: none;

    position: fixed;

    inset: 0;

    z-index: 999999;

    background: rgba(10, 25, 45, .72);

    align-items: center;

    justify-content: center;

    padding: 15px;

}



.detail-review-modal.active {

    display: flex;

}



.detail-review-modal-content {

    position: relative;

    background: #fff;

    width: 100%;

    max-width: 520px;

    max-height: 90vh;

    overflow-y: auto;

    padding: 30px;

    border-radius: 18px;

    box-shadow: 0 20px 65px rgba(0,0,0,.25);

    animation: detailModalShow .25s ease;

}



@keyframes detailModalShow {

    from {

        opacity: 0;

        transform: translateY(15px) scale(.98);

    }

    to {

        opacity: 1;

        transform: translateY(0) scale(1);

    }

}



.detail-review-modal-content h2 {

    color: #10294d;

    font-size: 24px;

    font-weight: 800;

    margin: 0 35px 8px 0;

}



.detail-review-subtitle {

    color: #718096;

    font-size: 14px;

    margin-bottom: 22px;

    line-height: 1.6;

}



.detail-review-close {

    position: absolute;

    right: 18px;

    top: 13px;

    width: 35px;

    height: 35px;

    border: none;

    background: #f1f5f9;

    color: #475569;

    font-size: 25px;

    border-radius: 50%;

    cursor: pointer;

}



.detail-review-close:hover {

    background: #e2e8f0;

}



.detail-review-field {

    margin-bottom: 18px;

}



.detail-review-field label {

    display: block;

    font-weight: 700;

    margin-bottom: 8px;

    color: #263b58;

    font-size: 14px;

}



.detail-review-field input,

.detail-review-field textarea {

    width: 100%;

    box-sizing: border-box;

    border: 1px solid #dce3ed;

    border-radius: 9px;

    padding: 13px;

    outline: none;

    font-family: inherit;

    font-size: 14px;

}



.detail-review-field input:focus,

.detail-review-field textarea:focus {

    border-color: #1572e8;

    box-shadow: 0 0 0 3px rgba(21,114,232,.1);

}



.detail-review-field textarea {

    min-height: 125px;

    resize: vertical;

}



/* STAR SELECT */



.detail-rating-select {

    display: flex;

    flex-direction: row-reverse;

    justify-content: flex-end;

    gap: 5px;

}



.detail-rating-select input {

    display: none;

}



.detail-rating-select label {

    font-size: 38px;

    color: #d5dce6;

    cursor: pointer;

    margin: 0;

    transition: color .15s;

}



.detail-rating-select label:hover,

.detail-rating-select label:hover ~ label,

.detail-rating-select input:checked ~ label {

    color: #f5a623;

}

.detail-rating-select label.is-selected {
    color: #f5a623 !important;
}



.detail-review-submit {

    width: 100%;

    border: none;

    background: #1572e8;

    color: #fff;

    padding: 14px;

    border-radius: 9px;

    font-size: 15px;

    font-weight: 800;

    cursor: pointer;

}



.detail-review-submit:hover {

    background: #0b55b5;

}



.detail-review-note {

    font-size: 12px;

    color: #8793a5;

    margin-top: 12px;

    text-align: center;

}



/* =========================================

   RELATED PRODUCTS

========================================= */



.detail-related-section {

    margin-top: 40px;

}



.detail-related-heading {

    display: flex;

    justify-content: space-between;

    align-items: center;

    flex-wrap: wrap;

    gap: 12px;

    margin-bottom: 25px;

}



.detail-related-heading h2 {

    font-size: 28px;

    font-weight: 800;

    color: #10294d;

}



.detail-related-heading p {

    color: #718096;

    font-size: 14px;

    margin-top: 5px;

}



.detail-related-grid {

    display: grid;

    grid-template-columns: repeat(4, minmax(0, 1fr));

    gap: 20px;

}



.detail-related-card {

    background: #fff;

    border: 1px solid #e5eaf1;

    border-radius: 15px;

    overflow: hidden;

    min-width: 0;

    transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease;

}



.detail-related-card:hover {

    transform: translateY(-6px);

    border-color: #b8d0ff;

    box-shadow: 0 15px 35px rgba(21,94,239,.12);

}



.detail-related-image {

    height: 205px;

    padding: 15px;

    background: linear-gradient(145deg, #fff, #f5f8fd);

    display: flex;

    align-items: center;

    justify-content: center;

    overflow: hidden;

    text-decoration: none;

}



.detail-related-image img {

    width: 100%;

    height: 100%;

    object-fit: contain;

    transition: transform .4s ease;

}



.detail-related-card:hover .detail-related-image img {

    transform: scale(1.08);

}



.detail-related-no-image {

    color: #94a3b8;

    font-size: 13px;

}



.detail-related-info {

    padding: 17px;

}



.detail-related-info h3 {

    font-size: 15px;

    font-weight: 700;

    color: #183456;

    line-height: 1.5;

    min-height: 45px;

}



.detail-related-price {

    margin-top: 12px;

    display: flex;

    align-items: center;

    gap: 9px;

    flex-wrap: wrap;

}



.detail-related-price strong {

    color: #1572e8;

    font-size: 18px;

}



.detail-related-price del {

    color: #94a3b8;

    font-size: 13px;

}



.detail-related-stock {

    color: #16834b;

    font-size: 12px;

    margin-top: 8px;

}



.detail-related-out {

    color: #dc2626;

    font-size: 12px;

    margin-top: 8px;

}



.detail-related-button {

    display: block;

    margin-top: 15px;

    text-align: center;

    background: #1572e8;

    color: white;

    padding: 11px;

    border-radius: 8px;

    font-weight: 700;

    text-decoration: none;

    transition: .2s;

}



.detail-related-button:hover {

    background: #0b55b5;

}



.detail-related-empty {

    background: #f5f8fc;

    padding: 25px;

    border-radius: 12px;

    color: #718096;

    text-align: center;

}



/* =========================================

   RESPONSIVE

========================================= */



@media(max-width: 900px) {



    .detail-related-grid {

        grid-template-columns: repeat(2, minmax(0, 1fr));

    }



}



@media(max-width: 600px) {



    .detail-product-tabs {
        justify-content: flex-start;
        margin-top: 36px;
        overflow-x: auto;
    }

    .detail-product-tab {
        min-width: 0;
        padding: 14px 20px;
        white-space: nowrap;
        margin-top: 40px;
    }



    .detail-review-section {

        padding: 18px;

    }

    .detail-questions-section {
        padding: 18px;
    }

    .detail-question-fields {
        grid-template-columns: minmax(0, 1fr);
    }

    .detail-specialist-card {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }

    .detail-specialist-links {
        width: 100%;
    }

    .detail-specialist-links a {
        flex: 1;
        text-align: center;
    }



    .detail-review-heading h2 {

        font-size: 22px;

    }



    .detail-review-modal-content {

        padding: 23px 18px;

    }



    .detail-related-grid {

        gap: 12px;

    }



    .detail-related-image {

        height: 150px;

    }



    .detail-related-info {

        padding: 12px;

    }



    .detail-related-heading h2 {

        font-size: 23px;

    }



}



@media(prefers-reduced-motion: reduce) {



    .detail-related-card,

    .detail-related-image img {

        transition: none !important;

    }



}

.detail-action-panel {
    display: grid;
    gap: 12px;
    margin-top: 26px;
    padding: 18px;
    border: 1px solid #e5eaf1;
    border-radius: 18px;
    background: #f8fafc;
}

.detail-action-heading {
    margin: 0;
    color: #17243a;
    font-size: 15px;
    font-weight: 800;
}

.detail-cart-row {
    display: grid;
    grid-template-columns: minmax(104px, .75fr) minmax(0, 1.25fr);
    gap: 10px;
}

.detail-quantity-control {
    min-height: 54px;
    display: grid;
    grid-template-columns: 34px minmax(0, 1fr) 34px;
    align-items: center;
    overflow: hidden;
    border: 1px solid #d6deea;
    border-radius: 12px;
    background: #fff;
}

.detail-quantity-step {
    height: 100%;
    border: 0;
    background: #f1f5f9;
    color: #334155;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
}

.detail-quantity-step:hover {
    background: #e2e8f0;
}

.detail-quantity-control:focus-within {
    outline: 3px solid rgba(21, 94, 239, .18);
    outline-offset: 2px;
}

.detail-quantity-input {
    width: 100%;
    min-width: 0;
    padding: 8px 2px;
    border: 0;
    outline: none;
    color: #17243a;
    font-size: 15px;
    font-weight: 700;
    text-align: center;
    appearance: textfield;
    -moz-appearance: textfield;
}

.detail-quantity-input::-webkit-inner-spin-button,
.detail-quantity-input::-webkit-outer-spin-button {
    margin: 0;
    -webkit-appearance: none;
}

.detail-add-cart {
    width: 100%;
    min-width: 0;
    min-height: 54px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 13px 18px;
    border: 1px solid #155eef;
    border-radius: 12px;
    background: linear-gradient(135deg, #1d6cf0, #155eef 62%, #104bc2);
    color: #fff;
    font-size: 16px;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    box-shadow: 0 9px 20px rgba(21, 94, 239, .2);
    transition: background .2s ease, box-shadow .2s ease, transform .2s ease;
}

@media (max-width: 360px) {
    .detail-cart-row {
        grid-template-columns: minmax(0, 1fr);
    }

    .detail-quantity-control {
        width: 132px;
    }
}

.detail-add-cart:hover {
    background: linear-gradient(135deg, #155eef, #104bc2);
    border-color: #104bc2;
    color: #fff;
    box-shadow: 0 12px 24px rgba(21, 94, 239, .28);
    transform: translateY(-2px);
}

.detail-add-cart:focus-visible,
.detail-checkout-button:focus-visible,
.detail-wishlist-button:focus-visible {
    outline: 3px solid rgba(21, 94, 239, .35);
    outline-offset: 3px;
}

.detail-checkout-button {
    width: 100%;
    min-height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 11px 16px;
    border: 1px solid #10294d;
    border-radius: 12px;
    background: linear-gradient(135deg, #173b68, #10294d);
    color: #fff;
    font-size: 14px;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    box-shadow: 0 8px 18px rgba(16, 41, 77, .16);
    transition: background .2s ease, box-shadow .2s ease, transform .2s ease;
}

.detail-checkout-button:hover {
    border-color: #0c1f3b;
    background: linear-gradient(135deg, #10294d, #0c1f3b);
    color: #fff;
    box-shadow: 0 11px 22px rgba(16, 41, 77, .23);
    transform: translateY(-1px);
}

.detail-checkout-button svg {
    width: 18px;
    height: 18px;
    flex: none;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.detail-out-of-stock,
.detail-out-of-stock:hover {
    border-color: #e2e8f0;
    background: #e2e8f0;
    color: #64748b;
    box-shadow: none;
    cursor: not-allowed;
    transform: none;
}

.detail-cart-feedback {
    margin: 0;
    color: #b42318;
    font-size: 12px;
    line-height: 1.45;
}

.detail-add-cart svg {
    width: 20px;
    height: 20px;
    flex: none;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.detail-action-divider {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 2px 0 0;
    color: #718096;
    font-size: 12px;
    font-weight: 600;
}

.detail-action-divider::before,
.detail-action-divider::after {
    content: "";
    height: 1px;
    flex: 1;
    background: #e2e8f0;
}

.detail-action-help {
    margin: -6px 0 0;
    color: #65748b;
    font-size: 12px;
    line-height: 1.5;
}

.detail-whatsapp-button {
    width: 100%;
    min-height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 11px 16px;
    border: 1px solid #a9e3bf;
    border-radius: 12px;
    background: #effaf3;
    color: #117a43;
    font-size: 14px;
    font-weight: 750;
    text-align: center;
    text-decoration: none;
    transition: background .2s ease, border-color .2s ease, transform .2s ease;
}

.detail-whatsapp-button:hover {
    border-color: #75cf98;
    background: #e1f6e9;
    color: #0e6838;
    transform: translateY(-1px);
}

.detail-whatsapp-button svg {
    width: 20px;
    height: 20px;
    flex: none;
    fill: currentColor;
}

.detail-wishlist-form {
    margin: 0;
}

.detail-wishlist-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 4px 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: #536176;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: color .2s ease;
}

.detail-wishlist-button svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: #e11d48;
    stroke-width: 1.8;
}

.detail-wishlist-button:hover {
    color: #be123c;
    text-decoration: underline;
    text-underline-offset: 3px;
}

.detail-wishlist-button:hover svg {
    fill: #ffe4e6;
}



.detail-support-card {

    position: fixed;

    left: 20px;

    bottom: 20px;

    z-index: 1000;

    width: min(260px, calc(100vw - 108px));

    padding: 18px;

    border: 1px solid #e8edf4;

    border-radius: 12px;

    background: #fff;

    color: #17243a;

    box-shadow: 0 10px 32px rgba(10, 26, 51, .16);

    text-align: center;

}



.detail-support-card strong {

    display: block;

    font-size: 14px;

    font-weight: 800;

}



.detail-support-card p {

    margin: 8px 0 12px;

    color: #64748b;

    font-size: 12px;

}



.detail-support-phone {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    gap: 8px;

    padding: 8px 14px;

    border-radius: 999px;

    background: #eef6ff;

    color: #1572e8;

    font-size: 14px;

    font-weight: 800;

    text-decoration: none;

}



.detail-support-phone svg {

    width: 16px;

    height: 16px;

    fill: currentColor;

}



@media (max-width: 600px) {

    .detail-support-card {

        left: 12px;

        bottom: calc(102px + env(safe-area-inset-bottom, 0px));

        width: min(216px, calc(100vw - 104px));

        padding: 10px 12px;

    }

    .detail-support-card strong {
        font-size: 12px;
    }

    .detail-support-card p {

        margin: 4px 0 7px;
        font-size: 11px;

    }

    .detail-support-phone {
        padding: 7px 10px;
        font-size: 12px;
    }

}

body.product-actions-visible .detail-support-card,
body.product-actions-visible .detail-call-us,
body.product-actions-visible .sf-whatsapp-float {
    visibility: hidden;
    pointer-events: none;
}



body.store-dark-mode.product-detail-page .detail-review-section,

body.store-dark-mode.product-detail-page .detail-review-card,

body.store-dark-mode.product-detail-page .detail-questions-section,

body.store-dark-mode.product-detail-page .detail-question-answer,

body.store-dark-mode.product-detail-page .detail-specialist-card,

body.store-dark-mode.product-detail-page .detail-related-card {

    border-color: #293548;

    background: #111c2d;

    color: #e2e8f0;

}

body.store-dark-mode.product-detail-page .detail-product-tabs {
    border-color: #293548;
}

body.store-dark-mode.product-detail-page .detail-product-tab {
    color: #a8b7cc;
}

body.store-dark-mode.product-detail-page .detail-product-tab[aria-selected="true"],
body.store-dark-mode.product-detail-page .detail-product-tab:hover {
    color: #f1f5f9;
}


body.store-dark-mode.product-detail-page .detail-review-heading h2,

body.store-dark-mode.product-detail-page .detail-review-card h3,

body.store-dark-mode.product-detail-page .detail-questions-heading h2,

body.store-dark-mode.product-detail-page .detail-public-questions > h3,

body.store-dark-mode.product-detail-page .detail-specialist-copy strong,

body.store-dark-mode.product-detail-page .detail-related-heading h2,

body.store-dark-mode.product-detail-page .detail-related-info h3 {

    color: #f1f5f9;

}



body.store-dark-mode.product-detail-page .detail-review-summary,

body.store-dark-mode.product-detail-page .detail-review-card p,

body.store-dark-mode.product-detail-page .detail-review-date,

body.store-dark-mode.product-detail-page .detail-questions-heading p,

body.store-dark-mode.product-detail-page .detail-question-answer h4,

body.store-dark-mode.product-detail-page .detail-question-answer p,

body.store-dark-mode.product-detail-page .detail-question-field label,

body.store-dark-mode.product-detail-page .detail-private-question,

body.store-dark-mode.product-detail-page .detail-specialist-copy > a,

body.store-dark-mode.product-detail-page .detail-related-heading p,

body.store-dark-mode.product-detail-page .detail-related-price del {

    color: #a8b7cc;

}



body.store-dark-mode.product-detail-page .detail-review-empty,

body.store-dark-mode.product-detail-page .detail-questions-empty,

body.store-dark-mode.product-detail-page .detail-related-empty {

    background: #17263d;

    color: #a8b7cc;

}

body.store-dark-mode.product-detail-page .detail-question-field input,

body.store-dark-mode.product-detail-page .detail-question-field textarea {
    border-color: #3a4b64;
    background: #0c1625;
    color: #e2e8f0;
}

body.store-dark-mode.product-detail-page .detail-question-answer {
    border-color: #293548;
}

body.store-dark-mode.product-detail-page .detail-specialist-card {
    border-color: #293548;
    background: #111c2d;
}

body.store-dark-mode.product-detail-page .detail-action-panel {
    border-color: #293548;
    background: #111c2d;
}

body.store-dark-mode.product-detail-page .detail-action-heading {
    color: #f1f5f9;
}

body.store-dark-mode.product-detail-page .detail-action-divider {
    color: #a8b7cc;
}

body.store-dark-mode.product-detail-page .detail-action-divider::before,
body.store-dark-mode.product-detail-page .detail-action-divider::after {
    background: #334155;
}

body.store-dark-mode.product-detail-page .detail-action-help {
    color: #a8b7cc;
}

body.store-dark-mode.product-detail-page .detail-quantity-control {
    border-color: #3a4b64;
    background: #0c1625;
}

body.store-dark-mode.product-detail-page .detail-quantity-step {
    background: #1b2940;
    color: #cbd5e1;
}

body.store-dark-mode.product-detail-page .detail-quantity-step:hover {
    background: #26364e;
    color: #f8fafc;
}

body.store-dark-mode.product-detail-page .detail-quantity-input {
    background: transparent;
    color: #e2e8f0;
}

body.store-dark-mode.product-detail-page .detail-quantity-control:focus-within {
    outline-color: rgba(96, 165, 250, .4);
}

body.store-dark-mode.product-detail-page .detail-cart-feedback {
    color: #fca5a5;
}

body.store-dark-mode.product-detail-page .detail-out-of-stock,
body.store-dark-mode.product-detail-page .detail-out-of-stock:hover {
    border-color: #334155;
    background: #263445;
    color: #94a3b8;
}

body.store-dark-mode.product-detail-page .detail-whatsapp-button {
    border-color: #286044;
    background: #123425;
    color: #86efac;
}

body.store-dark-mode.product-detail-page .detail-whatsapp-button:hover {
    border-color: #347b53;
    background: #194a35;
    color: #bbf7d0;
}

body.store-dark-mode.product-detail-page .detail-checkout-button {
    border-color: #3b5f8c;
    background: linear-gradient(135deg, #1d416b, #173456);
}

body.store-dark-mode.product-detail-page .detail-checkout-button:hover {
    border-color: #5b83b4;
    background: linear-gradient(135deg, #25517f, #1d416b);
}

body.store-dark-mode.product-detail-page .detail-wishlist-button {
    color: #cbd5e1;
}

body.store-dark-mode.product-detail-page .detail-wishlist-button:hover {
    color: #fda4af;
}

body.store-dark-mode.product-detail-page .detail-wishlist-button svg {
    stroke: #fb7185;
}

body.store-dark-mode.product-detail-page .detail-wishlist-button:hover svg {
    fill: #4c1d2b;
}


body.store-dark-mode.product-detail-page .detail-related-image {

    background: linear-gradient(145deg, #172236, #111c2d);

}



body.store-dark-mode.product-detail-page .detail-review-modal-content {

    background: #111c2d;

    color: #e2e8f0;

}



body.store-dark-mode.product-detail-page .detail-review-modal-content h2,

body.store-dark-mode.product-detail-page .detail-review-field label {

    color: #f1f5f9;

}



body.store-dark-mode.product-detail-page .detail-review-subtitle,

body.store-dark-mode.product-detail-page .detail-review-note {

    color: #a8b7cc;

}



body.store-dark-mode.product-detail-page .detail-review-field input,

body.store-dark-mode.product-detail-page .detail-review-field textarea {

    border-color: #374151;

    background: #0b1220;

    color: #f1f5f9;

}



body.store-dark-mode.product-detail-page .detail-review-field input::placeholder,

body.store-dark-mode.product-detail-page .detail-review-field textarea::placeholder {

    color: #93a4bb;

}



body.store-dark-mode.product-detail-page .detail-review-close {

    background: #1b2940;

    color: #cbd6e6;

}
/* SALES SUPPORT CLOSE BUTTON */

.detail-support-close {
    position: absolute;
    top: 7px;
    right: 8px;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 50%;
    background: #f1f5f9;
    color: #475569;
    font-size: 21px;
    line-height: 1;
    cursor: pointer;
    transition: .2s ease;
}

.detail-support-close:hover {
    background: #fee2e2;
    color: #dc2626;
    transform: rotate(90deg);
}

.detail-support-card {
    position: fixed;
    /* Aapki baaki existing CSS same rahegi */
}

.detail-support-card.hidden {
    display: none;
}
/* CALL US FLOATING BUTTON */

.detail-call-us {
    display: none;
    position: fixed;
    left: 20px;
    bottom: 20px;
    z-index: 1001;
    padding: 13px 20px;
    border: none;
    border-radius: 50px;
    background: #1572e8;
    color: #fff;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 8px 25px rgba(21, 114, 232, .25);
}

.detail-call-us.show {
    display: flex;
    align-items: center;
    gap: 8px;
}

.detail-call-us:hover {
    background: #0b55b5;
}

@media(max-width: 600px) {
    .detail-call-us {
        left: 12px;
        bottom: 12px;
    }
}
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

/* PRODUCT DETAIL PAGE - DESKTOP SCROLL FIX */

html,
body {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden !important;
}

.product-detail-page {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden !important;
}

.product-detail-page .store-subpage-main {
    width: 100%;
    max-width: 1280px;
    box-sizing: border-box;
    margin-left: auto;
    margin-right: auto;
}

.product-detail-page *,
.product-detail-page *::before,
.product-detail-page *::after {
    box-sizing: border-box;
}

.detail-related-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}

@media (max-width: 900px) {
    .detail-related-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .detail-related-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    
    .product-detail-page .store-subpage-main {
        padding-left: 14px;
        padding-right: 14px;
    }
}
/* =========================================
   BACK TO TOP BUTTON
========================================= */

.home-back-to-top {
    position: fixed;
    right: 24px;
    bottom: 24px;
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 50%;
    background: #1572e8;
    color: #ffffff;
    font-size: 25px;
    font-weight: 700;
    cursor: pointer;
    z-index: 999;
    opacity: 0;
    visibility: hidden;
    transform: translateY(12px);
    transition: all 0.3s ease;
    box-shadow: 0 5px 18px rgba(21, 114, 232, 0.25);
}

.home-back-to-top.show {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.home-back-to-top:hover {
    background: #0d5fc5;
    transform: translateY(-4px);
}

.home-back-to-top:focus-visible {
    outline: 3px solid #93c5fd;
    outline-offset: 4px;
}


/* =========================================
   REVIEW STAR RATING
========================================= */

.detail-rating-select label {
    color: #cbd5e1;
    cursor: pointer;
    transition: color 0.2s ease;
}

.detail-rating-select label.is-selected {
    color: #f59e0b;
}


/* =========================================
   PRODUCT TABS
========================================= */

[data-product-tab] {
    cursor: pointer;
    transition: all 0.25s ease;
}

[data-product-tab][aria-selected="true"] {
    color: #1572e8;
    border-bottom: 2px solid #1572e8;
}

[data-product-tab-panel][hidden] {
    display: none !important;
}


/* =========================================
   REVIEW POPUP
========================================= */

#detailReviewModal {
    display: none;
}

#detailReviewModal.active {
    display: flex;
    position: fixed;
    inset: 0;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(0, 0, 0, 0.65);
    z-index: 9999;
}


/* =========================================
   SALES SUPPORT
========================================= */

#detailSupportCard.hidden {
    display: none !important;
}

#detailCallUs.show {
    display: inline-flex !important;
}


/* =========================================
   CART FEEDBACK
========================================= */

[data-cart-feedback] {
    margin-top: 8px;
    color: #dc2626;
    font-size: 13px;
}

[data-cart-feedback][hidden] {
    display: none !important;
}


/* =========================================
   MOBILE RESPONSIVE
========================================= */

@media (max-width: 600px) {

    .home-back-to-top {
        width: 42px;
        height: 42px;
        right: 15px;
        bottom: 18px;
        font-size: 22px;
    }

}
/* =========================================
   PRODUCT IMAGE ZOOM
========================================= */

.store-product-image {
    position: relative;
    cursor: crosshair;
    overflow: hidden;
}

#mainImage {
    width: 100%;
    height: 100%;
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    padding: 32px;
    box-sizing: border-box;
    transform: scale(1);
    transform-origin: center center;
    transition: transform 0.15s ease;
    will-change: transform;
}

.store-product-image.is-zoomed #mainImage {
    transform: scale(2.2);
    transition: none;
}

/* Mobile par zoom disable */
@media (max-width: 768px) {
    .store-product-image {
        cursor: default;
    }

    .store-product-image.is-zoomed #mainImage {
        transform: scale(1);
    }
}
.store-cart-product-link {
    color: inherit;
    text-decoration: none;
}

.store-cart-product-link:hover {
    color: #0866f5;
}   
.detail-compare-button {
    width: 100%;
    min-height: 40px;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 0;
    border: 0;
    background: transparent;
    color: #cbd5e1;
    font: inherit;
    font-size: 13px;
    cursor: pointer;
    transition: color .2s ease;
}

.detail-compare-button svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.detail-compare-button:hover {
    color: #3b82f6;
}
.detail-compare-form {
    margin: 0;
}

.detail-compare-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 4px 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: #536176;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: color .2s ease;
}

.detail-compare-button svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
}

.detail-compare-button:hover {
    color: #0866f5;
    text-decoration: underline;
    text-underline-offset: 3px;
}

body.store-dark-mode.product-detail-page .detail-compare-button {
    color: #cbd5e1;
}

body.store-dark-mode.product-detail-page .detail-compare-button:hover {
    color: #60a5fa;
}
    </style>



</head>


<body class="store-subpage product-detail-page">

<?php include __DIR__ . "/../partials-frontend/partials/header.php"; ?>

<main class="max-w-7xl mx-auto px-6 py-12 store-subpage-main">

    <!-- PRODUCT DETAILS -->

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">

        <!-- PRODUCT IMAGES -->
<!-- PRODUCT IMAGES -->

<div>

    <div
        id="productImageZoom"
        class="bg-white border rounded-2xl h-[500px] flex items-center justify-center overflow-hidden store-product-image"
    >

        <?php if (!empty($primary_image)): ?>

            <img
                id="mainImage"
                src="../uploads/products/<?= detailEscape($primary_image) ?>"
                alt="<?= detailEscape($product['name']) ?>"
            >

        <?php else: ?>

            <span class="text-gray-400">
                No Image Available
            </span>

        <?php endif; ?>

    </div>

    <?php if (count($images) > 1): ?>

        <div class="flex gap-3 mt-4 overflow-x-auto">

            <?php foreach ($images as $image): ?>

                <button
                    type="button"
                    data-image="<?= detailEscape($image['image']) ?>"
                    onclick="changeImage(this.dataset.image)"
                    class="w-20 h-20 bg-white border rounded-lg overflow-hidden flex-shrink-0"
                >

                    <img
                        src="../uploads/products/<?= detailEscape($image['image']) ?>"
                        alt=""
                        class="w-full h-full object-contain"
                    >

                </button>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

        <!-- PRODUCT INFORMATION -->

        <div class="store-product-information">

            <?php if (!empty($product['category_name'])): ?>

                <p class="text-sm text-blue-600 font-semibold uppercase">
                    <?= detailEscape($product['category_name']) ?>
                </p>

            <?php endif; ?>

            <h1 class="text-4xl font-bold text-gray-900 mt-3">
                <?= detailEscape($product['name']) ?>
            </h1>

            <?php if (!empty($product['brand_name'])): ?>

                <p class="text-gray-500 mt-3">
                    Brand:
                    <strong><?= detailEscape($product['brand_name']) ?></strong>
                </p>

            <?php endif; ?>

            <!-- PRICE -->

            <div class="mt-6">

                <span class="text-3xl font-bold text-gray-900">
                    Rs. <?= number_format($displayPrice, 2) ?>
                </span>

                <?php if ($salePrice > 0 && $salePrice < $productPrice): ?>

                    <span class="text-lg text-gray-400 line-through ml-3">
                        Rs. <?= number_format($productPrice, 2) ?>
                    </span>

                <?php endif; ?>

            </div>

            <!-- STOCK -->

            <div class="mt-5">

                <?php if ($product['status'] === 'available' && (int)$product['stock'] > 0): ?>

                    <span class="text-green-600 font-semibold">
                        In Stock
                    </span>

                    <span class="text-gray-500 ml-2">
                        (<?= (int)$product['stock'] ?> available)
                    </span>

                <?php else: ?>

                    <span class="text-red-600 font-semibold">
                        Out of Stock
                    </span>

                <?php endif; ?>

            </div>

            <!-- DESCRIPTION -->

            <?php if (!empty($product['description'])): ?>

                <div class="mt-8">

                    <h2 class="text-xl font-bold text-gray-900 mb-3">
                        Description
                    </h2>

                    <div class="text-gray-600 leading-7">
                        <?= nl2br(detailEscape($product['description'])) ?>
                    </div>

                </div>

            <?php endif; ?>

            <!-- PRODUCT INFORMATION -->

            <div class="mt-8 border-t pt-6 space-y-3">

                <?php if (!empty($product['sku'])): ?>

                    <div class="flex justify-between">
                        <span class="text-gray-500">SKU</span>
                        <span class="font-medium">
                            <?= detailEscape($product['sku']) ?>
                        </span>
                    </div>

                <?php endif; ?>

                <div class="flex justify-between">
                    <span class="text-gray-500">Condition</span>
                    <span class="font-medium">
                        <?= detailEscape(ucfirst($product['condition_type'])) ?>
                    </span>
                </div>

                <?php if (!empty($product['warranty'])): ?>

                    <div class="flex justify-between">
                        <span class="text-gray-500">Warranty</span>
                        <span class="font-medium">
                            <?= detailEscape($product['warranty']) ?>
                        </span>
                    </div>

                <?php endif; ?>

            </div>

            <!-- PRODUCT ACTIONS -->

            <section class="detail-action-panel" aria-label="Product actions">

                <p class="detail-action-heading">
                    Ready to order?
                </p>

                <?php if ($product['status'] === 'available' && (int)$product['stock'] > 0): ?>

                    <div class="detail-cart-row">

                        <div class="detail-quantity-control" aria-label="Select quantity">

                            <button
                                type="button"
                                class="detail-quantity-step"
                                data-quantity-step="-1"
                                aria-label="Decrease quantity"
                            >-</button>

                            <input
                                type="number"
                                class="detail-quantity-input"
                                data-product-quantity
                                min="1"
                                max="<?= (int)$product['stock'] ?>"
                                step="1"
                                value="1"
                                inputmode="numeric"
                                aria-label="Product quantity"
                            >

                            <button
                                type="button"
                                class="detail-quantity-step"
                                data-quantity-step="1"
                                aria-label="Increase quantity"
                            >+</button>

                        </div>

                        <a
                            href="../cart/add.php?product_id=<?= (int)$product['id'] ?>&amp;quantity=1"
                            class="detail-add-cart"
                            data-quantity-add-link
                            aria-label="Add <?= detailEscape($product['name']) ?> to cart"
                        >

                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 3h2l2.2 12.2a2 2 0 0 0 2 1.7h8.9a2 2 0 0 0 2-1.6L22 8H6"></path>
                                <circle cx="10" cy="21" r="1"></circle>
                                <circle cx="18" cy="21" r="1"></circle>
                            </svg>

                            <span>Add to Cart</span>

                        </a>

                    </div>

                    <p class="detail-cart-feedback" data-cart-feedback role="status" hidden></p>

                <?php else: ?>

                    <button
                        type="button"
                        class="detail-add-cart detail-out-of-stock"
                        disabled
                    >
                        Out of Stock
                    </button>

                <?php endif; ?>

                <p class="detail-action-divider">
                    <span>Need help first?</span>
                </p>

                <p class="detail-action-help">
                    Ask about this product's price, stock or specifications.
                </p>

                <a
                    class="detail-whatsapp-button"
                    href="<?= detailEscape($productWhatsappUrl) ?>"
                    data-product-image="<?= detailEscape($productImageUrl) ?>"
                    data-product-share-text="<?= detailEscape($whatsappMessage) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Ask about <?= detailEscape($product['name']) ?> on WhatsApp"
                >

                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M20.52 3.48A11.85 11.85 0 0 0 12.08 0C5.5 0 .15 5.34.15 11.92c0 2.1.55 4.15 1.6 5.96L.05 24l6.27-1.64a11.9 11.9 0 0 0 5.76 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.19-1.24-6.19-3.49-8.43ZM12.09 21.8h-.01a9.9 9.9 0 0 1-5.04-1.38l-.36-.21-3.72.98.99-3.63-.23-.37a9.88 9.88 0 0 1-1.52-5.27c0-5.45 4.44-9.89 9.9-9.89a9.82 9.82 0 0 1 7 2.9 9.82 9.82 0 0 1 2.9 7c0 5.45-4.45 9.88-9.91 9.88Zm5.43-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.79-1.49-1.76-1.66-2.06-.18-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.48-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.21 5.1 4.5.72.31 1.28.5 1.71.63.72.23 1.38.2 1.9.12.58-.09 1.76-.72 2.01-1.42.25-.7.25-1.3.18-1.42-.08-.13-.28-.2-.58-.35Z"/>
                    </svg>

                    <span>Ask about this product</span>

                </a>

                <?php if ($product['status'] === 'available' && (int)$product['stock'] > 0): ?>

                    <a
                        href="../cart/add.php?product_id=<?= (int)$product['id'] ?>&amp;quantity=1&amp;checkout=1"
                        class="detail-checkout-button"
                        data-quantity-checkout-link
                        aria-label="Checkout with <?= detailEscape($product['name']) ?>"
                    >

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M5 12h14"></path>
                            <path d="m13 6 6 6-6 6"></path>
                        </svg>

                        <span>Checkout</span>

                    </a>

                <?php endif; ?>

                <!-- WISHLIST -->

                <form
                    action="<?= $storeBase ?>/wishlist/toggle.php"
                    method="POST"
                    class="detail-wishlist-form"
                    data-wishlist-toggle
                >

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= (int)$product['id'] ?>"
                    >

                    <button
                        type="button"
                        data-wishlist-button
                        class="detail-wishlist-button"
                    >

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20.8 8.8c0 5.5-8.8 10.2-8.8 10.2S3.2 14.3 3.2 8.8A4.8 4.8 0 0 1 8 4a5 5 0 0 1 4 2.2A5 5 0 0 1 16 4a4.8 4.8 0 0 1 4.8 4.8Z"></path>
                        </svg>

                        <span>Save to Wishlist</span>

                    </button>

                </form>
                <!-- COMPARE PRODUCT -->

<form
    action="<?= $storeBase ?>/compare/add.php"
    method="POST"
    class="detail-compare-form"
>
    <input
        type="hidden"
        name="product_id"
        value="<?= (int)$product['id'] ?>"
    >

    <button type="submit" class="detail-compare-button">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M8 4v16"></path>
            <path d="M16 4v16"></path>
            <path d="M3 8h10"></path>
            <path d="M11 16h10"></path>
        </svg>

        <span>Compare Product</span>
    </button>
</form>

            </section>

        </div>

    </div>

    <!-- PRODUCT TABS -->

    <div class="detail-product-tabs" role="tablist" aria-label="Product information">

        <button
            type="button"
            class="detail-product-tab"
            id="detail-tab-button-details"
            role="tab"
            aria-selected="true"
            aria-controls="detail-tab-details"
            tabindex="0"
            data-product-tab="details"
        >Details</button>

        <button
            type="button"
            class="detail-product-tab"
            id="detail-tab-button-reviews"
            role="tab"
            aria-selected="false"
            aria-controls="detail-tab-reviews"
            tabindex="-1"
            data-product-tab="reviews"
        >Reviews</button>

        <button
            type="button"
            class="detail-product-tab"
            id="detail-tab-button-questions"
            role="tab"
            aria-selected="false"
            aria-controls="detail-tab-questions"
            tabindex="-1"
            data-product-tab="questions"
        >Questions</button>

    </div>

    <!-- DETAILS TAB -->

    <section
        class="detail-tab-panel"
        id="detail-tab-details"
        role="tabpanel"
        aria-labelledby="detail-tab-button-details"
        tabindex="0"
        data-product-tab-panel="details"
    >

        <?php if (!empty($specs)): ?>

            <div class="mt-0 bg-white border rounded-2xl p-8">

                <h2 class="text-2xl font-bold text-gray-900 mb-6">
                    Specifications
                </h2>

                <div class="divide-y">

                    <?php foreach ($specs as $spec): ?>

                        <?php

                        $specValue = trim((string)$spec['spec_value']);

                        $specValueIsLink =
                            filter_var($specValue, FILTER_VALIDATE_URL) !== false
                            && strtolower((string)parse_url($specValue, PHP_URL_SCHEME)) === 'https';

                        ?>

                        <div class="flex justify-between gap-6 py-4">

                            <span class="font-medium text-gray-700">
                                <?= detailEscape($spec['spec_name']) ?>
                            </span>

                            <span class="text-gray-500 text-right break-words">

                                <?php if ($specValueIsLink): ?>

                                    <a
                                        href="<?= detailEscape($specValue) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-blue-600 underline break-all"
                                    >
                                        <?= detailEscape($specValue) ?>
                                    </a>

                                <?php else: ?>

                                    <?= detailEscape($specValue) ?>

                                <?php endif; ?>

                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php else: ?>

            <div class="detail-specs-empty detail-related-empty">
                Product specifications will be added soon.
            </div>

        <?php endif; ?>

        <!-- RELATED PRODUCTS -->

        <section class="detail-related-section">

            <div class="detail-related-heading">

                <div>
                    <h2>Related Products</h2>
                    <p>You may also like these products.</p>
                </div>

            </div>

            <?php if (!empty($relatedProducts)): ?>

                <div class="detail-related-grid">

                    <?php foreach ($relatedProducts as $related): ?>

                        <?php

                        $relatedPrice = (float)$related['price'];
                        $relatedSale = (float)($related['sale_price'] ?? 0);

                        $relatedDisplayPrice = (
                            $relatedSale > 0 &&
                            $relatedSale < $relatedPrice
                        ) ? $relatedSale : $relatedPrice;

                        ?>

                        <article class="detail-related-card">

                            <a
                                href="detail.php?id=<?= (int)$related['id'] ?>"
                                class="detail-related-image"
                            >

                                <?php if (!empty($related['primary_image'])): ?>

                                    <img
                                        src="../uploads/products/<?= detailEscape($related['primary_image']) ?>"
                                        alt="<?= detailEscape($related['name']) ?>"
                                        loading="lazy"
                                    >

                                <?php else: ?>

                                    <span class="detail-related-no-image">
                                        No Image Available
                                    </span>

                                <?php endif; ?>

                            </a>

                            <div class="detail-related-info">

                                <h3>
                                    <?= detailEscape($related['name']) ?>
                                </h3>

                                <div class="detail-related-price">

                                    <strong>
                                        Rs. <?= number_format($relatedDisplayPrice, 2) ?>
                                    </strong>

                                    <?php if (
                                        $relatedSale > 0 &&
                                        $relatedSale < $relatedPrice
                                    ): ?>

                                        <del>
                                            Rs. <?= number_format($relatedPrice, 2) ?>
                                        </del>

                                    <?php endif; ?>

                                </div>

                                <?php if ((int)$related['stock'] > 0): ?>

                                    <div class="detail-related-stock">
                                        In Stock
                                    </div>

                                <?php else: ?>

                                    <div class="detail-related-out">
                                        Out of Stock
                                    </div>

                                <?php endif; ?>

                                <a
                                    href="detail.php?id=<?= (int)$related['id'] ?>"
                                    class="detail-related-button"
                                >
                                    View Product
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="detail-related-empty">
                    No related products available right now.
                </div>

            <?php endif; ?>

        </section>

    </section>

    <!-- REVIEWS TAB -->

    <section
        class="detail-tab-panel"
        id="detail-tab-reviews"
        role="tabpanel"
        aria-labelledby="detail-tab-button-reviews"
        tabindex="0"
        data-product-tab-panel="reviews"
        hidden
    >

        <section class="detail-review-section" id="customer-reviews">

            <?php if ($successMessage): ?>

                <div class="detail-message detail-message-success">
                    <?= detailEscape($successMessage) ?>
                </div>

            <?php endif; ?>

            <?php if ($errorMessage): ?>

                <div class="detail-message detail-message-error">
                    <?= detailEscape($errorMessage) ?>
                </div>

            <?php endif; ?>

            <div class="detail-review-heading">

                <div>

                    <h2>Customer Reviews</h2>

                    <div class="detail-review-summary">

                        <span class="detail-stars">

                            <?php for ($i = 1; $i <= 5; $i++): ?>

                                <?= $i <= round($averageRating) ? '★' : '☆' ?>

                            <?php endfor; ?>

                        </span>

                        <strong>
                            <?= number_format($averageRating, 1) ?>/5
                        </strong>

                        <span>
                            (<?= $totalReviews ?> reviews)
                        </span>

                    </div>

                </div>

                <button
                    type="button"
                    class="detail-review-open"
                    onclick="openDetailReviewModal()"
                >
                    ★ Write a Review
                </button>

            </div>

            <?php if (!empty($reviews)): ?>

                <?php foreach ($reviews as $review): ?>

                    <article class="detail-review-card">

                        <div class="detail-stars">

                            <?php

                            $reviewRating = (int)$review['rating'];

                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $reviewRating ? '★' : '☆';
                            }

                            ?>

                        </div>

                        <h3>Customer Review</h3>

                        <p>
                            <?= nl2br(detailEscape($review['review'] ?? '')) ?>
                        </p>

                        <div class="detail-review-date">

                            <?= !empty($review['user_id'])
                                ? 'Customer #' . (int)$review['user_id']
                                : 'Guest Customer' ?>

                            <?php if (!empty($review['created_at'])): ?>

                                |
                                <?= detailEscape(date(
                                    'd M Y',
                                    strtotime($review['created_at'])
                                )) ?>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="detail-review-empty">
                    No approved reviews yet. Be the first customer to review this product!
                </div>

            <?php endif; ?>

        </section>

    </section>

    <!-- QUESTIONS TAB -->

    <section
        class="detail-tab-panel"
        id="detail-tab-questions"
        role="tabpanel"
        aria-labelledby="detail-tab-button-questions"
        tabindex="0"
        data-product-tab-panel="questions"
        hidden
    >

        <section class="detail-questions-section" id="product-questions">

            <div class="detail-questions-heading">

                <h2>Questions &amp; Answers</h2>

                <p>
                    Ask us about this product. Our team will get back to you.
                </p>

            </div>

            <?php if ($questionSuccessMessage): ?>

                <div class="detail-message detail-message-success" role="status">
                    <?= detailEscape($questionSuccessMessage) ?>
                </div>

            <?php endif; ?>

            <?php if ($questionErrorMessage): ?>

                <div class="detail-message detail-message-error" role="alert">
                    <?= detailEscape($questionErrorMessage) ?>
                </div>

            <?php endif; ?>

            <form
                action="detail.php?id=<?= (int)$product['id'] ?>#product-questions"
                method="POST"
                class="detail-question-form"
            >

                <input
                    type="hidden"
                    name="product_id"
                    value="<?= (int)$product['id'] ?>"
                >

                <input
                    type="hidden"
                    name="product_question_token"
                    value="<?= detailEscape($_SESSION['product_question_token']) ?>"
                >

                <div class="detail-question-fields">

                    <div class="detail-question-field">

                        <label for="question_name">
                            Name
                        </label>

                        <input
                            id="question_name"
                            type="text"
                            name="question_name"
                            maxlength="100"
                            autocomplete="name"
                            value="<?= detailEscape($questionName) ?>"
                            required
                        >

                    </div>

                    <div class="detail-question-field">

                        <label for="question_email">
                            Email <span>(optional)</span>
                        </label>

                        <input
                            id="question_email"
                            type="email"
                            name="question_email"
                            maxlength="150"
                            autocomplete="email"
                            value="<?= detailEscape($questionEmail) ?>"
                        >

                    </div>

                </div>

                <label class="detail-private-question">

                    <input
                        type="checkbox"
                        name="is_private"
                        value="1"
                        <?= $questionIsPrivate ? 'checked' : '' ?>
                    >

                    <span>
                        <strong>Post a private question</strong>
                        <small>Only our store team can see private questions.</small>
                    </span>

                </label>

                <div class="detail-question-field">

                    <label for="question_text">
                        Ask Your Question
                    </label>

                    <textarea
                        id="question_text"
                        name="question_text"
                        rows="4"
                        maxlength="4000"
                        placeholder="Type your question about this product..."
                        required
                    ><?= detailEscape($questionText) ?></textarea>

                    <small>Plain text only. HTML is not allowed.</small>

                </div>

                <button
                    type="submit"
                    name="submit_product_question"
                    class="detail-question-submit"
                >
                    Submit Question
                </button>

            </form>

            <!-- PUBLIC QUESTIONS -->

            <div class="detail-public-questions">

                <h3>Product answers</h3>

                <?php if ($publicProductQuestions): ?>

                    <?php foreach ($publicProductQuestions as $answeredQuestion): ?>

                        <article class="detail-question-answer">

                            <h4>
                                <?= nl2br(detailEscape($answeredQuestion['question'])) ?>
                            </h4>

                            <p>
                                <?= nl2br(detailEscape($answeredQuestion['answer'])) ?>
                            </p>

                            <time datetime="<?= detailEscape(date(
                                'c',
                                strtotime($answeredQuestion['created_at'])
                            )) ?>">

                                <?= detailEscape(date(
                                    'd M Y',
                                    strtotime($answeredQuestion['created_at'])
                                )) ?>

                            </time>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="detail-questions-empty">
                        No public answers yet. Be the first to ask.
                    </p>

                <?php endif; ?>

            </div>

        </section>

        <!-- PRODUCT SUPPORT -->

        <aside class="detail-specialist-card" aria-label="Product specialist support">

            <div class="detail-specialist-copy">

                <strong>Product support</strong>

                <a href="tel:<?= detailEscape($supportPhone) ?>">

                    Call <?= detailEscape($storeContactOptions[0]['name']) ?>:
                    <?= detailEscape($supportPhoneDisplay) ?>

                </a>

            </div>

            <div class="detail-specialist-links">

                <a
                    href="<?= detailEscape($productWhatsappUrl) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    WhatsApp Mohsin
                </a>

                <a
                    href="<?= detailEscape($productPervezWhatsappUrl) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    WhatsApp Pervez
                </a>

            </div>

        </aside>

    </section>

</main>

<!-- FLOATING SALES SUPPORT -->

<aside
    class="detail-support-card"
    id="detailSupportCard"
    aria-label="Sales support"
>

    <button
        type="button"
        class="detail-support-close"
        onclick="closeDetailSupport()"
        aria-label="Close sales support"
        title="Close"
    >
        &times;
    </button>

    <strong>Sales Support · Mohsin Suri</strong>

    <p>Need help with this product?</p>

    <a
        class="detail-support-phone"
        href="tel:<?= detailEscape($supportPhone) ?>"
    >

        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.56 3.58.56.55 0 1 .45 1 1V20c0 .55-.45 1-1 1C10.61 21 3 13.39 3 4c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.19 2.46.56 3.58a1 1 0 0 1-.25 1.01l-2.19 2.2Z"/>
        </svg>

        <span>
            <?= detailEscape($supportPhoneDisplay) ?>
        </span>

    </a>

</aside>

<button
    type="button"
    class="detail-call-us"
    id="detailCallUs"
    onclick="openDetailSupport()"
>
    ☎ Call Us
</button>

<!-- REVIEW POPUP -->

<div class="detail-review-modal" id="detailReviewModal">

    <div class="detail-review-modal-content">

        <button
            type="button"
            class="detail-review-close"
            onclick="closeDetailReviewModal()"
            aria-label="Close review form"
        >
            &times;
        </button>

        <h2>Write Your Review</h2>

        <p class="detail-review-subtitle">

            Share your experience with

            <strong>
                <?= detailEscape($product['name']) ?>
            </strong>.

        </p>

        <form
            method="POST"
            action="detail.php?id=<?= (int)$product_id ?>#customer-reviews"
        >

            <input
                type="hidden"
                name="review_token"
                value="<?= detailEscape($_SESSION['review_token']) ?>"
            >

            <!-- STAR RATING -->

            <div class="detail-review-field">

                <label>Choose Your Rating</label>

                <div class="detail-rating-select">

                    <input type="radio" name="rating" id="detailStar5" value="5" required>
                    <label for="detailStar5">★</label>

                    <input type="radio" name="rating" id="detailStar4" value="4">
                    <label for="detailStar4">★</label>

                    <input type="radio" name="rating" id="detailStar3" value="3">
                    <label for="detailStar3">★</label>

                    <input type="radio" name="rating" id="detailStar2" value="2">
                    <label for="detailStar2">★</label>

                    <input type="radio" name="rating" id="detailStar1" value="1">
                    <label for="detailStar1">★</label>

                </div>

            </div>

            <!-- REVIEW TITLE -->

            <div class="detail-review-field">

                <label for="detail_review_title">
                    Review Title
                </label>

                <input
                    type="text"
                    name="review_title"
                    id="detail_review_title"
                    maxlength="255"
                    placeholder="Example: Excellent Product"
                    required
                >

            </div>

            <!-- REVIEW DESCRIPTION -->

            <div class="detail-review-field">

                <label for="detail_review_text">
                    Your Review
                </label>

                <textarea
                    name="review_text"
                    id="detail_review_text"
                    placeholder="Write your experience..."
                    required
                ></textarea>

            </div>

            <button
                type="submit"
                name="submit_review"
                class="detail-review-submit"
            >
                Submit Review
            </button>

            <p class="detail-review-note">
                Your review will appear after admin approval.
            </p>

        </form>

    </div>

</div>
 <button
        type="button"
        class="home-back-to-top"
        id="homeBackToTop"
        aria-label="Back to top"
        title="Back to top">
        ↑
    </button>

<?php include __DIR__ . "/../partials-frontend/partials/footer.php"; ?>

<script>
    
/* =========================================
   REVIEW STAR RATING
========================================= */

(function setupReviewStarRating() {

    const ratingInputs = document.querySelectorAll(
        '.detail-rating-select input[name="rating"]'
    );

    if (!ratingInputs.length) return;

    function paintStars(selectedRating) {

        ratingInputs.forEach(function (input) {

            const starLabel = document.querySelector(
                'label[for="' + input.id + '"]'
            );

            if (starLabel) {

                starLabel.classList.toggle(
                    'is-selected',
                    Number(input.value) <= selectedRating
                );

            }

        });

    }

    ratingInputs.forEach(function (input) {

        input.addEventListener('change', function () {

            paintStars(Number(input.value));

        });

    });

})();


/* =========================================
   PRODUCT TABS
========================================= */

const productTabs = Array.from(
    document.querySelectorAll('[data-product-tab]')
);

const productTabPanels = Array.from(
    document.querySelectorAll('[data-product-tab-panel]')
);

function activateProductTab(tabName, moveFocus) {

    productTabs.forEach(function (tab) {

        const isSelected = tab.dataset.productTab === tabName;

        tab.setAttribute(
            'aria-selected',
            isSelected ? 'true' : 'false'
        );

        tab.tabIndex = isSelected ? 0 : -1;

    });

    productTabPanels.forEach(function (panel) {

        panel.hidden = panel.dataset.productTabPanel !== tabName;

    });

    if (moveFocus) {

        const activeTab = productTabs.find(function (tab) {

            return tab.dataset.productTab === tabName;

        });

        if (activeTab) {
            activeTab.focus();
        }

    }

}

productTabs.forEach(function (tab, index) {

    tab.addEventListener('click', function () {

        activateProductTab(tab.dataset.productTab, false);

    });

    tab.addEventListener('keydown', function (event) {

        let nextIndex = index;

        if (event.key === 'ArrowRight') {

            nextIndex = (index + 1) % productTabs.length;

        } else if (event.key === 'ArrowLeft') {

            nextIndex = (index - 1 + productTabs.length) % productTabs.length;

        } else if (event.key === 'Home') {

            nextIndex = 0;

        } else if (event.key === 'End') {

            nextIndex = productTabs.length - 1;

        } else {

            return;

        }

        event.preventDefault();

        activateProductTab(
            productTabs[nextIndex].dataset.productTab,
            true
        );

    });

});


/* OPEN CORRECT TAB FROM URL */

const initialProductTab =
    window.location.hash === '#customer-reviews'
        ? 'reviews'
        : (
            window.location.hash === '#product-questions'
                ? 'questions'
                : 'details'
        );

activateProductTab(initialProductTab, false);


/* =========================================
   CHANGE PRODUCT IMAGE
========================================= */

function changeImage(imageName) {

    const mainImage = document.getElementById('mainImage');

    if (mainImage) {

        mainImage.src =
            '../uploads/products/' + encodeURIComponent(imageName);

    }

}


/* =========================================
   REVIEW POPUP
========================================= */

function openDetailReviewModal() {

    const modal = document.getElementById('detailReviewModal');

    if (!modal) return;

    modal.classList.add('active');

    document.body.style.overflow = 'hidden';

}

function closeDetailReviewModal() {

    const modal = document.getElementById('detailReviewModal');

    if (!modal) return;

    modal.classList.remove('active');

    document.body.style.overflow = '';

}


/* CLOSE POPUP ON BACKGROUND CLICK */

const detailReviewModal = document.getElementById('detailReviewModal');

if (detailReviewModal) {

    detailReviewModal.addEventListener('click', function (event) {

        if (event.target === this) {

            closeDetailReviewModal();

        }


    });

}


/* CLOSE POPUP WITH ESCAPE */

document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {

        closeDetailReviewModal();

    }

});


/* REOPEN POPUP IF REVIEW ERROR */

<?php if (
    $errorMessage &&
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_review']) &&
    $isLoggedIn
): ?>

openDetailReviewModal();

<?php endif; ?>


/* =========================================
   SALES SUPPORT
========================================= */

function closeDetailSupport() {

    const supportCard = document.getElementById('detailSupportCard');

    const callButton = document.getElementById('detailCallUs');

    if (supportCard) {

        supportCard.classList.add('hidden');

    }

    if (callButton) {

        callButton.classList.add('show');

    }

}


function openDetailSupport() {

    const supportCard = document.getElementById('detailSupportCard');

    const callButton = document.getElementById('detailCallUs');

    if (supportCard) {

        supportCard.classList.remove('hidden');

    }

    if (callButton) {

        callButton.classList.remove('show');

    }

}


/* =========================================
   MOBILE SALES SUPPORT VISIBILITY
========================================= */

if (
    'IntersectionObserver' in window &&
    window.matchMedia('(max-width: 600px)').matches
) {

    const productActionSections = document.querySelectorAll(
        '.detail-action-panel, .detail-tab-panel:not([hidden]), .detail-specialist-card'
    );

    if (productActionSections.length) {

        const visibleSections = new Set();

        const supportVisibilityObserver = new IntersectionObserver(

            function (entries) {

                entries.forEach(function (entry) {

                    if (entry.isIntersecting) {

                        visibleSections.add(entry.target);

                    } else {

                        visibleSections.delete(entry.target);

                    }

                });

                document.body.classList.toggle(
                    'product-actions-visible',
                    visibleSections.size > 0
                );

            },

            { threshold: 0.15 }

        );

        productActionSections.forEach(function (section) {

            supportVisibilityObserver.observe(section);

        });

    }

}


/* =========================================
   PRODUCT QUANTITY
========================================= */

(function setupProductQuantity() {

    const actionPanel = document.querySelector('.detail-action-panel');

    if (!actionPanel) return;

    const quantityInput = actionPanel.querySelector(
        '[data-product-quantity]'
    );

    const addLink = actionPanel.querySelector(
        '[data-quantity-add-link]'
    );

    const checkoutLink = actionPanel.querySelector(
        '[data-quantity-checkout-link]'
    );

    const feedback = actionPanel.querySelector(
        '[data-cart-feedback]'
    );

    if (!quantityInput || !addLink || !checkoutLink) {
        return;
    }

    function showFeedback(message) {

        if (feedback) {

            feedback.textContent = message;

            feedback.hidden = !message;

        }

    }

    function updateAddLink() {

        const quantity = Number(quantityInput.value);

        const maxQuantity = Number(quantityInput.max);

        if (
            !Number.isInteger(quantity) ||
            quantity < 1 ||
            quantity > maxQuantity
        ) {

            showFeedback(
                'Choose a quantity between 1 and ' + maxQuantity + '.'
            );

            return false;

        }

        const addUrl = new URL(
            addLink.href,
            window.location.href
        );

        addUrl.searchParams.set(
            'quantity',
            String(quantity)
        );

        addLink.href = addUrl.toString();


        const checkoutUrl = new URL(
            checkoutLink.href,
            window.location.href
        );

        checkoutUrl.searchParams.set(
            'quantity',
            String(quantity)
        );

        checkoutLink.href = checkoutUrl.toString();

        showFeedback('');

        return true;

    }


    /* PLUS AND MINUS BUTTONS */

    actionPanel.addEventListener('click', function (event) {

        const stepButton = event.target.closest('[data-quantity-step]');

        if (!stepButton) return;

        const currentQuantity =
            Number(quantityInput.value) || 1;

        const nextQuantity =
            currentQuantity + Number(stepButton.dataset.quantityStep);

        quantityInput.value = String(
            Math.min(
                Number(quantityInput.max),
                Math.max(1, nextQuantity)
            )
        );

        updateAddLink();

    });


    /* MANUAL QUANTITY CHANGE */

    quantityInput.addEventListener('input', function () {

        showFeedback('');

    });

    quantityInput.addEventListener('change', updateAddLink);


    /* ADD TO CART */

    addLink.addEventListener('click', function (event) {

        if (!updateAddLink()) {

            event.preventDefault();

        }

    });


    /* CHECKOUT */

    checkoutLink.addEventListener('click', function (event) {

        if (!updateAddLink()) {

            event.preventDefault();

        }

    });

})();


/* =========================================
   PRODUCT PHOTO WHATSAPP SHARING
========================================= */

(function setupProductPhotoShare() {

    const shareLink = document.querySelector(
        '.detail-whatsapp-button'
    );

    if (
        !shareLink ||
        !shareLink.dataset.productImage ||
        typeof navigator.share !== 'function' ||
        typeof navigator.canShare !== 'function' ||
        typeof File === 'undefined'
    ) {

        return;

    }

    let shareImage = null;

    fetch(
        shareLink.dataset.productImage,
        { credentials: 'same-origin' }
    )

        .then(function (response) {

            if (!response.ok) {

                throw new Error(
                    'Product image request failed with status ' + response.status
                );

            }

            return response.blob();

        })

        .then(function (imageBlob) {

            if (!imageBlob.type.startsWith('image/')) {

                throw new Error(
                    'Product image response was not an image.'
                );

            }

            const extension =
                imageBlob.type === 'image/png'
                    ? 'png'
                    : imageBlob.type === 'image/webp'
                        ? 'webp'
                        : 'jpg';

            const imageFile = new File(

                [imageBlob],

                'product-photo.' + extension,

                { type: imageBlob.type }

            );

            if (navigator.canShare({ files: [imageFile] })) {

                shareImage = imageFile;

            }

        })

        .catch(function (error) {

            console.error(
                'Unable to prepare product photo sharing:',
                error
            );

        });


    shareLink.addEventListener('click', function (event) {

        if (!shareImage) return;

        const shareData = {

            title: document.title,

            text: shareLink.dataset.productShareText || '',

            files: [shareImage]

        };

        try {

            if (!navigator.canShare(shareData)) {
                return;
            }

        } catch (error) {

            console.error(
                'Product photo sharing is unavailable:',
                error
            );

            return;

        }

        event.preventDefault();

        function handleShareError(error) {

            if (error.name !== 'AbortError') {

                console.error(
                    'Product photo sharing failed:',
                    error
                );

                window.location.assign(shareLink.href);

            }

        }

        try {

            navigator.share(shareData).catch(handleShareError);

        } catch (error) {

            handleShareError(error);

        }

    });

})();


// =====================================
// BACK TO TOP BUTTON
// =====================================
(function () {

    const button = document.getElementById('homeBackToTop');

    if (!button) return;

    function updateButton() {

        button.classList.toggle(
            'is-visible',
            window.scrollY > 200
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
            behavior: 'smooth'
        });

    });

    updateButton();

})();
/* =========================================
   DARAZ STYLE PRODUCT IMAGE ZOOM
========================================= */

(function setupProductImageZoom() {

    const zoomBox = document.getElementById('productImageZoom');
    const mainImage = document.getElementById('mainImage');

    if (!zoomBox || !mainImage) return;

    // Mouse move par zoom position update
    zoomBox.addEventListener('mousemove', function(event) {

        if (window.innerWidth <= 768) return;

        const rect = zoomBox.getBoundingClientRect();

        const x = event.clientX - rect.left;
        const y = event.clientY - rect.top;

        const percentX = (x / rect.width) * 100;
        const percentY = (y / rect.height) * 100;

        mainImage.style.transformOrigin =
            percentX + '% ' + percentY + '%';

        zoomBox.classList.add('is-zoomed');

    });

    // Mouse bahar jane par normal image
    zoomBox.addEventListener('mouseleave', function() {

        zoomBox.classList.remove('is-zoomed');

        mainImage.style.transformOrigin = 'center center';

    });

})();


/* =========================================
   CHANGE PRODUCT IMAGE
========================================= */

function changeImage(imageName) {

    const mainImage = document.getElementById('mainImage');
    const zoomBox = document.getElementById('productImageZoom');

    if (!mainImage || !zoomBox) return;

    // Pehle zoom reset
    zoomBox.classList.remove('is-zoomed');

    mainImage.style.transformOrigin = 'center center';

    // New image set
    mainImage.src =
        '../uploads/products/' + encodeURIComponent(imageName);

}
document.addEventListener("DOMContentLoaded", function () {

    const successMessage = document.querySelector(
        ".detail-message-success"
    );

    if (successMessage) {

        setTimeout(function () {

            successMessage.style.transition = "opacity 0.4s ease";
            successMessage.style.opacity = "0";

            setTimeout(function () {
                successMessage.remove();
            }, 400);

        }, 2000);

    }

});
</script>

</body>
</html>
