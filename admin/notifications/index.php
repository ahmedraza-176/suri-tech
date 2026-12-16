<?php
require_once __DIR__ . '/../auth/admin-guard.php';



if (!isset($_SESSION['admin_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../../config/connection.php";

if (empty($_SESSION['admin_notifications_csrf'])) {
    $_SESSION['admin_notifications_csrf'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['admin_notifications_csrf'], $submittedToken)
    ) {
        $errorMessage = 'The request could not be verified. Please try again.';
    } else {
        $markReadStmt = $conn->prepare(
            'UPDATE admin_notifications SET read_at = NOW() WHERE read_at IS NULL'
        );

        if (!$markReadStmt) {
            error_log('Admin notification read prepare error: ' . $conn->error);
            $errorMessage = 'Notifications could not be updated. Please try again.';
        } elseif (!$markReadStmt->execute()) {
            error_log('Admin notification read update error: ' . $markReadStmt->error);
            $errorMessage = 'Notifications could not be updated. Please try again.';
            $markReadStmt->close();
        } else {
            $successMessage = 'All notifications marked as read.';
            $markReadStmt->close();
        }
    }
}

$unreadCount = 0;
$unreadResult = mysqli_query(
    $conn,
    'SELECT COUNT(*) AS total FROM admin_notifications WHERE read_at IS NULL'
);

if ($unreadResult) {
    $unreadCount = (int) mysqli_fetch_assoc($unreadResult)['total'];
} else {
    error_log('Admin notification count query error: ' . mysqli_error($conn));
    $errorMessage = 'Notifications could not be loaded. Please check the admin notification table setup.';
}

$notifications = [];
$notificationsResult = mysqli_query(
    $conn,
    'SELECT id, event_type, title, message, created_at, read_at
     FROM admin_notifications
     ORDER BY created_at DESC, id DESC
     LIMIT 100'
);

if ($notificationsResult) {
    while ($notification = mysqli_fetch_assoc($notificationsResult)) {
        $notifications[] = $notification;
    }
} else {
    error_log('Admin notification list query error: ' . mysqli_error($conn));
    $errorMessage = 'Notifications could not be loaded. Please check the admin notification table setup.';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - E-Commerce Store</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">
</head>
<body>

<?php include "../partials/menu.php"; ?>

<main class="admin-main">
    <div class="page-content">
        <div class="page-header">
            <div>
                <h1>Customer Notifications</h1>
                <p>Customer registrations, logins, logouts, guest orders, and guest requests appear here with their date and time.</p>
            </div>
            <?php if ($unreadCount > 0): ?>
                <form method="POST" action="index.php">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['admin_notifications_csrf'], ENT_QUOTES, 'UTF-8'); ?>"
                    >
                    <button class="btn btn-primary" type="submit">Mark all as read</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($successMessage !== ''): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="admin-card">
            <div class="table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Notification</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($notifications): ?>
                            <?php foreach ($notifications as $notification): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <br>
                                        <small><?php echo htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8'); ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $eventLabels = [
                                            'customer_registered' => 'Registration',
                                            'customer_login' => 'Login',
                                            'customer_logout' => 'Logout',
                                            'guest_order_placed' => 'Guest order',
                                            'guest_device_request' => 'Guest device request',
                                        ];
                                        echo htmlspecialchars(
                                            $eventLabels[$notification['event_type']] ?? 'Customer activity',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars(date('d M Y, h:i A', strtotime($notification['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td><?php echo $notification['read_at'] === null ? 'Unread' : 'Read'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No customer notifications yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

</body>
</html>
