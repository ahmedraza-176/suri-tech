<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   FETCH VISITORS
========================================= */

$sql = "
    SELECT
        va.id,
        va.session_id,
        va.user_id,
        va.ip_address,
        va.user_agent,
        va.visit_time,
        va.last_activity,
        va.leave_time,

        u.full_name,
        u.email

    FROM visitor_activity va

    LEFT JOIN users u
        ON va.user_id = u.id

    ORDER BY va.id DESC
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

            <h1>Visitors</h1>

            <p>
                Monitor website visitor activity.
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
         VISITORS TABLE
    ====================================== -->

    <div class="admin-card">

        <div class="table-wrapper">

            <table class="admin-table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>Visitor</th>

                        <th>Session ID</th>

                        <th>IP Address</th>

                        <th>Visit Time</th>

                        <th>Last Activity</th>

                        <th>Leave Time</th>

                        <th>Status</th>

                    </tr>

                </thead>


                <tbody>


                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php $count = 1; ?>


                    <?php while ($visitor = mysqli_fetch_assoc($result)): ?>

                        <tr>


                            <!-- NUMBER -->

                            <td>

                                <?php

                                echo $count++;

                                ?>

                            </td>


                            <!-- VISITOR -->

                            <td>

                                <?php if (!empty($visitor['full_name'])): ?>

                                    <strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $visitor['full_name']
                                        );

                                        ?>

                                    </strong>

                                    <br>

                                    <small
                                        style="color:#777;"
                                    >

                                        <?php

                                        echo htmlspecialchars(
                                            $visitor['email']
                                        );

                                        ?>

                                    </small>

                                <?php else: ?>

                                    <strong>
                                        Guest Visitor
                                    </strong>

                                <?php endif; ?>

                            </td>


                            <!-- SESSION ID -->

                            <td>

                                <span
                                    style="
                                        font-family:monospace;
                                        font-size:12px;
                                    "
                                >

                                    <?php

                                    $session_id =
                                        $visitor['session_id'];

                                    if (strlen($session_id) > 18) {

                                        echo htmlspecialchars(
                                            substr($session_id, 0, 18)
                                        ) . '...';

                                    } else {

                                        echo htmlspecialchars(
                                            $session_id
                                        );

                                    }

                                    ?>

                                </span>

                            </td>


                            <!-- IP -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $visitor['ip_address'] ?: 'Unknown'
                                );

                                ?>

                            </td>


                            <!-- VISIT TIME -->

                            <td>

                                <?php

                                echo date(
                                    "d M Y, h:i A",
                                    strtotime(
                                        $visitor['visit_time']
                                    )
                                );

                                ?>

                            </td>


                            <!-- LAST ACTIVITY -->

                            <td>

                                <?php if (!empty($visitor['last_activity'])): ?>

                                    <?php

                                    echo date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $visitor['last_activity']
                                        )
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Not available
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- LEAVE TIME -->

                            <td>

                                <?php if (!empty($visitor['leave_time'])): ?>

                                    <?php

                                    echo date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $visitor['leave_time']
                                        )
                                    );

                                    ?>

                                <?php else: ?>

                                    <span style="color:#777;">
                                        Still active
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php if (empty($visitor['leave_time'])): ?>

                                    <span
                                        class="status-badge status-success"
                                    >
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span
                                        class="status-badge status-secondary"
                                    >
                                        Left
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
                            No visitor activity found.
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