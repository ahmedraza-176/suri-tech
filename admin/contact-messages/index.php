<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   SEARCH
========================================= */

$search = trim($_GET['q'] ?? '');


/* =========================================
   FETCH CONTACT MESSAGES
========================================= */

if ($search !== '') {

    $sql = "
        SELECT
            id,
            name,
            email,
            phone,
            subject,
            message,
            status,
            created_at

        FROM contact_messages

        WHERE
            name LIKE ?
            OR email LIKE ?
            OR phone LIKE ?
            OR subject LIKE ?

        ORDER BY id DESC
    ";

    $stmt = mysqli_prepare($conn, $sql);

    $searchTerm = "%" . $search . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

} else {

    $sql = "
        SELECT
            id,
            name,
            email,
            phone,
            subject,
            message,
            status,
            created_at

        FROM contact_messages

        ORDER BY id DESC
    ";

    $result = mysqli_query($conn, $sql);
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

    <title>Contact Messages - E-Commerce Store</title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css?v=20261203"
    >

</head>

<body>


<?php include "../partials/menu.php"; ?>


<main class="admin-main">

<div class="page-content">


    <!-- =====================================
         PAGE HEADER
    ====================================== -->

    <div class="page-header">

        <div>

            <h1>Contact Messages</h1>

            <p>
                View and manage customer contact messages.
            </p>

        </div>

    </div>


    <!-- =====================================
         SUCCESS MESSAGE
    ====================================== -->

    <?php if (isset($_GET['success'])): ?>

        <div class="alert alert-success">

            <?php
            echo htmlspecialchars($_GET['success']);
            ?>

        </div>

    <?php endif; ?>


    <!-- =====================================
         ERROR MESSAGE
    ====================================== -->

    <?php if (isset($_GET['error'])): ?>

        <div class="alert alert-error">

            <?php
            echo htmlspecialchars($_GET['error']);
            ?>

        </div>

    <?php endif; ?>


    <!-- =====================================
         SEARCH CONTACT MESSAGES
    ====================================== -->

    <div class="admin-card">

        <form method="GET" action="index.php">

            <div class="form-group">

                <label for="search">
                    Search Messages
                </label>

                <input
                    type="text"
                    id="search"
                    name="q"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Name, email, phone or subject..."
                >

            </div>


            <div
                class="form-actions"
                style="margin-top: 10px;"
            >

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Search
                </button>


                <?php if ($search !== ''): ?>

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


    <!-- =====================================
         MESSAGES TABLE
    ====================================== -->

    <div class="admin-card">

        <div class="table-wrapper">

            <table class="admin-table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>Name</th>

                        <th>Email</th>

                        <th>Phone</th>

                        <th>Subject</th>

                        <th>Message</th>

                        <th>Status</th>

                        <th>Date</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>


                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php $count = 1; ?>


                    <?php while ($message = mysqli_fetch_assoc($result)): ?>

                        <tr>


                            <!-- NUMBER -->

                            <td>

                                <?php
                                echo $count++;
                                ?>

                            </td>


                            <!-- NAME -->

                            <td>

                                <strong>

                                    <?php

                                    echo htmlspecialchars(
                                        $message['name']
                                    );

                                    ?>

                                </strong>

                            </td>


                            <!-- EMAIL -->

                            <td>

                                <?php if (!empty($message['email'])): ?>

                                    <?php

                                    echo htmlspecialchars(
                                        $message['email']
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Not provided
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- PHONE -->

                            <td>

                                <?php if (!empty($message['phone'])): ?>

                                    <?php

                                    echo htmlspecialchars(
                                        $message['phone']
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Not provided
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- SUBJECT -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $message['subject'] ?: 'No Subject'
                                );

                                ?>

                            </td>


                            <!-- MESSAGE -->

                            <td>

                                <?php

                                $short_message = mb_strimwidth(
                                    $message['message'],
                                    0,
                                    60,
                                    '...'
                                );

                                echo htmlspecialchars(
                                    $short_message
                                );

                                ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php if ($message['status'] === 'unread'): ?>

                                    <span class="status status-pending">
                                        Unread
                                    </span>


                                <?php elseif ($message['status'] === 'read'): ?>

                                    <span class="status status-processing">
                                        Read
                                    </span>


                                <?php elseif ($message['status'] === 'replied'): ?>

                                    <span class="status status-confirmed">
                                        Replied
                                    </span>


                                <?php else: ?>

                                    <span class="status status-refunded">

                                        <?php

                                        echo htmlspecialchars(
                                            ucfirst($message['status'])
                                        );

                                        ?>

                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- DATE -->

                            <td>

                                <?php

                                echo date(
                                    "d M Y",
                                    strtotime($message['created_at'])
                                );

                                ?>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <a
                                    href="view.php?id=<?php echo (int)$message['id']; ?>"
                                    class="btn btn-sm btn-primary"
                                >
                                    View
                                </a>

                            </td>


                        </tr>

                    <?php endwhile; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="9"
                            class="empty-data"
                        >

                            <?php if ($search !== ''): ?>

                                No contact messages found for
                                "<strong><?= htmlspecialchars($search) ?></strong>".

                            <?php else: ?>

                                No contact messages found.

                            <?php endif; ?>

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

setTimeout(function () {

    const alerts = document.querySelectorAll('.alert');

    alerts.forEach(function (alert) {

        alert.classList.add('hide');

    });

}, 3000);

</script>


</body>
</html>