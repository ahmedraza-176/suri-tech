
<?php
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . "/config/connection.php";

/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

 $guestToken = trim((string)($_GET['token'] ?? ''));
 $guestTokenHash = strlen($guestToken) === 64 && ctype_xdigit($guestToken)
     ? hash('sha256', $guestToken)
     : '';
 $isLoggedIn = isset($_SESSION['user_id']) && ctype_digit((string)$_SESSION['user_id'])
     && (int)$_SESSION['user_id'] > 0;

if (!$isLoggedIn && $guestTokenHash === '') {
    $_SESSION['login_popup'] = true;
    $_SESSION['login_redirect'] = 'my-device-requests.php';
    header("Location: auth/login.php?redirect=my-device-requests.php");
    exit;
}

$user_id = $isLoggedIn ? (int) $_SESSION['user_id'] : null;

/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money($amount)
{
    return 'Rs. ' . number_format((float)$amount, 0);
}

/*
|--------------------------------------------------------------------------
| DEVICE IMAGE URL
|--------------------------------------------------------------------------
*/

function deviceRequestImageUrl($image)
{
    $image = trim((string)($image ?? ''));

    if ($image === '' || preg_match('/[\x00-\x1F]/', $image)) {
        return '';
    }

    $image = str_replace('\\', '/', $image);
    $filename = basename($image);

    if ($filename === '' || $filename === '.' || $filename === '..') {
        return '';
    }

    if (!preg_match('/\.(jpg|jpeg|png|webp)$/i', $filename)) {
        return '';
    }

    return '/E-commerce-store/uploads/device-requests/' . rawurlencode($filename);
}

/*
|--------------------------------------------------------------------------
| FETCH CUSTOMER DEVICE REQUESTS
|--------------------------------------------------------------------------
*/

$sql = $isLoggedIn
    ? "SELECT * FROM device_requests WHERE user_id = ? ORDER BY created_at DESC"
    : "SELECT * FROM device_requests WHERE guest_access_token_hash = ? LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to load device requests. Please check your database table.");
}

if ($isLoggedIn) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
} else {
    mysqli_stmt_bind_param($stmt, "s", $guestTokenHash);
}
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$requests = [];

while ($row = mysqli_fetch_assoc($result)) {
    $requests[] = $row;
}

mysqli_stmt_close($stmt);

/*
|--------------------------------------------------------------------------
| STATUS COUNTS
|--------------------------------------------------------------------------
*/

$totalRequests = count($requests);
$pendingCount = 0;
$approvedCount = 0;
$completedCount = 0;

foreach ($requests as $request) {

    $status = strtolower(trim($request['status'] ?? 'pending'));

    if ($status === 'pending') {
        $pendingCount++;
    } elseif (in_array($status, ['approved', 'offer_made', 'offer made'], true)) {
        $approvedCount++;
    } elseif (in_array($status, ['completed', 'purchased', 'sold'], true)) {
        $completedCount++;
    }
}

function statusClass($status)
{
    $status = strtolower(trim((string)$status));

    if (in_array($status, ['approved', 'offer_made', 'offer made'], true)) {
        return 'approved';
    }

    if (in_array($status, ['rejected', 'declined'], true)) {
        return 'rejected';
    }

    if (in_array($status, ['completed', 'purchased', 'sold'], true)) {
        return 'completed';
    }

    return 'pending';
}

