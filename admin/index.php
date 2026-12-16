<?php
require_once __DIR__ . '/auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: auth/login.php");
    exit();
}

require_once "../config/connection.php";


/* =========================================
   DASHBOARD STATISTICS
========================================= */


/* Total Products */
$productQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
);

$productData = mysqli_fetch_assoc($productQuery);
$totalProducts = $productData['total'];


/* Total Customers */
$customerQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'customer'"
);

$customerData = mysqli_fetch_assoc($customerQuery);
$totalCustomers = $customerData['total'];


/* Total Orders */
$orderQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM orders"
);

$orderData = mysqli_fetch_assoc($orderQuery);
$totalOrders = $orderData['total'];


/* Total Sales */
$salesQuery = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM orders
     WHERE order_status != 'cancelled'"
);

$salesData = mysqli_fetch_assoc($salesQuery);
$totalSales = $salesData['total'];

$today = new DateTimeImmutable('today');
$currentMonthStart = $today->modify('first day of this month');
$lastMonthStart = $currentMonthStart->modify('-1 month');
$currentYearStart = $today->setDate((int) $today->format('Y'), 1, 1);
$lastYearStart = $currentYearStart->modify('-1 year');

$lastMonthStartValue = $lastMonthStart->format('Y-m-d 00:00:00');
$currentMonthStartValue = $currentMonthStart->format('Y-m-d 00:00:00');
$lastYearStartValue = $lastYearStart->format('Y-m-d 00:00:00');
$currentYearStartValue = $currentYearStart->format('Y-m-d 00:00:00');
$lastMonthSales = 0;
$lastYearSales = 0;

$periodSalesStmt = mysqli_prepare(
    $conn,
    "SELECT
        COALESCE(SUM(CASE
            WHEN created_at >= ? AND created_at < ? AND order_status != 'cancelled'
            THEN total_amount ELSE 0
        END), 0) AS last_month_sales,
        COALESCE(SUM(CASE
            WHEN created_at >= ? AND created_at < ? AND order_status != 'cancelled'
            THEN total_amount ELSE 0
        END), 0) AS last_year_sales
     FROM orders"
);

if ($periodSalesStmt) {
    mysqli_stmt_bind_param(
        $periodSalesStmt,
        "ssss",
        $lastMonthStartValue,
        $currentMonthStartValue,
        $lastYearStartValue,
        $currentYearStartValue
    );
    mysqli_stmt_execute($periodSalesStmt);
    $periodSalesData = mysqli_fetch_assoc(mysqli_stmt_get_result($periodSalesStmt));
    $lastMonthSales = (float) ($periodSalesData['last_month_sales'] ?? 0);
    $lastYearSales = (float) ($periodSalesData['last_year_sales'] ?? 0);
    mysqli_stmt_close($periodSalesStmt);
}

$lastMonthRange = $lastMonthStart->format('d M Y') . ' - ' . $currentMonthStart->modify('-1 day')->format('d M Y');
$lastYearRange = $lastYearStart->format('d M Y') . ' - ' . $currentYearStart->modify('-1 day')->format('d M Y');


/* Pending Orders */
$pendingOrderQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE order_status = 'pending'"
);

$pendingOrderData = mysqli_fetch_assoc($pendingOrderQuery);
$pendingOrders = $pendingOrderData['total'];


/* Out Of Stock Products */
$outStockQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM products
     WHERE status = 'out_of_stock'"
);

$outStockData = mysqli_fetch_assoc($outStockQuery);
$outOfStock = $outStockData['total'];


/* Pending Reviews */
$reviewQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM reviews
     WHERE status = 'pending'"
);

$reviewData = mysqli_fetch_assoc($reviewQuery);
$pendingReviews = $reviewData['total'];


/* Unread Messages */
$messageQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM contact_messages
     WHERE status = 'unread'"
);

$messageData = mysqli_fetch_assoc($messageQuery);
$unreadMessages = $messageData['total'];


/* =========================================
   RECENT ORDERS
========================================= */

