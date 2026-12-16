<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET BRAND ID
========================================= */

$brand_id = intval($_GET['id'] ?? 0);

if ($brand_id <= 0) {

    header("Location: index.php?error=Invalid+brand+ID");
    exit();

}


/* =========================================
   FETCH BRAND
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        name,
        slug,
        logo,
        status
     FROM brands
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $brand_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$brand = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   BRAND NOT FOUND
========================================= */

if (!$brand) {

    header("Location: index.php?error=Brand+not+found");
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

    <title>Edit Brand - E-Commerce Store</title>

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

                <h1>Edit Brand</h1>

                <p>
                    Update brand information.
                </p>

            </div>


            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Brands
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
             BRAND FORM
        ========================================== -->

        <div class="admin-card">

            <form
                action="edit-process.php"
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- Hidden Brand ID -->

                <input
                    type="hidden"
                    name="brand_id"
                    value="<?php echo $brand['id']; ?>"
                >


                <div class="form-section">


                    <div class="form-section-title">

                        <h2>
                            Brand Information
                        </h2>

                        <p>
                            Update the brand details.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- =================================
                             BRAND NAME
                        ================================== -->

                        <div class="form-group full-width">

                            <label for="name">

                                Brand Name

                                <span>*</span>

                            </label>


                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="<?php echo htmlspecialchars($brand['name']); ?>"
                                placeholder="Example: Lenovo"
                                required
                            >

                        </div>


                        <!-- =================================
                             CURRENT LOGO
                        ================================== -->

                        <div class="form-group">

                            <label>
                                Current Logo
                            </label>


                            <?php if (!empty($brand['logo'])): ?>

                                <div class="current-image-box">

                                    <img
                                        src="../../uploads/brands/<?php echo htmlspecialchars($brand['logo']); ?>"
                                        alt="<?php echo htmlspecialchars($brand['name']); ?>"
                                        class="current-category-image"
                                    >

                                </div>

                            <?php else: ?>

                                <div class="image-placeholder">

                                    No Logo

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- =================================
                             NEW LOGO
                        ================================== -->

                        <div class="form-group">

                            <label for="logo">

                                Replace Logo

                            </label>


                            <input
                                type="file"
                                id="logo"
                                name="logo"
                                accept="image/jpeg,image/png,image/webp"
                            >


                            <small>

                                Leave empty to keep the current logo.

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
                                    echo $brand['status'] === 'active'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Active
                                </option>


                                <option
                                    value="inactive"
                                    <?php
                                    echo $brand['status'] === 'inactive'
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
                        name="update_brand"
                        class="btn btn-primary"
                    >
                        Update Brand
                    </button>


                </div>


            </form>

        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


</body>

</html>