function statusLabel($status)
{
    $status = trim((string)$status);

    if ($status === '') {
        return 'Pending';
    }

    return ucwords(str_replace(['_', '-'], ' ', $status));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Device Requests | Suri's Tech</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="/E-commerce-store/css/tailwind.css?v=20261203-2">

<style>

:root {
    --ink: #1a1a1a;
    --muted: #6d7175;
    --line: #e3e3e3;
    --soft: #f7f7f7;
    --bg: #fafafa;
    --accent: #008060;
    --accent-tint: #e6f4ef;
    --radius: 14px;
    --shadow: 0 4px 16px rgba(0,0,0,.04);
}

* {
    box-sizing: border-box;
}

html {
    -webkit-text-size-adjust: 100%;
}

body {
    margin: 0;
    background: var(--bg);
    color: var(--ink);
    font-family: var(--st-font-sans, "Manrope", "Segoe UI", Arial, sans-serif);
    font-size: 14px;
    line-height: 1.6;
}

a {
    color: inherit;
}

:focus-visible {
    outline: 2px solid var(--accent);
    outline-offset: 2px;
}

.page {
    max-width: 1180px;
    margin: 0 auto;
    padding: 28px 20px 80px;
}

.breadcrumb {
    margin-bottom: 18px;
    color: var(--muted);
    font-size: 13px;
}

.breadcrumb a {
    color: var(--muted);
    text-decoration: none;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.page-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.page-heading h1 {
    margin: 0 0 6px;
    font-size: clamp(26px, 4vw, 36px);
    line-height: 1.15;
    font-weight: 700;
    letter-spacing: -.03em;
}

.page-heading p {
    margin: 0;
    max-width: 560px;
    color: var(--muted);
    font-size: 15px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 0 22px;
    border: 1px solid transparent;
    border-radius: 999px;
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    white-space: nowrap;
    transition: .2s;
}

.btn-primary {
    background: var(--ink);
    color: #fff;
}

.btn-primary:hover {
    background: #303030;
    transform: translateY(-1px);
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 28px;
}

.stat-card {
    padding: 20px 22px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}

.stat-label {
    color: var(--muted);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.stat-number {
    margin-top: 8px;
    font-size: 34px;
    line-height: 1;
    font-weight: 700;
}

.section-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    overflow: hidden;
}

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 22px 26px;
    border-bottom: 1px solid var(--line);
}

.section-heading h2 {
    margin: 0 0 2px;
    font-size: 19px;
    font-weight: 700;
}

.section-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
}

.request-list {
    display: flex;
    flex-direction: column;
}

.request {
    display: grid;
    grid-template-columns: 170px minmax(0, 1fr) 200px;
    gap: 26px;
    padding: 26px;
    border-bottom: 1px solid var(--line);
    transition: background .2s;
}

.request:last-child {
    border-bottom: 0;
}

.request:hover {
    background: var(--soft);
}

.tag {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    background: var(--soft);
    border: 1px solid var(--line);
    border-radius: 999px;
    color: #303030;
    font-size: 12px;
    font-weight: 600;
}

.request-title {
    margin: 0 0 10px;
    font-size: 18px;
    line-height: 1.3;
    font-weight: 700;
}

.request-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}

.request-details {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px 20px;
}

.detail-label {
    display: block;
    color: var(--muted);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .05em;
    text-transform: uppercase;
}

.detail-value {
    display: block;
    margin-top: 2px;
    font-size: 14px;
    font-weight: 600;
    word-break: break-word;
}

.description {
    margin: 16px 0 0;
    padding-top: 14px;
    border-top: 1px dashed var(--line);
    color: var(--muted);
    font-size: 13px;
    line-height: 1.75;
}

.admin-note {
    margin-top: 16px;
    padding: 14px 16px;
    background: var(--accent-tint);
    border: 1px solid #bfe3d6;
    border-radius: 12px;
    color: #174f3f;
    font-size: 13px;
    line-height: 1.7;
}

.admin-note strong {
    display: block;
    margin-bottom: 4px;
    font-size: 12px;
    text-transform: uppercase;
}

.request-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 10px;
    text-align: right;
}

.status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 13px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}

.status:before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
}

.status.pending {
    background: #fff1d6;
    color: #8a5a00;
}

.status.approved {
    background: #d9f0e6;
    color: #0b6b4b;
}

.status.rejected {
    background: #fde4e1;
    color: #a4281c;
}

.status.completed {
    background: #e3e9ff;
    color: #2c3fa8;
}

.price {
    font-size: 24px;
    font-weight: 700;
}

.request-date {
    color: var(--muted);
    font-size: 12px;
}

.image-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 130px;
    background: var(--soft);
    border: 1px dashed #ccc;
    border-radius: 12px;
    font-size: 38px;
}

/* MULTIPLE PHOTOS GALLERY */

.device-gallery-main {
    display: block;
    width: 100%;
    height: 130px;
    padding: 0;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: var(--soft);
    cursor: zoom-in;
}

.device-gallery-main img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .3s;
}

.device-gallery-main:hover img {
    transform: scale(1.06);
}

.device-gallery {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 7px;
    margin-top: 8px;
}

.device-gallery-item {
    display: block;
    width: 100%;
    height: 75px;
    padding: 0;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: var(--soft);
    cursor: zoom-in;
}

