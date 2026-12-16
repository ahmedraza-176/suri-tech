<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Brand - E-Commerce Store</title>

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

                <h1>Add Brand</h1>

                <p>
                    Create a new product brand.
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
             BRAND FORM
        ========================================== -->

        <div class="admin-card">

            <form
                action="add-process.php"
                method="POST"
                enctype="multipart/form-data"
            >


                <div class="form-section">


                    <div class="form-section-title">

                        <h2>
                            Brand Information
                        </h2>

                        <p>
                            Enter the brand details.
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
                                placeholder="Example: Lenovo"
                                required
                            >

                        </div>


                        <!-- =================================
                             BRAND LOGO
                        ================================== -->

                        <div class="form-group">

                            <label for="logo">

                                Brand Logo

                            </label>


                            <input
                                type="file"
                                id="logo"
                                name="logo"
                                accept="image/jpeg,image/png,image/webp"
                            >


                            <small>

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

                                <option value="active">
                                    Active
                                </option>

                                <option value="inactive">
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
                        name="add_brand"
                        class="btn btn-primary"
                    >
                        Add Brand
                    </button>


                </div>


            </form>

        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


</body>

</html>