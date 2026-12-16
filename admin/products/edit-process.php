<?php
require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . '/product-specs.php';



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
   HELPER
========================================= */

function stopWithError($message)
{
    http_response_code(400);
    exit(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
}

/* =========================================
   GET FORM DATA
========================================= */

$product_id = (int)($_POST['product_id'] ?? 0);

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

$stock = (int)($_POST['stock'] ?? 0);

$condition_type = $_POST['condition_type'] ?? 'new';
$warranty = trim($_POST['warranty'] ?? '');
$status = $_POST['status'] ?? 'available';
$featured = isset($_POST['featured']) ? 1 : 0;
$specNames = $_POST['spec_name'] ?? [];
$specValues = $_POST['spec_value'] ?? [];
$bulkSpecs = $_POST['specifications_bulk'] ?? '';
$bulkSpecsOriginalHash = $_POST['specifications_bulk_original_hash'] ?? '';

if (
    !is_array($specNames) ||
    !is_array($specValues) ||
    !is_scalar($bulkSpecs) ||
    !is_scalar($bulkSpecsOriginalHash)
) {
    stopWithError("Invalid product attributes.");
}

$bulkSpecs = (string) $bulkSpecs;
$bulkSpecsOriginalHash = (string) $bulkSpecsOriginalHash;
if (
    strlen($bulkSpecsOriginalHash) === 64 &&
    hash_equals(hash('sha256', $bulkSpecs), $bulkSpecsOriginalHash)
) {
    $bulkSpecs = '';
}

try {
    $productSpecs = parseProductSpecsInput(
        array_values($specNames),
        array_values($specValues),
        $bulkSpecs
    );
} catch (InvalidArgumentException $exception) {
    stopWithError($exception->getMessage());
}

/* =========================================
   BASIC VALIDATION
========================================= */

if ($product_id <= 0) {
    stopWithError("Invalid product ID.");
}

if ($name === '') {
    stopWithError("Product name is required.");
}

if ($category_id <= 0) {
    stopWithError("Please select a category.");
}

if ($price <= 0) {
    stopWithError("Product price must be greater than 0.");
}

if ($stock < 0) {
    stopWithError("Stock cannot be negative.");
}

if (!in_array($condition_type, ['new', 'used', 'refurbished'], true)) {
    stopWithError("Invalid product condition.");
}

if (!in_array($status, ['available', 'out_of_stock', 'inactive'], true)) {
    stopWithError("Invalid product status.");
}

if ($sale_price !== null && ($sale_price <= 0 || $sale_price >= $price)) {
    stopWithError("Sale price must be greater than 0 and lower than regular price.");
}

/* =========================================
   CHECK PRODUCT EXISTS
========================================= */

$check_product = mysqli_prepare(
    $conn,
    "SELECT id FROM products WHERE id = ? LIMIT 1"
);

mysqli_stmt_bind_param($check_product, "i", $product_id);
mysqli_stmt_execute($check_product);

$existing_product = mysqli_fetch_assoc(
    mysqli_stmt_get_result($check_product)
);

mysqli_stmt_close($check_product);

if (!$existing_product) {
    stopWithError("Product not found.");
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

mysqli_stmt_bind_param($category_check, "i", $category_id);
mysqli_stmt_execute($category_check);

$category_exists = mysqli_num_rows(
    mysqli_stmt_get_result($category_check)
) > 0;

mysqli_stmt_close($category_check);

if (!$category_exists) {
    stopWithError("Selected category does not exist or is inactive.");
}

/* =========================================
   VERIFY BRAND
========================================= */

if ($brand_id !== null) {

    if ($brand_id <= 0) {
        stopWithError("Invalid brand selected.");
    }

    $brand_check = mysqli_prepare(
        $conn,
        "SELECT id FROM brands
         WHERE id = ? AND status = 'active'
         LIMIT 1"
    );

    mysqli_stmt_bind_param($brand_check, "i", $brand_id);
    mysqli_stmt_execute($brand_check);

    $brand_exists = mysqli_num_rows(
        mysqli_stmt_get_result($brand_check)
    ) > 0;

    mysqli_stmt_close($brand_check);

    if (!$brand_exists) {
        stopWithError("Selected brand does not exist or is inactive.");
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
        "SELECT id FROM products
         WHERE slug = ? AND id != ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($slug_check, "si", $slug, $product_id);
    mysqli_stmt_execute($slug_check);

    $slug_exists = mysqli_num_rows(
        mysqli_stmt_get_result($slug_check)
    ) > 0;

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
        "SELECT id FROM products
         WHERE sku = ? AND id != ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($sku_check, "si", $sku, $product_id);
    mysqli_stmt_execute($sku_check);

    $sku_exists = mysqli_num_rows(
        mysqli_stmt_get_result($sku_check)
    ) > 0;

    mysqli_stmt_close($sku_check);

    if ($sku_exists) {
        stopWithError("This SKU already exists.");
    }
}

/* =========================================
   GET EXISTING PRODUCT IMAGES
========================================= */

$image_stmt = mysqli_prepare(
    $conn,
    "SELECT id, image, is_primary
     FROM product_images
     WHERE product_id = ?
     ORDER BY is_primary DESC, id ASC"
);

mysqli_stmt_bind_param($image_stmt, "i", $product_id);
mysqli_stmt_execute($image_stmt);

$image_result = mysqli_stmt_get_result($image_stmt);

$existing_images = [];

while ($row = mysqli_fetch_assoc($image_result)) {
    $existing_images[] = $row;
}

mysqli_stmt_close($image_stmt);

/* =========================================
   VALIDATE REMOVED IMAGE IDS
========================================= */

$remove_ids = $_POST['remove_image_ids'] ?? [];

if (!is_array($remove_ids)) {
    stopWithError("Invalid image removal request.");
}

$remove_ids = array_values(array_unique(array_filter(
    array_map('intval', $remove_ids),
    function ($id) {
        return $id > 0;
    }
)));

$existing_image_ids = array_column($existing_images, 'id');

foreach ($remove_ids as $remove_id) {

    if (!in_array($remove_id, $existing_image_ids, true)) {
        stopWithError("Invalid image selected for removal.");
    }
}

/* =========================================
   SEPARATE KEPT AND REMOVED IMAGES
========================================= */

$kept_images = [];
$removed_images = [];

foreach ($existing_images as $image) {

    if (in_array((int)$image['id'], $remove_ids, true)) {
        $removed_images[] = $image;
    } else {
        $kept_images[] = $image;
    }
}

/* =========================================
   IMAGE UPLOAD VALIDATION
========================================= */

$allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];

$allowed_mime_types = [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png'  => ['png'],
    'image/webp' => ['webp']
];

if (!class_exists('finfo')) {
    stopWithError("PHP Fileinfo extension is not enabled.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);

/* =========================================
   VALIDATE PRIMARY IMAGE
========================================= */

$primary_image = null;

if (
    isset($_FILES['product_image']) &&
    $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE
) {

    if ($_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
        stopWithError("Primary image upload failed.");
    }

    $tmp_name = $_FILES['product_image']['tmp_name'];
    $file_size = (int)$_FILES['product_image']['size'];

    $extension = strtolower(
        pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowed_extensions, true)) {
        stopWithError("Only JPG, JPEG, PNG and WebP images are allowed.");
    }

    if ($file_size <= 0 || $file_size > 5 * 1024 * 1024) {
        stopWithError("Primary image must be smaller than 5 MB.");
    }

    $mime = $finfo->file($tmp_name);

    if (
        !isset($allowed_mime_types[$mime]) ||
        !in_array($extension, $allowed_mime_types[$mime], true)
    ) {
        stopWithError("Invalid primary image.");
    }

    $primary_image = [
        'tmp_name' => $tmp_name,
        'image_name' => 'product_' . bin2hex(random_bytes(12)) . '.' . $extension
    ];
}

/* =========================================
   VALIDATE NEW GALLERY IMAGES
========================================= */

$new_gallery_images = [];

if (
    isset($_FILES['product_images']['name']) &&
    is_array($_FILES['product_images']['name'])
) {

    $gallery_count = count($_FILES['product_images']['name']);

    for ($i = 0; $i < $gallery_count; $i++) {

        $error = $_FILES['product_images']['error'][$i];

        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            stopWithError("One of the gallery images could not be uploaded.");
        }

        $tmp_name = $_FILES['product_images']['tmp_name'][$i];
        $file_size = (int)$_FILES['product_images']['size'][$i];

        $extension = strtolower(
            pathinfo($_FILES['product_images']['name'][$i], PATHINFO_EXTENSION)
        );

        if (!in_array($extension, $allowed_extensions, true)) {
            stopWithError("Only JPG, JPEG, PNG and WebP images are allowed.");
        }

        if ($file_size <= 0 || $file_size > 5 * 1024 * 1024) {
            stopWithError("Each gallery image must be smaller than 5 MB.");
        }

        $mime = $finfo->file($tmp_name);

        if (
            !isset($allowed_mime_types[$mime]) ||
            !in_array($extension, $allowed_mime_types[$mime], true)
        ) {
            stopWithError("Invalid gallery image detected.");
        }

        $new_gallery_images[] = [
            'tmp_name' => $tmp_name,
            'image_name' => 'product_' . bin2hex(random_bytes(12)) . '.' . $extension
        ];
    }
}

/* =========================================
   CHECK TOTAL IMAGE COUNT
========================================= */

$final_image_count =
    count($kept_images) +
    count($new_gallery_images);

/*
 * If a new primary image is selected and there are
 * no remaining old images, it adds one image.
 *
 * Otherwise, it replaces the existing primary.
 */

if ($primary_image !== null && count($kept_images) === 0) {
    $final_image_count++;
}

if ($final_image_count > 10) {
    stopWithError(
        "Maximum 10 images are allowed per product. " .
        "After your changes, the product would have " .
        $final_image_count . " images."
    );
}

if ($final_image_count === 0) {
    stopWithError("Please keep or select at least one product image.");
}

/* =========================================
   UPLOAD DIRECTORY
========================================= */

$upload_directory = __DIR__ . "/../../uploads/products/";

if (!is_dir($upload_directory)) {

    if (!mkdir($upload_directory, 0755, true)) {
        stopWithError("Could not create product upload directory.");
    }
}

if (!is_writable($upload_directory)) {
    stopWithError("Product upload directory is not writable.");
}

/* =========================================
   TRACK UPLOADED AND OLD FILES
========================================= */

$uploaded_paths = [];
$files_to_delete = [];

/* Add removed image files to cleanup list */
foreach ($removed_images as $image) {
    $files_to_delete[] = $image['image'];
}

/* =========================================
   TRANSACTION
========================================= */

mysqli_begin_transaction($conn);

try {

    /* =====================================
       UPDATE PRODUCT DETAILS
    ====================================== */

    $update_sql = "
        UPDATE products
        SET
            category_id = ?,
            brand_id = ?,
            name = ?,
            slug = ?,
            sku = ?,
            description = ?,
            price = ?,
            sale_price = ?,
            stock = ?,
            condition_type = ?,
            warranty = ?,
            status = ?,
            featured = ?
        WHERE id = ?
    ";

    $update_stmt = mysqli_prepare($conn, $update_sql);

    if (!$update_stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $update_stmt,
        "iissssddisssii",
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
        $featured,
        $product_id
    );

    if (!mysqli_stmt_execute($update_stmt)) {
        throw new Exception(mysqli_stmt_error($update_stmt));
    }

    mysqli_stmt_close($update_stmt);

    $delete_specs_stmt = mysqli_prepare(
        $conn,
        "DELETE FROM product_specs WHERE product_id = ?"
    );

    if (!$delete_specs_stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($delete_specs_stmt, "i", $product_id);
    if (!mysqli_stmt_execute($delete_specs_stmt)) {
        throw new Exception(mysqli_stmt_error($delete_specs_stmt));
    }
    mysqli_stmt_close($delete_specs_stmt);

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
       DELETE SELECTED IMAGE ROWS
    ====================================== */

    if (!empty($remove_ids)) {

        $delete_image_stmt = mysqli_prepare(
            $conn,
            "DELETE FROM product_images
             WHERE id = ? AND product_id = ?"
        );

        if (!$delete_image_stmt) {
            throw new Exception(mysqli_error($conn));
        }

        foreach ($remove_ids as $remove_id) {

            mysqli_stmt_bind_param(
                $delete_image_stmt,
                "ii",
                $remove_id,
                $product_id
            );

            if (!mysqli_stmt_execute($delete_image_stmt)) {
                throw new Exception(mysqli_stmt_error($delete_image_stmt));
            }
        }

        mysqli_stmt_close($delete_image_stmt);
    }

    /* =====================================
       DECIDE WHICH IMAGE WILL BE PRIMARY
    ====================================== */

    $primary_target_id = null;
    $old_primary_file = null;

    if (!empty($kept_images)) {

        /*
         * Keep the old primary if it was not removed.
         * Otherwise promote the first remaining image.
         */

        foreach ($kept_images as $image) {

            if ((int)$image['is_primary'] === 1) {
                $primary_target_id = (int)$image['id'];
                break;
            }
        }

        if ($primary_target_id === null) {
            $primary_target_id = (int)$kept_images[0]['id'];
        }
    }

    /* =====================================
       REPLACE PRIMARY IMAGE IF SELECTED
    ====================================== */

    if ($primary_image !== null) {

        $new_path = $upload_directory . $primary_image['image_name'];

        if (!move_uploaded_file($primary_image['tmp_name'], $new_path)) {
            throw new Exception("New primary image could not be uploaded.");
        }

        $uploaded_paths[] = $new_path;

        if ($primary_target_id !== null) {

            /*
             * Replace the image in the selected primary row.
             * The previous file will be deleted after commit.
             */

            $old_file_stmt = mysqli_prepare(
                $conn,
                "SELECT image FROM product_images
                 WHERE id = ? AND product_id = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $old_file_stmt,
                "ii",
                $primary_target_id,
                $product_id
            );

            mysqli_stmt_execute($old_file_stmt);

            $old_file_data = mysqli_fetch_assoc(
                mysqli_stmt_get_result($old_file_stmt)
            );

            mysqli_stmt_close($old_file_stmt);

            if ($old_file_data) {
                $files_to_delete[] = $old_file_data['image'];
            }

            $replace_stmt = mysqli_prepare(
                $conn,
                "UPDATE product_images
                 SET image = ?, is_primary = 1
                 WHERE id = ? AND product_id = ?"
            );

            mysqli_stmt_bind_param(
                $replace_stmt,
                "sii",
                $primary_image['image_name'],
                $primary_target_id,
                $product_id
            );

            if (!mysqli_stmt_execute($replace_stmt)) {
                throw new Exception(mysqli_stmt_error($replace_stmt));
            }

            mysqli_stmt_close($replace_stmt);

        } else {

            /* No remaining image: insert a new primary */

            $insert_primary = mysqli_prepare(
                $conn,
                "INSERT INTO product_images
                 (product_id, image, is_primary)
                 VALUES (?, ?, 1)"
            );

            mysqli_stmt_bind_param(
                $insert_primary,
                "is",
                $product_id,
                $primary_image['image_name']
            );

            if (!mysqli_stmt_execute($insert_primary)) {
                throw new Exception(mysqli_stmt_error($insert_primary));
            }

            mysqli_stmt_close($insert_primary);

        }

    } elseif ($primary_target_id !== null) {

        /*
         * No new primary selected.
         * Promote an existing image if the old primary was removed.
         */

        $promote_stmt = mysqli_prepare(
            $conn,
            "UPDATE product_images
             SET is_primary = CASE WHEN id = ? THEN 1 ELSE 0 END
             WHERE product_id = ?"
        );

        mysqli_stmt_bind_param(
            $promote_stmt,
            "ii",
            $primary_target_id,
            $product_id
        );

        if (!mysqli_stmt_execute($promote_stmt)) {
            throw new Exception(mysqli_stmt_error($promote_stmt));
        }

        mysqli_stmt_close($promote_stmt);
    }

    /* =====================================
       ADD NEW GALLERY IMAGES
    ====================================== */

    if (!empty($new_gallery_images)) {

        $gallery_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO product_images
             (product_id, image, is_primary)
             VALUES (?, ?, ?)"
        );

        if (!$gallery_stmt) {
            throw new Exception(mysqli_error($conn));
        }

        /*
         * If no old image remains and no new primary was selected,
         * the first new gallery image becomes primary automatically.
         */

        $make_first_gallery_primary =
            ($primary_target_id === null && $primary_image === null);

        foreach ($new_gallery_images as $index => $image) {

            $image_path = $upload_directory . $image['image_name'];

            if (!move_uploaded_file($image['tmp_name'], $image_path)) {
                throw new Exception("Gallery image could not be uploaded.");
            }

            $uploaded_paths[] = $image_path;

            $is_primary = (
                $make_first_gallery_primary && $index === 0
            ) ? 1 : 0;

            mysqli_stmt_bind_param(
                $gallery_stmt,
                "isi",
                $product_id,
                $image['image_name'],
                $is_primary
            );

            if (!mysqli_stmt_execute($gallery_stmt)) {
                throw new Exception(mysqli_stmt_error($gallery_stmt));
            }
        }

        mysqli_stmt_close($gallery_stmt);
    }

    /* =====================================
       VERIFY EXACTLY ONE PRIMARY IMAGE
    ====================================== */

    $verify_stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM product_images
         WHERE product_id = ? AND is_primary = 1"
    );

    mysqli_stmt_bind_param($verify_stmt, "i", $product_id);
    mysqli_stmt_execute($verify_stmt);

    $verify_data = mysqli_fetch_assoc(
        mysqli_stmt_get_result($verify_stmt)
    );

    mysqli_stmt_close($verify_stmt);

    if ((int)$verify_data['total'] !== 1) {
        throw new Exception("Product must have exactly one primary image.");
    }

    /* =====================================
       VERIFY FINAL IMAGE COUNT
    ====================================== */

    $final_count_stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM product_images
         WHERE product_id = ?"
    );

    mysqli_stmt_bind_param($final_count_stmt, "i", $product_id);
    mysqli_stmt_execute($final_count_stmt);

    $final_count_data = mysqli_fetch_assoc(
        mysqli_stmt_get_result($final_count_stmt)
    );

    mysqli_stmt_close($final_count_stmt);

    if ((int)$final_count_data['total'] > 10) {
        throw new Exception("Maximum 10 product images are allowed.");
    }

    /* =====================================
       COMMIT
    ====================================== */

    mysqli_commit($conn);

    /*
     * Delete old files only after database commit.
     */

    foreach (array_unique($files_to_delete) as $old_file) {

        $old_path = $upload_directory . basename($old_file);

        if (is_file($old_path)) {
            @unlink($old_path);
        }
    }

    header(
        "Location: index.php?success=" .
        urlencode("Product and images updated successfully.")
    );

    exit();

} catch (Throwable $e) {

    mysqli_rollback($conn);

    /* Remove newly uploaded files if transaction fails */

    foreach ($uploaded_paths as $path) {

        if (is_file($path)) {
            @unlink($path);
        }
    }

    error_log("Edit Product Error: " . $e->getMessage());

    http_response_code(500);

    echo "Product update failed: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');

    exit();
}

?>