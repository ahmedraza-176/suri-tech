
<?php
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$success = false;
$errors = [];
$imageName = null;
$imageNames = [];

require_once __DIR__ . "/config/connection.php";
require_once __DIR__ . "/includes/notifications/AdminNotificationService.php";
require_once __DIR__ . "/config/mail-sender.php";

$storeBase = "/E-commerce-store";

if (empty($_SESSION['sell_device_csrf'])) {
    $_SESSION['sell_device_csrf'] = bin2hex(random_bytes(32));
}

$successMessage = (string)($_SESSION['sell_device_success'] ?? '');
unset($_SESSION['sell_device_success']);
$success = $successMessage !== '';

$isLoggedIn = isset($_SESSION['user_id'])
    && ctype_digit((string)$_SESSION['user_id'])
    && (int)$_SESSION['user_id'] > 0;

$user_id = $isLoggedIn ? (int)$_SESSION['user_id'] : null;

$currentUser = [
    'full_name' => '',
    'email' => '',
    'phone' => ''
];

/* Load registered customer details */
if ($isLoggedIn) {

    $userStmt = mysqli_prepare(
        $conn,
        "SELECT full_name, email, phone
         FROM users
         WHERE id = ? AND status = 'active'
         LIMIT 1"
    );

    if (!$userStmt) {
        die("Unable to load your account details. Please try again later.");
    }

    mysqli_stmt_bind_param($userStmt, "i", $user_id);
    mysqli_stmt_execute($userStmt);

    $userResult = mysqli_stmt_get_result($userStmt);
    $currentUser = mysqli_fetch_assoc($userResult) ?: [];

    mysqli_stmt_close($userStmt);

    if (!$currentUser) {
        unset(
            $_SESSION['user_id'],
            $_SESSION['user_name'],
            $_SESSION['user_email'],
            $_SESSION['user_role']
        );

        $isLoggedIn = false;
        $user_id = null;

        $currentUser = [
            'full_name' => '',
            'email' => '',
            'phone' => ''
        ];
    }
}

/* Default form values */
$form = [
    'guest_name' => $isLoggedIn
        ? (string)($currentUser['full_name'] ?? '')
        : '',

    'guest_email' => $isLoggedIn
        ? (string)($currentUser['email'] ?? '')
        : '',

    'device_type' => 'Laptop',
    'brand' => '',
    'model' => '',
    'processor' => '',
    'ram' => '',
    'storage' => '',
    'condition_type' => 'Good',
    'expected_price' => '',
    'contact_phone' => (string)($currentUser['phone'] ?? ''),
    'description' => ''
];

