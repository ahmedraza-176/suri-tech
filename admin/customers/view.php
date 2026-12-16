<?php

require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . "/../../config/connection.php";


/* =========================================
   GET CUSTOMER ID
========================================= */

$customer_id = intval($_GET['id'] ?? 0);

if ($customer_id <= 0) {

    header("Location: index.php?error=Invalid+customer+ID");
    exit();

}


/* =========================================
   FETCH CUSTOMER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        full_name,
        email,
        phone,
        address,
        status,
        created_at,
        updated_at
     FROM users
     WHERE id = ?
       AND role = 'customer'
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $customer_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$customer = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   CUSTOMER NOT FOUND
========================================= */

if (!$customer) {

    header("Location: index.php?error=Customer+not+found");
    exit();

}


/* =========================================
   FETCH CUSTOMER ORDERS
========================================= */

$order_stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        order_number,
        total_amount,
        payment_method,
        payment_status,
        order_status,
        created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

mysqli_stmt_bind_param(
    $order_stmt,
    "i",
    $customer_id
);

mysqli_stmt_execute($order_stmt);

$orders_result = mysqli_stmt_get_result($order_stmt);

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
        Customer -
        <?php echo htmlspecialchars($customer['full_name']); ?>
        - E-Commerce Store
    </title>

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

                <h1>
                    Customer Details
                </h1>

                <p>
                    View customer information and order history.
                </p>

            </div>


            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Customers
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
             CUSTOMER INFORMATION
        ========================================== -->

        <div class="admin-card">

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Customer Information
                    </h2>

                </div>


                <div class="form-grid">


                    <!-- FULL NAME -->

                    <div class="form-group">

                        <label>
                            Full Name
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($customer['full_name']); ?>"
                            readonly
                        >

                    </div>


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label>
                            Email
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($customer['email']); ?>"
                            readonly
                        >

                    </div>


                    <!-- PHONE -->

                    <div class="form-group">

                        <label>
                            Phone
                        </label>

                        <input
                            type="text"
                            value="<?php
                                echo !empty($customer['phone'])
                                    ? htmlspecialchars($customer['phone'])
                                    : '—';
                            ?>"
                            readonly
                        >

                    </div>


                    <!-- STATUS -->

                    <div class="form-group">

                        <label>
                            Account Status
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars(ucfirst($customer['status'])); ?>"
                            readonly
                        >

                    </div>


                    <!-- JOINED DATE -->

                    <div class="form-group">

                        <label>
                            Registered On
                        </label>

                        <input
                            type="text"
                            value="<?php
                                echo date(
                                    'd M Y, h:i A',
                                    strtotime(
                                        $customer['created_at']
                                    )
                                );
                            ?>"
                            readonly
                        >

                    </div>


                    <!-- CUSTOMER ID -->

                    <div class="form-group">

                        <label>
                            Customer ID
                        </label>

                        <input
                            type="text"
                            value="<?php echo (int) $customer['id']; ?>"
                            readonly
                        >

                    </div>


                    <!-- ADDRESS -->

                    <div class="form-group form-group-full">

                        <label>
                            Address
                        </label>

                        <textarea
                            rows="4"
                            readonly
                        ><?php

                        echo !empty($customer['address'])
                            ? htmlspecialchars($customer['address'])
                            : 'No address provided.';

                        ?></textarea>

                    </div>


                </div>

            </div>


            <!-- =========================================
                 ORDER HISTORY
            ========================================== -->

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Order History
                    </h2>

                    <p>
                        Orders placed by this customer.
                    </p>

                </div>


                <div class="table-wrapper">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>Order</th>

                                <th>Total</th>

                                <th>Payment</th>

                                <th>Order Status</th>

                                <th>Date</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (mysqli_num_rows($orders_result) > 0): ?>


                            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>

                                <tr>


                                    <!-- ORDER NUMBER -->

                                    <td>

                                        <strong>

                                            #
                                            <?php
                                            echo htmlspecialchars(
                                                $order['order_number']
                                            );
                                            ?>

                                        </strong>

                                    </td>


                                    <!-- TOTAL -->

                                    <td>

                                        <strong>

                                            Rs.
                                            <?php
                                            echo number_format(
                                                $order['total_amount'],
                                                2
                                            );
                                            ?>

                                        </strong>

                                    </td>


                                    <!-- PAYMENT -->

                                    <td>

                                        <div>

                                            <span>

                                                <?php

                                                echo htmlspecialchars(
                                                    ucwords(
                                                        str_replace(
                                                            '_',
                                                            ' ',
                                                            $order['payment_method']
                                                        )
                                                    )
                                                );

                                                ?>

                                            </span>


                                            <br>


                                            <span
                                                class="status status-<?php echo htmlspecialchars($order['payment_status']); ?>"
                                            >

                                                <?php

                                                echo htmlspecialchars(
                                                    ucfirst(
                                                        $order['payment_status']
                                                    )
                                                );

                                                ?>

                                            </span>

                                        </div>

                                    </td>


                                    <!-- ORDER STATUS -->

                                    <td>

                                        <span
                                            class="status status-<?php echo htmlspecialchars($order['order_status']); ?>"
                                        >

                                            <?php

                                            echo htmlspecialchars(
                                                ucfirst(
                                                    $order['order_status']
                                                )
                                            );

                                            ?>

                                        </span>

                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <?php

                                        echo date(
                                            "d M Y",
                                            strtotime(
                                                $order['created_at']
                                            )
                                        );

                                        ?>

                                    </td>


                                    <!-- ACTION -->

                                    <td>

                                        <div class="table-actions">

                                            <a
                                                href="../orders/view.php?id=<?php echo $order['id']; ?>"
                                                class="action-btn edit-btn"
                                            >
                                                View Order
                                            </a>

                                        </div>

                                    </td>


                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>


                            <tr>

                                <td
                                    colspan="6"
                                    class="empty-table"
                                >

                                    <div class="empty-state">

                                        <h3>
                                            No Orders Found
                                        </h3>

                                        <p>
                                            This customer has not placed any orders yet.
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

<?php

mysqli_stmt_close($order_stmt);

?>