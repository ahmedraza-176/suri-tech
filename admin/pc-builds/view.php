<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET BUILD ID
========================================= */

$build_id = intval($_GET['id'] ?? 0);

if ($build_id <= 0) {
    header("Location: index.php?error=Invalid+build+ID");
    exit();
}


/* =========================================
   FETCH BUILD + CUSTOMER
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        pb.id,
        pb.user_id,
        pb.build_name,
        pb.total_price,
        pb.status,
        pb.created_at,
        pb.updated_at,

        u.full_name,
        u.email,
        u.phone,
        u.address

     FROM pc_builds pb

     INNER JOIN users u
        ON pb.user_id = u.id

     WHERE pb.id = ?

     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $build_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$build = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$build) {
    header("Location: index.php?error=PC+build+not+found");
    exit();
}


/* =========================================
   FETCH BUILD ITEMS
========================================= */

$item_stmt = mysqli_prepare(
    $conn,
    "SELECT
        pbi.id,
        pbi.component_type,
        pbi.quantity,

        p.id AS product_id,
        p.name AS product_name,
        p.price,
        p.sale_price,
        p.stock,
        p.status AS product_status,

        pi.image

     FROM pc_build_items pbi

     INNER JOIN products p
        ON pbi.product_id = p.id

     LEFT JOIN product_images pi
        ON p.id = pi.product_id
        AND pi.is_primary = 1

     WHERE pbi.build_id = ?

     ORDER BY pbi.id ASC"
);

mysqli_stmt_bind_param(
    $item_stmt,
    "i",
    $build_id
);

mysqli_stmt_execute($item_stmt);

$items_result = mysqli_stmt_get_result($item_stmt);


/* =========================================
   STATUS
========================================= */

$status = $build['status'];

?>


<?php include "../partials/menu.php"; ?>


