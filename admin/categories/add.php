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

    <title>
        Add Category - E-Commerce Store
    </title>
<link rel="stylesheet" href="/E-commerce-store/admin/assets/css/admin.css?v=20261203">

</head>

<body>


<?php include "../partials/menu.php"; ?>


<main class="admin-main">

    <div class="page-content">


        <!-- =====================================
             PAGE HEADER
        ====================================== -->

        <div class="page-header">

            <div>

                <h1>
                    Add Category
                </h1>

                <p>
                    Create a new product category.
                </p>

            </div>


            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Categories
            </a>

        </div>


        <!-- =====================================
             CATEGORY FORM
        ====================================== -->

        <div class="admin-card">

            <form
                action="add-process.php"
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- =================================
                     CATEGORY INFORMATION
                ================================== -->

                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Category Information
                        </h2>

                        <p>
                            Enter the category details.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- CATEGORY NAME -->

                        <div class="form-group full-width">

                            <label for="name">

                                Category Name

                                <span>*</span>

                            </label>


                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Example: Laptops"
                                required
                            >

                        </div>


                        <!-- DESCRIPTION -->

                        <div class="form-group full-width">

                            <label for="description">

                                Description

                            </label>


                            <textarea
                                id="description"
                                name="description"
                                rows="6"
                                placeholder="Enter category description..."
                            ></textarea>

                        </div>


                        <!-- IMAGE -->

                        <div class="form-group">

                            <label for="category_image">

                                Category Image

                            </label>


                            <input
                                type="file"
                                id="category_image"
                                name="category_image"
                                accept="image/jpeg,image/png,image/webp"
                            >


                            <small>

                                JPG, PNG or WebP.
                                Maximum size 5 MB.

                            </small>

                        </div>


                        <!-- STATUS -->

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


                <!-- =================================
                     FORM BUTTONS
                ================================== -->

                <div class="form-actions">


                    <a
                        href="index.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="add_category"
                        class="btn btn-primary"
                    >

                        Add Category

                    </button>


                </div>


            </form>

        </div>


    </div>

</main>


<?php include "../partials/footer.php"; ?>


</body>

</html>