function sell_e($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/* Remove uploaded images */
function sell_remove_uploaded_images(array $names): void
{
    $directory = __DIR__ . '/uploads/device-requests/';

    foreach ($names as $name) {

        if (!is_string($name) || basename($name) !== $name) {
            continue;
        }

        $path = $directory . $name;

        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/* =========================================
   FORM SUBMISSION
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* CSRF validation */
    $postedCsrf = (string)($_POST['sell_device_csrf'] ?? '');

    if (
        $postedCsrf === '' ||
        empty($_SESSION['sell_device_csrf']) ||
        !hash_equals(
            (string)$_SESSION['sell_device_csrf'],
            $postedCsrf
        )
    ) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    /* Collect submitted values */
    foreach ($form as $key => $value) {
        $form[$key] = trim((string)($_POST[$key] ?? $value));
    }

    /* Guest validation */
    if (!$isLoggedIn) {

        if (
            $form['guest_name'] === '' ||
            strlen($form['guest_name']) > 100
        ) {
            $errors[] = 'Please enter your name (maximum 100 characters).';
        }

        if (
            $form['guest_email'] === '' ||
            !filter_var($form['guest_email'], FILTER_VALIDATE_EMAIL) ||
            strlen($form['guest_email']) > 150
        ) {
            $errors[] = 'Please enter a valid email address.';
        }
    }

    /* Allowed values */
    $allowedTypes = ['Laptop', 'Desktop PC', 'Other'];

    $allowedConditions = [
        'Like New',
        'Good',
        'Fair',
        'Poor'
    ];

    if (!in_array($form['device_type'], $allowedTypes, true)) {
        $errors[] = 'Please select a valid device type.';
    }

    if ($form['brand'] === '') {
        $errors[] = 'Please enter the device brand.';
    }

    if (strlen($form['brand']) > 100) {
        $errors[] = 'Brand name must be within 100 characters.';
    }

    if ($form['model'] === '') {
        $errors[] = 'Please enter the device model.';
    }

    if (strlen($form['model']) > 150) {
        $errors[] = 'Device model must be within 150 characters.';
    }

    if (strlen($form['processor']) > 150) {
        $errors[] = 'Processor must be within 150 characters.';
    }

    if (strlen($form['ram']) > 100) {
        $errors[] = 'RAM must be within 100 characters.';
    }

    if (strlen($form['storage']) > 100) {
        $errors[] = 'Storage must be within 100 characters.';
    }

    if (!in_array($form['condition_type'], $allowedConditions, true)) {
        $errors[] = 'Please select a valid device condition.';
    }

    if (
        $form['expected_price'] === '' ||
        !is_numeric($form['expected_price']) ||
        (float)$form['expected_price'] <= 0 ||
        (float)$form['expected_price'] > 999999999999
    ) {
        $errors[] = 'Please enter a valid expected price.';
    }

    if ($form['contact_phone'] === '') {
        $errors[] = 'Please enter your contact number.';
    }

    if (strlen($form['contact_phone']) > 30) {
        $errors[] = 'Contact number is too long.';
    }

    if (strlen($form['description']) > 5000) {
        $errors[] = 'Description must be within 5000 characters.';
    }

    if (empty($_POST['terms'])) {
        $errors[] = 'Please confirm the information is accurate.';
    }

    /* =========================================
       MULTIPLE IMAGE UPLOAD
    ========================================= */

    if (
        isset($_FILES['device_images']) &&
        is_array($_FILES['device_images']['name'])
    ) {

        $files = $_FILES['device_images'];

        $allowedMimeTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $uploadDirectory = __DIR__ . '/uploads/device-requests/';
        $totalFiles = count($files['name']);

        if ($totalFiles > 10) {
            $errors[] = 'You can upload a maximum of 10 photos.';
        }

        if (!$errors && !is_dir($uploadDirectory)) {

            if (
                !mkdir($uploadDirectory, 0755, true) &&
                !is_dir($uploadDirectory)
            ) {
                $errors[] = 'Unable to create the photo upload folder.';
            }
        }

        if (!$errors) {

            for ($i = 0; $i < $totalFiles; $i++) {

                $fileError = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;

                if ($fileError === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($fileError !== UPLOAD_ERR_OK) {
                    $errors[] = 'One of the photos could not be uploaded.';
                    break;
                }

                $fileSize = (int)($files['size'][$i] ?? 0);

                if ($fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
                    $errors[] = 'Each photo must be greater than 0 bytes and must not exceed 5 MB.';
                    break;
                }

                $tmpPath = $files['tmp_name'][$i] ?? '';

                if (!$tmpPath || !is_uploaded_file($tmpPath)) {
                    $errors[] = 'An uploaded photo could not be verified.';
                    break;
                }

                $imageInfo = @getimagesize($tmpPath);
                $mimeType = $imageInfo['mime'] ?? '';

                if (
                    !$imageInfo ||
                    !isset($allowedMimeTypes[$mimeType])
                ) {
                    $errors[] = 'Upload valid JPG, PNG or WEBP photos only.';
                    break;
                }

                try {

                    $randomName = bin2hex(random_bytes(16));

                    $newImageName = $randomName . '.' .
                        $allowedMimeTypes[$mimeType];

                    if (
                        !move_uploaded_file(
                            $tmpPath,
                            $uploadDirectory . $newImageName
                        )
                    ) {
                        $errors[] = 'Unable to save one of the device photos.';
                        break;
                    }

                    $imageNames[] = $newImageName;

                } catch (Throwable $e) {

                    error_log(
                        'sell-device.php image upload error: ' .
                        $e->getMessage()
                    );

                    $errors[] = 'Unable to process a photo securely.';
                    break;
                }
            }
        }
    }

    if ($errors && $imageNames) {
        sell_remove_uploaded_images($imageNames);
        $imageNames = [];
    }

    $imageName = $imageNames[0] ?? null;

    /* =========================================
       SAVE REQUEST IN DATABASE
    ========================================= */

    if (!$errors) {

        $expectedPrice = (float)$form['expected_price'];
        $contactPhone = $form['contact_phone'];
        $description = $form['description'];

        $status = 'pending';

        $guestAccessToken = $isLoggedIn
            ? null
            : bin2hex(random_bytes(32));

        $guestAccessTokenHash = $guestAccessToken === null
            ? null
            : hash('sha256', $guestAccessToken);

        try {

            /* Detect available database columns */
            $columnResult = mysqli_query(
                $conn,
                "SHOW COLUMNS FROM device_requests"
            );

            if (!$columnResult) {
                throw new RuntimeException(
                    'Unable to inspect device_requests columns.'
                );
            }

            $tableColumns = [];

            while ($column = mysqli_fetch_assoc($columnResult)) {
                $tableColumns[$column['Field']] = true;
            }

            if (!isset($tableColumns['user_id'])) {
                throw new RuntimeException(
                    'The user_id column is missing from device_requests.'
                );
            }

            $hasLegacyCustomerFields =
                isset($tableColumns['customer_name']) ||
                isset($tableColumns['customer_email']) ||
                isset($tableColumns['customer_phone']);

            if (isset($tableColumns['contact_phone'])) {

                $phoneColumn = 'contact_phone';

            } elseif (isset($tableColumns['customer_phone'])) {

                $phoneColumn = 'customer_phone';

            } else {

                throw new RuntimeException(
                    'No contact phone column exists in device_requests.'
                );
            }

            $columns = [
                'device_type',
                'brand',
                'model',
                'processor',
                'ram',
                'storage',
                'condition_type',
                'expected_price',
                'description',
                'image',
                $phoneColumn,
                'status'
            ];

            $values = [
                $form['device_type'],
                $form['brand'],
                $form['model'],
                $form['processor'],
                $form['ram'],
                $form['storage'],
                $form['condition_type'],
                $expectedPrice,
                $description,
                $imageName,
                $contactPhone,
                $status
            ];

            $types = 'sssssssdssss';

            /* Registered user or guest */
            array_unshift($columns, 'user_id');
            array_unshift($values, $user_id);
            $types = 'i' . $types;

            /* Guest information */
            if (isset($tableColumns['guest_name'])) {
                $columns[] = 'guest_name';
                $values[] = $isLoggedIn
                    ? null
                    : $form['guest_name'];
                $types .= 's';
            }

            if (isset($tableColumns['guest_email'])) {
                $columns[] = 'guest_email';
                $values[] = $isLoggedIn
                    ? null
                    : $form['guest_email'];
                $types .= 's';
            }

            if (isset($tableColumns['guest_access_token_hash'])) {
                $columns[] = 'guest_access_token_hash';
                $values[] = $guestAccessTokenHash;
                $types .= 's';
            }

            /* All uploaded image names */
            if (isset($tableColumns['images'])) {
                $columns[] = 'images';
                $values[] = json_encode(
                    $imageNames,
                    JSON_UNESCAPED_SLASHES
                );
                $types .= 's';
            }

            /* Legacy customer columns */
            if ($hasLegacyCustomerFields) {

                if (isset($tableColumns['customer_name'])) {

                    $columns[] = 'customer_name';

                    $values[] = $isLoggedIn
                        ? (string)($currentUser['full_name'] ?? '')
                        : $form['guest_name'];

                    $types .= 's';
                }

                if (isset($tableColumns['customer_email'])) {

                    $columns[] = 'customer_email';

                    $values[] = $isLoggedIn
                        ? (string)($currentUser['email'] ?? '')
                        : $form['guest_email'];

                    $types .= 's';
                }

                if (
                    isset($tableColumns['customer_phone']) &&
                    $phoneColumn !== 'customer_phone'
                ) {

                    $columns[] = 'customer_phone';

                    $values[] = $isLoggedIn
                        ? (string)($currentUser['phone'] ?? $contactPhone)
                        : $contactPhone;

                    $types .= 's';
                }
            }

            /* Prepare dynamic INSERT */
            $quotedColumns = implode(
                ', ',
                array_map(
                    static function ($columnName) {
                        return '`' .
                            str_replace('`', '``', $columnName) .
                            '`';
                    },
                    $columns
                )
            );

            $placeholders = implode(
                ', ',
                array_fill(0, count($values), '?')
            );

            $sql = "INSERT INTO device_requests
                    ($quotedColumns)
                    VALUES ($placeholders)";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                throw new RuntimeException(mysqli_error($conn));
            }

            /* Bind dynamic values */
            $bindArguments = [$stmt, $types];

            foreach ($values as $index => $value) {
                $bindArguments[] = &$values[$index];
            }

            if (
                !call_user_func_array(
                    'mysqli_stmt_bind_param',
                    $bindArguments
                )
            ) {
                $statementError = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);

                throw new RuntimeException($statementError);
            }

            if (!mysqli_stmt_execute($stmt)) {

                $statementError = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);

                throw new RuntimeException($statementError);
            }

            /* Get inserted request ID */
            $requestId = (int)mysqli_insert_id($conn);

            mysqli_stmt_close($stmt);

            /* =========================================
               ADMIN GUEST NOTIFICATION
            ========================================= */

            if (!$isLoggedIn) {

                try {

                    AdminNotificationService::recordGuestEvent(
                        $conn,
                        (string)$form['guest_name'],
                        (string)$form['guest_email'],
                        'guest_device_request'
                    );

                } catch (Throwable $notificationError) {

                    error_log(
                        'Guest device notification error: ' .
                        $notificationError->getMessage()
                    );
                }
            }
/* =========================================
   CUSTOMER EMAIL
========================================= */

if ($isLoggedIn) {

    $recipientEmail = (string)(
        $currentUser['email'] ?? ''
    );

    $recipientName = (string)(
        $currentUser['full_name'] ?? ''
    );

} else {

    $recipientEmail = (string)$form['guest_email'];
    $recipientName = (string)$form['guest_name'];
}

if (
    filter_var(
        $recipientEmail,
        FILTER_VALIDATE_EMAIL
    )
) {

    try {

        $emailSent = sendDeviceRequestConfirmationEmail(
            $recipientEmail,
            $recipientName,
            $requestId,
            [
                'device_type' => $form['device_type'],
                'brand' => $form['brand'],
                'model' => $form['model'],
                'condition_type' => $form['condition_type'],
                'expected_price' => $expectedPrice
            ],
            $imageNames
        );

        if (!$emailSent) {

            error_log(
                "Device request confirmation email failed. Request ID: {$requestId}"
            );
        }

    } catch (Throwable $emailError) {

        error_log(
            'Device confirmation email error: ' .
            $emailError->getMessage()
        );
    }

} else {

    error_log(
        "Invalid customer email for device request #{$requestId}"
    );
}

            /* =========================================
               SUCCESS AND REDIRECT
            ========================================= */

/* =========================================
   ADMIN DEVICE REQUEST EMAIL
   WITH INLINE UPLOADED PHOTOS
========================================= */

try {

    $adminEmailSent = sendAdminDeviceRequestEmail(
        $requestId,

        /* Customer details */
        [
            'name' => $isLoggedIn
                ? (string)($currentUser['full_name'] ?? '')
                : (string)$form['guest_name'],

            'email' => $isLoggedIn
                ? (string)($currentUser['email'] ?? '')
                : (string)$form['guest_email'],

            'phone' => $contactPhone
        ],

        /* Device details */
        [
            'device_type' => $form['device_type'],
            'brand' => $form['brand'],
            'model' => $form['model'],
            'processor' => $form['processor'],
            'ram' => $form['ram'],
            'storage' => $form['storage'],
            'condition_type' => $form['condition_type'],
            'expected_price' => $expectedPrice,
            'description' => $description
        ],

        /* Uploaded image filenames */
        $imageNames
    );

    if (!$adminEmailSent) {
        error_log(
            "Admin device request email failed. Request ID: {$requestId}"
        );
    }

} catch (Throwable $adminEmailError) {

    error_log(
        'Admin device request email error: ' .
        $adminEmailError->getMessage()
    );
}


            $_SESSION['sell_device_success'] =
                'Your device purchase request has been sent to Suri\'s Tech.';

            if ($guestAccessToken !== null) {

                $_SESSION['sell_device_tracking_url'] =
                    $storeBase .
                    '/my-device-requests.php?token=' .
                    rawurlencode($guestAccessToken);
            }

            $_SESSION['sell_device_csrf'] =
                bin2hex(random_bytes(32));

            header('Location: sell-device.php', true, 303);
            exit;

        } catch (Throwable $e) {

            error_log(
                'sell-device.php database error: ' .
                $e->getMessage()
            );

            $errors[] =
                'Your request could not be saved. Please check the device_requests table structure and try again.';

            sell_remove_uploaded_images($imageNames);

            $imageName = null;
            $imageNames = [];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/E-commerce-store/images/suristechlogo-Photoroom.png">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Sell Your Device | Suri's Tech</title>

<meta name="description" content="Sell your used laptop or desktop PC to Suri's Tech. Submit your device details for a purchase review.">

<script src="https://cdn.tailwindcss.com"></script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f4f7fb;
    color: #17243a;
    font-family: "Manrope", "Segoe UI", Arial, sans-serif;
}

.sell-container {
    width: min(1160px, calc(100% - 32px));
    margin: 0 auto;
}

.sell-hero {
    position: relative;
    overflow: hidden;
    padding: 58px 0 46px;
    background:
        radial-gradient(circle at 85% 15%, rgba(78,155,255,.25), transparent 300px),
        linear-gradient(120deg, #071a35, #0d3b7a);
    color: #fff;
}

.sell-hero:after {
    content: "";
    position: absolute;
    right: -80px;
    bottom: -190px;
    width: 430px;
    height: 430px;
    border: 1px solid rgba(255,255,255,.14);
    border-radius: 50%;
    box-shadow:
        0 0 0 35px rgba(255,255,255,.035),
        0 0 0 75px rgba(255,255,255,.025);
}

.sell-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border: 1px solid rgba(255,255,255,.22);
    border-radius: 999px;
    background: rgba(255,255,255,.07);
    color: #c8e1ff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
}

.sell-hero h1 {
    position: relative;
    z-index: 1;
    margin: 20px 0 12px;
    font-size: clamp(32px, 5vw, 53px);
    line-height: 1.08;
    font-weight: 800;
    letter-spacing: -.055em;
}

.sell-hero p {
    position: relative;
    z-index: 1;
    max-width: 680px;
    margin: 0;
    color: #d6e4f6;
    font-size: 15px;
    line-height: 1.85;
}

.sell-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 315px;
    align-items: start;
    gap: 25px;
    padding: 32px 0 65px;
}

.form-card,
.info-card {
    background: #fff;
    border: 1px solid #e1e8f2;
    border-radius: 20px;
    box-shadow: 0 12px 38px rgba(22,48,86,.055);
}

.form-card {
    padding: clamp(20px, 3vw, 34px);
}

.form-heading {
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid #edf1f7;
}

.form-heading h2 {
    margin: 0 0 8px;
    font-size: 23px;
    font-weight: 800;
    letter-spacing: -.03em;
}

.form-heading p {
    margin: 0;
    color: #738198;
    font-size: 13px;
    line-height: 1.7;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 25px 0 15px;
    color: #1769e0;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: .04em;
}

.section-title span {
    display: grid;
    place-items: center;
    width: 27px;
    height: 27px;
    border-radius: 9px;
    background: #eaf2ff;
    color: #1769e0;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.form-group {
    min-width: 0;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #35445a;
    font-size: 12px;
    font-weight: 750;
}

.form-control {
    width: 100%;
    min-height: 47px;
    padding: 12px 13px;
    border: 1px solid #d9e2ef;
    border-radius: 10px;
    background: #fff;
    color: #17243a;
    font: inherit;
    font-size: 13px;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}

.form-control:focus {
    border-color: #4389ef;
    box-shadow: 0 0 0 4px rgba(23,105,224,.1);
}

textarea.form-control {
    min-height: 120px;
    resize: vertical;
}

.form-help {
    display: block;
    margin-top: 7px;
    color: #8190a4;
    font-size: 11px;
    line-height: 1.65;
}

.submit-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    min-height: 52px;
    margin-top: 23px;
    border: 0;
    border-radius: 11px;
    background: linear-gradient(120deg, #287df0, #1456bd);
    color: #fff;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 8px 18px rgba(23,105,224,.2);
    transition: transform .2s, box-shadow .2s;
}

.submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(23,105,224,.28);
}