$recentOrdersQuery = mysqli_query(
    $conn,
    "SELECT
        id,
        order_number,
        full_name,
        total_amount,
        payment_status,
        order_status,
        created_at
     FROM orders
     ORDER BY created_at DESC
     LIMIT 5"
);


/* =========================================
   RECENT CUSTOMERS
========================================= */

$recentCustomersQuery = mysqli_query(
    $conn,
    "SELECT
        id,
        full_name,
        email,
        created_at
     FROM users
     WHERE role = 'customer'
     ORDER BY created_at DESC
     LIMIT 5"
);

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
        Dashboard - E-Commerce Store
    </title>

    <link
        rel="stylesheet"
        href="assets/css/admin.css?v=20261203"
    >

</head>

<body>
    <?php if (isset($_GET['success'])): ?>

    <div class="alert alert-success">
        <?php echo htmlspecialchars($_GET['success']); ?>
    </div>

<?php endif; ?>


<?php include "partials/menu.php"; ?>


<main class="admin-main">

    <div class="dashboard-content">


        <!-- =====================================
             DASHBOARD HEADER
        ====================================== -->

        <div class="dashboard-header">

            <div>

                <h1>
                    Dashboard
                </h1>

                <p>
                    Welcome back,
                    <?php
                    echo htmlspecialchars(
                        $_SESSION['admin_name'] ?? 'Admin'
                    );
                    ?>.
                    Here's what's happening with your store.
                </p>

            </div>

        </div>


        <!-- =====================================
             MAIN STATISTICS
        ====================================== -->

        <div class="stats-grid">


            <!-- PRODUCTS -->

            <div class="stat-card">

                <div class="stat-icon">
                    <span>▣</span>
                </div>

                <div class="stat-info">

                    <span>
                        Total Products
                    </span>

                    <strong>
                        <?php
                        echo number_format($totalProducts);
                        ?>
                    </strong>

                </div>

            </div>


            <!-- CUSTOMERS -->

            <div class="stat-card">

                <div class="stat-icon">
                    <span>♙</span>
                </div>

                <div class="stat-info">

                    <span>
                        Total Customers
                    </span>

                    <strong>
                        <?php
                        echo number_format($totalCustomers);
                        ?>
                    </strong>

                </div>

            </div>


            <!-- ORDERS -->

            <div class="stat-card">

                <div class="stat-icon">
                    <span>▤</span>
                </div>

                <div class="stat-info">

                    <span>
                        Total Orders
                    </span>

                    <strong>
                        <?php
                        echo number_format($totalOrders);
                        ?>
                    </strong>

                </div>

            </div>


        </div>


        <!-- =====================================
             SALES BY PERIOD
        ====================================== -->

        <section class="sales-period-section" aria-labelledby="salesPeriodTitle">
            <div class="sales-period-heading">
                <div>
                    <h2 id="salesPeriodTitle">Sales by period</h2>
                    <p>Cancelled orders are excluded.</p>
                </div>
            </div>

            <div class="sales-period-grid">
                <article class="sales-period-card">
                    <span>All-time sales</span>
                    <strong>Rs. <?php echo number_format((float) $totalSales, 2); ?></strong>
                    <small>Since the store opened</small>
                </article>
                <article class="sales-period-card">
                    <span>Last calendar month</span>
                    <strong>Rs. <?php echo number_format($lastMonthSales, 2); ?></strong>
                    <small><?php echo htmlspecialchars($lastMonthRange); ?></small>
                </article>
                <article class="sales-period-card">
                    <span>Last calendar year</span>
                    <strong>Rs. <?php echo number_format($lastYearSales, 2); ?></strong>
                    <small><?php echo htmlspecialchars($lastYearRange); ?></small>
                </article>
            </div>
        </section>


        <!-- =====================================
             SECONDARY STATISTICS
        ====================================== -->

        <div class="small-stats-grid">


            <!-- PENDING ORDERS -->

            <div class="small-stat">

                <span>
                    Pending Orders
                </span>

                <strong>
                    <?php
                    echo number_format($pendingOrders);
                    ?>
                </strong>

            </div>


            <!-- OUT OF STOCK -->

            <div class="small-stat">

                <span>
                    Out of Stock
                </span>

                <strong>
                    <?php
                    echo number_format($outOfStock);
                    ?>
                </strong>

            </div>


            <!-- PENDING REVIEWS -->

            <div class="small-stat">

                <span>
                    Pending Reviews
                </span>

                <strong>
                    <?php
                    echo number_format($pendingReviews);
                    ?>
                </strong>

            </div>


            <!-- UNREAD MESSAGES -->

            <div class="small-stat">

                <span>
                    Unread Messages
                </span>

                <strong>
                    <?php
                    echo number_format($unreadMessages);
                    ?>
                </strong>

            </div>


        </div>


        <!-- =====================================
             DASHBOARD COLUMNS
        ====================================== -->

        <div class="dashboard-columns">


            <!-- =================================
                 RECENT ORDERS
            ================================== -->

            <div class="dashboard-panel">

                <div class="panel-header">

                    <h2>
                        Recent Orders
                    </h2>

                    <a
                        href="orders/index.php"
                        class="view-all"
                    >
                        View all
                    </a>

                </div>


                <?php if (
                    $recentOrdersQuery &&
                    mysqli_num_rows($recentOrdersQuery) > 0
                ): ?>


                    <div class="table-wrapper">

                        <table class="dashboard-table">

                            <thead>

                                <tr>

                                    <th>
                                        Order
                                    </th>

                                    <th>
                                        Customer
                                    </th>

                                    <th>
                                        Total
                                    </th>

                                    <th>
                                        Payment
                                    </th>

                                    <th>
                                        Status
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                            <?php while (
                                $order =
                                mysqli_fetch_assoc(
                                    $recentOrdersQuery
                                )
                            ): ?>


                                <tr>


                                    <td>

                                        <span class="order-number">

                                            #

                                            <?php
                                            echo htmlspecialchars(
                                                $order['order_number']
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $order['full_name']
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        Rs.

                                        <?php
                                        echo number_format(
                                            $order['total_amount'],
                                            2
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        <span
                                            class="status status-<?php
                                            echo htmlspecialchars(
                                                $order['payment_status']
                                            );
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $order['payment_status']
                                            );
                                            ?>

                                        </span>

                                    </td>


                                    <td>

                                        <span
                                            class="status status-<?php
                                            echo htmlspecialchars(
                                                $order['order_status']
                                            );
                                            ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $order['order_status']
                                            );
                                            ?>

                                        </span>

                                    </td>


                                </tr>


                            <?php endwhile; ?>


                            </tbody>

                        </table>

                    </div>


                <?php else: ?>


                    <div class="empty-data">

                        No orders yet.

                    </div>


                <?php endif; ?>


            </div>


            <!-- =================================
                 RECENT CUSTOMERS
            ================================== -->

            <div class="dashboard-panel">

                <div class="panel-header">

                    <h2>
                        Recent Customers
                    </h2>

                    <a
                        href="customers/index.php"
                        class="view-all"
                    >
                        View all
                    </a>

                </div>


                <?php if (
                    $recentCustomersQuery &&
                    mysqli_num_rows($recentCustomersQuery) > 0
                ): ?>


                    <div class="customer-list">


                    <?php while (
                        $customer =
                        mysqli_fetch_assoc(
                            $recentCustomersQuery
                        )
                    ): ?>


                        <div class="customer-item">


                            <div class="customer-avatar">

                                <?php

                                echo strtoupper(
                                    substr(
                                        $customer['full_name'],
                                        0,
                                        1
                                    )
                                );

                                ?>

                            </div>


                            <div class="customer-info">

                                <strong>

                                    <?php
                                    echo htmlspecialchars(
                                        $customer['full_name']
                                    );
                                    ?>

                                </strong>


                                <span>

                                    <?php
                                    echo htmlspecialchars(
                                        $customer['email']
                                    );
                                    ?>

                                </span>

                            </div>


                        </div>


                    <?php endwhile; ?>


                    </div>


                <?php else: ?>


                    <div class="empty-data">

                        No customers yet.

                    </div>


                <?php endif; ?>


            </div>


        </div>


    </div>

</main>


<?php include "partials/footer.php"; ?>


</body>

</html>