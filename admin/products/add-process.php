<?php
require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . '/product-specs.php';



/* =========================================
   ADMIN LOGIN CHECK
========================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

/* =========================================
   ONLY POST REQUEST
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

/* =========================================
   GET FORM DATA
========================================= */

$name = trim($_POST['name'] ?? '');
$category_id = (int)($_POST['category_id'] ?? 0);

$brand_id = !empty($_POST['brand_id'])
    ? (int)$_POST['brand_id']
    : null;

$sku = trim($_POST['sku'] ?? '');
$description = trim($_POST['description'] ?? '');

$price = ($_POST['price'] ?? '') !== ''
    ? (float)$_POST['price']
    : 0;

$sale_price = ($_POST['sale_price'] ?? '') !== ''
    ? (float)$_POST['sale_price']
    : null;

$stock = isset($_POST['stock'])
    ? (int)$_POST['stock']
    : 0;

$condition_type = $_POST['condition_type'] ?? 'new';
$warranty = trim($_POST['warranty'] ?? '');
$status = $_POST['status'] ?? 'available';
$featured = isset($_POST['featured']) ? 1 : 0;
$specNames = $_POST['spec_name'] ?? [];
$specValues = $_POST['spec_value'] ?? [];
$bulkSpecs = $_POST['specifications_bulk'] ?? '';

if (!is_array($specNames) || !is_array($specValues) || !is_scalar($bulkSpecs)) {
    die("Invalid product attributes.");
}