<div class="pc-view-page">


    <!-- =====================================
         PAGE HEADER
    ====================================== -->

    <div class="pc-view-header">

        <div>

            <div class="pc-breadcrumb">

                <a href="index.php">
                    PC Builds
                </a>

                <span>
                    /
                </span>

                <span>
                    Build Details
                </span>

            </div>


            <h1>
                PC Build Details
            </h1>

            <p>
                View complete PC build information and selected components.
            </p>

        </div>


        <a
            href="index.php"
            class="pc-back-btn"
        >
            ← Back to PC Builds
        </a>

    </div>


    <!-- =====================================
         BUILD INFORMATION
    ====================================== -->

    <div class="pc-detail-card">

        <div class="pc-card-header">

            <div>

                <h2>
                    Build Information
                </h2>

                <p>
                    Basic information about this saved PC build.
                </p>

            </div>

            <div class="pc-build-id">

                #<?php echo (int)$build['id']; ?>

            </div>

        </div>


        <div class="pc-detail-grid">


            <!-- BUILD NAME -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Build Name
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $build['build_name']
                        ?: 'Unnamed Build'
                    );

                    ?>

                </strong>

            </div>


            <!-- TOTAL PRICE -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Total Price
                </span>

                <strong class="pc-total-price">

                    Rs.

                    <?php

                    echo number_format(
                        (float)$build['total_price'],
                        2
                    );

                    ?>

                </strong>

            </div>


            <!-- STATUS -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Status
                </span>


                <?php if ($status === 'draft'): ?>

                    <span class="pc-status pc-status-draft">
                        Draft
                    </span>


                <?php elseif ($status === 'ready'): ?>

                    <span class="pc-status pc-status-ready">
                        Ready
                    </span>


                <?php elseif ($status === 'ordered'): ?>

                    <span class="pc-status pc-status-ordered">
                        Ordered
                    </span>


                <?php else: ?>

                    <span class="pc-status pc-status-other">

                        <?php

                        echo htmlspecialchars(
                            ucfirst($status)
                        );

                        ?>

                    </span>

                <?php endif; ?>

            </div>


            <!-- CREATED -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Created At
                </span>

                <strong>

                    <?php

                    echo date(
                        "d M Y, h:i A",
                        strtotime($build['created_at'])
                    );

                    ?>

                </strong>

            </div>


            <!-- UPDATED -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Last Updated
                </span>

                <strong>

                    <?php

                    echo date(
                        "d M Y, h:i A",
                        strtotime($build['updated_at'])
                    );

                    ?>

                </strong>

            </div>

        </div>

    </div>


    <!-- =====================================
         CUSTOMER INFORMATION
    ====================================== -->

    <div class="pc-detail-card">

        <div class="pc-card-header">

            <div>

                <h2>
                    Customer Information
                </h2>

                <p>
                    Customer details associated with this build.
                </p>

            </div>

        </div>


        <div class="pc-detail-grid">


            <!-- NAME -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Full Name
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $build['full_name']
                    );

                    ?>

                </strong>

            </div>


            <!-- EMAIL -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Email
                </span>

                <strong class="pc-break-text">

                    <?php

                    echo htmlspecialchars(
                        $build['email']
                    );

                    ?>

                </strong>

            </div>


            <!-- PHONE -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Phone
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $build['phone']
                        ?: 'Not provided'
                    );

                    ?>

                </strong>

            </div>


            <!-- ADDRESS -->

            <div class="pc-detail-item">

                <span class="pc-detail-label">
                    Address
                </span>

                <strong class="pc-address">

                    <?php

                    echo nl2br(
                        htmlspecialchars(
                            $build['address']
                            ?: 'Not provided'
                        )
                    );

                    ?>

                </strong>

            </div>

        </div>

    </div>


    <!-- =====================================
         SELECTED COMPONENTS
    ====================================== -->

    <div class="pc-detail-card">


        <div class="pc-card-header">

            <div>

                <h2>
                    Selected Components
                </h2>

                <p>
                    Products selected by the customer for this PC build.
                </p>

            </div>

        </div>


        <div class="pc-components-wrapper">

            <table class="pc-components-table">

                <thead>

                    <tr>

                        <th>
                            #
                        </th>

                        <th>
                            Image
                        </th>

                        <th>
                            Component
                        </th>

                        <th>
                            Product
                        </th>

                        <th>
                            Price
                        </th>

                        <th>
                            Qty
                        </th>

                        <th>
                            Subtotal
                        </th>

                        <th>
                            Product Status
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php

                $item_count = 0;

                $calculated_total = 0;

                ?>


                <?php if (mysqli_num_rows($items_result) > 0): ?>


                    <?php while ($item = mysqli_fetch_assoc($items_result)): ?>


                        <?php

                        $item_count++;

                        $price = !empty($item['sale_price'])
                            ? (float)$item['sale_price']
                            : (float)$item['price'];

                        $quantity = (int)$item['quantity'];

                        $subtotal = $price * $quantity;

                        $calculated_total += $subtotal;

                        ?>


                        <tr>


                            <!-- NUMBER -->

                            <td class="pc-item-number">

                                <?php
                                echo $item_count;
                                ?>

                            </td>


                            <!-- IMAGE -->

                            <td>

                                <?php if (!empty($item['image'])): ?>

                                    <img
                                        src="../../uploads/products/<?php echo htmlspecialchars($item['image']); ?>"
                                        alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                        class="pc-product-image"
                                    >

                                <?php else: ?>

                                    <div class="pc-no-image">
                                        No Image
                                    </div>

                                <?php endif; ?>

                            </td>


                            <!-- COMPONENT -->

                            <td>

                                <span class="pc-component-type">

                                    <?php

                                    echo htmlspecialchars(
                                        $item['component_type']
                                    );

                                    ?>

                                </span>

                            </td>


                            <!-- PRODUCT -->

                            <td>

                                <a
                                    href="../products/edit.php?id=<?php echo (int)$item['product_id']; ?>"
                                    class="pc-product-link"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $item['product_name']
                                    );

                                    ?>

                                </a>

                            </td>


                            <!-- PRICE -->

                            <td>

                                <span class="pc-item-price">

                                    Rs.

                                    <?php

                                    echo number_format(
                                        $price,
                                        2
                                    );

                                    ?>

                                </span>

                            </td>


                            <!-- QUANTITY -->

                            <td>

                                <span class="pc-quantity">

                                    <?php
                                    echo $quantity;
                                    ?>

                                </span>

                            </td>


                            <!-- SUBTOTAL -->

                            <td>

                                <strong class="pc-subtotal">

                                    Rs.

                                    <?php

                                    echo number_format(
                                        $subtotal,
                                        2
                                    );

                                    ?>

                                </strong>

                            </td>


                            <!-- PRODUCT STATUS -->

                            <td>


                                <?php if ($item['product_status'] === 'available'): ?>

                                    <span class="pc-status pc-status-ready">
                                        Available
                                    </span>


                                <?php elseif ($item['product_status'] === 'out_of_stock'): ?>

                                    <span class="pc-status pc-status-draft">
                                        Out of Stock
                                    </span>


                                <?php else: ?>

                                    <span class="pc-status pc-status-other">
                                        Inactive
                                    </span>

                                <?php endif; ?>


                            </td>


                        </tr>


                    <?php endwhile; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="8"
                            class="pc-empty"
                        >

                            <div class="pc-empty-icon">
                                ⚙
                            </div>

                            <strong>
                                No Components Found
                            </strong>

                            <p>
                                No products have been added to this PC build.
                            </p>

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>

            </table>

        </div>


        <!-- =====================================
             TOTAL BOX
        ====================================== -->

        <?php if ($item_count > 0): ?>


            <div class="pc-total-area">


                <div class="pc-total-box">


                    <div class="pc-total-row">

                        <span>
                            Total Components
                        </span>

                        <strong>
                            <?php echo $item_count; ?>
                        </strong>

                    </div>


                    <div class="pc-total-row">

                        <span>
                            Calculated Total
                        </span>

                        <strong>

                            Rs.

                            <?php

                            echo number_format(
                                $calculated_total,
                                2
                            );

                            ?>

                        </strong>

                    </div>


                    <div class="pc-total-row pc-grand-total">

                        <span>
                            Build Total
                        </span>

                        <strong>

                            Rs.

                            <?php

                            echo number_format(
                                (float)$build['total_price'],
                                2
                            );

                            ?>

                        </strong>

                    </div>


                </div>


            </div>


        <?php endif; ?>


    </div>


