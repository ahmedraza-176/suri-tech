<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


// =========================================
// SEARCH & FILTERS
// =========================================

$search = trim($_GET['q'] ?? '');

$order_status = trim($_GET['order_status'] ?? '');

$payment_status = trim($_GET['payment_status'] ?? '');


// =========================================
// FETCH ORDERS
// =========================================

$sql = "
    SELECT
        orders.id,
        orders.order_number,
        orders.full_name,
        orders.email,
        orders.phone,
        orders.total_amount,
        orders.payment_method,
        orders.payment_status,
        orders.order_status,
        orders.created_at,

        COUNT(order_items.id) AS total_items

    FROM orders

    LEFT JOIN order_items
        ON orders.id = order_items.order_id

    WHERE 1=1
";


// =========================================
// SEARCH
// =========================================

if ($search !== '') {

    $searchEscaped = mysqli_real_escape_string(
        $conn,
        $search
    );

    $sql .= "
        AND (
            orders.order_number LIKE '%$searchEscaped%'
            OR orders.full_name LIKE '%$searchEscaped%'
            OR orders.email LIKE '%$searchEscaped%'
            OR orders.phone LIKE '%$searchEscaped%'
        )
    ";
}


// =========================================
// ORDER STATUS FILTER
// =========================================

if ($order_status !== '') {

    $orderStatusEscaped = mysqli_real_escape_string(
        $conn,
        $order_status
    );

    $sql .= "
        AND orders.order_status = '$orderStatusEscaped'
    ";
}


// =========================================
// PAYMENT STATUS FILTER
// =========================================

if ($payment_status !== '') {

    $paymentStatusEscaped = mysqli_real_escape_string(
        $conn,
        $payment_status
    );

    $sql .= "
        AND orders.payment_status = '$paymentStatusEscaped'
    ";
}


// =========================================
// GROUP & ORDER
// =========================================

