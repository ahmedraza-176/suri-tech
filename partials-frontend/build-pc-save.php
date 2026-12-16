
<?php

session_start();

/* =========================================
   DATABASE CONNECTION
========================================= */

require_once __DIR__ . "/../config/connection.php";

/* =========================================
   LOGIN CHECK
========================================= */

if (empty($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?redirect=build-pc.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* =========================================
   POST REQUEST CHECK
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../build-pc.php");
    exit;
}

/* =========================================
   GET FORM DATA
========================================= */

$build_name = trim($_POST['build_name'] ?? 'My Custom PC');

$components_json = $_POST['components'] ?? '';

$components = json_decode($components_json, true);

if ($build_name === '') {
    $build_name = 'My Custom PC';
}

if (strlen($build_name) > 150) {
    header("Location: ../build-pc.php?error=invalid-name");
    exit;
}

if (
    json_last_error() !== JSON_ERROR_NONE ||
    !is_array($components) ||
    empty($components)
) {
    header("Location: ../build-pc.php?error=no-components");
    exit;
}

/* =========================================
   ALLOWED COMPONENT TYPES
========================================= */

$allowed_components = [
    'Processor',
    'Motherboard',
    'RAM',
    'Memory',
    'Storage',
    'SSD',
    'Graphics Card',
    'Graphic Card',
    'Power Supply',
    'Case',
    'PC Case',
    'CPU Cooler',
    'Monitor'
];

/* =========================================
   VALIDATE COMPONENTS
========================================= */

$valid_components = [];
$total_price = 0;

$transaction_started = false;

try {

    foreach ($components as $component) {

        if (!is_array($component)) {
            continue;
        }

        $product_id = (int) ($component['product_id'] ?? 0);

        $component_type = trim(
            (string) ($component['component_type'] ?? '')
        );

        $quantity = (int) ($component['quantity'] ?? 1);

        if (
            $product_id <= 0 ||
            !in_array($component_type, $allowed_components, true)
        ) {
            continue;
        }

        if ($quantity < 1 || $quantity > 10) {
            continue;
        }

        /* Fetch current product details */

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, price, sale_price, stock, status
             FROM products
             WHERE id = ?
             LIMIT 1"
        );

        if (!$stmt) {
            throw new Exception("Product query preparation failed.");
        }

        mysqli_stmt_bind_param($stmt, "i", $product_id);

        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new Exception($error);
        }

        $result = mysqli_stmt_get_result($stmt);
        $product = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$product) {
            continue;
        }

        /* Only available products */

        $product_status = strtolower(
            trim((string) $product['status'])
        );

        if ($product_status !== 'available') {
            continue;
        }

        /* Check stock */

        if ((int) $product['stock'] < $quantity) {
            continue;
        }

        /* Calculate price */

        $price = (float) $product['price'];
        $sale_price = (float) ($product['sale_price'] ?? 0);

        if ($sale_price > 0 && $sale_price < $price) {
            $price = $sale_price;
        }

        if ($price <= 0) {
            continue;
        }

        $total_price += $price * $quantity;

        $valid_components[] = [
            'product_id' => $product_id,
            'component_type' => $component_type,
            'quantity' => $quantity
        ];
    }

    /* =====================================
       CHECK VALID COMPONENTS
    ====================================== */

    if (empty($valid_components)) {
        header("Location: ../build-pc.php?error=no-valid-products");
        exit;
    }

    /* =====================================
       START TRANSACTION
    ====================================== */

    if (!mysqli_begin_transaction($conn)) {
        throw new Exception("Could not start database transaction.");
    }

    $transaction_started = true;

    /* =====================================
       INSERT PC BUILD
    ====================================== */

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO pc_builds
            (user_id, build_name, total_price, status)
         VALUES (?, ?, ?, 'draft')"
    );

    if (!$stmt) {
        throw new Exception(
            "PC build query error: " . mysqli_error($conn)
        );
    }

    mysqli_stmt_bind_param(
        $stmt,
        "isd",
        $user_id,
        $build_name,
        $total_price
    );

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception("Unable to create PC build: " . $error);
    }

    $build_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);

    if ($build_id <= 0) {
        throw new Exception("PC build ID was not generated.");
    }

    /* =====================================
       INSERT BUILD COMPONENTS
    ====================================== */

    $item_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO pc_build_items
            (build_id, product_id, component_type, quantity)
         VALUES (?, ?, ?, ?)"
    );

    if (!$item_stmt) {
        throw new Exception(
            "PC build items query error: " . mysqli_error($conn)
        );
    }

    foreach ($valid_components as $component) {

        $product_id = (int) $component['product_id'];
        $component_type = $component['component_type'];
        $quantity = (int) $component['quantity'];

        mysqli_stmt_bind_param(
            $item_stmt,
            "iisi",
            $build_id,
            $product_id,
            $component_type,
            $quantity
        );

        if (!mysqli_stmt_execute($item_stmt)) {
            $error = mysqli_stmt_error($item_stmt);
            mysqli_stmt_close($item_stmt);
            throw new Exception("Unable to save component: " . $error);
        }
    }

    mysqli_stmt_close($item_stmt);

    /* =====================================
       COMMIT TRANSACTION
    ====================================== */

    if (!mysqli_commit($conn)) {
        throw new Exception("Unable to commit database transaction.");
    }

    $transaction_started = false;

    /* =====================================
       SUCCESS REDIRECT
    ====================================== */

    header("Location: ../build-pc.php?saved=1");
    exit;

} catch (Throwable $e) {

    if ($transaction_started) {
        mysqli_rollback($conn);
    }

    error_log("PC Build Save Error: " . $e->getMessage());

    http_response_code(500);

    echo "<h2>Unable to save PC build</h2>";
    echo "<p>Please check your database tables and column names.</p>";
    echo "<pre>" .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') .
        "</pre>";
    echo '<p><a href="../build-pc.php">Go Back</a></p>';

    exit;
}

?>
