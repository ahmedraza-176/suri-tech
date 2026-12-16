<?php

require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . "/../../config/connection.php";

if (empty($_SESSION['customers_csrf'])) {
    $_SESSION['customers_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['customers_csrf'];

// =========================================
// SEARCH & FILTER
// =========================================

$search = trim($_GET['q'] ?? '');

$status = trim($_GET['status'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $customerId = (int) ($_POST['customer_id'] ?? 0);

    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        header('Location: index.php?error=' . urlencode('Invalid request. Please try again.'));
        exit();
    }

    if ($customerId <= 0 || !in_array($action, ['block', 'unblock'], true)) {
        header('Location: index.php?error=' . urlencode('Invalid customer account action.'));
        exit();
    }

    $newStatus = $action === 'unblock' ? 'active' : 'inactive';
    $statusStmt = mysqli_prepare(
        $conn,
        "UPDATE users
         SET status = ?
         WHERE id = ? AND role = 'customer'
         LIMIT 1"
    );

    if (!$statusStmt) {
        error_log('Customer account status prepare error: ' . mysqli_error($conn));
        header('Location: index.php?error=' . urlencode('Could not update the customer account.'));
        exit();
    }

    mysqli_stmt_bind_param($statusStmt, 'si', $newStatus, $customerId);
    try {
        $statusUpdated = mysqli_stmt_execute($statusStmt);
        $affectedRows = mysqli_stmt_affected_rows($statusStmt);
    } catch (mysqli_sql_exception $exception) {
        error_log('Customer account status update error: ' . $exception->getMessage());
        $statusUpdated = false;
        $affectedRows = 0;
    }
    mysqli_stmt_close($statusStmt);

    if (!$statusUpdated) {
        header('Location: index.php?error=' . urlencode('Could not update the customer account.'));
        exit();
    }

    if ($affectedRows === 0) {
        $existsStmt = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE id = ? AND role = 'customer' LIMIT 1"
        );
        if (!$existsStmt) {
            error_log('Customer account existence check prepare error: ' . mysqli_error($conn));
            header('Location: index.php?error=' . urlencode('Could not verify the customer account.'));
            exit();
        }
        mysqli_stmt_bind_param($existsStmt, 'i', $customerId);
        if (!$existsStmt->execute()) {
            error_log('Customer account existence check failed: ' . $existsStmt->error);
            $existsStmt->close();
            header('Location: index.php?error=' . urlencode('Could not verify the customer account.'));
            exit();
        }
        $customerExists = $existsStmt->get_result()->num_rows > 0;
        $existsStmt->close();

        if (!$customerExists) {
            header('Location: index.php?error=' . urlencode('Customer account not found.'));
            exit();
        }
    }

    $message = $action === 'block'
        ? 'Customer account blocked. The customer cannot sign in until unblocked.'
        : 'Customer account unblocked.';
    header('Location: index.php?' . http_build_query([
        'success' => $message,
        'q' => $search,
        'status' => $status,
    ]));
    exit();
}


// =========================================
// FETCH CUSTOMERS
// =========================================

$sql = "
    SELECT
        users.id,
        users.full_name,
        users.email,
        users.phone,
        users.status,
        users.created_at,

        COUNT(orders.id) AS total_orders

    FROM users

    LEFT JOIN orders
        ON users.id = orders.user_id

    WHERE users.role = 'customer'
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
            users.full_name LIKE '%$searchEscaped%'
            OR users.email LIKE '%$searchEscaped%'
            OR users.phone LIKE '%$searchEscaped%'
        )
    ";
}


// =========================================
// STATUS FILTER
// =========================================

if ($status !== '') {

    $statusEscaped = mysqli_real_escape_string(
        $conn,
        $status
    );

    $sql .= "
        AND users.status = '$statusEscaped'
    ";
}


// =========================================
// GROUP & ORDER
// =========================================

