<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connection.php';

$storeBase = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
if ($storeBase === '.' || $storeBase === '/') {
    $storeBase = '';
}

$returnTo = (string) ($_POST['return_to'] ?? '');
$returnPath = parse_url($returnTo, PHP_URL_PATH);
$returnPath = is_string($returnPath) ? $returnPath : '';
$returnQuery = parse_url($returnTo, PHP_URL_QUERY);

$basePath = $storeBase === '' ? '' : $storeBase . '/';
if (
    $returnPath === '' ||
    $returnPath[0] !== '/' ||
    strpos($returnPath, '//') === 0 ||
    strpos($returnTo, "\r") !== false ||
    strpos($returnTo, "\n") !== false ||
    ($basePath !== '' && strpos($returnPath, $basePath) !== 0)
) {
    $returnPath = $storeBase . '/index.php';
    $returnQuery = null;
}

$redirectTo = $returnPath;
if (is_string($returnQuery) && $returnQuery !== '') {
    $redirectTo .= '?' . $returnQuery;
}

$setReviewFlash = static function ($message) use (&$redirectTo) {
    $_SESSION['review_flash'] = $message;
    header('Location: ' . $redirectTo, true, 303);
    exit();
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$isLoggedIn = isset($_SESSION['user_id']);

$postedToken = (string) ($_POST['review_token'] ?? '');
if (
    empty($_SESSION['review_token']) ||
    !hash_equals((string) $_SESSION['review_token'], $postedToken)
) {
    $setReviewFlash('Your session expired. Please refresh the page and try again.');
}

$productIdInput = $_POST['product_id'] ?? '';
if (!is_string($productIdInput) && !is_int($productIdInput)) {
    $setReviewFlash('Please choose a valid product or leave it blank for a store review.');
}
$productIdInput = trim((string) $productIdInput);
$productId = null;
if ($productIdInput !== '') {
    if (!ctype_digit($productIdInput) || (int) $productIdInput <= 0) {
        $setReviewFlash('Please choose a valid product or leave it blank for a store review.');
    }

    $productId = (int) $productIdInput;
}

$ratingInput = $_POST['rating'] ?? '';
if (!is_string($ratingInput) || !ctype_digit($ratingInput)) {
    $setReviewFlash('Please select a rating between 1 and 5.');
}
$rating = (int) $ratingInput;

$reviewTitleInput = $_POST['review_title'] ?? null;
$reviewTextInput = $_POST['review_text'] ?? null;
if (!is_string($reviewTitleInput) || !is_string($reviewTextInput)) {
    $setReviewFlash('Enter a review title and review text.');
}
$reviewTitle = trim($reviewTitleInput);
$reviewText = trim($reviewTextInput);
$reviewTitleLength = function_exists('mb_strlen')
    ? mb_strlen($reviewTitle, 'UTF-8')
    : strlen($reviewTitle);
$reviewTextLength = function_exists('mb_strlen')
    ? mb_strlen($reviewText, 'UTF-8')
    : strlen($reviewText);

if ($rating < 1 || $rating > 5) {
    $setReviewFlash('Please select a rating between 1 and 5.');
}
if ($reviewTitle === '' || $reviewTitleLength > 255) {
    $setReviewFlash('Enter a review title of up to 255 characters.');
}
if ($reviewText === '' || $reviewTextLength > 4000) {
    $setReviewFlash('Enter a review of up to 4,000 characters.');
}

try {
    if ($productId !== null) {
        $productStatement = $conn->prepare("
            SELECT id
            FROM products
            WHERE id = ? AND status IN ('available', 'out_of_stock')
            LIMIT 1
        ");
        $productStatement->bind_param('i', $productId);
        $productStatement->execute();
        $productExists = $productStatement->get_result()->fetch_assoc();
        $productStatement->close();

        if (!$productExists) {
            $setReviewFlash('The selected product is not available for review.');
        }
    }

    $review = $reviewTitle . "\n\n" . $reviewText;
    $userId = $isLoggedIn ? (int) $_SESSION['user_id'] : null;
    if ($productId === null && $isLoggedIn) {
        $reviewStatement = $conn->prepare("
            INSERT INTO reviews (user_id, product_id, rating, review, status)
            VALUES (?, NULL, ?, ?, 'pending')
        ");
        $reviewStatement->bind_param('iis', $userId, $rating, $review);
    } elseif ($isLoggedIn) {
        $reviewStatement = $conn->prepare("
            INSERT INTO reviews (user_id, product_id, rating, review, status)
            VALUES (?, ?, ?, ?, 'pending')
        ");
        $reviewStatement->bind_param('iiis', $userId, $productId, $rating, $review);
    } elseif ($productId === null) {
        $reviewStatement = $conn->prepare("INSERT INTO reviews (user_id, product_id, rating, review, status) VALUES (NULL, NULL, ?, ?, 'pending')");
        $reviewStatement->bind_param('is', $rating, $review);
    } else {
        $reviewStatement = $conn->prepare("INSERT INTO reviews (user_id, product_id, rating, review, status) VALUES (NULL, ?, ?, ?, 'pending')");
        $reviewStatement->bind_param('iis', $productId, $rating, $review);
    }

    if (!$reviewStatement->execute()) {
        $databaseError = $reviewStatement->error;
        $reviewStatement->close();
        error_log('Footer review submission failed: ' . $databaseError);
        $setReviewFlash('Unable to submit your review. Please try again.');
    }

    $reviewStatement->close();
} catch (mysqli_sql_exception $e) {
    error_log('Footer review submission failed: ' . $e->getMessage());
    $setReviewFlash('Unable to submit your review. Please try again.');
}

$_SESSION['review_token'] = bin2hex(random_bytes(32));
$setReviewFlash('Thank you! Your review has been submitted and is waiting for admin approval.');
