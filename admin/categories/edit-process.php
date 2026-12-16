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

$category_id = intval($_POST['category_id'] ?? 0);

$name = trim($_POST['name'] ?? '');

$description = trim($_POST['description'] ?? '');

$status = $_POST['status'] ?? 'active';


/* =========================================
   VALIDATE CATEGORY ID
========================================= */

if ($category_id <= 0) {

    header("Location: index.php?error=Invalid+category+ID");
    exit();

}


/* =========================================
   VALIDATE NAME
========================================= */

if ($name === '') {

    header(
        "Location: edit.php?id=" . $category_id .
        "&error=Category+name+is+required"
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
   CHECK CATEGORY EXISTS
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        image,
        slug
     FROM categories
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "i",
    $category_id
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);

$existing_category = mysqli_fetch_assoc($check_result);

mysqli_stmt_close($check_stmt);


if (!$existing_category) {

    header("Location: index.php?error=Category+not+found");
    exit();

}


/* =========================================
   CREATE NEW SLUG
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
        "Location: edit.php?id=" . $category_id .
        "&error=Invalid+category+name"
    );

    exit();

}


/* =========================================
   CHECK DUPLICATE SLUG
========================================= */

$slug_stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM categories
     WHERE slug = ?
     AND id != ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $slug_stmt,
    "si",
    $slug,
    $category_id
);

mysqli_stmt_execute($slug_stmt);

$slug_result = mysqli_stmt_get_result($slug_stmt);

if (mysqli_num_rows($slug_result) > 0) {

    mysqli_stmt_close($slug_stmt);

    header(
        "Location: edit.php?id=" . $category_id .
        "&error=Another+category+with+this+name+already+exists"
    );

    exit();

}

mysqli_stmt_close($slug_stmt);


/* =========================================
   IMAGE VARIABLES
========================================= */

$new_image_name = $existing_category['image'];

$uploaded_file = null;

$old_image_name = $existing_category['image'];


/* =========================================
   NEW IMAGE UPLOAD
========================================= */

if (
    isset($_FILES['category_image']) &&
    $_FILES['category_image']['error'] !== UPLOAD_ERR_NO_FILE
) {


    /* Check upload error */

    if ($_FILES['category_image']['error'] !== UPLOAD_ERR_OK) {

        header(
            "Location: edit.php?id=" . $category_id .
            "&error=Image+upload+failed"
        );

        exit();

    }


    /* Maximum 5 MB */

    if ($_FILES['category_image']['size'] > 5 * 1024 * 1024) {

        header(
            "Location: edit.php?id=" . $category_id .
            "&error=Image+must+be+less+than+5MB"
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


    $original_name = $_FILES['category_image']['name'];

    $extension = strtolower(
        pathinfo(
            $original_name,
            PATHINFO_EXTENSION
        )
    );


    if (!in_array($extension, $allowed_extensions, true)) {

        header(
            "Location: edit.php?id=" . $category_id .
            "&error=Only+JPG,+PNG+and+WebP+images+are+allowed"
        );

        exit();

    }


    /* Check actual image */

    $image_info = getimagesize(
        $_FILES['category_image']['tmp_name']
    );


    if ($image_info === false) {

        header(
            "Location: edit.php?id=" . $category_id .
            "&error=Invalid+image+file"
        );

        exit();

    }


    /* Upload directory */

    $upload_directory = "../../uploads/categories/";


    if (!is_dir($upload_directory)) {

        if (!mkdir($upload_directory, 0755, true)) {

            header(
                "Location: edit.php?id=" . $category_id .
                "&error=Unable+to+create+upload+folder"
            );

            exit();

        }

    }


    /* Generate unique image name */

    $new_image_name =
        'category_' .
        time() .
        '_' .
        bin2hex(random_bytes(5)) .
        '.' .
        $extension;


    $uploaded_file =
        $upload_directory . $new_image_name;


    /* Move uploaded image */

    if (
        !move_uploaded_file(
            $_FILES['category_image']['tmp_name'],
            $uploaded_file
        )
    ) {

        header(
            "Location: edit.php?id=" . $category_id .
            "&error=Unable+to+save+image"
        );

        exit();

    }

}


/* =========================================
   UPDATE CATEGORY
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "UPDATE categories
     SET
        name = ?,
        slug = ?,
        description = ?,
        image = ?,
        status = ?
     WHERE id = ?"
);


if (!$stmt) {

    if ($uploaded_file && file_exists($uploaded_file)) {
        unlink($uploaded_file);
    }

    header(
        "Location: edit.php?id=" . $category_id .
        "&error=Database+error"
    );

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "sssssi",
    $name,
    $slug,
    $description,
    $new_image_name,
    $status,
    $category_id
);


/* =========================================
   EXECUTE UPDATE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);


    /* =====================================
       DELETE OLD IMAGE
    ====================================== */

    if (
        $uploaded_file &&
        !empty($old_image_name)
    ) {

        $old_image_path =
            "../../uploads/categories/" .
            $old_image_name;


        if (
            file_exists($old_image_path) &&
            is_file($old_image_path)
        ) {

            unlink($old_image_path);

        }

    }


    header(
        "Location: index.php?success=Category+updated+successfully"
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
    "Location: edit.php?id=" . $category_id .
    "&error=Failed+to+update+category"
);

exit();

?>