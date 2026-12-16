<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   FETCH PRODUCT QUESTIONS
========================================= */

$sql = "
    SELECT
        product_questions.id,
        product_questions.name,
        product_questions.email,
        product_questions.question,
        product_questions.answer,
        product_questions.is_private,
        product_questions.status,
        product_questions.created_at,

        products.name AS product_name

    FROM product_questions

    LEFT JOIN products
        ON product_questions.product_id = products.id

    ORDER BY product_questions.created_at DESC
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

    <title>Product Questions - E-Commerce Store</title>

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

                <h1>Product Questions</h1>

                <p>
                    Manage customer questions about products.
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
             QUESTIONS TABLE
        ========================================== -->

        <div class="admin-card">

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>Customer</th>

                            <th>Product</th>

                            <th>Question</th>

                            <th>Visibility</th>

                            <th>Status</th>

                            <th>Date</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if ($result && mysqli_num_rows($result) > 0): ?>


                        <?php while ($question = mysqli_fetch_assoc($result)): ?>

                            <tr>


                                <!-- =================================
                                     CUSTOMER
                                ================================== -->

                                <td>

                                    <div>

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $question['name']
                                            );
                                            ?>

                                        </strong>


                                        <?php if (!empty($question['email'])): ?>

                                            <span class="table-subtext">

                                                <?php
                                                echo htmlspecialchars(
                                                    $question['email']
                                                );
                                                ?>

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>


                                <!-- =================================
                                     PRODUCT
                                ================================== -->

                                <td>

                                    <?php
                                    echo htmlspecialchars(
                                        $question['product_name']
                                        ?? 'Product Deleted'
                                    );
                                    ?>

                                </td>


                                <!-- =================================
                                     QUESTION
                                ================================== -->

                                <td>

                                    <div class="question-text">

                                        <?php
                                        echo nl2br(
                                            htmlspecialchars(
                                                $question['question']
                                            )
                                        );
                                        ?>

                                    </div>

                                </td>

                                <td>
                                    <strong>
                                        <?php echo $question['is_private'] ? 'Private' : 'Public after answer'; ?>
                                    </strong>
                                </td>


                                <!-- =================================
                                     STATUS
                                ================================== -->

                                <td>

                                    <span
                                        class="status status-<?php echo htmlspecialchars($question['status']); ?>"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            ucfirst(
                                                $question['status']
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
                                            $question['created_at']
                                        )
                                    );
                                    ?>

                                </td>


                                <!-- =================================
                                     ACTIONS
                                ================================== -->

                                <td>

                                    <div class="table-actions">

                                        <a
                                            href="answer.php?id=<?php echo $question['id']; ?>"
                                            class="action-btn edit-btn"
                                        >
                                            <?php
                                            echo $question['status'] === 'answered'
                                                ? 'View / Edit'
                                                : 'Answer';
                                            ?>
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
                                colspan="7"
                                class="empty-table"
                            >

                                <div class="empty-state">

                                    <h3>
                                        No Product Questions
                                    </h3>

                                    <p>
                                        Customer product questions
                                        will appear here.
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