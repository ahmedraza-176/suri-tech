<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET CATEGORY ID
========================================= */

$category_id = intval($_GET['id'] ?? 0);

if ($category_id <= 0) {

    header("Location: index.php?error=Invalid+category+ID");
    exit();

}


/* =========================================
   FETCH CATEGORY
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        name,
        slug,
        description,
        image,
        status
     FROM categories
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $category_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$category = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   CATEGORY NOT FOUND
========================================= */

if (!$category) {

    header("Location: index.php?error=Category+not+found");
    exit();

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Edit Category - E-Commerce Store</title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css?v=20261203"
    >

</head>

<body>

<?php include "../partials/menu.php"; ?>


<main class="admin-main">

    <div class="page-content">


        <!-- =========================================
             PAGE HEADER
        ========================================== -->

        <div class="page-header">

            <div>

                <h1>Edit Category</h1>

                <p>
                    Update category information.
                </p>

            </div>


            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Categories
            </a>

        </div>


        <!-- =========================================
             ERROR MESSAGE
        ========================================== -->

        <?php if (isset($_GET['error'])): ?>

            <div class="alert alert-error">

                <?php
                echo htmlspecialchars($_GET['error']);
                ?>

            </div>

        <?php endif; ?>


        <!-- =========================================
             CATEGORY FORM
        ========================================== -->

        <div class="admin-card">

            <form
                action="edit-process.php"
                method="POST"
                enctype="multipart/form-data"
            >

                <!-- Hidden Category ID -->

                <input
                    type="hidden"
                    name="category_id"
                    value="<?php echo $category['id']; ?>"
                >


                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Category Information
                        </h2>

                        <p>
                            Update the category details.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- =================================
                             CATEGORY NAME
                        ================================== -->

                        <div class="form-group full-width">

                            <label for="name">

                                Category Name

                                <span>*</span>

                            </label>


                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="<?php echo htmlspecialchars($category['name']); ?>"
                                placeholder="Example: Laptops"
                                required
                            >

                        </div>


                        <!-- =================================
                             DESCRIPTION
                        ================================== -->

                        <div class="form-group full-width">

                            <label for="description">

                                Description

                            </label>


                            <textarea
                                id="description"
                                name="description"
                                rows="6"
                                placeholder="Enter category description..."
                            ><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>

                        </div>


                        <!-- =================================
                             CURRENT IMAGE
                        ================================== -->

                        <div class="form-group">

                            <label>

                                Current Image

                            </label>


                            <?php if (!empty($category['image'])): ?>

                                <div class="current-image-box">

                                    <img
                                        src="../../uploads/categories/<?php echo htmlspecialchars($category['image']); ?>"
                                        alt="<?php echo htmlspecialchars($category['name']); ?>"
                                        class="current-category-image"
                                    >

                                </div>

                            <?php else: ?>

                                <div class="image-placeholder">

                                    No Image

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- =================================
                             NEW IMAGE
                        ================================== -->

                        <div class="form-group">

                            <label for="category_image">

                                Replace Image

                            </label>


                            <input
                                type="file"
                                id="category_image"
                                name="category_image"
                                accept="image/jpeg,image/png,image/webp"
                            >


                            <small>

                                Leave empty to keep the current image.

                                JPG, PNG or WebP.
                                Maximum size 5 MB.

                            </small>

                        </div>


                        <!-- =================================
                             STATUS
                        ================================== -->

                        <div class="form-group">

                            <label for="status">

                                Status

                            </label>


                            <select
                                id="status"
                                name="status"
                            >

                                <option
                                    value="active"
                                    <?php
                                    echo $category['status'] === 'active'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Active
                                </option>


                                <option
                                    value="inactive"
                                    <?php
                                    echo $category['status'] === 'inactive'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Inactive
                                </option>

                            </select>

                        </div>


                    </div>

                </div>


                <!-- =========================================
                     FORM ACTIONS
                ========================================== -->

                <div class="form-actions">

                    <a
                        href="index.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="update_category"
                        class="btn btn-primary"
                    >
                        Update Category
                    </button>

                </div>


            </form>

        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


</body>

</html>