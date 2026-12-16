<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";


/* =========================================
   GET REQUEST ID
========================================= */

$request_id = intval($_GET['id'] ?? 0);

if ($request_id <= 0) {

    header("Location: index.php?error=Invalid+request+ID");
    exit();

}


/* =========================================
   FETCH BUILD REQUEST
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        br.id,
        br.user_id,
        br.budget,
        br.purpose,
        br.requirements,
        br.admin_notes,
        br.status,
        br.created_at,
        br.updated_at,

        u.full_name,
        u.email,
        u.phone,
        u.address

     FROM build_requests br

     INNER JOIN users u
        ON br.user_id = u.id

     WHERE br.id = ?

     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $request_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$request = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$request) {

    header("Location: index.php?error=Build+request+not+found");
    exit();

}

?>

<?php include "../partials/menu.php"; ?>


<div class="admin-content">

    <!-- =====================================
         PAGE HEADER
    ====================================== -->

    <div class="page-header">

        <div>

            <h1>Build Request Details</h1>

            <p>
                View and manage customer's custom PC build request.
            </p>

        </div>


        <div>

            <a
                href="index.php"
                class="btn btn-secondary"
            >
                ← Back to Build Requests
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
         REQUEST INFORMATION
    ====================================== -->

    <div class="admin-card">

        <div class="card-header">

            <h2>Request Information</h2>

        </div>


        <div class="detail-grid">


            <!-- REQUEST ID -->

            <div class="detail-item">

                <span class="detail-label">
                    Request ID
                </span>

                <strong>

                    #<?php

                    echo (int)$request['id'];

                    ?>

                </strong>

            </div>


            <!-- BUDGET -->

            <div class="detail-item">

                <span class="detail-label">
                    Budget
                </span>

                <strong>

                    <?php if ($request['budget'] !== null): ?>

                        Rs.

                        <?php

                        echo number_format(
                            (float)$request['budget'],
                            2
                        );

                        ?>

                    <?php else: ?>

                        Not specified

                    <?php endif; ?>

                </strong>

            </div>


            <!-- PURPOSE -->

            <div class="detail-item">

                <span class="detail-label">
                    Purpose
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $request['purpose'] ?: 'Not specified'
                    );

                    ?>

                </strong>

            </div>


            <!-- STATUS -->

            <div class="detail-item">

                <span class="detail-label">
                    Current Status
                </span>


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

            </div>


            <!-- CREATED DATE -->

            <div class="detail-item">

                <span class="detail-label">
                    Created At
                </span>

                <strong>

                    <?php

                    echo date(
                        "d M Y, h:i A",
                        strtotime($request['created_at'])
                    );

                    ?>

                </strong>

            </div>


            <!-- UPDATED DATE -->

            <div class="detail-item">

                <span class="detail-label">
                    Last Updated
                </span>

                <strong>

                    <?php

                    echo date(
                        "d M Y, h:i A",
                        strtotime($request['updated_at'])
                    );

                    ?>

                </strong>

            </div>

        </div>

    </div>


    <!-- =====================================
         CUSTOMER INFORMATION
    ====================================== -->

    <div class="admin-card">

        <div class="card-header">

            <h2>Customer Information</h2>

        </div>


        <div class="detail-grid">


            <!-- NAME -->

            <div class="detail-item">

                <span class="detail-label">
                    Full Name
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $request['full_name']
                    );

                    ?>

                </strong>

            </div>


            <!-- EMAIL -->

            <div class="detail-item">

                <span class="detail-label">
                    Email
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $request['email']
                    );

                    ?>

                </strong>

            </div>


            <!-- PHONE -->

            <div class="detail-item">

                <span class="detail-label">
                    Phone
                </span>

                <strong>

                    <?php

                    echo htmlspecialchars(
                        $request['phone'] ?: 'Not provided'
                    );

                    ?>

                </strong>

            </div>


            <!-- ADDRESS -->

            <div class="detail-item">

                <span class="detail-label">
                    Address
                </span>

                <strong>

                    <?php

                    echo nl2br(
                        htmlspecialchars(
                            $request['address'] ?: 'Not provided'
                        )
                    );

                    ?>

                </strong>

            </div>

        </div>

    </div>


    <!-- =====================================
         CUSTOMER REQUIREMENTS
    ====================================== -->

    <div class="admin-card">

        <div class="card-header">

            <h2>Customer Requirements</h2>

        </div>


        <div
            style="
                padding:20px;
                background:#f8f9fa;
                border:1px solid #e1e3e5;
                border-radius:8px;
                line-height:1.7;
                white-space:pre-wrap;
            "
        >

            <?php

            echo htmlspecialchars(
                $request['requirements'] ?: 'No requirements provided.'
            );

            ?>

        </div>

    </div>


    <!-- =====================================
         ADMIN UPDATE
    ====================================== -->

    <div class="admin-card">

        <div class="card-header">

            <h2>Admin Management</h2>

        </div>


        <form
            action="update-status.php"
            method="POST"
        >

            <input
                type="hidden"
                name="request_id"
                value="<?php echo (int)$request['id']; ?>"
            >


            <!-- STATUS -->

            <div class="form-group">

                <label for="status">
                    Request Status
                </label>

                <select
                    name="status"
                    id="status"
                    class="form-control"
                    required
                >

                    <option
                        value="pending"
                        <?php echo $request['status'] === 'pending' ? 'selected' : ''; ?>
                    >
                        Pending
                    </option>

                    <option
                        value="reviewing"
                        <?php echo $request['status'] === 'reviewing' ? 'selected' : ''; ?>
                    >
                        Reviewing
                    </option>

                    <option
                        value="quoted"
                        <?php echo $request['status'] === 'quoted' ? 'selected' : ''; ?>
                    >
                        Quoted
                    </option>

                    <option
                        value="approved"
                        <?php echo $request['status'] === 'approved' ? 'selected' : ''; ?>
                    >
                        Approved
                    </option>

                    <option
                        value="completed"
                        <?php echo $request['status'] === 'completed' ? 'selected' : ''; ?>
                    >
                        Completed
                    </option>

                    <option
                        value="cancelled"
                        <?php echo $request['status'] === 'cancelled' ? 'selected' : ''; ?>
                    >
                        Cancelled
                    </option>

                </select>

            </div>


            <!-- ADMIN NOTES -->

            <div class="form-group">

                <label for="admin_notes">
                    Admin Notes
                </label>

                <textarea
                    name="admin_notes"
                    id="admin_notes"
                    class="form-control"
                    rows="6"
                    placeholder="Enter notes about this request..."
                ><?php echo htmlspecialchars($request['admin_notes'] ?? ''); ?></textarea>

            </div>


            <!-- BUTTON -->

            <div
                style="
                    display:flex;
                    justify-content:flex-end;
                    margin-top:20px;
                "
            >

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Update Request
                </button>

            </div>

        </form>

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