.info-card {
    position: sticky;
    top: 20px;
    padding: 25px;
}

.info-card h3 {
    margin: 0 0 22px;
    font-size: 18px;
    font-weight: 800;
}

.step {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 21px;
}

.step-number {
    display: grid;
    place-items: center;
    flex: 0 0 33px;
    width: 33px;
    height: 33px;
    border-radius: 10px;
    background: #eaf2ff;
    color: #1769e0;
    font-size: 12px;
    font-weight: 800;
}

.step h4 {
    margin: 2px 0 5px;
    font-size: 13px;
    font-weight: 800;
}

.step p {
    margin: 0;
    color: #738198;
    font-size: 12px;
    line-height: 1.7;
}

.notice {
    padding: 14px;
    border: 1px solid #dce9fc;
    border-radius: 12px;
    background: #f2f7ff;
    color: #405b80;
    font-size: 12px;
    line-height: 1.8;
}

.alert {
    padding: 15px 17px;
    margin-bottom: 20px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.8;
}

.alert-error {
    background: #fff1f2;
    border: 1px solid #fecdd3;
    color: #b42338;
}

.terms-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-top: 20px;
}

.terms-row input {
    margin-top: 4px;
    accent-color: #1769e0;
}

.terms-row label {
    color: #63728a;
    font-size: 12px;
    line-height: 1.8;
}

