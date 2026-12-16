<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   FETCH COUPONS
========================================= */

$sql = "
    SELECT
        id,
        code,
        discount_type,
        discount_value,
        minimum_order,
        usage_limit,
        used_count,
        start_date,
        end_date,
        status,
        created_at
    FROM coupons
    ORDER BY created_at DESC
";

$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Coupons - E-Commerce Store</title>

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

                <h1>Coupons</h1>

                <p>
                    Create and manage discount coupons.
                </p>

            </div>


            <a
                href="add.php"
                class="btn btn-primary"
            >
                + Add Coupon
            </a>

        </div>


        <!-- =========================================
             SUCCESS MESSAGE
        ========================================== -->

        <?php if (isset($_GET['success'])): ?>

            <div class="alert alert-success">

                <?php
                echo htmlspecialchars($_GET['success']);
                ?>

            </div>

        <?php endif; ?>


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
             COUPONS TABLE
        ========================================== -->

        <div class="admin-card">

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>Code</th>

                            <th>Discount</th>

                            <th>Minimum Order</th>

                            <th>Usage</th>

                            <th>Validity</th>

                            <th>Status</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if ($result && mysqli_num_rows($result) > 0): ?>


                        <?php while ($coupon = mysqli_fetch_assoc($result)): ?>

                            <tr>


                                <!-- =================================
                                     CODE
                                ================================== -->

                                <td>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $coupon['code']
                                        );
                                        ?>

                                    </strong>

                                </td>


                                <!-- =================================
                                     DISCOUNT
                                ================================== -->

                                <td>

                                    <strong>

                                        <?php

                                        if (
                                            $coupon['discount_type']
                                            === 'percentage'
                                        ) {

                                            echo number_format(
                                                $coupon['discount_value'],
                                                2
                                            ) . '%';

                                        } else {

                                            echo 'Rs. ' .
                                                number_format(
                                                    $coupon['discount_value'],
                                                    2
                                                );

                                        }

                                        ?>

                                    </strong>

                                </td>


                                <!-- =================================
                                     MINIMUM ORDER
                                ================================== -->

                                <td>

                                    Rs.
                                    <?php
                                    echo number_format(
                                        $coupon['minimum_order'],
                                        2
                                    );
                                    ?>

                                </td>


                                <!-- =================================
                                     USAGE
                                ================================== -->

                                <td>

                                    <?php
                                    echo (int) $coupon['used_count'];
                                    ?>

                                    /

                                    <?php

                                    echo $coupon['usage_limit'] === null
                                        ? '∞'
                                        : (int) $coupon['usage_limit'];

                                    ?>

                                </td>


                                <!-- =================================
                                     VALIDITY
                                ================================== -->

                                <td>

                                    <?php if (!empty($coupon['start_date'])): ?>

                                        <span class="table-subtext">

                                            From:
                                            <?php
                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $coupon['start_date']
                                                )
                                            );
                                            ?>

                                        </span>

                                    <?php endif; ?>


                                    <?php if (!empty($coupon['end_date'])): ?>

                                        <span class="table-subtext">

                                            To:
                                            <?php
                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $coupon['end_date']
                                                )
                                            );
                                            ?>

                                        </span>

                                    <?php endif; ?>


                                    <?php
                                    if (
                                        empty($coupon['start_date'])
                                        &&
                                        empty($coupon['end_date'])
                                    ) {
                                        echo 'No expiry';
                                    }
                                    ?>

                                </td>


                                <!-- =================================
                                     STATUS
                                ================================== -->

                                <td>

                                    <span
                                        class="status status-<?php echo htmlspecialchars($coupon['status']); ?>"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            ucfirst(
                                                $coupon['status']
                                            )
                                        );
                                        ?>

                                    </span>

                                </td>


                                <!-- =================================
                                     ACTIONS
                                ================================== -->

                                <td>

                                    <div class="table-actions">


                                        <a
                                            href="edit.php?id=<?php echo $coupon['id']; ?>"
                                            class="action-btn edit-btn"
                                        >
                                            Edit
                                        </a>


                                        <a
                                            href="delete.php?id=<?php echo $coupon['id']; ?>"
                                            class="action-btn delete-btn"
                                            onclick="return confirm('Are you sure you want to delete this coupon?');"
                                        >
                                            Delete
                                        </a>


                                    </div>

                                </td>


                            </tr>

                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td
                                colspan="7"
                                class="empty-table"
                            >

                                <div class="empty-state">

                                    <h3>
                                        No Coupons Found
                                    </h3>

                                    <p>
                                        Create your first discount coupon.
                                    </p>

                                </div>

                            </td>

                        </tr>


                    <?php endif; ?>


                    </tbody>

                </table>

            </div>

        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


<script>

    const alerts = document.querySelectorAll(".alert");

    alerts.forEach(function (alert) {

        setTimeout(function () {

            alert.classList.add("hide");

            setTimeout(function () {

                alert.remove();

            }, 500);

        }, 3000);

    });

</script>


</body>

</html>