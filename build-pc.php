<?php

session_start();

$storeBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
require_once __DIR__ . "/config/connection.php";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Build Your PC - Suris Tech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/tailwind.css?v=20261203-2">
    <style>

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
/* BUILD PC BODY ONLY - DARK MODE */
body.store-dark-mode.build-pc-page > *:not(.frontend-header) input,
body.store-dark-mode.build-pc-page > *:not(.frontend-header) select,
body.store-dark-mode.build-pc-page > *:not(.frontend-header) textarea {
    background: #111c2d !important;
    color: #f1f5f9 !important;
    border: 1px solid #3b4b63 !important;
}

body.store-dark-mode.build-pc-page input::placeholder,
body.store-dark-mode.build-pc-page textarea::placeholder {
    color: #a3b1c5 !important;
}

body.store-dark-mode.build-pc-page select option {
    background: #111c2d !important;
    color: #f1f5f9 !important;
}

body.store-dark-mode.build-pc-page input:focus,
body.store-dark-mode.build-pc-page select:focus,
body.store-dark-mode.build-pc-page textarea:focus {
    border-color: #2684ff !important;
    outline: none !important;
}
    </style>
</head>
<body class="build-pc-page">
    <?php include __DIR__ . "/partials-frontend/partials/header.php"; ?>
    <?php include __DIR__ . "/partials-frontend/build-pc.php"; ?>
    <?php include __DIR__ . "/partials-frontend/partials/footer.php"; ?>
</body>
</html>

