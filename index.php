
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/connection.php";

// Dynamic project base URL
$storeBase = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])),
    '/'
);

if ($storeBase === '/' || $storeBase === '.') {
    $storeBase = '';
}

// Website information
$storeName = "Suri's Tech";
$pageTitle = "Suri's Tech";

$pageDescription = "Shop laptops, desktop PCs, computer components,
storage devices and accessories at Suri's Tech Pakistan.";

// CSS version
$cssVersion = "20261203-2";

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

    <meta
        name="description"
        content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>"
    >

    <meta name="theme-color" content="#ffffff">

    <!-- Website Name -->
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Website Favicon / Photo Logo -->
    <link
        rel="icon"
        type="image/png"
        href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/images/suristechlogo-photoroom.png?v=1"
    >

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Swiper CSS -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
    >

    <!-- Main Frontend CSS -->
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($storeBase, ENT_QUOTES, 'UTF-8') ?>/css/tailwind.css?v=<?= $cssVersion ?>"
    >
</head>

<body>

    <!-- Website Header -->
    <?php
    include __DIR__ . "/partials-frontend/partials/header.php";
    ?>

    <!-- Homepage Sections -->
    <main>
        <?php
        include __DIR__ . "/partials-frontend/home.php";
        ?>
    </main>

    <!-- Website Footer -->
    <?php
    include __DIR__ . "/partials-frontend/partials/footer.php";
    ?>

    <!-- Swiper JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <!-- Category Carousel -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const categoryCarousel = document.querySelector(
                '.store-category-carousel'
            );

            if (
                categoryCarousel &&
                typeof Swiper !== 'undefined'
            ) {

                new Swiper(categoryCarousel, {
                    slidesPerView: 2,
                    spaceBetween: 16,
                    watchOverflow: true,

                    navigation: {
                        nextEl: '.store-category-next',
                        prevEl: '.store-category-prev'
                    },

                    pagination: {
                        el: '.store-category-pagination',
                        clickable: true
                    },

                    breakpoints: {
                        640: {
                            slidesPerView: 3
                        },

                        900: {
                            slidesPerView: 4
                        },

                        1200: {
                            slidesPerView: 6
                        }
                    }
                });

            }

        });
    </script>

</body>
</html>