/* Multiple photo preview */
.device-preview-box {
    margin-top: 15px;
    padding: 14px;
    border: 1px solid #dce6f3;
    border-radius: 13px;
    background: #f8fbff;
}

.device-preview-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
    color: #263b57;
    font-size: 12px;
}

.remove-device-photo {
    border: 0;
    background: #fff0f0;
    color: #c62828;
    padding: 8px 11px;
    border-radius: 8px;
    font: 700 11px Inter, Arial, sans-serif;
    cursor: pointer;
}

.remove-device-photo:hover {
    background: #ffe1e1;
}

.device-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 12px;
}

.device-preview-card {
    min-width: 0;
    padding: 8px;
    border: 1px solid #dce6f3;
    border-radius: 10px;
    background: #fff;
}

.device-preview-card img {
    display: block;
    width: 100%;
    height: 115px;
    object-fit: cover;
    border-radius: 7px;
    background: #eef3f9;
}

.device-preview-card p {
    margin: 7px 0;
    color: #64748b;
    font-size: 10px;
    overflow-wrap: anywhere;
}

.device-preview-card button {
    width: 100%;
    padding: 7px;
    border: 0;
    border-radius: 7px;
    background: #fff0f0;
    color: #c62828;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.device-preview-card button:hover {
    background: #ffe1e1;
}

