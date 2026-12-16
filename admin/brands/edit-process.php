<?php
require_once __DIR__ . '/../auth/admin-guard.php';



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

$brand_id = intval($_POST['brand_id'] ?? 0);

$name = trim($_POST['name'] ?? '');

$status = $_POST['status'] ?? 'active';


/* =========================================
   VALIDATE BRAND ID
========================================= */

if ($brand_id <= 0) {

    header("Location: index.php?error=Invalid+brand+ID");
    exit();

}


/* =========================================
   VALIDATE NAME
========================================= */

if ($name === '') {

    header(
        "Location: edit.php?id=" . $brand_id .
        "&error=Brand+name+is+required"
    );

    exit();

}


/* =========================================
   VALIDATE STATUS
========================================= */

if (!in_array($status, ['active', 'inactive'], true)) {

    $status = 'active';

}


/* =========================================
   CHECK BRAND EXISTS
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        logo,
        slug
     FROM brands
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "i",
    $brand_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$existing_brand = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if (!$existing_brand) {

    header("Location: index.php?error=Brand+not+found");
    exit();

}


/* =========================================
   CREATE SLUG
========================================= */

$slug = strtolower($name);

$slug = preg_replace(
    '/[^a-z0-9]+/',
    '-',
    $slug
);

$slug = trim($slug, '-');


if ($slug === '') {

    header(
        "Location: edit.php?id=" . $brand_id .
        "&error=Invalid+brand+name"
    );

    exit();

}


/* =========================================
   CHECK DUPLICATE SLUG
========================================= */

$slug_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM brands
     WHERE slug = ?
     AND id != ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $slug_stmt,
    "si",
    $slug,
    $brand_id
);

mysqli_stmt_execute($slug_stmt);

$slug_result = mysqli_stmt_get_result($slug_stmt);


if (mysqli_num_rows($slug_result) > 0) {

    mysqli_stmt_close($slug_stmt);

    header(
        "Location: edit.php?id=" . $brand_id .
        "&error=Another+brand+with+this+name+already+exists"
    );

    exit();

}

mysqli_stmt_close($slug_stmt);


/* =========================================
   LOGO VARIABLES
========================================= */

$new_logo_name = $existing_brand['logo'];

$uploaded_file = null;

$old_logo_name = $existing_brand['logo'];


/* =========================================
   NEW LOGO UPLOAD
========================================= */

if (
    isset($_FILES['logo']) &&
    $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE
) {


    /* Check upload error */

    if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {

        header(
            "Location: edit.php?id=" . $brand_id .
            "&error=Logo+upload+failed"
        );

        exit();

    }


    /* Maximum 5 MB */

    if ($_FILES['logo']['size'] > 5 * 1024 * 1024) {

        header(
            "Location: edit.php?id=" . $brand_id .
            "&error=Logo+must+be+less+than+5MB"
        );

        exit();

    }


    /* Allowed extensions */

    $allowed_extensions = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];


    $original_name = $_FILES['logo']['name'];

    $extension = strtolower(
        pathinfo(
            $original_name,
            PATHINFO_EXTENSION
        )
    );


    if (!in_array($extension, $allowed_extensions, true)) {

        header(
            "Location: edit.php?id=" . $brand_id .
            "&error=Only+JPG,+PNG+and+WebP+logos+are+allowed"
        );

        exit();

    }


    /* Check actual image */

    $image_info = getimagesize(
        $_FILES['logo']['tmp_name']
    );


    if ($image_info === false) {

        header(
            "Location: edit.php?id=" . $brand_id .
            "&error=Invalid+logo+file"
        );

        exit();

    }


    /* Upload directory */

    $upload_directory = "../../uploads/brands/";


    if (!is_dir($upload_directory)) {

        if (!mkdir($upload_directory, 0755, true)) {

            header(
                "Location: edit.php?id=" . $brand_id .
                "&error=Unable+to+create+brands+folder"
            );

            exit();

        }

    }


    /* Generate unique logo name */

    $new_logo_name =
        'brand_' .
        time() .
        '_' .
        bin2hex(random_bytes(5)) .
        '.' .
        $extension;


    $uploaded_file =
        $upload_directory . $new_logo_name;


    /* Move uploaded logo */

    if (
        !move_uploaded_file(
            $_FILES['logo']['tmp_name'],
            $uploaded_file
        )
    ) {

        header(
            "Location: edit.php?id=" . $brand_id .
            "&error=Unable+to+save+logo"
        );

        exit();

    }

}


/* =========================================
   UPDATE BRAND
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE brands
     SET
        name = ?,
        slug = ?,
        logo = ?,
        status = ?
     WHERE id = ?"
);


if (!$stmt) {

    if ($uploaded_file && file_exists($uploaded_file)) {
        unlink($uploaded_file);
    }

    header(
        "Location: edit.php?id=" . $brand_id .
        "&error=Database+error"
    );

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "ssssi",
    $name,
    $slug,
    $new_logo_name,
    $status,
    $brand_id
);


/* =========================================
   EXECUTE UPDATE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);


    /* =====================================
       DELETE OLD LOGO
    ====================================== */

    if (
        $uploaded_file &&
        !empty($old_logo_name)
    ) {

        $old_logo_path =
            "../../uploads/brands/" .
            $old_logo_name;


        if (
            file_exists($old_logo_path) &&
            is_file($old_logo_path)
        ) {

            unlink($old_logo_path);

        }

    }


    header(
        "Location: index.php?success=Brand+updated+successfully"
    );

    exit();

}


/* =========================================
   UPDATE FAILED
========================================= */

if ($uploaded_file && file_exists($uploaded_file)) {

    unlink($uploaded_file);

}


mysqli_stmt_close($stmt);


header(
    "Location: edit.php?id=" . $brand_id .
    "&error=Failed+to+update+brand"
);

exit();

?>