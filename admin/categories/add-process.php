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

$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$status = $_POST['status'] ?? 'active';


/* =========================================
   VALIDATE DATA
========================================= */

if ($name === '') {

    header("Location: add.php?error=Category+name+is+required");
    exit();

}


if (!in_array($status, ['active', 'inactive'], true)) {

    $status = 'active';

}


/* =========================================
   CREATE SLUG
========================================= */

$slug = strtolower($name);

$slug = preg_replace('/[^a-z0-9]+/', '-', $slug);

$slug = trim($slug, '-');


if ($slug === '') {

    header("Location: add.php?error=Invalid+category+name");
    exit();

}


/* =========================================
   CHECK DUPLICATE SLUG
========================================= */

$check_stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM categories WHERE slug = ? LIMIT 1"
);

mysqli_stmt_bind_param(
    $check_stmt,
    "s",
    $slug
);

mysqli_stmt_execute($check_stmt);

$check_result = mysqli_stmt_get_result($check_stmt);


if (mysqli_num_rows($check_result) > 0) {

    mysqli_stmt_close($check_stmt);

    header(
        "Location: add.php?error=Category+already+exists"
    );

    exit();

}

mysqli_stmt_close($check_stmt);


/* =========================================
   IMAGE VARIABLES
========================================= */

$image_name = null;
$uploaded_file = null;


/* =========================================
   IMAGE UPLOAD
========================================= */

if (
    isset($_FILES['category_image']) &&
    $_FILES['category_image']['error'] !== UPLOAD_ERR_NO_FILE
) {


    if ($_FILES['category_image']['error'] !== UPLOAD_ERR_OK) {

        header(
            "Location: add.php?error=Image+upload+failed"
        );

        exit();

    }


    /* Maximum 5 MB */

    if ($_FILES['category_image']['size'] > 5 * 1024 * 1024) {

        header(
            "Location: add.php?error=Image+must+be+less+than+5MB"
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
        pathinfo($original_name, PATHINFO_EXTENSION)
    );


    if (!in_array($extension, $allowed_extensions, true)) {

        header(
            "Location: add.php?error=Only+JPG,+PNG+and+WebP+images+are+allowed"
        );

        exit();

    }


    /* Check actual image */

    $image_info = getimagesize(
        $_FILES['category_image']['tmp_name']
    );


    if ($image_info === false) {

        header(
            "Location: add.php?error=Invalid+image+file"
        );

        exit();

    }


    /* Upload directory */

    $upload_directory = "../../uploads/categories/";


    if (!is_dir($upload_directory)) {

        if (!mkdir($upload_directory, 0755, true)) {

            header(
                "Location: add.php?error=Unable+to+create+upload+folder"
            );

            exit();

        }

    }


    /* Unique file name */

    $image_name =
        'category_' .
        time() .
        '_' .
        bin2hex(random_bytes(5)) .
        '.' .
        $extension;


    $uploaded_file =
        $upload_directory . $image_name;


    /* Move image */

    if (
        !move_uploaded_file(
            $_FILES['category_image']['tmp_name'],
            $uploaded_file
        )
    ) {

        header(
            "Location: add.php?error=Unable+to+save+image"
        );

        exit();

    }

}


/* =========================================
   INSERT CATEGORY
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO categories
    (
        name,
        slug,
        description,
        image,
        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?
    )"
);


if (!$stmt) {

    if ($uploaded_file && file_exists($uploaded_file)) {
        unlink($uploaded_file);
    }

    header(
        "Location: add.php?error=Database+error"
    );

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "sssss",
    $name,
    $slug,
    $description,
    $image_name,
    $status
);


/* =========================================
   EXECUTE
========================================= */

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header(
        "Location: index.php?success=Category+added+successfully"
    );

    exit();

}


/* =========================================
   INSERT FAILED
========================================= */

if ($uploaded_file && file_exists($uploaded_file)) {

    unlink($uploaded_file);

}


mysqli_stmt_close($stmt);


header(
    "Location: add.php?error=Failed+to+add+category"
);

exit();

?>