/* Success popup */
.sell-success-overlay {
    position: fixed;
    inset: 0;
    z-index: 100500;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(8,18,34,.62);
    backdrop-filter: blur(3px);
}

.sell-success-modal {
    position: relative;
    width: min(100%, 460px);
    max-height: calc(100vh - 40px);
    overflow-y: auto;
    padding: 30px 34px 28px;
    border-radius: 12px;
    background: #fff;
    color: #17243a;
    box-shadow: 0 24px 80px rgba(0,0,0,.28);
    font-family: "Manrope", "Segoe UI", Arial, sans-serif;
}

.sell-success-check {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    margin: 0 0 16px;
    border-radius: 50%;
    background: #eaf8ef;
    color: #16834b;
    font-size: 25px;
    font-weight: 800;
}

.sell-success-actions {
    display: grid;
    gap: 11px;
    margin-top: 20px;
}

.sell-success-primary,
.sell-success-secondary {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 45px;
    padding: 11px 16px;
    border-radius: 8px;
    font: 700 13px Inter, Arial, sans-serif;
    text-decoration: none;
    cursor: pointer;
}

.sell-success-primary {
    border: 0;
    background: #1572e8;
    color: #fff;
}

.sell-success-primary:hover {
    background: #0f5cc0;
}

.sell-success-secondary {
    border: 1px solid #e3e9f0;
    background: #fff;
    color: #40516a;
}

.sell-success-secondary:hover {
    background: #f5f8fc;
}

body.sell-success-open {
    overflow: hidden;
}

@media(max-width: 850px) {
    .sell-layout {
        grid-template-columns: 1fr;
    }

    .info-card {
        position: static;
        order: 2;
    }
}

