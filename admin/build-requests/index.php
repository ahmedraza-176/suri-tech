<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   FETCH BUILD REQUESTS
========================================= */

$sql = "
    SELECT
        br.id,
        br.budget,
        br.purpose,
        br.requirements,
        br.status,
        br.created_at,
        br.updated_at,

        u.full_name,
        u.email,
        u.phone

    FROM build_requests br

    INNER JOIN users u
        ON br.user_id = u.id

    ORDER BY br.id DESC
";

$result = mysqli_query($conn, $sql);

?>

<?php include "../partials/menu.php"; ?>


<div class="admin-content">

    <!-- =====================================
         PAGE HEADER
    ====================================== -->

    <div class="page-header">

        <div>

            <h1>Build Requests</h1>

            <p>
                Manage custom PC build requests from customers.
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
         BUILD REQUESTS TABLE
    ====================================== -->

    <div class="admin-card">

        <div class="table-wrapper">

            <table class="admin-table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>Customer</th>

                        <th>Email</th>

                        <th>Budget</th>

                        <th>Purpose</th>

                        <th>Status</th>

                        <th>Date</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>

                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php $count = 1; ?>


                    <?php while ($request = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <!-- NUMBER -->

                            <td>

                                <?php
                                echo $count++;
                                ?>

                            </td>


                            <!-- CUSTOMER -->

                            <td>

                                <strong>

                                    <?php

                                    echo htmlspecialchars(
                                        $request['full_name']
                                    );

                                    ?>

                                </strong>

                            </td>


                            <!-- EMAIL -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $request['email']
                                );

                                ?>

                            </td>


                            <!-- BUDGET -->

                            <td>

                                <?php if ($request['budget'] !== null): ?>

                                    Rs.

                                    <?php

                                    echo number_format(
                                        (float)$request['budget'],
                                        2
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Not specified
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- PURPOSE -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $request['purpose'] ?: 'Not specified'
                                );

                                ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php

                                $status = $request['status'];

                                ?>


                                <?php if ($status === 'pending'): ?>

                                    <span class="status-badge status-warning">
                                        Pending
                                    </span>


                                <?php elseif ($status === 'reviewing'): ?>

                                    <span class="status-badge status-info">
                                        Reviewing
                                    </span>


                                <?php elseif ($status === 'quoted'): ?>

                                    <span class="status-badge status-info">
                                        Quoted
                                    </span>


                                <?php elseif ($status === 'approved'): ?>

                                    <span class="status-badge status-success">
                                        Approved
                                    </span>


                                <?php elseif ($status === 'completed'): ?>

                                    <span class="status-badge status-success">
                                        Completed
                                    </span>


                                <?php elseif ($status === 'cancelled'): ?>

                                    <span class="status-badge status-secondary">
                                        Cancelled
                                    </span>


                                <?php else: ?>

                                    <span class="status-badge status-secondary">

                                        <?php

                                        echo htmlspecialchars(
                                            ucfirst($status)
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
                                    strtotime($request['created_at'])
                                );

                                ?>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <a
                                    href="view.php?id=<?php echo (int)$request['id']; ?>"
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
                            colspan="8"
                            class="empty-state"
                        >
                            No build requests found.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<?php include "../partials/footer.php"; ?>


<script>

setTimeout(function () {

    const alerts = document.querySelectorAll('.alert');

    alerts.forEach(function (alert) {

        alert.classList.add('hide');

    });

}, 3000);

</script>