.device-gallery-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .3s;
}

.device-gallery-item:hover img {
    transform: scale(1.08);
}

.gallery-count {
    margin-top: 8px;
    color: var(--muted);
    font-size: 11px;
    font-weight: 600;
}

/* LARGE PHOTO VIEWER */

.photo-modal {
    position: fixed;
    inset: 0;
    z-index: 999999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 25px;
    background: rgba(0,0,0,.88);
}

.photo-modal.active {
    display: flex;
}

.photo-modal img {
    max-width: 90%;
    max-height: 85vh;
    object-fit: contain;
    border-radius: 10px;
}

.photo-close {
    position: absolute;
    top: 18px;
    right: 22px;
    width: 44px;
    height: 44px;
    border: 1px solid rgba(255,255,255,.4);
    border-radius: 50%;
    background: rgba(255,255,255,.12);
    color: #fff;
    font-size: 26px;
    cursor: pointer;
}

.photo-caption {
    position: absolute;
    bottom: 16px;
    color: #fff;
    font-size: 13px;
}

body.photo-open {
    overflow: hidden;
}

.empty-state {
    padding: 72px 24px;
    text-align: center;
}

.empty-icon {
    display: grid;
    place-items: center;
    width: 72px;
    height: 72px;
    margin: 0 auto 18px;
    background: var(--soft);
    border: 1px solid var(--line);
    border-radius: 50%;
    font-size: 32px;
}

.empty-state h3 {
    margin: 0 0 8px;
    font-size: 20px;
}

.empty-state p {
    max-width: 420px;
    margin: 0 auto 22px;
    color: var(--muted);
}

