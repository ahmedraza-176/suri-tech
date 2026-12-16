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
    <title>Contact Suris Tech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/tailwind.css?v=20261203-2">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
      <style>

/* =====================================
   RESPONSIVE LAYOUT FIX
===================================== */

/* Prevent horizontal scrolling */
html,
body {
    max-width: 100%;
    overflow-x: clip;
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

</head>
<body>
    <?php include __DIR__ . "/partials-frontend/contact.php"; ?>
</body>
</html>

