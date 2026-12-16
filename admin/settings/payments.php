<?php

require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . '/../../includes/payment-settings.php';

$error = '';
$success = isset($_GET['saved']) ? 'Bank transfer settings saved.' : '';

if (empty($_SESSION['payment_settings_csrf'])) {
    $_SESSION['payment_settings_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['payment_settings_csrf'];

$settings = getStoreBankTransferSettings($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');

    if ($submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        $bankName = trim((string) ($_POST['bank_name'] ?? ''));
        $accountTitle = trim((string) ($_POST['account_title'] ?? ''));
        $accountNumber = trim((string) ($_POST['account_number'] ?? ''));
        $isTestAccount = (string) ($_POST['is_test_account'] ?? '') === '1' ? 1 : 0;
        $bankTransferEnabled = (string) ($_POST['bank_transfer_enabled'] ?? '') === '1' ? 1 : 0;
        if ($isTestAccount === 1) {
            $bankTransferEnabled = 0;
        }
        $hasControlCharacters = preg_match('/[\x00-\x1F\x7F]/', $bankName . $accountTitle . $accountNumber) === 1;

        if (
            $bankName === '' ||
            $accountTitle === '' ||
            $accountNumber === '' ||
            mb_strlen($bankName, 'UTF-8') > 100 ||
            mb_strlen($accountTitle, 'UTF-8') > 150 ||
            mb_strlen($accountNumber, 'UTF-8') > 64 ||
            $hasControlCharacters
        ) {
            $error = 'Enter a bank name, account title, and account number within the listed limits.';
        } elseif (!preg_match('/^[A-Za-z0-9 -]+$/D', $accountNumber)) {
            $error = 'The account number may contain only letters, numbers, spaces, and hyphens.';
        } else {
            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE payment_settings
                 SET bank_name = ?,
                     account_title = ?,
                     account_number = ?,
                     is_test_account = ?,
                     bank_transfer_enabled = ?
                 WHERE id = 1"
            );

            if (!$updateStmt) {
                error_log('Bank transfer settings update prepare failed: ' . mysqli_error($conn));
                http_response_code(500);
                $error = 'Unable to save bank transfer settings.';
            } else {
                mysqli_stmt_bind_param(
                    $updateStmt,
                    'sssii',
                    $bankName,
                    $accountTitle,
                    $accountNumber,
                    $isTestAccount,
                    $bankTransferEnabled
                );

                if (!mysqli_stmt_execute($updateStmt)) {
                    error_log('Bank transfer settings update failed: ' . mysqli_stmt_error($updateStmt));
                    http_response_code(500);
                    $error = 'Unable to save bank transfer settings.';
                } else {
                    mysqli_stmt_close($updateStmt);
                    header('Location: payments.php?saved=1');
                    exit();
                }

                mysqli_stmt_close($updateStmt);
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Settings - Suri's Tech</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">
</head>
<body>

<?php include __DIR__ . '/../partials/menu.php'; ?>

<main class="admin-main">
    <div class="page-content">
        <div class="page-header">
            <div>
                <h1>Payment Settings</h1>
                <p>Manage the bank account shown to customers choosing bank transfer.</p>
            </div>
        </div>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="admin-card">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <section class="form-section">
                    <div class="form-section-title">
                        <h2>Bank Transfer Account</h2>
                        <p>Test accounts are shown for demonstration only and can never be used to place bank-transfer orders.</p>
                        <p>
                            Current status:
                            <strong>
                                <?= (int) $settings['is_test_account'] === 1
                                    ? 'TEST ONLY — bank transfers disabled'
                                    : ((int) $settings['bank_transfer_enabled'] === 1
                                        ? 'Enabled for customer orders'
                                        : 'Disabled') ?>
                            </strong>
                        </p>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="bank_name">Bank Name</label>
                            <input
                                type="text"
                                id="bank_name"
                                name="bank_name"
                                maxlength="100"
                                value="<?= htmlspecialchars($settings['bank_name'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="account_title">Account Title</label>
                            <input
                                type="text"
                                id="account_title"
                                name="account_title"
                                maxlength="150"
                                value="<?= htmlspecialchars($settings['account_title'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="account_number">Account Number / IBAN</label>
                            <input
                                type="text"
                                id="account_number"
                                name="account_number"
                                maxlength="64"
                                autocomplete="off"
                                value="<?= htmlspecialchars($settings['account_number'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>
                                <input
                                    type="checkbox"
                                    name="is_test_account"
                                    value="1"
                                    <?= (int) $settings['is_test_account'] === 1 ? 'checked' : '' ?>
                                >
                                Test account — show a TEST ONLY warning and disable bank-transfer orders
                            </label>
                        </div>

                        <div class="form-group">
                            <label>
                                <input
                                    type="checkbox"
                                    name="bank_transfer_enabled"
                                    value="1"
                                    <?= (int) $settings['bank_transfer_enabled'] === 1 ? 'checked' : '' ?>
                                    <?= (int) $settings['is_test_account'] === 1 ? 'disabled' : '' ?>
                                >
                                Enable bank transfer for customer orders (verified account only)
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save Payment Settings</button>
                    </div>
                </section>
            </form>
        </div>
    </div>
</main>

<script>
    (function () {
        var testAccount = document.querySelector('input[name="is_test_account"]');
        var enableTransfers = document.querySelector('input[name="bank_transfer_enabled"]');

        function updateTransferAvailability() {
            enableTransfers.disabled = testAccount.checked;
            if (testAccount.checked) {
                enableTransfers.checked = false;
            }
        }

        testAccount.addEventListener('change', updateTransferAvailability);
        updateTransferAvailability();
    })();
</script>

</body>
</html>
