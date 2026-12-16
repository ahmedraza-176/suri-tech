<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   FETCH USER ACTIVITY
========================================= */

$sql = "
    SELECT
        ua.id,
        ua.user_id,
        ua.login_time,
        ua.logout_time,
        ua.last_activity,
        ua.ip_address,

        u.full_name,
        u.email,
        u.role

    FROM user_activity ua

    LEFT JOIN users u
        ON ua.user_id = u.id

    ORDER BY ua.id DESC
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

            <h1>User Activity</h1>

            <p>
                Monitor registered user login and activity records.
            </p>

        </div>

    </div>


    <!-- =====================================
         SUCCESS MESSAGE
    ====================================== -->

    <?php if (isset($_GET['success'])): ?>

        <div class="alert alert-success">

            <?php

            echo htmlspecialchars(
                $_GET['success']
            );

            ?>

        </div>

    <?php endif; ?>


    <!-- =====================================
         ERROR MESSAGE
    ====================================== -->

    <?php if (isset($_GET['error'])): ?>

        <div class="alert alert-error">

            <?php

            echo htmlspecialchars(
                $_GET['error']
            );

            ?>

        </div>

    <?php endif; ?>


    <!-- =====================================
         USER ACTIVITY TABLE
    ====================================== -->

    <div class="admin-card">

        <div class="table-wrapper">

            <table class="admin-table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>User</th>

                        <th>Role</th>

                        <th>Login Time</th>

                        <th>Last Activity</th>

                        <th>Logout Time</th>

                        <th>IP Address</th>

                        <th>Status</th>

                    </tr>

                </thead>


                <tbody>


                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php $count = 1; ?>


                    <?php while ($activity = mysqli_fetch_assoc($result)): ?>

                        <tr>


                            <!-- NUMBER -->

                            <td>

                                <?php

                                echo $count++;

                                ?>

                            </td>


                            <!-- USER -->

                            <td>

                                <?php if (!empty($activity['full_name'])): ?>

                                    <strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $activity['full_name']
                                        );

                                        ?>

                                    </strong>

                                    <br>

                                    <small style="color:#777;">

                                        <?php

                                        echo htmlspecialchars(
                                            $activity['email']
                                        );

                                        ?>

                                    </small>

                                <?php else: ?>

                                    <strong>
                                        User #<?php echo (int)$activity['user_id']; ?>
                                    </strong>

                                <?php endif; ?>

                            </td>


                            <!-- ROLE -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    ucfirst(
                                        $activity['role'] ?? 'user'
                                    )
                                );

                                ?>

                            </td>


                            <!-- LOGIN TIME -->

                            <td>

                                <?php if (!empty($activity['login_time'])): ?>

                                    <?php

                                    echo date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $activity['login_time']
                                        )
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Not available
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- LAST ACTIVITY -->

                            <td>

                                <?php if (!empty($activity['last_activity'])): ?>

                                    <?php

                                    echo date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $activity['last_activity']
                                        )
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Not available
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- LOGOUT TIME -->

                            <td>

                                <?php if (!empty($activity['logout_time'])): ?>

                                    <?php

                                    echo date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $activity['logout_time']
                                        )
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Not logged out
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- IP ADDRESS -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $activity['ip_address'] ?: 'Unknown'
                                );

                                ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php if (empty($activity['logout_time'])): ?>

                                    <span
                                        class="status-badge status-success"
                                    >
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span
                                        class="status-badge status-secondary"
                                    >
                                        Logged Out
                                    </span>

                                <?php endif; ?>

                            </td>


                        </tr>

                    <?php endwhile; ?>


                <?php else: ?>

                    <tr>

                        <td
                            colspan="8"
                            class="empty-state"
                        >
                            No user activity found.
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