</div>


<!-- =====================================================
     PAGE CSS
===================================================== -->

<style>

/* =====================================================
   PAGE
===================================================== */

.pc-view-page {

    margin-left: 260px;

    min-height: 100vh;

    padding: 32px;

    background: #f6f7f8;

}


/* =====================================================
   HEADER
===================================================== */

.pc-view-header {

    display: flex;

    align-items: flex-end;

    justify-content: space-between;

    gap: 20px;

    margin-bottom: 25px;

}


.pc-view-header h1 {

    margin: 8px 0 0;

    font-size: 28px;

    font-weight: 700;

    color: #202223;

}


.pc-view-header p {

    margin: 7px 0 0;

    font-size: 14px;

    color: #6d7175;

}


/* =====================================================
   BREADCRUMB
===================================================== */

.pc-breadcrumb {

    display: flex;

    align-items: center;

    gap: 8px;

    font-size: 12px;

    color: #8c9196;

}


.pc-breadcrumb a {

    color: #008060;

    text-decoration: none;

    font-weight: 600;

}


.pc-breadcrumb a:hover {

    text-decoration: underline;

}


/* =====================================================
   BACK BUTTON
===================================================== */

.pc-back-btn {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding: 10px 15px;

    border-radius: 7px;

    background: #ffffff;

    border: 1px solid #dfe3e6;

    color: #42474c;

    text-decoration: none;

    font-size: 12px;

    font-weight: 600;

    white-space: nowrap;

    transition: .2s ease;

}


