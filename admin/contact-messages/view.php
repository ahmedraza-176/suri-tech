<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET MESSAGE ID
========================================= */

$message_id = intval($_GET['id'] ?? 0);

if ($message_id <= 0) {

    header("Location: index.php?error=Invalid+message+ID");
    exit();

}


/* =========================================
   FETCH CONTACT MESSAGE
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        name,
        email,
        phone,
        subject,
        message,
        status,
        created_at

     FROM contact_messages

     WHERE id = ?

     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $message_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$message = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$message) {

    header("Location: index.php?error=Message+not+found");
    exit();

}


/* =========================================
   AUTO MARK UNREAD AS READ
========================================= */

if ($message['status'] === 'unread') {

    $update_stmt = mysqli_prepare(
        $conn,
        "UPDATE contact_messages
         SET status = 'read'
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $update_stmt,
        "i",
        $message_id
    );

    mysqli_stmt_execute($update_stmt);

    mysqli_stmt_close($update_stmt);

    $message['status'] = 'read';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Message - E-Commerce Store</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">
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

            <h1>Contact Message</h1>

            <p>
                View customer message and update its status.
            </p>

        </div>


        <div>

            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Messages
            </a>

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
         CUSTOMER INFORMATION
    ====================================== -->

    <div class="admin-card">

        <div class="card-header">

            <h2>Customer Information</h2>

        </div>


        <div class="contact-detail-grid">


            <!-- NAME -->

            <div class="contact-detail-item">

                <span class="contact-detail-label">
                    Name
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $message['name']
                    );

                    ?>

                </strong>

            </div>


            <!-- EMAIL -->

            <div class="contact-detail-item">

                <span class="contact-detail-label">
                    Email
                </span>

                <strong>

                    <?php if (!empty($message['email'])): ?>

                        <?php

                        echo htmlspecialchars(
                            $message['email']
                        );

                        ?>

                    <?php else: ?>

                        Not provided

                    <?php endif; ?>

                </strong>

            </div>


            <!-- PHONE -->

            <div class="contact-detail-item">

                <span class="contact-detail-label">
                    Phone
                </span>

                <strong>

                    <?php if (!empty($message['phone'])): ?>

                        <?php

                        echo htmlspecialchars(
                            $message['phone']
                        );

                        ?>

                    <?php else: ?>

                        Not provided

                    <?php endif; ?>

                </strong>

            </div>


            <!-- DATE -->

            <div class="contact-detail-item">

                <span class="contact-detail-label">
                    Received At
                </span>

                <strong>

                    <?php

                    echo date(
                        "d M Y, h:i A",
                        strtotime($message['created_at'])
                    );

                    ?>

                </strong>

            </div>


            <!-- STATUS -->

            <div class="contact-detail-item">

                <span class="contact-detail-label">
                    Current Status
                </span>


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

            </div>

        </div>

    </div>


    <!-- =====================================
         MESSAGE DETAILS
    ====================================== -->

    <div class="admin-card">

        <div class="card-header">

            <h2>Message Details</h2>

        </div>


        <!-- SUBJECT -->

        <div class="form-group">

            <label>
                Subject
            </label>

            <div class="contact-message-value contact-message-subject">

                <?php

                echo htmlspecialchars(
                    $message['subject'] ?: 'No Subject'
                );

                ?>

            </div>

        </div>


        <!-- MESSAGE -->

        <div class="form-group">

            <label>
                Customer Message
            </label>

            <div class="contact-message-value contact-message-body">

                <?php

                echo htmlspecialchars(
                    $message['message']
                );

                ?>

            </div>

        </div>

    </div>


    <!-- =====================================
         UPDATE STATUS
    ====================================== -->

    <div class="admin-card">

        <div class="card-header">

            <h2>Update Message Status</h2>

        </div>


        <form
            action="update-status.php"
            method="POST"
        >

            <input
                type="hidden"
                name="message_id"
                value="<?php echo (int)$message['id']; ?>"
            >


            <div class="form-group">

                <label for="status">
                    Status
                </label>

                <select
                    name="status"
                    id="status"
                    class="form-control"
                    required
                >

                    <option
                        value="unread"
                        <?php
                        echo $message['status'] === 'unread'
                            ? 'selected'
                            : '';
                        ?>
                    >
                        Unread
                    </option>


                    <option
                        value="read"
                        <?php
                        echo $message['status'] === 'read'
                            ? 'selected'
                            : '';
                        ?>
                    >
                        Read
                    </option>


                    <option
                        value="replied"
                        <?php
                        echo $message['status'] === 'replied'
                            ? 'selected'
                            : '';
                        ?>
                    >
                        Replied
                    </option>

                </select>

            </div>


            <div class="contact-message-actions">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Update Status
                </button>

            </div>

        </form>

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