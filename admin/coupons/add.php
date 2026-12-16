<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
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

    <title>Add Coupon - E-Commerce Store</title>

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

                <h1>Add Coupon</h1>

                <p>
                    Create a new discount coupon.
                </p>

            </div>


            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Coupons
            </a>

        </div>


        <!-- =========================================
             COUPON FORM
        ========================================== -->

        <div class="admin-card">

            <form
                action="add-process.php"
                method="POST"
            >


                <!-- =================================
                     BASIC INFORMATION
                ================================== -->

                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Coupon Information
                        </h2>

                        <p>
                            Enter the basic details of the coupon.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- COUPON CODE -->

                        <div class="form-group">

                            <label for="code">

                                Coupon Code

                                <span>*</span>

                            </label>

                            <input
                                type="text"
                                id="code"
                                name="code"
                                placeholder="e.g. SAVE10"
                                maxlength="50"
                                required
                            >

                            <small>
                                Customers will enter this code at checkout.
                            </small>

                        </div>


                        <!-- DISCOUNT TYPE -->

                        <div class="form-group">

                            <label for="discount_type">

                                Discount Type

                                <span>*</span>

                            </label>

                            <select
                                id="discount_type"
                                name="discount_type"
                                required
                            >

                                <option value="">
                                    Select Discount Type
                                </option>

                                <option value="percentage">
                                    Percentage (%)
                                </option>

                                <option value="fixed">
                                    Fixed Amount (Rs.)
                                </option>

                            </select>

                        </div>


                        <!-- DISCOUNT VALUE -->

                        <div class="form-group">

                            <label for="discount_value">

                                Discount Value

                                <span>*</span>

                            </label>

                            <input
                                type="number"
                                id="discount_value"
                                name="discount_value"
                                placeholder="e.g. 10"
                                min="0"
                                step="0.01"
                                required
                            >

                        </div>


                        <!-- MINIMUM ORDER -->

                        <div class="form-group">

                            <label for="minimum_order">

                                Minimum Order

                            </label>

                            <input
                                type="number"
                                id="minimum_order"
                                name="minimum_order"
                                placeholder="e.g. 5000"
                                min="0"
                                step="0.01"
                                value="0"
                            >

                            <small>
                                Leave 0 if there is no minimum order.
                            </small>

                        </div>


                    </div>

                </div>


                <!-- =================================
                     USAGE SETTINGS
                ================================== -->

                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Usage Settings
                        </h2>

                        <p>
                            Control how often this coupon can be used.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- USAGE LIMIT -->

                        <div class="form-group">

                            <label for="usage_limit">

                                Usage Limit

                            </label>

                            <input
                                type="number"
                                id="usage_limit"
                                name="usage_limit"
                                placeholder="e.g. 100"
                                min="1"
                            >

                            <small>
                                Leave empty for unlimited usage.
                            </small>

                        </div>


                        <!-- STATUS -->

                        <div class="form-group">

                            <label for="status">

                                Status

                                <span>*</span>

                            </label>

                            <select
                                id="status"
                                name="status"
                                required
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
                     VALIDITY
                ================================== -->

                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Coupon Validity
                        </h2>

                        <p>
                            Set when this coupon can be used.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- START DATE -->

                        <div class="form-group">

                            <label for="start_date">

                                Start Date

                            </label>

                            <input
                                type="datetime-local"
                                id="start_date"
                                name="start_date"
                            >

                        </div>


                        <!-- END DATE -->

                        <div class="form-group">

                            <label for="end_date">

                                End Date

                            </label>

                            <input
                                type="datetime-local"
                                id="end_date"
                                name="end_date"
                            >

                        </div>


                    </div>

                </div>


                <!-- =================================
                     FORM ACTIONS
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
                        name="add_coupon"
                        class="btn btn-primary"
                    >
                        Add Coupon
                    </button>

                </div>


            </form>

        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


</body>

</html>