@media(max-width: 560px) {
    .sell-container {
        width: calc(100% - 22px);
    }

    .sell-hero {
        padding: 42px 0 35px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .info-card {
        padding: 20px;
    }

    .form-card {
        padding: 20px 16px;
    }

    .device-preview-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .sell-success-modal {
        padding: 27px 20px 23px;
    }
}

/* PRODUCT DETAIL PAGE - DESKTOP SCROLL FIX */

html,
body {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden !important;
}

.product-detail-page {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden !important;
}

.product-detail-page .store-subpage-main {
    width: 100%;
    max-width: 1280px;
    box-sizing: border-box;
    margin-left: auto;
    margin-right: auto;
}

.product-detail-page *,
.product-detail-page *::before,
.product-detail-page *::after {
    box-sizing: border-box;
}

.detail-related-grid {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}

@media (max-width: 900px) {
    .detail-related-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .detail-related-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    
    .product-detail-page .store-subpage-main {
        padding-left: 14px;
        padding-right: 14px;
    }
}
/* =================================
   SELL DEVICE - DARK MODE
================================= */

body.store-dark-mode {
    background: #081426 !important;
    color: #e5edf8 !important;
}

/* Main page */
body.store-dark-mode .sell-container {
    color: #e5edf8;
}

body.store-dark-mode .sell-layout {
    background: transparent;
}

/* Form and information cards */
body.store-dark-mode .form-card,
body.store-dark-mode .info-card {
    background: #10223b !important;
    border-color: #263b56 !important;
    color: #e5edf8 !important;
    box-shadow: 0 12px 38px rgba(0, 0, 0, .2);
}

/* Headings */
body.store-dark-mode .form-heading h2,
body.store-dark-mode .info-card h3,
body.store-dark-mode .step h4 {
    color: #f1f5f9 !important;
}

body.store-dark-mode .form-heading p,
body.store-dark-mode .step p,
body.store-dark-mode .form-help {
    color: #a9b8cc !important;
}

body.store-dark-mode .form-heading {
    border-color: #263b56 !important;
}

/* Labels */
body.store-dark-mode .form-group label {
    color: #dbeafe !important;
}

body.store-dark-mode .terms-row label {
    color: #b8c7dc !important;
}

/* Inputs */
body.store-dark-mode .form-control {
    background: #0a192d !important;
    border-color: #344963 !important;
    color: #f1f5f9 !important;
}

body.store-dark-mode .form-control::placeholder {
    color: #8293aa !important;
}

body.store-dark-mode .form-control:focus {
    border-color: #4389ef !important;
    box-shadow: 0 0 0 4px rgba(23, 105, 224, .18);
}

/* Dropdown options */
body.store-dark-mode .form-control option {
    background: #10223b;
    color: #fff;
}

/* Steps */
body.store-dark-mode .step-number,
body.store-dark-mode .section-title span {
    background: #193b65 !important;
    color: #8fc0ff !important;
}

/* Photo preview */
body.store-dark-mode .device-preview-box {
    background: #0a192d !important;
    border-color: #344963 !important;
}

body.store-dark-mode .device-preview-heading {
    color: #e5edf8 !important;
}

body.store-dark-mode .device-preview-card {
    background: #10223b !important;
    border-color: #344963 !important;
}

body.store-dark-mode .device-preview-card p {
    color: #b8c7dc !important;
}

/* Notice */
body.store-dark-mode .notice {
    background: #142d4c !important;
    border-color: #294c75 !important;
    color: #c7dcf7 !important;
}

/* Terms checkbox */
body.store-dark-mode .terms-row input {
    accent-color: #3988f5;
}

/* Success popup remains readable */
body.store-dark-mode .sell-success-modal {
    background: #10223b !important;
    color: #e5edf8 !important;
}

body.store-dark-mode .sell-success-modal h2,
body.store-dark-mode .sell-success-modal p {
    color: #e5edf8 !important;
}

body.store-dark-mode .sell-success-secondary {
    background: #19304d !important;
    border-color: #344963 !important;
    color: #e5edf8 !important;
}
/* Prevent accidental mobile zoom */
html,
body {
    touch-action: pan-x pan-y;
    -webkit-text-size-adjust: 100%;
}

.home-page {
    touch-action: pan-y;
}

/* Prevent double-tap zoom on buttons and links */
button,
a {
    touch-action: manipulation;
}


</style>
</head>

<body>

<?php
$headerPath = __DIR__ . "/partials-frontend/partials/header.php";

if (is_file($headerPath)) {
    include $headerPath;
}
?>

<section class="sell-hero">
    <div class="sell-container">
        <span class="sell-badge">● SURI'S TECH · DEVICE BUYBACK</span>

        <h1>Sell your laptop or PC.</h1>

        <p>
            Thinking about selling your used computer? Share its specifications
            and condition. Our team will review your request and contact you
            if we can make an offer.
        </p>
    </div>
</section>

<main class="sell-container">

    <div class="sell-layout">

        <section class="form-card">

            <div class="form-heading">
                <h2>Device information</h2>
                <p>Fill in the details as accurately as possible. Required fields are marked with *.</p>
            </div>

            <?php if ($success): ?>

                <div class="sell-success-overlay" id="sellSuccessModal" role="presentation">

                    <section class="sell-success-modal"
                             role="dialog"
                             aria-modal="true"
                             aria-labelledby="sellSuccessTitle">

                        <div class="sell-success-check" aria-hidden="true">&#10003;</div>

                        <h2 id="sellSuccessTitle">Request submitted successfully!</h2>

                        <p>
                            Your device purchase request has been sent to Suri's Tech.
                            Our team will review the details and contact you if we can
                            make an offer.
                        </p>

                        <p><strong>Your request has been received.</strong></p>

                        <p style="margin-top:12px;font-size:12px;color:#738198;">
                            Submitting a request does not guarantee a purchase or a specific price.
                        </p>

                        <div class="sell-success-actions">

                            <?php if ($isLoggedIn): ?>
                                <a class="sell-success-primary"
                                   href="<?= sell_e($storeBase) ?>/my-device-requests.php">
                                    VIEW MY REQUESTS
                                </a>
                            <?php else: ?>
                                <a class="sell-success-primary"
                                   href="<?= sell_e((string)($_SESSION['sell_device_tracking_url'] ?? '#')) ?>">
                                    VIEW MY REQUEST
                                </a>
                            <?php endif; ?>

                            <button class="sell-success-secondary"
                                    type="button"
                                    onclick="closeSellSuccess()">
                                Continue browsing
                            </button>

                        </div>

                    </section>
                </div>

            <?php endif; ?>

            <?php if (!$isLoggedIn && !empty($_SESSION['sell_device_tracking_url'])): ?>
                <script>
                    try {
                        localStorage.setItem(
                            'sellDeviceTrackingUrl',
                            <?= json_encode((string)$_SESSION['sell_device_tracking_url'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
                        );
                    } catch (error) {
                        // The tracking link remains available in the confirmation dialog.
                    }
                </script>
            <?php endif; ?>

            <?php if ($errors): ?>

                <div class="alert alert-error">
                    <strong>Please fix the following:</strong>

                    <ul style="padding-left:20px;margin:8px 0 0;list-style:disc;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= sell_e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

            <?php endif; ?>

            <form action="<?= sell_e($storeBase) ?>/sell-device.php"
                  method="POST"
                  enctype="multipart/form-data">

                <input type="hidden"
                       name="sell_device_csrf"
                       value="<?= sell_e($_SESSION['sell_device_csrf']) ?>">

                <?php if (!$isLoggedIn): ?>
                    <div class="section-title">
                        <span>01</span> Your contact details
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="guest_name">Your name *</label>
                            <input class="form-control"
                                   type="text"
                                   id="guest_name"
                                   name="guest_name"
                                   maxlength="100"
                                   autocomplete="name"
                                   value="<?= sell_e($form['guest_name']) ?>"
                                   required>
                        </div>

                        <div class="form-group">
                            <label for="guest_email">Email address *</label>
                            <input class="form-control"
                                   type="email"
                                   id="guest_email"
                                   name="guest_email"
                                   maxlength="150"
                                   autocomplete="email"
                                   value="<?= sell_e($form['guest_email']) ?>"
                                   required>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="section-title">
                    <span><?= $isLoggedIn ? '01' : '02' ?></span> Device type
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label for="device_type">Device type *</label>

                        <select class="form-control"
                                name="device_type"
                                id="device_type"
                                required>

                            <?php foreach (['Laptop', 'Desktop PC', 'Other'] as $type): ?>

                                <option value="<?= sell_e($type) ?>"
                                    <?= $form['device_type'] === $type ? 'selected' : '' ?>>
                                    <?= sell_e($type) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="condition_type">Device condition *</label>

                        <select class="form-control"
                                name="condition_type"
                                id="condition_type"
                                required>

                            <?php foreach (['Like New', 'Good', 'Fair', 'Poor'] as $condition): ?>

                                <option value="<?= sell_e($condition) ?>"
                                    <?= $form['condition_type'] === $condition ? 'selected' : '' ?>>
                                    <?= sell_e($condition) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div class="section-title">
                    <span><?= $isLoggedIn ? '02' : '03' ?></span> Device specifications
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label for="brand">Brand *</label>

                        <input class="form-control"
                               type="text"
                               id="brand"
                               name="brand"
                               maxlength="100"
                               placeholder="e.g. HP, Dell, Lenovo, Apple"
                               value="<?= sell_e($form['brand']) ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="model">Model *</label>

                        <input class="form-control"
                               type="text"
                               id="model"
                               name="model"
                               maxlength="150"
                               placeholder="e.g. HP EliteBook 840 G5"
                               value="<?= sell_e($form['model']) ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="processor">Processor</label>

                        <input class="form-control"
                               type="text"
                               id="processor"
                               name="processor"
                               maxlength="150"
                               placeholder="e.g. Intel Core i5 8th Gen"
                               value="<?= sell_e($form['processor']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="ram">RAM</label>

                        <input class="form-control"
                               type="text"
                               id="ram"
                               name="ram"
                               maxlength="100"
                               placeholder="e.g. 8GB DDR4"
                               value="<?= sell_e($form['ram']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="storage">Storage</label>

                        <input class="form-control"
                               type="text"
                               id="storage"
                               name="storage"
                               maxlength="100"
                               placeholder="e.g. 256GB SSD"
                               value="<?= sell_e($form['storage']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="expected_price">Expected price (PKR) *</label>

                        <input class="form-control"
                               type="number"
                               id="expected_price"
                               name="expected_price"
                               min="1"
                               max="999999999999"
                               step="1"
                               placeholder="e.g. 45000"
                               value="<?= sell_e($form['expected_price']) ?>"
                               required >

                        <small class="form-help">
                            This is your expected price, not a guaranteed offer.
                        </small>
                    </div>

                    <!-- Multiple device photos -->
                    <div class="form-group full">

                        <label for="device_images">Device Photos</label>

                        <input class="form-control"
                               type="file"
                               id="device_images"
                               name="device_images[]"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                               multiple
                               required>

                        <small class="form-help">
                            Select up to 10 photos. JPG, PNG or WEBP.
                            Maximum size is 5 MB per photo.
                        </small>

                        <div id="devicePreviewBox"
                             class="device-preview-box"
                             hidden>

                            <div class="device-preview-heading">

                                <strong>Selected device photos</strong>

                                <button type="button"
                                        id="removeDevicePhoto"
                                        class="remove-device-photo">
                                    Remove all
                                </button>

                            </div>

                            <div id="devicePreviewGrid" class="device-preview-grid"></div>

                        </div>

                    </div>

                    <div class="form-group full">

                        <label for="description">Additional details</label>

                        <textarea class="form-control"
                                  id="description"
                                  name="description"
                                  maxlength="5000"
                                  placeholder="Mention battery condition, accessories, warranty, repairs or any faults..."><?= sell_e($form['description']) ?></textarea>

                    </div>

                </div>

                <div class="section-title">
                    <span><?= $isLoggedIn ? '03' : '04' ?></span> Contact information
                </div>

                <div class="form-grid">

                    <div class="form-group full">

                        <label for="contact_phone">Contact number *</label>

                        <input class="form-control"
                               type="tel"
                               id="contact_phone"
                               name="contact_phone"
                               maxlength="30"
                               placeholder="e.g. 03XXXXXXXXX"
                               value="<?= sell_e($form['contact_phone']) ?>"
                               required>

                        <small class="form-help">
                            We'll use this number to discuss your device and any possible offer.
                        </small>

                    </div>

                </div>

                <div class="terms-row">

                    <input type="checkbox"
                           id="terms"
                           name="terms"
                           value="1"
                           required>

                    <label for="terms">
                        I confirm that the device details are accurate and understand
                        that Suri's Tech will review my submission before deciding
                        whether to make a purchase offer.
                    </label>

                </div>

                <button type="submit" class="submit-btn">
                    Submit device for review <span>→</span>
                </button>

            </form>

        </section>

        <aside class="info-card">

            <h3>How it works</h3>

            <div class="step">
                <div class="step-number">1</div>
                <div>
                    <h4>Submit your device</h4>
                    <p>Enter your laptop or PC specifications, condition and expected price.</p>
                </div>
            </div>

            <div class="step">
                <div class="step-number">2</div>
                <div>
                    <h4>Device review</h4>
                    <p>Our team reviews the information and any photos you provide.</p>
                </div>
            </div>

            <div class="step">
                <div class="step-number">3</div>
                <div>
                    <h4>Receive an offer</h4>
                    <p>If interested, our team will contact you with a proposed price.</p>
                </div>
            </div>

            <div class="step">
                <div class="step-number">4</div>
                <div>
                    <h4>Inspection and payment</h4>
                    <p>Any purchase, final price and payment arrangements are confirmed separately.</p>
                </div>
            </div>

            <div class="notice">
                <strong>Good to know</strong><br>
                Submitting a request does not guarantee acceptance.
                Please provide honest information about the device's condition.
            </div>

        </aside>

  </div>

</main>

<?php
$footerPath = __DIR__ . "/partials-frontend/partials/footer.php";

if (is_file($footerPath)) {
    include $footerPath;
}
?>
<script>
function closeSellSuccess() {
    const modal = document.getElementById('sellSuccessModal');

    if (modal) {
        modal.remove();
    }

    document.body.classList.remove('sell-success-open');
}

/* Multiple photo preview, individual remove and remove-all. */
(function () {

    const fileInput = document.getElementById('device_images');
    const previewBox = document.getElementById('devicePreviewBox');
    const previewGrid = document.getElementById('devicePreviewGrid');
    const removeButton = document.getElementById('removeDevicePhoto');

    if (!fileInput || !previewBox || !previewGrid || !removeButton) {
        return;
    }

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    const maxFileSize = 5 * 1024 * 1024;
    const maxFiles = 10;

    let selectedFiles = [];
    let previewUrls = [];

    function clearPreviewUrls() {
        previewUrls.forEach(function (url) {
            URL.revokeObjectURL(url);
        });

        previewUrls = [];
    }

    function updateFileInput() {
        const dataTransfer = new DataTransfer();

        selectedFiles.forEach(function (file) {
            dataTransfer.items.add(file);
        });

        fileInput.files = dataTransfer.files;
    }

    function renderPreviews() {

        clearPreviewUrls();
        previewGrid.innerHTML = '';

        selectedFiles.forEach(function (file, index) {

            const imageUrl = URL.createObjectURL(file);
            previewUrls.push(imageUrl);

            const card = document.createElement('div');
            card.className = 'device-preview-card';

            const image = document.createElement('img');
            image.src = imageUrl;
            image.alt = 'Device photo ' + (index + 1);

            const name = document.createElement('p');
            name.textContent = file.name;

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.textContent = 'Remove';

            removeButton.addEventListener('click', function () {

                selectedFiles.splice(index, 1);

                updateFileInput();
                renderPreviews();

            });

            card.appendChild(image);
            card.appendChild(name);
            card.appendChild(removeButton);

            previewGrid.appendChild(card);

        });

        previewBox.hidden = selectedFiles.length === 0;
    }

    fileInput.addEventListener('change', function () {

        const newFiles = Array.from(fileInput.files || []);

        if (selectedFiles.length + newFiles.length > maxFiles) {

            alert('You can select a maximum of 10 photos.');

            updateFileInput();
            return;
        }

        for (const file of newFiles) {

            if (!allowedTypes.includes(file.type)) {

                alert('Only JPG, PNG and WEBP photos are allowed.');

                updateFileInput();
                return;
            }

            if (file.size <= 0 || file.size > maxFileSize) {

                alert('Each photo must not exceed 5 MB.');

                updateFileInput();
                return;
            }
        }

        selectedFiles = selectedFiles.concat(newFiles);

        updateFileInput();
        renderPreviews();

    });

    removeButton.addEventListener('click', function () {

        selectedFiles = [];

        fileInput.value = '';

        clearPreviewUrls();

        previewGrid.innerHTML = '';
        previewBox.hidden = true;

    });

    window.addEventListener('beforeunload', clearPreviewUrls);

})();

/* Success popup behavior. */
(function () {

    const modal = document.getElementById('sellSuccessModal');

    if (!modal) {
        return;
    }

    document.body.classList.add('sell-success-open');

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeSellSuccess();
        }

    });

    modal.addEventListener('click', function (event) {

        if (event.target === modal) {
            closeSellSuccess();
        }

    });

})();
</script>

</body>
</html>