$sql .= "

    GROUP BY
        users.id,
        users.full_name,
        users.email,
        users.phone,
        users.status,
        users.created_at

    ORDER BY users.created_at DESC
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

    <title>
        Customers - E-Commerce Store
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
                    Customers
                </h1>

                <p>
                    Manage registered customers.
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
                            Search Customer
                        </label>

                        <input
                            type="text"
                            id="search"
                            name="q"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Name, email or phone..."
                        >

                    </div>


                    <!-- STATUS -->

                    <div class="form-group">

                        <label for="status">
                            Status
                        </label>

                        <select
                            id="status"
                            name="status"
                        >

                            <option value="">
                                All Status
                            </option>

                            <option
                                value="active"
                                <?php echo ($status === 'active') ? 'selected' : ''; ?>
                            >
                                Active
                            </option>

                            <option
                                value="inactive"
                                <?php echo ($status === 'inactive') ? 'selected' : ''; ?>
                            >
                                Inactive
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
                        $status !== ''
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
             CUSTOMERS TABLE
        ========================================== -->

        <div class="admin-card">

            <div class="table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>
                                Customer
                            </th>

                            <th>
                                Email
                            </th>

                            <th>
                                Phone
                            </th>

                            <th>
                                Orders
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Joined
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
                            $customer =
                            mysqli_fetch_assoc($result)
                        ): ?>


                            <tr>


                                <!-- ID -->

                                <td>

                                    <?php
                                    echo $row_number++;
                                    ?>

                                </td>


                                <!-- CUSTOMER -->

                                <td>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $customer['full_name']
                                        );
                                        ?>

                                    </strong>

                                </td>


                                <!-- EMAIL -->

                                <td>

                                    <?php
                                    echo htmlspecialchars(
                                        $customer['email']
                                    );
                                    ?>

                                </td>


                                <!-- PHONE -->

                                <td>

                                    <?php

                                    echo !empty(
                                        $customer['phone']
                                    )
                                        ? htmlspecialchars(
                                            $customer['phone']
                                        )
                                        : '—';

                                    ?>

                                </td>


                                <!-- ORDERS -->

                                <td>

                                    <strong>

                                        <?php
                                        echo (int)
                                            $customer['total_orders'];
                                        ?>

                                    </strong>

                                </td>


                                <!-- STATUS -->

                                <td>

                                    <span
                                        class="status status-<?php
                                        echo htmlspecialchars(
                                            $customer['status']
                                        );
                                        ?>"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            ucfirst(
                                                $customer['status']
                                            )
                                        );
                                        ?>

                                    </span>

                                </td>


                                <!-- JOINED -->

                                <td>

                                    <?php

                                    echo date(
                                        "d M Y",
                                        strtotime(
                                            $customer['created_at']
                                        )
                                    );

                                    ?>

                                </td>


                                <!-- ACTIONS -->

                                <td>

                                    <div class="table-actions">

                                        <a
                                            href="view.php?id=<?php echo $customer['id']; ?>"
                                            class="action-btn edit-btn"
                                        >
                                            View
                                        </a>

                                        <form method="POST" action="index.php" onsubmit="return confirm('<?php echo $customer['status'] === 'active' ? 'Block' : 'Unblock'; ?> this customer account?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="customer_id" value="<?php echo (int) $customer['id']; ?>">
                                            <input type="hidden" name="action" value="<?php echo $customer['status'] === 'active' ? 'block' : 'unblock'; ?>">
                                            <button type="submit" class="action-btn <?php echo $customer['status'] === 'active' ? 'delete-btn' : 'edit-btn'; ?>">
                                                <?php echo $customer['status'] === 'active' ? 'Block' : 'Unblock'; ?>
                                            </button>
                                        </form>

                                    </div>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <!-- EMPTY STATE -->

                        <tr>

                            <td
                                colspan="8"
                                class="empty-table"
                            >

                                <div class="empty-state">


                                    <?php if (
                                        $search !== '' ||
                                        $status !== ''
                                    ): ?>

                                        <h3>
                                            No Customers Found
                                        </h3>

                                        <p>
                                            No customers match your search or filter.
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
                                            No Customers Found
                                        </h3>

                                        <p>
                                            Registered customers will appear here.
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
========================================= -->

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