.pc-back-btn:hover {

    background: #f1f2f3;

    color: #202223;

}


/* =====================================================
   CARD
===================================================== */

.pc-detail-card {

    background: #ffffff;

    border: 1px solid #e1e3e5;

    border-radius: 12px;

    margin-bottom: 20px;

    overflow: hidden;

    box-shadow: 0 2px 10px rgba(0, 0, 0, .035);

}


/* =====================================================
   CARD HEADER
===================================================== */

.pc-card-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding: 20px 22px;

    border-bottom: 1px solid #eeeeee;

}


.pc-card-header h2 {

    margin: 0;

    font-size: 17px;

    font-weight: 700;

    color: #202223;

}


.pc-card-header p {

    margin: 5px 0 0;

    font-size: 12px;

    color: #8c9196;

}


.pc-build-id {

    padding: 7px 11px;

    background: #f1f2f3;

    border-radius: 6px;

    color: #61666a;

    font-size: 12px;

    font-weight: 700;

}


/* =====================================================
   DETAIL GRID
===================================================== */

.pc-detail-grid {

    display: grid;

    grid-template-columns: repeat(3, 1fr);

    gap: 0;

}


.pc-detail-item {

    padding: 20px 22px;

    min-height: 85px;

    border-right: 1px solid #eeeeee;

    border-bottom: 1px solid #eeeeee;

}


.pc-detail-item:nth-child(3n) {

    border-right: none;

}


.pc-detail-item:nth-last-child(-n + 3) {

    border-bottom: none;

}


.pc-detail-label {

    display: block;

    margin-bottom: 7px;

    color: #8c9196;

    font-size: 11px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: .4px;

}


.pc-detail-item strong {

    display: block;

    color: #303438;

    font-size: 13px;

    line-height: 1.5;

}


.pc-total-price {

    color: #008060 !important;

    font-size: 16px !important;

}


.pc-break-text {

    overflow-wrap: anywhere;

}


.pc-address {

    white-space: normal;

}


/* =====================================================
   STATUS
===================================================== */

.pc-status {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-width: 78px;

    padding: 7px 11px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: 700;

}


/* DRAFT */

.pc-status-draft {

    background: #fff4cc;

    color: #8a6500;

}


/* READY */

.pc-status-ready {

    background: #e8f5ef;

    color: #006e52;

}


/* ORDERED */

.pc-status-ordered {

    background: #e7f1ff;

    color: #1769aa;

}


/* OTHER */

.pc-status-other {

    background: #f1f2f3;

    color: #61666a;

}


/* =====================================================
   COMPONENT TABLE
===================================================== */

.pc-components-wrapper {

    width: 100%;

    overflow-x: auto;

}


.pc-components-table {

    width: 100%;

    min-width: 1050px;

    border-collapse: collapse;

}


.pc-components-table thead {

    background: #f8f9fa;

}


.pc-components-table th {

    padding: 14px 16px;

    text-align: left;

    border-bottom: 1px solid #e1e3e5;

    color: #6d7175;

    font-size: 10px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: .5px;

    white-space: nowrap;

}


.pc-components-table td {

    padding: 15px 16px;

    border-bottom: 1px solid #eeeeee;

    color: #303438;

    font-size: 13px;

    vertical-align: middle;

}


.pc-components-table tbody tr:hover {

    background: #fafafa;

}


.pc-components-table tbody tr:last-child td {

    border-bottom: none;

}


/* =====================================================
   PRODUCT IMAGE
===================================================== */

.pc-product-image {

    width: 58px;

    height: 58px;

    object-fit: cover;

    border-radius: 8px;

    border: 1px solid #e1e3e5;

    display: block;

}


.pc-no-image {

    width: 58px;

    height: 58px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #f1f3f5;

    border: 1px solid #e1e3e5;

    border-radius: 8px;

    color: #8c9196;

    font-size: 10px;

    text-align: center;

}


