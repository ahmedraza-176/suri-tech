<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   FETCH REVIEWS
========================================= */

$sql = "
    SELECT
        reviews.id,
        reviews.rating,
        reviews.review,
        reviews.product_id,
        reviews.status,
        reviews.created_at,

        users.full_name AS customer_name,

        products.name AS product_name

    FROM reviews

    LEFT JOIN users
        ON reviews.user_id = users.id

    LEFT JOIN products
        ON reviews.product_id = products.id

    ORDER BY reviews.created_at DESC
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

    <title>Reviews - E-Commerce Store</title>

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

                <h1>Reviews</h1>

                <p>
                    Manage customer product and store reviews.
                </p>

            </div>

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
             REVIEWS TABLE
        ========================================== -->

        <div class="admin-card">

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Customer</th>

                            <th>Product</th>

                            <th>Rating</th>

                            <th>Review</th>

                            <th>Status</th>

                            <th>Date</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if ($result && mysqli_num_rows($result) > 0): ?>

                        <?php $row_number = 1; ?>

                        <?php while ($review = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td><?php echo $row_number++; ?></td>


                                <!-- =================================
                                     CUSTOMER
                                ================================== -->

                                <td>

                                    <strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $review['customer_name']
                                            ?? 'Customer'
                                        );

                                        ?>

                                    </strong>

                                </td>


                                <!-- =================================
                                     PRODUCT
                                ================================== -->

                                <td>

                                    <?php

                                    echo htmlspecialchars(
                                        $review['product_id'] === null
                                            ? 'Store Review'
                                            : ($review['product_name'] ?? 'Product Deleted')
                                    );

                                    ?>

                                </td>


                                <!-- =================================
                                     RATING
                                ================================== -->

                                <td>

                                    <strong>

                                        <?php

                                        echo str_repeat(
                                            '★',
                                            (int) $review['rating']
                                        );

                                        ?>

                                    </strong>

                                    <span class="table-subtext">

                                        <?php
                                        echo (int) $review['rating'];
                                        ?>/5

                                    </span>

                                </td>


                                <!-- =================================
                                     REVIEW
                                ================================== -->

                                <td>

                                    <div class="question-text">

                                        <?php

                                        echo htmlspecialchars(
                                            $review['review']
                                            ?? 'No review text'
                                        );

                                        ?>

                                    </div>

                                </td>


                                <!-- =================================
                                     STATUS
                                ================================== -->

                                <td>

                                    <span
                                        class="status status-<?php echo htmlspecialchars($review['status']); ?>"
                                    >

                                        <?php

                                        echo htmlspecialchars(
                                            ucfirst(
                                                $review['status']
                                            )
                                        );

                                        ?>

                                    </span>

                                </td>


                                <!-- =================================
                                     DATE
                                ================================== -->

                                <td>

                                    <?php

                                    echo date(
                                        "d M Y",
                                        strtotime(
                                            $review['created_at']
                                        )
                                    );

                                    ?>

                                </td>


                                <!-- =================================
                                     ACTION
                                ================================== -->

                                <td>

                                    <div class="table-actions">


                                        <?php if ($review['status'] === 'pending'): ?>

                                            <a
                                                href="update-status.php?id=<?php echo $review['id']; ?>&status=approved"
                                                class="action-btn edit-btn"
                                            >
                                                Approve
                                            </a>

                                            <a
                                                href="update-status.php?id=<?php echo $review['id']; ?>&status=rejected"
                                                class="action-btn delete-btn"
                                            >
                                                Reject
                                            </a>


                                        <?php elseif ($review['status'] === 'approved'): ?>

                                            <a
                                                href="update-status.php?id=<?php echo $review['id']; ?>&status=rejected"
                                                class="action-btn delete-btn"
                                            >
                                                Reject
                                            </a>


                                        <?php else: ?>

                                            <a
                                                href="update-status.php?id=<?php echo $review['id']; ?>&status=approved"
                                                class="action-btn edit-btn"
                                            >
                                                Approve
                                            </a>

                                        <?php endif; ?>


                                    </div>

                                </td>


                            </tr>

                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td
                                colspan="8"
                                class="empty-table"
                            >

                                <div class="empty-state">

                                    <h3>
                                        No Reviews Found
                                    </h3>

                                    <p>
                                        Customer reviews will appear here.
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