$sql .= "

    GROUP BY
        orders.id,
        orders.order_number,
        orders.full_name,
        orders.email,
        orders.phone,
        orders.total_amount,
        orders.payment_method,
        orders.payment_status,
        orders.order_status,
        orders.created_at

    ORDER BY orders.created_at DESC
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

    <title>Orders - E-Commerce Store</title>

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
                    Orders
                </h1>

                <p>
                    Manage customer orders and payments.
                </p>

            </div>

        </div>


        <!-- =========================================
             SUCCESS MESSAGE
        ========================================== -->

        <?php if (isset($_GET['success'])): ?>

            <div class="alert alert-success">

                <?php
                echo htmlspecialchars(
                    $_GET['success']
                );
                ?>

            </div>

        <?php endif; ?>


        <!-- =========================================
             ERROR MESSAGE
        ========================================== -->

        <?php if (isset($_GET['error'])): ?>

            <div class="alert alert-error">

                <?php
                echo htmlspecialchars(
                    $_GET['error']
                );
                ?>

            </div>

        <?php endif; ?>


        <!-- =========================================
             SEARCH & FILTER
        ========================================== -->

        <div class="admin-card">

            <form
                method="GET"
                action="index.php"
            >

                <div class="form-grid">


                    <!-- SEARCH -->

                    <div class="form-group">

                        <label for="search">
                            Search Order
                        </label>

                        <input
                            type="text"
                            id="search"
                            name="q"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Order number, customer, email or phone..."
                        >

                    </div>


                    <!-- ORDER STATUS -->

                    <div class="form-group">

                        <label for="order_status">
                            Order Status
                        </label>

                        <select
                            id="order_status"
                            name="order_status"
                        >

                            <option value="">
                                All Order Status
                            </option>

                            <option
                                value="pending"
                                <?php echo ($order_status === 'pending') ? 'selected' : ''; ?>
                            >
                                Pending
                            </option>

                            <option
                                value="confirmed"
                                <?php echo ($order_status === 'confirmed') ? 'selected' : ''; ?>
                            >
                                Confirmed
                            </option>

                            <option
                                value="processing"
                                <?php echo ($order_status === 'processing') ? 'selected' : ''; ?>
                            >
                                Processing
                            </option>

                            <option
                                value="shipped"
                                <?php echo ($order_status === 'shipped') ? 'selected' : ''; ?>
                            >
                                Shipped
                            </option>

                            <option
                                value="delivered"
                                <?php echo ($order_status === 'delivered') ? 'selected' : ''; ?>
                            >
                                Delivered
                            </option>

                            <option
                                value="cancelled"
                                <?php echo ($order_status === 'cancelled') ? 'selected' : ''; ?>
                            >
                                Cancelled
                            </option>

                        </select>

                    </div>


                    <!-- PAYMENT STATUS -->

                    <div class="form-group">

                        <label for="payment_status">
                            Payment Status
                        </label>

                        <select
                            id="payment_status"
                            name="payment_status"
                        >

                            <option value="">
                                All Payment Status
                            </option>

                            <option
                                value="pending"
                                <?php echo ($payment_status === 'pending') ? 'selected' : ''; ?>
                            >
                                Pending
                            </option>

                            <option
                                value="paid"
                                <?php echo ($payment_status === 'paid') ? 'selected' : ''; ?>
                            >
                                Paid
                            </option>

                            <option
                                value="failed"
                                <?php echo ($payment_status === 'failed') ? 'selected' : ''; ?>
                            >
                                Failed
                            </option>

                        </select>

                    </div>

                </div>


                <!-- BUTTONS -->

                <div
                    class="form-actions"
                    style="margin-top: 15px;"
                >

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Search
                    </button>


                    <?php if (
                        $search !== '' ||
                        $order_status !== '' ||
                        $payment_status !== ''
                    ): ?>

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>


        <!-- =========================================
             ORDERS TABLE
        ========================================== -->

        <div class="admin-card">

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>
                                Order
                            </th>

                            <th>
                                Customer
                            </th>

                            <th>
                                Items
                            </th>

                            <th>
                                Total
                            </th>

                            <th>
                                Payment
                            </th>

                            <th>
                                Order Status
                            </th>

                            <th>
                                Date
                            </th>

                            <th>
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if (
                        $result &&
                        mysqli_num_rows($result) > 0
                    ): ?>

                        <?php $row_number = 1; ?>


                        <?php while (
                            $order =
                            mysqli_fetch_assoc($result)
                        ): ?>


                            <tr>


                                <!-- ID -->

                                <td>

                                    <?php
                                    echo $row_number++;
                                    ?>

                                </td>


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


                                <!-- CUSTOMER -->

                                <td>

                                    <div>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $order['full_name']
                                            );
                                            ?>

                                        </strong>


                                        <span class="table-subtext">

                                            <?php
                                            echo htmlspecialchars(
                                                $order['phone']
                                            );
                                            ?>

                                        </span>

                                    </div>

                                </td>


                                <!-- ITEMS -->

                                <td>

                                    <?php
                                    echo (int) $order['total_items'];
                                    ?>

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
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $order['order_status']
                                                )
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


                                <!-- ACTIONS -->

                                <td>

                                    <div class="table-actions">

                                        <a
                                            href="view.php?id=<?php echo $order['id']; ?>"
                                            class="action-btn edit-btn"
                                        >
                                            View
                                        </a>

                                    </div>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <!-- =================================
                             EMPTY STATE
                        ================================== -->

                        <tr>

                            <td
                                colspan="9"
                                class="empty-table"
                            >

                                <div class="empty-state">


                                    <?php if (
                                        $search !== '' ||
                                        $order_status !== '' ||
                                        $payment_status !== ''
                                    ): ?>

                                        <h3>
                                            No Orders Found
                                        </h3>

                                        <p>
                                            No orders match your search or filters.
                                        </p>

                                        <br>

                                        <a
                                            href="index.php"
                                            class="btn btn-secondary"
                                        >
                                            Clear Search
                                        </a>


                                    <?php else: ?>

                                        <h3>
                                            No Orders Found
                                        </h3>

                                        <p>
                                            Customer orders will appear here.
                                        </p>

                                    <?php endif; ?>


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


<!-- =========================================
     AUTO HIDE ALERTS
========================================== -->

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