@media(max-width:900px) {

    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .request {
        grid-template-columns: 130px minmax(0, 1fr);
        gap: 18px;
    }

    .request-right {
        grid-column: 1 / -1;
        flex-direction: row;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        padding-top: 14px;
        border-top: 1px dashed var(--line);
        text-align: left;
    }

    .request-details {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width:560px) {

    .page {
        padding: 20px 14px 60px;
    }

    .page-heading {
        flex-direction: column;
        align-items: stretch;
    }

    .page-heading .btn {
        width: 100%;
    }

    .stats {
        gap: 10px;
    }

    .stat-card {
        padding: 16px;
    }

    .stat-number {
        font-size: 28px;
    }

    .section-heading {
        padding: 18px;
    }

    .request {
        grid-template-columns: 1fr;
        padding: 18px;
    }

    .device-gallery-main {
        height: 190px;
    }

    .device-gallery-item {
        height: 100px;
    }

    .request-details {
        grid-template-columns: 1fr 1fr;
    }

    .price {
        font-size: 21px;
    }
}

/* =========================================
   SURI'S TECH - MY DEVICE REQUESTS DARK MODE
========================================= */

body.store-dark-mode {
    background: #081426 !important;
    color: #e2e8f0 !important;
}

/* Main page */

body.store-dark-mode .page {
    color: #e2e8f0;
}

body.store-dark-mode .breadcrumb,
body.store-dark-mode .breadcrumb a {
    color: #94a3b8 !important;
}

body.store-dark-mode .page-heading h1 {
    color: #f8fafc !important;
}

body.store-dark-mode .page-heading p {
    color: #a8b7ca !important;
}

/* Statistics cards */

body.store-dark-mode .stat-card {
    background: #10213a !important;
    border-color: #263b57 !important;
    box-shadow: 0 4px 16px rgba(0,0,0,.18);
}

body.store-dark-mode .stat-label {
    color: #9fb0c5 !important;
}

body.store-dark-mode .stat-number {
    color: #ffffff !important;
}

/* Main section */

body.store-dark-mode .section-card {
    background: #10213a !important;
    border-color: #263b57 !important;
    box-shadow: 0 4px 16px rgba(0,0,0,.18);
}

body.store-dark-mode .section-heading {
    border-color: #263b57 !important;
}

body.store-dark-mode .section-heading h2 {
    color: #f8fafc !important;
}

body.store-dark-mode .section-heading p {
    color: #a8b7ca !important;
}

/* Request cards */

body.store-dark-mode .request {
    border-color: #263b57 !important;
}

body.store-dark-mode .request:hover {
    background: #152943 !important;
}

body.store-dark-mode .request-title {
    color: #f8fafc !important;
}

/* Tags */

body.store-dark-mode .tag {
    background: #1b304b !important;
    border-color: #38516e !important;
    color: #dbeafe !important;
}

/* Details */

body.store-dark-mode .detail-label {
    color: #94a3b8 !important;
}

body.store-dark-mode .detail-value {
    color: #f1f5f9 !important;
}

/* Description */

body.store-dark-mode .description {
    color: #b5c3d5 !important;
    border-color: #354b68 !important;
}

/* Admin notes */

body.store-dark-mode .admin-note {
    background: #10382f !important;
    border-color: #226b56 !important;
    color: #d1fae5 !important;
}

body.store-dark-mode .admin-note strong {
    color: #86efac !important;
}

/* Request right side */

body.store-dark-mode .price {
    color: #60a5fa !important;
}

body.store-dark-mode .request-date {
    color: #94a3b8 !important;
}

/* Status badges */

body.store-dark-mode .status.pending {
    background: #493719 !important;
    color: #fcd34d !important;
}

body.store-dark-mode .status.approved {
    background: #124735 !important;
    color: #86efac !important;
}

body.store-dark-mode .status.rejected {
    background: #4b2026 !important;
    color: #fca5a5 !important;
}

body.store-dark-mode .status.completed {
    background: #252f64 !important;
    color: #a5b4fc !important;
}

/* Image area */

body.store-dark-mode .image-placeholder {
    background: #0a192d !important;
    border-color: #38516e !important;
    color: #dbeafe !important;
}

body.store-dark-mode .device-gallery-main,
body.store-dark-mode .device-gallery-item {
    background: #0a192d !important;
    border-color: #354b68 !important;
}

body.store-dark-mode .gallery-count {
    color: #94a3b8 !important;
}

/* Empty state */

body.store-dark-mode .empty-state {
    color: #f1f5f9 !important;
}

body.store-dark-mode .empty-state h3 {
    color: #f8fafc !important;
}

body.store-dark-mode .empty-state p {
    color: #a8b7ca !important;
}

body.store-dark-mode .empty-icon {
    background: #1b304b !important;
    border-color: #38516e !important;
}

/* Buttons */

body.store-dark-mode .btn-primary {
    background: #1572e8 !important;
    color: #ffffff !important;
}

body.store-dark-mode .btn-primary:hover {
    background: #0d5fc5 !important;
}

/* Photo popup */

body.store-dark-mode .photo-modal {
    background: rgba(2, 8, 20, .96) !important;
}

body.store-dark-mode .photo-close {
    background: #1b304b !important;
    border-color: #526783 !important;
    color: #ffffff !important;
}

body.store-dark-mode .photo-caption {
    color: #ffffff !important;
}

/* Mobile separators */

@media (max-width: 900px) {

    body.store-dark-mode .request-right {
        border-color: #354b68 !important;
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

</style>

</head>

<body>

<?php
include __DIR__ . "/partials-frontend/partials/header.php";
?>

<main class="page">

    <div class="breadcrumb">
        <a href="index.php">Home</a> / My Account / My Device Requests
    </div>

    <div class="page-heading">

        <div>
            <h1>My Device Requests</h1>
            <p>Track your device submissions and review updates from Suri's Tech.</p>
        </div>

        <a href="sell-device.php" class="btn btn-primary">
            + Sell Another Device
        </a>

    </div>

    <div class="stats">

        <div class="stat-card">
            <div class="stat-label">Total Requests</div>
            <div class="stat-number"><?= $totalRequests ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Pending Review</div>
            <div class="stat-number"><?= $pendingCount ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Offer / Approved</div>
            <div class="stat-number"><?= $approvedCount ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Completed</div>
            <div class="stat-number"><?= $completedCount ?></div>
        </div>

    </div>

    <section class="section-card">

        <div class="section-heading">

            <div>
                <h2>Your Submissions</h2>
                <p>All device requests submitted from your account.</p>
            </div>

            <span class="tag">
                <?= $totalRequests ?> Request<?= $totalRequests === 1 ? '' : 's' ?>
            </span>

        </div>

        <?php if (empty($requests)): ?>

            <div class="empty-state">

                <div class="empty-icon">ðŸ’»</div>

                <h3>No device requests yet</h3>

                <p>
                    You have not submitted a device for sale.
                    Submit your device details to let our team review your request.
                </p>

                <a href="sell-device.php" class="btn btn-primary">
                    Submit Your Device
                </a>

            </div>

        <?php else: ?>

            <div class="request-list">

                <?php foreach ($requests as $request): ?>

                    <?php

                    $deviceType = $request['device_type'] ?? 'Device';
                    $brand = $request['brand'] ?? '';
                    $model = $request['model'] ?? '';
                    $condition = $request['condition_type'] ?? 'Not specified';

                    $expectedPrice = $request['expected_price']
                        ?? $request['budget']
                        ?? 0;

                    $status = $request['status'] ?? 'Pending';
                    $description = $request['description'] ?? '';
                    $adminNotes = $request['admin_notes'] ?? '';

                    $title = trim($brand . ' ' . $model);

                    if ($title === '') {
                        $title = $deviceType;
                    }

                    $processor = $request['processor'] ?? '';
                    $ram = $request['ram'] ?? '';
                    $storage = $request['storage'] ?? '';

                    /*
                    |--------------------------------------------------------------------------
                    | GET ALL PHOTOS
                    |--------------------------------------------------------------------------
                    */

                    $requestImages = [];

                    $imagesJson = trim((string)($request['images'] ?? ''));

                    if ($imagesJson !== '') {

                        $decodedImages = json_decode($imagesJson, true);

                        if (is_array($decodedImages)) {

                            foreach ($decodedImages as $savedImage) {

                                $photoUrl = deviceRequestImageUrl($savedImage);

                                if ($photoUrl !== '' && !in_array($photoUrl, $requestImages, true)) {
                                    $requestImages[] = $photoUrl;
                                }

                            }

                        } else {

                            // If images column contains a single filename instead of JSON.
                            $photoUrl = deviceRequestImageUrl($imagesJson);

                            if ($photoUrl !== '') {
                                $requestImages[] = $photoUrl;
                            }

                        }

                    }

                    /*
                     * Old single image support.
                     */
                    if (empty($requestImages)) {

                        $oldImage = deviceRequestImageUrl($request['image'] ?? '');

                        if ($oldImage !== '') {
                            $requestImages[] = $oldImage;
                        }

                    }

                    $createdAt = $request['created_at'] ?? '';

                    ?>

                    <article class="request">

                        <!-- DEVICE PHOTOS -->

                        <div class="request-photos">

                            <?php if (!empty($requestImages)): ?>

                                <button
                                    type="button"
                                    class="device-gallery-main js-device-photo"
                                    data-photo="<?= e($requestImages[0]) ?>"
                                    data-caption="<?= e($title) ?> - Photo 1"
                                >

                                    <img
                                        src="<?= e($requestImages[0]) ?>"
                                        alt="<?= e($title) ?>"
                                        loading="lazy"
                                    >

                                </button>

                                <?php if (count($requestImages) > 1): ?>

                                    <div class="device-gallery">

                                        <?php foreach (array_slice($requestImages, 1) as $photoIndex => $photoUrl): ?>

                                            <button
                                                type="button"
                                                class="device-gallery-item js-device-photo"
                                                data-photo="<?= e($photoUrl) ?>"
                                                data-caption="<?= e($title) ?> - Photo <?= $photoIndex + 2 ?>"
                                            >

                                                <img
                                                    src="<?= e($photoUrl) ?>"
                                                    alt="<?= e($title) ?> photo <?= $photoIndex + 2 ?>"
                                                    loading="lazy"
                                                >

                                            </button>

                                        <?php endforeach; ?>

                                    </div>

                                <?php endif; ?>

                                <div class="gallery-count">
                                    <?= count($requestImages) ?>
                                    Photo<?= count($requestImages) === 1 ? '' : 's' ?>
                                    Â· Click to view
                                </div>

                            <?php else: ?>

                                <div class="image-placeholder">ðŸ’»</div>

                            <?php endif; ?>

                        </div>

                        <!-- REQUEST DETAILS -->

                        <div class="request-main">

                            <h3 class="request-title">
                                <?= e($title) ?>
                            </h3>

                            <div class="request-meta">

                                <span class="tag"><?= e($deviceType) ?></span>

                                <span class="tag"><?= e($condition) ?></span>

                                <span class="tag">
                                    Request #<?= (int)($request['id'] ?? 0) ?>
                                </span>

                            </div>

                            <div class="request-details">

                                <div>
                                    <span class="detail-label">Brand</span>
                                    <span class="detail-value">
                                        <?= e($brand ?: 'Not specified') ?>
                                    </span>
                                </div>

                                <div>
                                    <span class="detail-label">Model</span>
                                    <span class="detail-value">
                                        <?= e($model ?: 'Not specified') ?>
                                    </span>
                                </div>

                                <?php if ($processor !== ''): ?>

                                    <div>
                                        <span class="detail-label">Processor</span>
                                        <span class="detail-value"><?= e($processor) ?></span>
                                    </div>

                                <?php endif; ?>

                                <?php if ($ram !== ''): ?>

                                    <div>
                                        <span class="detail-label">RAM</span>
                                        <span class="detail-value"><?= e($ram) ?></span>
                                    </div>

                                <?php endif; ?>

                                <?php if ($storage !== ''): ?>

                                    <div>
                                        <span class="detail-label">Storage</span>
                                        <span class="detail-value"><?= e($storage) ?></span>
                                    </div>

                                <?php endif; ?>

                                <div>
                                    <span class="detail-label">Contact Number</span>
                                    <span class="detail-value">
                                        <?= e($request['contact_phone'] ?? $request['customer_phone'] ?? 'Not specified') ?>
                                    </span>
                                </div>

                            </div>

                            <?php if (trim((string)$description) !== ''): ?>

                                <p class="description">
                                    <?= e($description) ?>
                                </p>

                            <?php endif; ?>

                            <?php if (trim((string)$adminNotes) !== ''): ?>

                                <div class="admin-note">

                                    <strong>Update from Suri's Tech</strong>

                                    <?= nl2br(e($adminNotes)) ?>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- STATUS AND PRICE -->

                        <div class="request-right">

                            <span class="status <?= e(statusClass($status)) ?>">
                                <?= e(statusLabel($status)) ?>
                            </span>

                            <div class="price">
                                <?= money($expectedPrice) ?>
                            </div>

                            <div class="request-date">

                                Submitted:

                                <?= $createdAt !== ''
                                    ? e(date('d M Y', strtotime($createdAt)))
                                    : 'N/A'
                                ?>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<!-- FULL SIZE IMAGE POPUP -->

<div class="photo-modal" id="devicePhotoModal" aria-hidden="true">

    <button
        type="button"
        class="photo-close"
        id="closeDevicePhoto"
        aria-label="Close photo"
    >
        &times;
    </button>

    <img
        src=""
        alt="Device photo"
        id="devicePhotoModalImage"
    >

    <div class="photo-caption" id="devicePhotoModalCaption"></div>

</div>

<?php
include __DIR__ . "/partials-frontend/partials/footer.php";
?>

<script>

/*
|--------------------------------------------------------------------------
| DEVICE PHOTO VIEWER
|--------------------------------------------------------------------------
*/

(function () {

    const modal = document.getElementById('devicePhotoModal');

    const modalImage = document.getElementById('devicePhotoModalImage');

    const modalCaption = document.getElementById('devicePhotoModalCaption');

    const closeButton = document.getElementById('closeDevicePhoto');

    if (!modal || !modalImage || !closeButton) {
        return;
    }

    function closePhotoModal() {

        modal.classList.remove('active');

        document.body.classList.remove('photo-open');

        modal.setAttribute('aria-hidden', 'true');

        modalImage.src = '';

    }

    document.querySelectorAll('.js-device-photo').forEach(function (button) {

        button.addEventListener('click', function () {

            const photo = button.getAttribute('data-photo');

            const caption = button.getAttribute('data-caption') || 'Device photo';

            if (!photo) {
                return;
            }

            modalImage.src = photo;

            modalCaption.textContent = caption;

            modal.classList.add('active');

            document.body.classList.add('photo-open');

            modal.setAttribute('aria-hidden', 'false');

        });

    });

    closeButton.addEventListener('click', closePhotoModal);

    modal.addEventListener('click', function (event) {

        if (event.target === modal) {
            closePhotoModal();
        }

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape' && modal.classList.contains('active')) {
            closePhotoModal();
        }

    });

})();

</script>

</body>
</html>

