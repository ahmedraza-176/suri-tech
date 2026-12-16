<?php

require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . '/../../config/connection.php';

$currentAdminId = (int) $_SESSION['admin_id'];

if (empty($_SESSION['admins_csrf'])) {
    $_SESSION['admins_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['admins_csrf'];

function redirectAdminAccounts(string $key, string $message): void
{
    header('Location: index.php?' . http_build_query([$key => $message]));
    exit;
}

function countActiveAdmins(mysqli $conn): ?int
{
    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM users
         WHERE role IN ('admin', 'super_admin') AND status = 'active'"
    );

    if (!$result) {
        error_log('Active admin count query failed: ' . mysqli_error($conn));
        return null;
    }

    $row = mysqli_fetch_assoc($result);
    return (int) ($row['total'] ?? 0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($csrfToken, $postedToken)) {
        redirectAdminAccounts('error', 'Invalid request. Please try again.');
    }

    $action = $_POST['action'] ?? '';
    $adminId = (int) ($_POST['admin_id'] ?? 0);

    if ($action === 'create') {
        $fullNameInput = $_POST['full_name'] ?? '';
        $emailInput = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? 'admin';

        if (
            !is_string($fullNameInput) ||
            !is_string($emailInput) ||
            !is_string($password) ||
            !is_string($confirmPassword) ||
            !is_string($role) ||
            !in_array($role, ['admin', 'super_admin'], true)
        ) {
            redirectAdminAccounts('error', 'Invalid admin account details.');
        }

        $fullName = trim($fullNameInput);
        $email = strtolower(trim($emailInput));

        if (
            $fullName === '' ||
            mb_strlen($fullName, 'UTF-8') > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {
            redirectAdminAccounts('error', 'Enter a valid name and email address.');
        }

        $existingStmt = $conn->prepare(
            'SELECT id, role FROM users WHERE email = ? LIMIT 1'
        );
        if (!$existingStmt) {
            error_log('Admin account email lookup prepare error: ' . $conn->error);
            redirectAdminAccounts('error', 'Could not check the account email.');
        }
        $existingStmt->bind_param('s', $email);
        try {
            $lookupSucceeded = $existingStmt->execute();
        } catch (mysqli_sql_exception $exception) {
            error_log('Admin account email lookup error: ' . $exception->getMessage());
            $existingStmt->close();
            redirectAdminAccounts('error', 'Could not check the account email.');
        }
        if (!$lookupSucceeded) {
            error_log('Admin account email lookup error: ' . $existingStmt->error);
            $existingStmt->close();
            redirectAdminAccounts('error', 'Could not check the account email.');
        }
        $existingAccount = $existingStmt->get_result()->fetch_assoc();
        $existingStmt->close();

        if ($existingAccount) {
            if ($existingAccount['role'] !== 'customer') {
                redirectAdminAccounts('error', 'This email already belongs to an admin account.');
            }

            $customerId = (int) $existingAccount['id'];
            $promoteStmt = $conn->prepare(
                "UPDATE users SET role = ?
                 WHERE id = ? AND role = 'customer'
                 LIMIT 1"
            );
            if (!$promoteStmt) {
                error_log('Customer promotion prepare error: ' . $conn->error);
                redirectAdminAccounts('error', 'Could not promote the customer account.');
            }
            $promoteStmt->bind_param('si', $role, $customerId);
            try {
                $promoted = $promoteStmt->execute();
            } catch (mysqli_sql_exception $exception) {
                error_log('Customer promotion error: ' . $exception->getMessage());
                $promoteStmt->close();
                redirectAdminAccounts('error', 'Could not promote the customer account.');
            }
            if (!$promoted) {
                error_log('Customer promotion error: ' . $promoteStmt->error);
                $promoteStmt->close();
                redirectAdminAccounts('error', 'Could not promote the customer account.');
            }
            $promoteStmt->close();

            redirectAdminAccounts(
                'success',
                'Existing customer promoted to ' . ($role === 'super_admin' ? 'Super Admin' : 'Admin') . '. Their name, password, and account status were not changed.'
            );
        }

        if (
            strlen($password) < 8 ||
            $password !== $confirmPassword
        ) {
            redirectAdminAccounts(
                'error',
                'For a new account, enter matching passwords of at least 8 characters.'
            );
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO users (full_name, email, password, role, status)
             VALUES (?, ?, ?, ?, 'active')"
        );

        if (!$stmt) {
            error_log('Admin account insert prepare error: ' . $conn->error);
            redirectAdminAccounts('error', 'Could not create the admin account.');
        }

        $stmt->bind_param('ssss', $fullName, $email, $passwordHash, $role);
        try {
            $created = $stmt->execute();
            $errorNumber = $stmt->errno;
        } catch (mysqli_sql_exception $exception) {
            $created = false;
            $errorNumber = (int) $exception->getCode();
            if ($errorNumber !== 1062) {
                error_log('Admin account insert error: ' . $exception->getMessage());
            }
        }
        $stmt->close();

        if (!$created && $errorNumber === 1062) {
            redirectAdminAccounts('error', 'That email address is already in use.');
        }
        redirectAdminAccounts(
            $created ? 'success' : 'error',
            $created ? 'Admin account created.' : 'Could not create the admin account.'
        );
    }

    if ($action === 'update' && $adminId > 0) {
        $fullNameInput = $_POST['full_name'] ?? '';
        $emailInput = $_POST['email'] ?? '';
        $role = $_POST['role'] ?? '';
        if (
            !is_string($fullNameInput) ||
            !is_string($emailInput) ||
            !is_string($role) ||
            !in_array($role, ['admin', 'super_admin'], true)
        ) {
            redirectAdminAccounts('error', 'Invalid admin account details.');
        }
        $fullName = trim($fullNameInput);
        $email = strtolower(trim($emailInput));

        if (
            $fullName === '' ||
            mb_strlen($fullName, 'UTF-8') > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150
        ) {
            redirectAdminAccounts('error', 'Enter a valid name and email address.');
        }

        $stmt = $conn->prepare(
            "UPDATE users
             SET full_name = ?, email = ?, role = ?
             WHERE id = ? AND role IN ('admin', 'super_admin')
             LIMIT 1"
        );
        if (!$stmt) {
            error_log('Admin account update prepare error: ' . $conn->error);
            redirectAdminAccounts('error', 'Could not update the admin account.');
        }

        $stmt->bind_param('sssi', $fullName, $email, $role, $adminId);
        try {
            $updated = $stmt->execute();
            $errorNumber = $stmt->errno;
        } catch (mysqli_sql_exception $exception) {
            $updated = false;
            $errorNumber = (int) $exception->getCode();
            if ($errorNumber !== 1062) {
                error_log('Admin account update error: ' . $exception->getMessage());
            }
        }
        $stmt->close();

        if (!$updated && $errorNumber === 1062) {
            redirectAdminAccounts('error', 'That email address is already in use.');
        }
        if (!$updated) {
            redirectAdminAccounts('error', 'Could not update the admin account.');
        }
        if ($adminId === $currentAdminId) {
            $_SESSION['admin_name'] = $fullName;
            $_SESSION['admin_email'] = $email;
            $_SESSION['admin_role'] = $role;
        }
        redirectAdminAccounts('success', 'Admin account updated.');
    }

    if (($action === 'deactivate' || $action === 'activate') && $adminId > 0) {
        if ($action === 'deactivate' && $adminId === $currentAdminId) {
            redirectAdminAccounts('error', 'You cannot deactivate your own admin account.');
        }

        $targetStmt = $conn->prepare(
            "SELECT status FROM users
             WHERE id = ? AND role IN ('admin', 'super_admin')
             LIMIT 1"
        );
        if (!$targetStmt) {
            error_log('Admin account status lookup prepare error: ' . $conn->error);
            redirectAdminAccounts('error', 'Could not update the admin account status.');
        }

        $targetStmt->bind_param('i', $adminId);
        if (!$targetStmt->execute()) {
            error_log('Admin account status lookup error: ' . $targetStmt->error);
            $targetStmt->close();
            redirectAdminAccounts('error', 'Could not update the admin account status.');
        }
        $target = $targetStmt->get_result()->fetch_assoc();
        $targetStmt->close();

        if (!$target) {
            redirectAdminAccounts('error', 'Admin account not found.');
        }

        if ($action === 'deactivate' && $target['status'] === 'active') {
            $activeAdmins = countActiveAdmins($conn);
            if ($activeAdmins === null) {
                redirectAdminAccounts('error', 'Could not verify the active admin accounts.');
            }
            if ($activeAdmins <= 1) {
                redirectAdminAccounts('error', 'The last active admin account cannot be deactivated.');
            }
        }

        $newStatus = $action === 'activate' ? 'active' : 'inactive';
        $statusStmt = $conn->prepare(
            "UPDATE users SET status = ?
             WHERE id = ? AND role IN ('admin', 'super_admin')
             LIMIT 1"
        );
        if (!$statusStmt) {
            error_log('Admin account status update prepare error: ' . $conn->error);
            redirectAdminAccounts('error', 'Could not update the admin account status.');
        }

        $statusStmt->bind_param('si', $newStatus, $adminId);
        $statusUpdated = $statusStmt->execute();
        if (!$statusUpdated) {
            error_log('Admin account status update error: ' . $statusStmt->error);
        }
        $statusStmt->close();

        redirectAdminAccounts(
            $statusUpdated ? 'success' : 'error',
            $statusUpdated
                ? ($action === 'activate' ? 'Admin account activated.' : 'Admin account deactivated.')
                : 'Could not update the admin account status.'
        );
    }

    redirectAdminAccounts('error', 'Invalid admin account action.');
}

$adminsResult = $conn->query(
    "SELECT id, full_name, email, role, status, created_at
     FROM users
     WHERE role IN ('admin', 'super_admin')
     ORDER BY created_at ASC, id ASC"
);
if (!$adminsResult) {
    error_log('Admin account list query failed: ' . $conn->error);
    http_response_code(500);
    exit('Unable to load admin accounts.');
}

$admins = $adminsResult->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Accounts - Suri's Tech</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">
    <script src="/E-commerce-store/js/password-visibility.js" defer></script>
    <style>
        .admin-account-create-card>h2,.admin-account-list-card>h2{margin:0;padding:18px 20px;border-bottom:1px solid #eeeeee;font-size:16px}
        .admin-account-create-form{padding:20px}
        .admin-account-create-form .form-actions{grid-column:1/-1;padding:16px 0 0}
        .admin-account-list-card .admin-table-wrapper{padding:0 12px 12px}
        .admin-account-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
        .admin-account-actions .btn{border:0;cursor:pointer;font:inherit}
        .admin-account-form{min-width:170px}
        .admin-account-form input{width:100%;margin:0 0 8px;padding:9px 10px;border:1px solid #d2d5d8;border-radius:6px}
        .admin-account-status{display:inline-block;padding:5px 9px;border-radius:999px;font-size:12px;font-weight:700}
        .admin-account-status.active{background:#e8f7ef;color:#16733a}
        .admin-account-status.inactive{background:#f1f3f5;color:#59636e}
        .admin-account-hint{margin:0 0 18px;color:#6d7175;font-size:13px}
        .admin-account-actions .btn-danger{background:#c62828;color:#fff}
        @media(max-width:700px){.admin-account-form{min-width:150px}}
    </style>
</head>
<body>
<?php include __DIR__ . '/../partials/menu.php'; ?>
<main class="admin-main">
    <div class="page-content">
        <div class="page-header">
            <div>
                <h1>Admin Accounts</h1>
                <p>Create admin accounts, promote existing customers, assign roles, and block or unblock admins.</p>
            </div>
            <a class="btn btn-secondary" href="../profile.php">Change My Password</a>
        </div>

        <p class="admin-account-hint">Blocked admin accounts cannot sign in. The last active admin and your own account cannot be blocked.</p>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="admin-card admin-account-create-card">
            <h2>Create Admin Account</h2>
            <form method="POST" action="index.php" class="form-grid admin-account-create-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="newAdminName">Full name</label>
                    <input id="newAdminName" name="full_name" type="text" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="newAdminEmail">Email</label>
                    <input id="newAdminEmail" name="email" type="email" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label for="newAdminPassword">Password <span>(new account only)</span></label>
                    <input id="newAdminPassword" name="password" type="password" minlength="8" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="newAdminConfirmPassword">Confirm password <span>(new account only)</span></label>
                    <input id="newAdminConfirmPassword" name="confirm_password" type="password" minlength="8" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="newAdminRole">Role</label>
                    <select id="newAdminRole" name="role" required>
                        <option value="admin">Admin</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div class="form-actions form-group-full">
                    <button class="btn btn-primary" type="submit">Create Admin</button>
                </div>
            </form>
        </section>

        <section class="admin-card admin-account-list-card">
            <h2>Manage Admin Accounts</h2>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Admin</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($admins as $admin): ?>
                        <?php $isCurrentAdmin = (int) $admin['id'] === $currentAdminId; ?>
                        <tr>
                            <td>
                                <form class="admin-account-form" method="POST" action="index.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                    <input type="text" name="full_name" maxlength="100" value="<?= htmlspecialchars($admin['full_name'], ENT_QUOTES, 'UTF-8') ?>" aria-label="Admin full name" required>
                                    <input type="email" name="email" maxlength="150" value="<?= htmlspecialchars($admin['email'], ENT_QUOTES, 'UTF-8') ?>" aria-label="Admin email" required>
                                    <select name="role" aria-label="Admin role" required>
                                        <option value="admin" <?= $admin['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        <option value="super_admin" <?= $admin['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                    </select>
                                    <button class="btn btn-primary" type="submit">Save changes</button>
                                </form>
                            </td>
                            <td><?= htmlspecialchars($admin['role'] === 'super_admin' ? 'Super Admin' : 'Admin', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="admin-account-status <?= $admin['status'] === 'active' ? 'active' : 'inactive' ?>"><?= htmlspecialchars(ucfirst($admin['status']), ENT_QUOTES, 'UTF-8') ?></span><?= $isCurrentAdmin ? ' (you)' : '' ?></td>
                            <td><?= htmlspecialchars(date('M j, Y', strtotime($admin['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($isCurrentAdmin): ?>
                                    <span>Current account</span>
                                <?php else: ?>
                                    <form method="POST" action="index.php" onsubmit="return confirm('<?= $admin['status'] === 'active' ? 'Block' : 'Unblock' ?> this admin account?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
                                        <input type="hidden" name="action" value="<?= $admin['status'] === 'active' ? 'deactivate' : 'activate' ?>">
                                        <button class="btn <?= $admin['status'] === 'active' ? 'btn-danger' : 'btn-secondary' ?>" type="submit"><?= $admin['status'] === 'active' ? 'Block' : 'Unblock' ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$admins): ?>
                        <tr><td colspan="5">No admin accounts found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
</body>
</html>