try {
    $productSpecs = parseProductSpecsInput(
        array_values($specNames),
        array_values($specValues),
        (string) $bulkSpecs
    );
} catch (InvalidArgumentException $exception) {
    die(htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8'));
}

/* =========================================
   VALIDATION
========================================= */

if ($name === '') {
    die("Product name is required.");
}

if ($category_id <= 0) {
    die("Please select a category.");
}

if ($price <= 0) {
    die("Product price must be greater than 0.");
}

if ($stock < 0) {
    die("Stock cannot be negative.");
}

if (!in_array($condition_type, ['new', 'used', 'refurbished'], true)) {
    die("Invalid product condition.");
}

if (!in_array($status, ['available', 'out_of_stock', 'inactive'], true)) {
    die("Invalid product status.");
}

if ($sale_price !== null) {
    if ($sale_price <= 0 || $sale_price >= $price) {
        die("Sale price must be greater than 0 and lower than regular price.");
    }
}

/* =========================================
   VERIFY CATEGORY
========================================= */

$category_check = mysqli_prepare(
    $conn,
    "SELECT id FROM categories
     WHERE id = ? AND status = 'active'
     LIMIT 1"
);

if (!$category_check) {
    die("Unable to validate category: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($category_check, "i", $category_id);
mysqli_stmt_execute($category_check);

$category_result = mysqli_stmt_get_result($category_check);
$category_exists = mysqli_num_rows($category_result) > 0;

mysqli_stmt_close($category_check);

if (!$category_exists) {
    die("Selected category does not exist or is inactive.");
}

/* =========================================
   VERIFY BRAND
========================================= */

if ($brand_id !== null) {

    if ($brand_id <= 0) {
        die("Invalid brand selected.");
    }

    $brand_check = mysqli_prepare(
        $conn,
        "SELECT id FROM brands
         WHERE id = ? AND status = 'active'
         LIMIT 1"
    );

    if (!$brand_check) {
        die("Unable to validate brand: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($brand_check, "i", $brand_id);
    mysqli_stmt_execute($brand_check);

    $brand_result = mysqli_stmt_get_result($brand_check);
    $brand_exists = mysqli_num_rows($brand_result) > 0;

    mysqli_stmt_close($brand_check);

    if (!$brand_exists) {
        die("Selected brand does not exist or is inactive.");
    }
}

/* =========================================
   CREATE UNIQUE SLUG
========================================= */

$slug = strtolower($name);
$slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
$slug = trim($slug, '-');

if ($slug === '') {
    $slug = 'product';
}

$original_slug = $slug;
$counter = 1;

while (true) {

    $slug_check = mysqli_prepare(
        $conn,
        "SELECT id FROM products WHERE slug = ? LIMIT 1"
    );

    if (!$slug_check) {
        die("Unable to check product slug.");
    }

    mysqli_stmt_bind_param($slug_check, "s", $slug);
    mysqli_stmt_execute($slug_check);

    $slug_result = mysqli_stmt_get_result($slug_check);
    $slug_exists = mysqli_num_rows($slug_result) > 0;

    mysqli_stmt_close($slug_check);

    if (!$slug_exists) {
        break;
    }

    $counter++;
    $slug = $original_slug . '-' . $counter;
}

/* =========================================
   CHECK SKU
========================================= */

if ($sku !== '') {

    $sku_check = mysqli_prepare(
        $conn,
        "SELECT id FROM products WHERE sku = ? LIMIT 1"
    );

    if (!$sku_check) {
        die("Unable to check SKU.");
    }

    mysqli_stmt_bind_param($sku_check, "s", $sku);
    mysqli_stmt_execute($sku_check);

    $sku_result = mysqli_stmt_get_result($sku_check);
    $sku_exists = mysqli_num_rows($sku_result) > 0;

    mysqli_stmt_close($sku_check);

    if ($sku_exists) {
        die("This SKU already exists. Please use a different SKU.");
    }
}

/* =========================================
   MULTIPLE IMAGE VALIDATION
========================================= */

if (
    !isset($_FILES['product_images']) ||
    !isset($_FILES['product_images']['name']) ||
    !is_array($_FILES['product_images']['name'])
) {
    die("Please select product images.");
}

$file_count = count($_FILES['product_images']['name']);

if ($file_count < 1 || $file_count > 10) {
    die("Please select between 1 and 10 images.");
}

$allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];

$allowed_mime_types = [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png'  => ['png'],
    'image/webp' => ['webp']
];

if (!class_exists('finfo')) {
    die("PHP Fileinfo extension is not enabled.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$images = [];

for ($i = 0; $i < $file_count; $i++) {

    $error = $_FILES['product_images']['error'][$i];

    if ($error !== UPLOAD_ERR_OK) {
        die("Image upload error. Please select the images again.");
    }

    $tmp_name = $_FILES['product_images']['tmp_name'][$i];
    $file_size = (int)$_FILES['product_images']['size'][$i];

    $original_name = $_FILES['product_images']['name'][$i];

    $extension = strtolower(
        pathinfo($original_name, PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowed_extensions, true)) {
        die("Only JPG, JPEG, PNG and WebP images are allowed.");
    }

    if ($file_size <= 0 || $file_size > 5 * 1024 * 1024) {
        die("Each image must be smaller than 5 MB.");
    }

    $actual_mime = $finfo->file($tmp_name);

    if (
        !isset($allowed_mime_types[$actual_mime]) ||
        !in_array($extension, $allowed_mime_types[$actual_mime], true)
    ) {
        die("Invalid image file detected.");
    }

    $image_name = 'product_' .
        time() . '_' .
        bin2hex(random_bytes(8)) .
        '.' . $extension;

    $images[] = [
        'tmp_name' => $tmp_name,
        'image_name' => $image_name
    ];
}

/* =========================================
   DATABASE TRANSACTION
========================================= */

mysqli_begin_transaction($conn);

$uploaded_paths = [];

try {

    /* INSERT PRODUCT */

    $sql = "
        INSERT INTO products
        (
            category_id,
            brand_id,
            name,
            slug,
            sku,
            description,
            price,
            sale_price,
            stock,
            condition_type,
            warranty,
            status,
            featured
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iissssddisssi",
        $category_id,
        $brand_id,
        $name,
        $slug,
        $sku,
        $description,
        $price,
        $sale_price,
        $stock,
        $condition_type,
        $warranty,
        $status,
        $featured
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    $product_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);

    if (!empty($productSpecs)) {
        $spec_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO product_specs (product_id, spec_name, spec_value)
             VALUES (?, ?, ?)"
        );

        if (!$spec_stmt) {
            throw new Exception(mysqli_error($conn));
        }

        foreach ($productSpecs as [$specName, $specValue]) {
            mysqli_stmt_bind_param($spec_stmt, "iss", $product_id, $specName, $specValue);
            if (!mysqli_stmt_execute($spec_stmt)) {
                throw new Exception(mysqli_stmt_error($spec_stmt));
            }
        }

        mysqli_stmt_close($spec_stmt);
    }

    /* =====================================
       UPLOAD DIRECTORY
    ====================================== */

    $upload_directory = __DIR__ . "/../../uploads/products/";

    if (!is_dir($upload_directory)) {

        if (!mkdir($upload_directory, 0755, true)) {
            throw new Exception("Could not create upload directory.");
        }
    }

    if (!is_writable($upload_directory)) {
        throw new Exception("Upload directory is not writable.");
    }

    /* =====================================
       IMAGE DATABASE QUERY
    ====================================== */

    $image_sql = "
        INSERT INTO product_images
        (product_id, image, is_primary)
        VALUES (?, ?, ?)
    ";

    $image_stmt = mysqli_prepare($conn, $image_sql);

    if (!$image_stmt) {
        throw new Exception(mysqli_error($conn));
    }

    /* =====================================
       SAVE EVERY IMAGE
    ====================================== */

    $saved_image_count = 0;

    foreach ($images as $index => $image) {

        $image_name = $image['image_name'];
        $image_path = $upload_directory . $image_name;

        if (!move_uploaded_file($image['tmp_name'], $image_path)) {
            throw new Exception("Could not move image: " . $image_name);
        }

        $uploaded_paths[] = $image_path;

        // First selected image = Primary
        // Remaining images = Gallery
        $is_primary = ($index === 0) ? 1 : 0;

        mysqli_stmt_bind_param(
            $image_stmt,
            "isi",
            $product_id,
            $image_name,
            $is_primary
        );

        if (!mysqli_stmt_execute($image_stmt)) {
            throw new Exception(mysqli_stmt_error($image_stmt));
        }

        $saved_image_count++;
    }

    mysqli_stmt_close($image_stmt);

    /* =====================================
       VERIFY SAVED IMAGE COUNT
    ====================================== */

    if ($saved_image_count !== $file_count) {
        throw new Exception("Not all product images were saved.");
    }

    /* =====================================
       COMMIT TRANSACTION
    ====================================== */

    mysqli_commit($conn);

    header(
        "Location: index.php?success=" .
        urlencode("Product added successfully with " . $saved_image_count . " images")
    );

    exit();

} catch (Throwable $e) {

    mysqli_rollback($conn);

    foreach ($uploaded_paths as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    error_log("Add Product Error: " . $e->getMessage());

    http_response_code(500);

    echo "<h3>Product could not be added.</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";

    exit();
}

?>
