<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET COUPON ID
========================================= */

$coupon_id = intval($_GET['id'] ?? 0);

if ($coupon_id <= 0) {

    header("Location: index.php?error=Invalid+coupon+ID");
    exit();

}


/* =========================================
   FETCH COUPON
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        code,
        discount_type,
        discount_value,
        minimum_order,
        usage_limit,
        used_count,
        start_date,
        end_date,
        status
     FROM coupons
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $coupon_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$coupon = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   COUPON NOT FOUND
========================================= */

if (!$coupon) {

    header("Location: index.php?error=Coupon+not+found");
    exit();

}


/* =========================================
   FORMAT DATETIME FOR INPUT
========================================= */

$start_date = '';

if (!empty($coupon['start_date'])) {

    $start_date = date(
        'Y-m-d\TH:i',
        strtotime($coupon['start_date'])
    );

}


$end_date = '';

if (!empty($coupon['end_date'])) {

    $end_date = date(
        'Y-m-d\TH:i',
        strtotime($coupon['end_date'])
    );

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

    <title>Edit Coupon - E-Commerce Store</title>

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

                <h1>Edit Coupon</h1>

                <p>
                    Update coupon information.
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
             COUPON FORM
        ========================================== -->

        <div class="admin-card">

            <form
                action="edit-process.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="coupon_id"
                    value="<?php echo (int) $coupon['id']; ?>"
                >


                <!-- =================================
                     COUPON INFORMATION
                ================================== -->

                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Coupon Information
                        </h2>

                        <p>
                            Update the basic coupon details.
                        </p>

                    </div>


                    <div class="form-grid">


                        <!-- CODE -->

                        <div class="form-group">

                            <label for="code">

                                Coupon Code

                                <span>*</span>

                            </label>

                            <input
                                type="text"
                                id="code"
                                name="code"
                                value="<?php echo htmlspecialchars($coupon['code']); ?>"
                                maxlength="50"
                                required
                            >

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

                                <option
                                    value="percentage"
                                    <?php
                                    echo $coupon['discount_type'] === 'percentage'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Percentage (%)
                                </option>

                                <option
                                    value="fixed"
                                    <?php
                                    echo $coupon['discount_type'] === 'fixed'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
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
                                value="<?php echo htmlspecialchars($coupon['discount_value']); ?>"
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
                                value="<?php echo htmlspecialchars($coupon['minimum_order']); ?>"
                                min="0"
                                step="0.01"
                            >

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
                            Manage coupon usage and status.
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
                                value="<?php

                                echo $coupon['usage_limit'] === null
                                    ? ''
                                    : (int) $coupon['usage_limit'];

                                ?>"
                                min="1"
                            >

                            <small>
                                Leave empty for unlimited usage.
                            </small>

                        </div>


                        <!-- USED COUNT -->

                        <div class="form-group">

                            <label>
                                Used Count
                            </label>

                            <input
                                type="text"
                                value="<?php echo (int) $coupon['used_count']; ?>"
                                readonly
                            >

                            <small>
                                This value is managed automatically.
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

                                <option
                                    value="active"
                                    <?php
                                    echo $coupon['status'] === 'active'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Active
                                </option>

                                <option
                                    value="inactive"
                                    <?php
                                    echo $coupon['status'] === 'inactive'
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


                <!-- =================================
                     VALIDITY
                ================================== -->

                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Coupon Validity
                        </h2>

                        <p>
                            Update the coupon start and end dates.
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
                                value="<?php echo htmlspecialchars($start_date); ?>"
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
                                value="<?php echo htmlspecialchars($end_date); ?>"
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
                        name="update_coupon"
                        class="btn btn-primary"
                    >
                        Update Coupon
                    </button>

                </div>


            </form>

        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


</body>

</html>