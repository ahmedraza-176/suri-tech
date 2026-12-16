<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET QUESTION ID
========================================= */

$question_id = intval($_GET['id'] ?? 0);

if ($question_id <= 0) {

    header("Location: index.php?error=Invalid+question+ID");
    exit();

}


/* =========================================
   FETCH QUESTION
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        product_questions.id,
        product_questions.product_id,
        product_questions.name,
        product_questions.email,
        product_questions.question,
        product_questions.is_private,
        product_questions.answer,
        product_questions.status,
        product_questions.created_at,

        products.name AS product_name

     FROM product_questions

     LEFT JOIN products
        ON product_questions.product_id = products.id

     WHERE product_questions.id = ?

     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $question_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$question = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   QUESTION NOT FOUND
========================================= */

if (!$question) {

    header(
        "Location: index.php?error=Question+not+found"
    );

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

    <title>Answer Product Question - E-Commerce Store</title>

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

                <h1>Answer Product Question</h1>

                <p>
                    Respond to the customer's product question.
                </p>

            </div>


            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Questions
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
             QUESTION CARD
        ========================================== -->

        <div class="admin-card">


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
                            Customer Name
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($question['name']); ?>"
                            readonly
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Email
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($question['email'] ?? ''); ?>"
                            readonly
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Product
                        </label>

                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($question['product_name'] ?? 'Product Deleted'); ?>"
                            readonly
                        >

                    </div>

                    <div class="form-group">
                        <label>Visibility</label>
                        <input
                            type="text"
                            value="<?php echo $question['is_private'] ? 'Private (admin only)' : 'Public after answer'; ?>"
                            readonly
                        >
                    </div>


                    <div class="form-group">

                        <label>
                            Question Date
                        </label>

                        <input
                            type="text"
                            value="<?php echo date('d M Y, h:i A', strtotime($question['created_at'])); ?>"
                            readonly
                        >

                    </div>


                </div>

            </div>


            <!-- =========================================
                 CUSTOMER QUESTION
            ========================================== -->

            <div class="form-section">

                <div class="form-section-title">

                    <h2>
                        Customer Question
                    </h2>

                </div>


                <div class="form-group">

                    <textarea
                        rows="5"
                        readonly
                    ><?php echo htmlspecialchars($question['question']); ?></textarea>

                </div>

            </div>


            <!-- =========================================
                 ANSWER FORM
            ========================================== -->

            <form
                action="answer-process.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="question_id"
                    value="<?php echo $question['id']; ?>"
                >


                <div class="form-section">

                    <div class="form-section-title">

                        <h2>
                            Admin Answer
                        </h2>

                        <p>
                            Write your response to the customer.
                        </p>

                    </div>


                    <div class="form-group">

                        <label for="answer">

                            Answer

                            <span>*</span>

                        </label>


                        <textarea
                            id="answer"
                            name="answer"
                            rows="7"
                            placeholder="Write your answer here..."
                            required
                        ><?php echo htmlspecialchars($question['answer'] ?? ''); ?></textarea>

                    </div>


                </div>


                <!-- =========================================
                     FORM ACTIONS
                ========================================== -->

                <div class="form-actions">


                    <a
                        href="index.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>


                    <button
                        type="submit"
                        name="save_answer"
                        class="btn btn-primary"
                    >
                        Save Answer
                    </button>


                </div>


            </form>


        </div>

    </div>

</main>


<?php include "../partials/footer.php"; ?>


</body>

</html>