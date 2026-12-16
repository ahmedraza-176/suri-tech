<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET ORDER ID
========================================= */

$order_id = intval($_GET['id'] ?? 0);

if ($order_id <= 0) {

    header("Location: index.php?error=Invalid+order+ID");
    exit();

}


/* =========================================
   FETCH ORDER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        order_number,
        user_id,
        full_name,
        email,
        phone,
        address,
        subtotal,
        discount,
        shipping_fee,
        total_amount,
        payment_method,
        payment_status,
        unboxing_video_acknowledged,
        bank_account_name_confirmed,
        terms_accepted,
        order_status,
        created_at,
        updated_at
     FROM orders
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $order_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$order = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   ORDER NOT FOUND
========================================= */

if (!$order) {

    header("Location: index.php?error=Order+not+found");
    exit();

}


/* =========================================
   FETCH ORDER ITEMS
========================================= */

$item_stmt = mysqli_prepare(
    $conn,
    "SELECT
        order_items.id,
        order_items.product_id,
        order_items.product_name,
        order_items.price,
        order_items.quantity,
        order_items.subtotal,

        product_images.image

     FROM order_items

     LEFT JOIN product_images
        ON order_items.product_id = product_images.product_id
        AND product_images.is_primary = 1

     WHERE order_items.order_id = ?

     ORDER BY order_items.id ASC"
);

mysqli_stmt_bind_param(
    $item_stmt,
    "i",
    $order_id
);

mysqli_stmt_execute($item_stmt);

