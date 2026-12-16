<?php

require_once __DIR__ . '/../auth/admin-guard.php';
require_once __DIR__ . '/../../includes/shipping.php';

function parseShippingAmount($value): ?float
{
    $value = trim((string) $value);

    if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $value)) {
        return null;
    }

    $amount = (float) $value;
    return is_finite($amount) && $amount <= 9999999999.99 ? $amount : null;
}

$error = '';
$success = isset($_GET['saved']) ? 'Shipping settings saved.' : '';

if (empty($_SESSION['shipping_settings_csrf'])) {
    $_SESSION['shipping_settings_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['shipping_settings_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    $action = (string) ($_POST['action'] ?? '');

    if ($submittedToken === '' || !hash_equals($csrfToken, $submittedToken)) {
        http_response_code(400);
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($action === 'save_settings') {
        $freeShippingMinimum = parseShippingAmount($_POST['free_shipping_minimum_order'] ?? '');
        $enabledValue = (string) ($_POST['free_shipping_enabled'] ?? '');

        if ($freeShippingMinimum === null) {
            $error = 'Enter valid amounts using up to two decimal places.';
        } elseif (!in_array($enabledValue, ['0', '1'], true)) {
            $error = 'Choose whether free shipping is enabled or disabled.';
        } else {
            $freeShippingEnabled = (int) $enabledValue;
            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE shipping_settings
                 SET free_shipping_enabled = ?,
                     free_shipping_minimum_order = ?
                 WHERE id = 1"
            );

            if (!$updateStmt) {
                error_log('Shipping settings update prepare failed: ' . mysqli_error($conn));
                http_response_code(500);
                $error = 'Unable to save shipping settings.';
            } else {
                mysqli_stmt_bind_param(
                    $updateStmt,
                    'id',
                    $freeShippingEnabled,
                    $freeShippingMinimum
                );

                if (!mysqli_stmt_execute($updateStmt)) {
                    error_log('Shipping settings update failed: ' . mysqli_stmt_error($updateStmt));
                    http_response_code(500);
                    $error = 'Unable to save shipping settings.';
                } else {
                    mysqli_stmt_close($updateStmt);
                    header('Location: index.php?saved=1');
                    exit();
                }

                mysqli_stmt_close($updateStmt);
            }
        }
    } elseif ($action === 'save_city_fee') {
        $cityName = trim((string) ($_POST['city_name'] ?? ''));
        $cityFee = parseShippingAmount($_POST['city_delivery_fee'] ?? '');
        $hasControlCharacters = preg_match('/[\x00-\x1F\x7F]/', $cityName) === 1;

        if (
            $cityName === '' ||
            mb_strlen($cityName, 'UTF-8') > 100 ||
            $hasControlCharacters
        ) {
            $error = 'Enter a valid city name up to 100 characters long.';
        } elseif ($cityFee === null) {
            $error = 'Enter a valid city fee using up to two decimal places.';
        } else {
            $cityKey = normalizeStoreShippingCity($cityName);
            $cityStmt = mysqli_prepare(
                $conn,
                "INSERT INTO shipping_city_fees (city_name, city_key, delivery_fee)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    city_name = VALUES(city_name),
                    delivery_fee = VALUES(delivery_fee)"
            );

            if (!$cityStmt) {
                error_log('City shipping fee prepare failed: ' . mysqli_error($conn));
                http_response_code(500);
                $error = 'Unable to save the city delivery fee.';
            } else {
                mysqli_stmt_bind_param($cityStmt, 'ssd', $cityName, $cityKey, $cityFee);

                if (!mysqli_stmt_execute($cityStmt)) {
                    error_log('City shipping fee save failed: ' . mysqli_stmt_error($cityStmt));
                    http_response_code(500);
                    $error = 'Unable to save the city delivery fee.';
                } else {
                    mysqli_stmt_close($cityStmt);
                    header('Location: index.php?saved=1');
                    exit();
                }

                mysqli_stmt_close($cityStmt);
            }
        }
    } elseif ($action === 'delete_city_fee') {
        $cityFeeId = filter_var(
            $_POST['city_fee_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($cityFeeId === false || $cityFeeId === null) {
            $error = 'Select a valid city fee to remove.';
        } else {
            $deleteStmt = mysqli_prepare(
                $conn,
                "DELETE FROM shipping_city_fees WHERE id = ?"
            );

            if (!$deleteStmt) {
                error_log('City shipping fee delete prepare failed: ' . mysqli_error($conn));
                http_response_code(500);
                $error = 'Unable to remove the city delivery fee.';
            } else {
                mysqli_stmt_bind_param($deleteStmt, 'i', $cityFeeId);

                if (!mysqli_stmt_execute($deleteStmt)) {
                    error_log('City shipping fee delete failed: ' . mysqli_stmt_error($deleteStmt));
                    http_response_code(500);
                    $error = 'Unable to remove the city delivery fee.';
                } elseif (mysqli_stmt_affected_rows($deleteStmt) !== 1) {
                    $error = 'That city delivery fee no longer exists.';
                } else {
                    mysqli_stmt_close($deleteStmt);
                    header('Location: index.php?saved=1');
                    exit();
                }

                mysqli_stmt_close($deleteStmt);
            }
        }
    } else {
        http_response_code(400);
        $error = 'Invalid shipping settings action.';
    }
}

try {
    $shippingSettings = getStoreShippingSettings($conn);
    $cityFeesResult = mysqli_query(
        $conn,
        "SELECT id, city_name, delivery_fee
         FROM shipping_city_fees
         ORDER BY city_name ASC"
    );
} catch (mysqli_sql_exception $exception) {
    error_log('Admin city shipping fees query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Unable to load shipping settings.');
} catch (RuntimeException $exception) {
    http_response_code(500);
    exit(htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8'));
}

if (!$cityFeesResult) {
    error_log('Admin city shipping fees query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Unable to load shipping settings.');
}

$cityFees = [];
while ($cityFee = mysqli_fetch_assoc($cityFeesResult)) {
    $cityFees[] = $cityFee;
}
mysqli_free_result($cityFeesResult);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Settings - Suri's Tech</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=20261203">
</head>
<body>

<?php include __DIR__ . '/../partials/menu.php'; ?>

<main class="admin-main">
    <div class="page-content">
        <div class="page-header">
            <div>
                <h1>Shipping Settings</h1>
                <p>Manage delivery fees across Pakistan and the free-shipping offer.</p>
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
                <input type="hidden" name="action" value="save_settings">

                <section class="form-section">
                    <div class="form-section-title">
                        <h2>Delivery Coverage</h2>
                        <p>Delivery is available across Pakistan. Each city needs its own delivery rate before an order can be placed.</p>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="free_shipping_enabled">Free Shipping</label>
                            <select id="free_shipping_enabled" name="free_shipping_enabled">
                                <option value="1" <?= $shippingSettings['free_shipping_enabled'] ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= !$shippingSettings['free_shipping_enabled'] ? 'selected' : '' ?>>Disabled</option>
                            </select>
                            <small>When enabled, qualifying orders have Rs. 0 delivery fee.</small>
                        </div>

                        <div class="form-group">
                            <label for="free_shipping_minimum_order">Free Shipping Minimum Order (Rs.)</label>
                            <input
                                type="number"
                                id="free_shipping_minimum_order"
                                name="free_shipping_minimum_order"
                                min="0"
                                max="9999999999.99"
                                step="0.01"
                                value="<?= htmlspecialchars((string) $shippingSettings['free_shipping_minimum_order'], ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save Shipping Settings</button>
                    </div>
                </section>
            </form>

            <section class="form-section">
                <div class="form-section-title">
                    <h2>City-wise Charges</h2>
                    <p>Add or update a separate rate for every city you deliver to. Orders from cities without a configured rate cannot be placed unless free shipping applies.</p>
                </div>

                <form method="post" class="form-grid">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="save_city_fee">

                    <div class="form-group">
                        <label for="city_name">City</label>
                        <input type="text" id="city_name" name="city_name" maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label for="city_delivery_fee">Delivery Fee (Rs.)</label>
                        <input type="number" id="city_delivery_fee" name="city_delivery_fee" min="0" max="9999999999.99" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary">Save City Charge</button>
                    </div>
                </form>

                <div class="table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>City</th>
                                <th>Delivery Fee</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cityFees)): ?>
                                <tr><td colspan="3" class="empty-table">No city-specific delivery rates are configured yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($cityFees as $cityFee): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($cityFee['city_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>Rs. <?= number_format((float) $cityFee['delivery_fee'], 2) ?></td>
                                        <td>
                                            <form method="post">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="action" value="delete_city_fee">
                                                <input type="hidden" name="city_fee_id" value="<?= (int) $cityFee['id'] ?>">
                                                <button type="submit" class="btn btn-secondary">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</main>

</body>
</html>