/* =====================================================
   ITEM NUMBER
===================================================== */

.pc-item-number {

    color: #8c9196 !important;

    font-weight: 600;

}


/* =====================================================
   COMPONENT TYPE
===================================================== */

.pc-component-type {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 5px;

    background: #f1f2f3;

    color: #42474c;

    font-size: 11px;

    font-weight: 700;

}


/* =====================================================
   PRODUCT LINK
===================================================== */

.pc-product-link {

    color: #198754;

    font-weight: 600;

    text-decoration: none;

    line-height: 1.4;

}


.pc-product-link:hover {

    color: #006e52;

    text-decoration: underline;

}


/* =====================================================
   PRICE
===================================================== */

.pc-item-price {

    color: #42474c;

    font-weight: 600;

    white-space: nowrap;

}


.pc-subtotal {

    color: #008060;

    white-space: nowrap;

}


/* =====================================================
   QUANTITY
===================================================== */

.pc-quantity {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    min-width: 30px;

    height: 28px;

    padding: 0 8px;

    background: #f1f2f3;

    border-radius: 6px;

    font-weight: 700;

}


/* =====================================================
   EMPTY
===================================================== */

.pc-empty {

    padding: 60px 20px !important;

    text-align: center;

    color: #8c9196 !important;

}


.pc-empty-icon {

    width: 55px;

    height: 55px;

    margin: 0 auto 12px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 50%;

    background: #e8f5ef;

    color: #008060;

    font-size: 22px;

}


.pc-empty strong {

    display: block;

    margin-bottom: 5px;

    color: #42474c;

    font-size: 14px;

}


.pc-empty p {

    margin: 0;

    font-size: 12px;

}


/* =====================================================
   TOTAL AREA
===================================================== */

.pc-total-area {

    display: flex;

    justify-content: flex-end;

    padding: 20px 22px;

    background: #fafafa;

    border-top: 1px solid #eeeeee;

}


.pc-total-box {

    width: 310px;

    border: 1px solid #e1e3e5;

    background: #ffffff;

    border-radius: 9px;

    overflow: hidden;

}


.pc-total-row {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    padding: 13px 15px;

    color: #61666a;

    font-size: 12px;

}


.pc-total-row strong {

    color: #303438;

}


.pc-grand-total {

    border-top: 1px solid #e1e3e5;

    background: #e8f5ef;

    color: #202223;

}


.pc-grand-total strong {

    color: #006e52;

    font-size: 17px;

}


/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 1100px) {

    .pc-detail-grid {

        grid-template-columns: repeat(2, 1fr);

    }


    .pc-detail-item:nth-child(3n) {

        border-right: 1px solid #eeeeee;

    }


    .pc-detail-item:nth-child(2n) {

        border-right: none;

    }


    .pc-detail-item:nth-last-child(-n + 3) {

        border-bottom: 1px solid #eeeeee;

    }


    .pc-detail-item:nth-last-child(-n + 2) {

        border-bottom: none;

    }

}


@media (max-width: 900px) {

    .pc-view-page {

        margin-left: 0;

        padding: 22px;

    }

}


@media (max-width: 650px) {

    .pc-view-page {

        padding: 15px;

    }


    .pc-view-header {

        align-items: flex-start;

        flex-direction: column;

    }


    .pc-view-header h1 {

        font-size: 23px;

    }


    .pc-view-header p {

        font-size: 12px;

    }


    .pc-detail-grid {

        grid-template-columns: 1fr;

    }


    .pc-detail-item {

        border-right: none !important;

        border-bottom: 1px solid #eeeeee !important;

    }


    .pc-detail-item:last-child {

        border-bottom: none !important;

    }


    .pc-card-header {

        padding: 17px;

    }


    .pc-card-header h2 {

        font-size: 15px;

    }


    .pc-total-area {

        padding: 15px;

    }


    .pc-total-box {

        width: 100%;

    }

}

</style>


<?php include "../partials/footer.php"; ?>