$items_result = mysqli_stmt_get_result($item_stmt);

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
        Order #<?php echo htmlspecialchars($order['order_number']); ?>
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
                    Order #
                    <?php
                    echo htmlspecialchars(
                        $order['order_number']
                    );
                    ?>
                </h1>

                <p>
                    View complete order information.
                </p>

            </div>


            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Orders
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
             ORDER SUMMARY
        ========================================== -->

        <div class="admin-card">

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Order Summary
                    </h2>

                </div>


                <div class="form-grid">


                    <!-- ORDER NUMBER -->

                    <div class="form-group">

                        <label>
                            Order Number
                        </label>

                        <input
                            type="text"
                            value="#<?php echo htmlspecialchars($order['order_number']); ?>"
                            readonly
                        >

                    </div>


                    <!-- ORDER DATE -->

                    <div class="form-group">

                        <label>
                            Order Date
                        </label>

                        <input
                            type="text"
                            value="<?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>"
                            readonly
                        >

                    </div>


                    <!-- PAYMENT METHOD -->

                    <div class="form-group">

                        <label>
                            Payment Method
                        </label>

                        <input
                            type="text"
                            value="<?php
                                echo htmlspecialchars(
                                    ucwords(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $order['payment_method']
                                        )
                                    )
                                );
                            ?>"
                            readonly
                        >

                    </div>


                    <!-- PAYMENT STATUS -->

                    <div class="form-group">

                        <label>
                            Payment Status
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars(ucfirst($order['payment_status'])); ?>"
                            readonly
                        >

                    </div>


                    <!-- ORDER STATUS -->

                    <div class="form-group">

                        <label>
                            Order Status
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars(ucfirst($order['order_status'])); ?>"
                            readonly
                        >

                    </div>

                    <div class="form-group">
                        <label>Unboxing Video Acknowledged</label>
                        <input
                            type="text"
                            value="<?php echo (int) $order['unboxing_video_acknowledged'] === 1 ? 'Yes' : 'No'; ?>"
                            readonly
                        >
                    </div>

                    <div class="form-group">
                        <label>Bank Account Name Confirmed</label>
                        <input
                            type="text"
                            value="<?php echo (int) $order['bank_account_name_confirmed'] === 1 ? 'Yes' : 'No'; ?>"
                            readonly
                        >
                    </div>

                    <div class="form-group">
                        <label>Terms Accepted</label>
                        <input
                            type="text"
                            value="<?php echo (int) $order['terms_accepted'] === 1 ? 'Yes' : 'No'; ?>"
                            readonly
                        >
                    </div>


                </div>

            </div>


            <!-- =========================================
                 CUSTOMER INFORMATION
            ========================================== -->

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Customer Information
                    </h2>

                </div>


                <div class="form-grid">


                    <div class="form-group">

                        <label>
                            Full Name
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($order['full_name']); ?>"
                            readonly
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Email
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($order['email']); ?>"
                            readonly
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Phone
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($order['phone']); ?>"
                            readonly
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            User ID
                        </label>

                        <input
                            type="text"
                            value="<?php echo (int) $order['user_id']; ?>"
                            readonly
                        >

                    </div>


                    <div class="form-group form-group-full">

                        <label>
                            Shipping Address
                        </label>

                        <textarea
                            rows="4"
                            readonly
                        ><?php echo htmlspecialchars($order['address']); ?></textarea>

                    </div>


                </div>

            </div>


            <!-- =========================================
                 ORDER ITEMS
            ========================================== -->

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Order Items
                    </h2>

                </div>


                <div class="table-wrapper">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>Product</th>

                                <th>Price</th>

                                <th>Quantity</th>

                                <th>Subtotal</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (mysqli_num_rows($items_result) > 0): ?>


                            <?php while ($item = mysqli_fetch_assoc($items_result)): ?>

                                <tr>


                                    <!-- PRODUCT -->

                                    <td>

                                        <div
                                            style="
                                                display:flex;
                                                align-items:center;
                                                gap:12px;
                                            "
                                        >

                                            <?php if (!empty($item['image'])): ?>

                                                <img
                                                    src="../../uploads/products/<?php echo htmlspecialchars($item['image']); ?>"
                                                    alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                    style="
                                                        width:60px;
                                                        height:60px;
                                                        object-fit:cover;
                                                        border-radius:8px;
                                                        border:1px solid #e1e3e5;
                                                    "
                                                >

                                            <?php endif; ?>


                                            <div>

                                                <strong>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $item['product_name']
                                                    );
                                                    ?>

                                                </strong>

                                                <span class="table-subtext">

                                                    Product ID:
                                                    <?php
                                                    echo (int) $item['product_id'];
                                                    ?>

                                                </span>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- PRICE -->

                                    <td>

                                        Rs.
                                        <?php
                                        echo number_format(
                                            $item['price'],
                                            2
                                        );
                                        ?>

                                    </td>


                                    <!-- QUANTITY -->

                                    <td>

                                        <?php
                                        echo (int) $item['quantity'];
                                        ?>

                                    </td>


                                    <!-- SUBTOTAL -->

                                    <td>

                                        <strong>

                                            Rs.
                                            <?php
                                            echo number_format(
                                                $item['subtotal'],
                                                2
                                            );
                                            ?>

                                        </strong>

                                    </td>


                                </tr>

                            <?php endwhile; ?>


                        <?php else: ?>


                            <tr>

                                <td
                                    colspan="4"
                                    class="empty-table"
                                >

                                    No products found for this order.

                                </td>

                            </tr>


                        <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </div>


            <!-- =========================================
                 ORDER TOTALS
            ========================================== -->

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Order Totals
                    </h2>

                </div>


                <div
                    style="
                        max-width:450px;
                        margin-left:auto;
                    "
                >


                    <div
                        style="
                            display:flex;
                            justify-content:space-between;
                            padding:10px 0;
                        "
                    >

                        <span>
                            Subtotal
                        </span>

                        <strong>

                            Rs.
                            <?php
                            echo number_format(
                                $order['subtotal'],
                                2
                            );
                            ?>

                        </strong>

                    </div>


                    <div
                        style="
                            display:flex;
                            justify-content:space-between;
                            padding:10px 0;
                        "
                    >

                        <span>
                            Discount
                        </span>

                        <strong>

                            Rs.
                            <?php
                            echo number_format(
                                $order['discount'],
                                2
                            );
                            ?>

                        </strong>

                    </div>


                    <div
                        style="
                            display:flex;
                            justify-content:space-between;
                            padding:10px 0;
                        "
                    >

                        <span>
                            Shipping Fee
                        </span>

                        <strong>

                            Rs.
                            <?php
                            echo number_format(
                                $order['shipping_fee'],
                                2
                            );
                            ?>

                        </strong>

                    </div>


                    <div
                        style="
                            display:flex;
                            justify-content:space-between;
                            padding:15px 0;
                            margin-top:8px;
                            border-top:1px solid #e1e3e5;
                            font-size:18px;
                        "
                    >

                        <strong>
                            Total
                        </strong>

                        <strong>

                            Rs.
                            <?php
                            echo number_format(
                                $order['total_amount'],
                                2
                            );
                            ?>

                        </strong>

                    </div>


                </div>

            </div>


            <!-- =========================================
                 STATUS UPDATE
            ========================================== -->

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Update Order
                    </h2>

                    <p>
                        Change payment and order status.
                    </p>

                </div>


                <form
                    action="update-status.php"
                    method="POST"
                >

                    <input
                        type="hidden"
                        name="order_id"
                        value="<?php echo (int) $order['id']; ?>"
                    >


                    <div class="form-grid">


                        <!-- PAYMENT STATUS -->

                        <div class="form-group">

                            <label for="payment_status">

                                Payment Status

                            </label>

                            <select
                                id="payment_status"
                                name="payment_status"
                            >

                                <option
                                    value="pending"
                                    <?php
                                    echo $order['payment_status'] === 'pending'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Pending
                                </option>

                                <option
                                    value="paid"
                                    <?php
                                    echo $order['payment_status'] === 'paid'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Paid
                                </option>

                                <option
                                    value="failed"
                                    <?php
                                    echo $order['payment_status'] === 'failed'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Failed
                                </option>

                                <option
                                    value="refunded"
                                    <?php
                                    echo $order['payment_status'] === 'refunded'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Refunded
                                </option>

                            </select>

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

                                <option
                                    value="pending"
                                    <?php
                                    echo $order['order_status'] === 'pending'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Pending
                                </option>

                                <option
                                    value="confirmed"
                                    <?php
                                    echo $order['order_status'] === 'confirmed'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Confirmed
                                </option>

                                <option
                                    value="processing"
                                    <?php
                                    echo $order['order_status'] === 'processing'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Processing
                                </option>

                                <option
                                    value="shipped"
                                    <?php
                                    echo $order['order_status'] === 'shipped'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Shipped
                                </option>

                                <option
                                    value="delivered"
                                    <?php
                                    echo $order['order_status'] === 'delivered'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Delivered
                                </option>

                                <option
                                    value="cancelled"
                                    <?php
                                    echo $order['order_status'] === 'cancelled'
                                        ? 'selected'
                                        : '';
                                    ?>
                                >
                                    Cancelled
                                </option>

                            </select>

                        </div>


                    </div>


                    <div class="form-actions">

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Back
                        </a>


                        <button
                            type="submit"
                            name="update_order"
                            class="btn btn-primary"
                        >
                            Update Order
                        </button>

                    </div>

                </form>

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

mysqli_stmt_close($item_stmt);

?>