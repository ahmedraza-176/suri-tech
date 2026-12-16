
<?php
/*
|--------------------------------------------------------------------------
| ABOUT PAGE - SURI'S TECH
|--------------------------------------------------------------------------
| Shared header, About section and footer.
| Removes unwanted space above the About hero section.
|--------------------------------------------------------------------------
*/

// Start session only if it is not already active.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Set UTF-8 encoding.
ini_set('default_charset', 'UTF-8');
header('Content-Type: text/html; charset=UTF-8');

// Project base URL.
$storeBase = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')),
    '/'
);

// Database connection required by shared header.
require_once __DIR__ . '/config/connection.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="Learn more about Suri's Tech, your destination for laptops, desktops, PC components and everyday technology essentials."
    >

    <link
        rel="icon"
        type="image/png"
        href="/E-commerce-store/images/suristechlogo-Photoroom.png"
    >

    <title>About Suri's Tech</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Existing stylesheet -->
    <link rel="stylesheet" href="<?php echo htmlspecialchars($storeBase); ?>/css/tailwind.css?v=20261214-2">


</head>


<body>

    <!-- SHARED HEADER -->
    <?php
    include __DIR__ . '/partials-frontend/partials/header.php';
    ?>

    <!-- ABOUT PAGE CONTENT -->
    <?php
    include __DIR__ . '/partials-frontend/about.php';
    ?>

    <!-- SHARED FOOTER -->
    <?php
    include __DIR__ . '/partials-frontend/partials/footer.php';
    ?>

</body>

</html>
