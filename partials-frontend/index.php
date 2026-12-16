
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| STORE BASE URL
|--------------------------------------------------------------------------
*/

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));

$storeBase = preg_replace(
    '~/partials-frontend$~',
    '',
    rtrim($scriptDirectory, '/')
);

if ($storeBase === '.' || $storeBase === '/') {
    $storeBase = '';
}

$storeBase = rtrim($storeBase, '/');

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/config/connection.php";

/*
|--------------------------------------------------------------------------
| ASSET URL HELPER
|--------------------------------------------------------------------------
*/

$assetBase = htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"
    >

    <meta
        name="description"
        content="Suri's Tech - Shop laptops, desktop PCs, gaming components, printers, accessories and more at the best prices."
    >

    <meta name="theme-color" content="#ffffff">

    <!-- FAVICON -->
    <link
        rel="icon"
        type="image/png"
        href="<?= $assetBase ?>/images/suristechlogo-photoroom.png"
    >

    <link
        rel="shortcut icon"
        type="image/png"
        href="<?= $assetBase ?>/images/suristechlogo-photoroom.png"
    >

    <!-- WEBSITE TITLE -->
    <title>Suri's Tech | Laptops, PCs & Accessories</title>

    <!-- LOCAL TAILWIND CSS -->
    <link
        rel="stylesheet"
        href="<?= $assetBase ?>/css/tailwind.css?v=20261216-1"
    >

    <!-- SWIPER CSS -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
    >

    <!-- MOBILE TOUCH SETTINGS -->
    <style>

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

    </style>

</head>

<body>

    <!-- WEBSITE HEADER -->
    <?php
    require_once __DIR__ . "/partials-frontend/partials/header.php";
    ?>

    <!-- HOMEPAGE CONTENT -->
    <?php
    require_once __DIR__ . "/partials-frontend/home.php";
    ?>

    <!-- WEBSITE FOOTER -->
    <?php
    require_once __DIR__ . "/partials-frontend/partials/footer.php";
    ?>

    <!-- SWIPER JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

</body>

</html>
