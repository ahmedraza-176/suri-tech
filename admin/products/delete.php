<?php
require_once __DIR__ . '/../auth/admin-guard.php';


if (session_status() === PHP_SESSION_NONE) {
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

$returnView = ($_GET['view'] ?? '') === 'archived'
    ? 'archived'
    : 'active';

$returnUrl = $returnView === 'archived'
    ? 'index.php?view=archived&'
    : 'index.php?';

/* GET PRODUCT ID */

$product_id = (int)($_GET['id'] ?? 0);

if ($product_id <= 0) {
    header("Location: {$returnUrl}error=Invalid+product+ID");
    exit();
}

/* GET PRODUCT */

try {

    $stmt = $conn->prepare(
        "SELECT id, name FROM products WHERE id = ? LIMIT 1"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log("Product fetch: " . $e->getMessage());

    header("Location: {$returnUrl}error=Database+error");
    exit();
}

if (!$product) {
    header("Location: {$returnUrl}error=Product+not+found");
    exit();
}

/* GET IMAGE RECORDS */

$images = [];

try {

    $stmt = $conn->prepare(
        "SELECT image FROM product_images WHERE product_id = ?"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $images[] = $row['image'];
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    error_log("Product images: " . $e->getMessage());

    header("Location: {$returnUrl}error=Could+not+load+images");
    exit();
}

/* PERMANENT DELETE */

try {

    $stmt = $conn->prepare(
        "DELETE FROM products WHERE id = ? LIMIT 1"
    );

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $deleted = $stmt->affected_rows > 0;

    $stmt->close();

    if (!$deleted) {
        header("Location: {$returnUrl}error=Product+was+not+deleted");
        exit();
    }

} catch (mysqli_sql_exception $e) {

    error_log("Product delete [{$e->getCode()}]: " . $e->getMessage());

    /* FOREIGN KEY: ARCHIVE INSTEAD */

    if ((int)$e->getCode() === 1451) {

        try {

            $archive = $conn->prepare(
                "UPDATE products
                 SET status = 'inactive',
                     featured = 0
                 WHERE id = ?
                 LIMIT 1"
            );

            $archive->bind_param("i", $product_id);
            $archive->execute();

            $archive->close();

            header(
                "Location: {$returnUrl}success=Product+archived+because+it+has+linked+records"
            );

            exit();

        } catch (mysqli_sql_exception $archiveError) {

            error_log("Product archive: " . $archiveError->getMessage());
        }
    }

    header("Location: {$returnUrl}error=Product+could+not+be+deleted");
    exit();
}

/* DELETE IMAGE FILES AFTER SUCCESSFUL DELETE */

$uploadDirectory = realpath(__DIR__ . "/../../uploads/products/");

if ($uploadDirectory !== false) {

    foreach ($images as $image) {

        $imageName = basename(str_replace('\\', '/', $image));

        if ($imageName === '') {
            continue;
        }

        $imagePath = $uploadDirectory . DIRECTORY_SEPARATOR . $imageName;

        if (is_file($imagePath)) {
            if (!unlink($imagePath)) {
                error_log("Image deletion failed: " . $imagePath);
            }
        }
    }
}

/* REDIRECT */

header("Location: {$returnUrl}success=Product+deleted+successfully");
exit();

?>
