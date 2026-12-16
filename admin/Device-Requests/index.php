
<?php

require_once __DIR__ . "/../auth/admin-guard.php";
require_once __DIR__ . "/../../config/connection.php";
require_once __DIR__ . "/../../config/mail-sender.php";

/* =========================================
   HELPERS
========================================= */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return 'Rs. ' . number_format((float)$amount, 2);
}

function statusClass($status): string
{
    $classes = [
        'pending' => 'pending',
        'in_progress' => 'progress',
        'approved' => 'approved',
        'completed' => 'completed',
        'rejected' => 'rejected',
        'cancelled' => 'rejected'
    ];

    return $classes[strtolower(trim((string)$status))] ?? 'default';
}

function statusLabel($status): string
{
    return ucwords(str_replace('_', ' ', (string)$status));
}

/* =========================================
   DEVICE IMAGE URL
========================================= */
function deviceImageUrl($filename): string
{
    $filename = basename(trim((string)$filename));

    if ($filename === '') {
        return '';
    }

    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return '';
    }

    return '/E-commerce-store/uploads/device-requests/' . rawurlencode($filename);
}

/* =========================================
   GET DEVICE IMAGES
========================================= */
function getDeviceImages(array $request): array
{
    $images = [];
    $rawImages = $request['images'] ?? '';

    if (!empty($rawImages)) {
        $decoded = json_decode((string)$rawImages, true);

        if (is_array($decoded)) {
            foreach ($decoded as $image) {
                if (is_string($image)) {
                    $url = deviceImageUrl($image);

                    if ($url !== '') {
                        $images[] = $url;
                    }
                }
            }
        } else {
            $url = deviceImageUrl($rawImages);

            if ($url !== '') {
                $images[] = $url;
            }
        }
    }

    if (!$images && !empty($request['image'])) {
        $url = deviceImageUrl($request['image']);

        if ($url !== '') {
            $images[] = $url;
        }
    }

    return array_values(array_unique($images));
}

/* =========================================
   SEND STATUS / OFFER UPDATE EMAIL
========================================= */
function sendDeviceRequestUpdateEmail(
    string $recipientEmail,
    string $recipientName,
    array $request,
    string $newStatus,
    ?float $newOfferPrice
): bool {

    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        error_log("Invalid email for device request #" . ($request['id'] ?? 0));
        return false;
    }

    try {
        $mail = createSuriMailer($recipientEmail, $recipientName);

        $requestId = (int)($request['id'] ?? 0);

        $deviceName = trim(
            ($request['brand'] ?? '') . ' ' .
            ($request['model'] ?? '')
        );

        if ($deviceName === '') {
            $deviceName = $request['device_type'] ?? 'Device';
        }

        $statusText = statusLabel($newStatus);

        $offerText = $newOfferPrice !== null
            ? money($newOfferPrice)
            : 'Not set';

        $safeName = e($recipientName !== '' ? $recipientName : 'Customer');
        $safeDevice = e($deviceName);
        $safeStatus = e($statusText);
        $safeOffer = e($offerText);

        $mail->Subject = "Device Request Update - Suri's Tech";

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#172033;line-height:1.6;'>

                <div style='background:#0866f5;padding:22px;text-align:center;border-radius:10px 10px 0 0;'>
                    <h2 style='color:#ffffff;margin:0;'>Suri's Tech</h2>
                    <p style='color:#ffffff;margin:5px 0 0;'>Device Request Update</p>
                </div>

                <div style='padding:25px;border:1px solid #e5e7eb;border-top:0;border-radius:0 0 10px 10px;'>

                    <h2 style='color:#101828;'>Hello {$safeName},</h2>

                    <p>Your device purchase request has been updated by our team.</p>

                    <div style='background:#f8fafc;padding:18px;border-radius:8px;margin:20px 0;'>

                        <p><strong>Request ID:</strong> #DR-{$requestId}</p>

                        <p><strong>Device:</strong> {$safeDevice}</p>

                        <p><strong>New Status:</strong> {$safeStatus}</p>

                        <p><strong>Offer Price:</strong> {$safeOffer}</p>

                    </div>

                    <p>Thank you for choosing Suri's Tech.</p>

                    <p style='color:#667085;font-size:13px;'>
                        This is an automated notification.
                    </p>

                </div>
            </div>
        ";

        $mail->AltBody =
            "Hello {$recipientName},\n\n" .
            "Your device request has been updated.\n\n" .
            "Request ID: #DR-{$requestId}\n" .
            "Device: {$deviceName}\n" .
            "New Status: {$statusText}\n" .
            "Offer Price: {$offerText}\n\n" .
            "Thank you for choosing Suri's Tech.";

        return $mail->send();

    } catch (Throwable $e) {

        error_log(
            "Device request update email error: " . $e->getMessage()
        );

        return false;
    }
}

/* =========================================
   STATUS OPTIONS
========================================= */
$statusOptions = [];

$statusResult = $conn->query(
    "SHOW COLUMNS FROM device_requests LIKE 'status'"
);

if ($statusResult && $statusResult->num_rows > 0) {

    $column = $statusResult->fetch_assoc();
    $type = $column['Type'] ?? '';

    if (preg_match('/^enum\((.*)\)$/i', $type, $matches)) {

        preg_match_all(
            "/'((?:[^'\\\\]|\\\\.)*)'/",
            $matches[1],
            $enumMatches
        );

        foreach ($enumMatches[1] as $option) {
            $statusOptions[] = stripcslashes($option);
        }
    }
}

if (!$statusOptions) {
    $statusOptions = [
        'pending',
        'in_progress',
        'approved',
        'completed',
        'rejected'
    ];
}

/* =========================================
   UPDATE REQUEST
========================================= */
$flashMessage = '';
$flashType = 'success';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'update_request'
) {

    $requestId = (int)($_POST['request_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    $offerInput = trim($_POST['offer_price'] ?? '');
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    if ($requestId <= 0) {

        $flashMessage = 'Invalid device request.';
        $flashType = 'error';

    } elseif (!in_array($newStatus, $statusOptions, true)) {

        $flashMessage = 'Please select a valid status.';
        $flashType = 'error';

    } elseif (
        $offerInput !== '' &&
        (!is_numeric($offerInput) || (float)$offerInput < 0)
    ) {

        $flashMessage = 'Please enter a valid offer price.';
        $flashType = 'error';

    } else {

        $offerPrice = $offerInput === ''
            ? null
            : (float)$offerInput;

        /* GET OLD REQUEST */
        $oldRequest = null;

        $oldStmt = $conn->prepare("
            SELECT
                dr.*,
                u.full_name AS account_name,
                u.email AS account_email
            FROM device_requests dr
            LEFT JOIN users u ON u.id = dr.user_id
            WHERE dr.id = ?
            LIMIT 1
        ");

        if ($oldStmt) {

            $oldStmt->bind_param("i", $requestId);
            $oldStmt->execute();

            $oldResult = $oldStmt->get_result();
            $oldRequest = $oldResult->fetch_assoc();

            $oldStmt->close();
        }

        if (!$oldRequest) {

            $flashMessage = 'Device request not found.';
            $flashType = 'error';

        } else {

            $oldStatus = (string)($oldRequest['status'] ?? '');
            $oldOfferRaw = $oldRequest['offer_price'] ?? null;

            $oldOffer = (
                $oldOfferRaw !== null &&
                $oldOfferRaw !== ''
            ) ? (float)$oldOfferRaw : null;

            /* CHECK CHANGES */
            $statusChanged = $oldStatus !== $newStatus;

            $offerChanged = (
                ($oldOffer === null && $offerPrice !== null) ||
                ($oldOffer !== null && $offerPrice === null) ||
                (
                    $oldOffer !== null &&
                    $offerPrice !== null &&
                    abs($oldOffer - $offerPrice) > 0.001
                )
            );

            /* UPDATE DATABASE */
            $stmt = $conn->prepare("
                UPDATE device_requests
                SET
                    status = ?,
                    offer_price = ?,
                    admin_notes = ?
                WHERE id = ?
            ");

            if ($stmt) {

                $stmt->bind_param(
                    "sdsi",
                    $newStatus,
                    $offerPrice,
                    $adminNotes,
                    $requestId
                );

                if ($stmt->execute()) {

                    $flashMessage = 'Device request updated successfully.';

                    $stmt->close();

                    /*
                     * EMAIL ONLY WHEN STATUS OR OFFER CHANGES
                     */
                    if ($statusChanged || $offerChanged) {

                        $recipientEmail = '';

                        $possibleEmails = [
                            $oldRequest['customer_email'] ?? '',
                            $oldRequest['guest_email'] ?? '',
                            $oldRequest['account_email'] ?? ''
                        ];

                        foreach ($possibleEmails as $possibleEmail) {

                            $possibleEmail = trim((string)$possibleEmail);

                            if (
                                $possibleEmail !== '' &&
                                filter_var($possibleEmail, FILTER_VALIDATE_EMAIL)
                            ) {
                                $recipientEmail = $possibleEmail;
                                break;
                            }
                        }

                        $recipientName = '';

                        $possibleNames = [
                            $oldRequest['customer_name'] ?? '',
                            $oldRequest['guest_name'] ?? '',
                            $oldRequest['account_name'] ?? ''
                        ];

                        foreach ($possibleNames as $possibleName) {

                            if (trim((string)$possibleName) !== '') {
                                $recipientName = trim((string)$possibleName);
                                break;
                            }
                        }

                        if ($recipientEmail !== '') {

                            $emailSent = sendDeviceRequestUpdateEmail(
                                $recipientEmail,
                                $recipientName,
                                $oldRequest,
                                $newStatus,
                                $offerPrice
                            );

                            if (!$emailSent) {
                                error_log(
                                    "Update email failed for request #{$requestId}"
                                );
                            }

                        } else {

                            error_log(
                                "No valid customer email for request #{$requestId}"
                            );
                        }
                    }

                } else {

                    $flashMessage = 'Unable to update request.';
                    $flashType = 'error';

                    $stmt->close();
                }

            } else {

                $flashMessage = 'Database query could not be prepared.';
                $flashType = 'error';
            }
        }
    }
}

/* =========================================
   SEARCH AND FILTERS
========================================= */
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$typeFilter = trim($_GET['device_type'] ?? '');

$where = [];
$params = [];
$types = '';

if ($search !== '') {

    $where[] = "(
        dr.brand LIKE ?
        OR dr.model LIKE ?
        OR dr.device_type LIKE ?
        OR dr.customer_name LIKE ?
        OR dr.customer_email LIKE ?
        OR dr.contact_phone LIKE ?
        OR u.full_name LIKE ?
        OR u.email LIKE ?
    )";

    $like = '%' . $search . '%';

    for ($i = 0; $i < 8; $i++) {
        $params[] = $like;
        $types .= 's';
    }
}

if (
    $statusFilter !== '' &&
    in_array($statusFilter, $statusOptions, true)
) {

    $where[] = "dr.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if ($typeFilter !== '') {

    $where[] = "dr.device_type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

$whereSQL = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

/* =========================================
   FETCH REQUESTS
========================================= */
$sql = "
    SELECT
        dr.*,
        u.full_name AS account_name,
        u.email AS account_email
    FROM device_requests dr
    LEFT JOIN users u ON u.id = dr.user_id
    $whereSQL
    ORDER BY dr.created_at DESC, dr.id DESC
";

$stmt = $conn->prepare($sql);
$requests = [];

if ($stmt) {

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }

    $stmt->close();
}

/* =========================================
   STATISTICS
========================================= */
$totalRequests = 0;
$pendingRequests = 0;
$progressRequests = 0;
$completedRequests = 0;

$statsResult = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM device_requests
    GROUP BY status
");

if ($statsResult) {

    while ($stat = $statsResult->fetch_assoc()) {

        $count = (int)$stat['total'];
        $status = strtolower($stat['status']);

        $totalRequests += $count;

        if ($status === 'pending') {
            $pendingRequests += $count;
        } elseif ($status === 'in_progress') {
            $progressRequests += $count;
        } elseif ($status === 'completed') {
            $completedRequests += $count;
        }
    }
}

/* =========================================
   DEVICE TYPES
========================================= */
$deviceTypes = [];

$typeResult = $conn->query("
    SELECT DISTINCT device_type
    FROM device_requests
    WHERE device_type IS NOT NULL
      AND device_type <> ''
    ORDER BY device_type ASC
");

if ($typeResult) {

    while ($typeRow = $typeResult->fetch_assoc()) {
        $deviceTypes[] = $typeRow['device_type'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Device Requests | Admin Panel</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: "Manrope", "Segoe UI", Arial, sans-serif;
    color: #172033;
    background: #f5f7fb;
}

.device-requests-page {
    width: calc(100% - 260px);
    min-width: 0;
    min-height: 100vh;
    margin-left: 260px;
    padding: 30px;
    overflow-x: hidden;
}

.topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 28px;
}

.eyebrow {
    margin: 0 0 7px;
    color: #64748b;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.3px;
    text-transform: uppercase;
}

.topbar h1 {
    margin: 0;
    color: #101828;
    font-size: clamp(23px, 3vw, 30px);
    font-weight: 800;
    letter-spacing: -1px;
}

.subtitle {
    margin: 9px 0 0;
    color: #667085;
    font-size: 14px;
    line-height: 1.6;
}

.date-label {
    padding: 12px 16px;
    color: #344054;
    background: #fff;
    border: 1px solid #e4e7ec;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
}

.flash {
    margin-bottom: 20px;
    padding: 14px 16px;
    border-radius: 10px;
    font-size: 14px;
}

.flash.success {
    color: #067647;
    background: #ecfdf3;
    border: 1px solid #abefc6;
}

.flash.error {
    color: #b42318;
    background: #fef3f2;
    border: 1px solid #fecdca;
}

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    min-width: 0;
    padding: 22px;
    background: #fff;
    border: 1px solid #eaecf0;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(16,24,40,.035);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.stat-label {
    color: #667085;
    font-size: 13px;
    font-weight: 600;
}

.stat-icon {
    display: grid;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    place-items: center;
    background: #eff6ff;
    border-radius: 11px;
    font-size: 20px;
}

.stat-number {
    margin-top: 17px;
    color: #101828;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -1px;
}

.panel {
    min-width: 0;
    margin-bottom: 24px;
    padding: 23px;
    background: #fff;
    border: 1px solid #eaecf0;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(16,24,40,.035);
}

.panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}

.panel-heading h2 {
    margin: 0;
    color: #101828;
    font-size: 17px;
    font-weight: 750;
}

.result-count {
    color: #667085;
    font-size: 13px;
}

.filters {
    display: grid;
    grid-template-columns: minmax(180px,1.5fr) repeat(2,minmax(140px,1fr)) auto auto;
    align-items: end;
    gap: 12px;
}

.field {
    min-width: 0;
}

.field label {
    display: block;
    margin-bottom: 8px;
    color: #344054;
    font-size: 12px;
    font-weight: 700;
}

.field input,
.field select,
.field textarea {
    display: block;
    width: 100%;
    min-width: 0;
    padding: 12px 13px;
    color: #101828;
    background: #fff;
    border: 1px solid #d0d5dd;
    border-radius: 9px;
    outline: none;
    font: inherit;
    font-size: 13px;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    border-color: #1570ef;
    box-shadow: 0 0 0 3px rgba(21,112,239,.10);
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 42px;
    padding: 11px 16px;
    border: 1px solid transparent;
    border-radius: 9px;
    cursor: pointer;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s ease;
}

.btn-primary {
    color: #fff;
    background: #175cd3;
}

.btn-primary:hover {
    background: #1849a9;
}

.btn-light {
    color: #344054;
    background: #fff;
    border-color: #d0d5dd;
}

.btn-light:hover {
    background: #f9fafb;
}

.btn-manage {
    min-height: 35px;
    padding: 8px 12px;
    color: #175cd3;
    background: #eff8ff;
    border-color: #d1e9ff;
    white-space: nowrap;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #eaecf0;
    border-radius: 10px;
    -webkit-overflow-scrolling: touch;
}

table {
    width: 100%;
    min-width: 1180px;
    border-collapse: collapse;
    text-align: left;
}

thead {
    background: #f9fafb;
}

th {
    padding: 14px 16px;
    color: #667085;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .5px;
    text-transform: uppercase;
    white-space: nowrap;
}

td {
    padding: 16px;
    color: #344054;
    border-top: 1px solid #f0f2f5;
    font-size: 13px;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fcfcfd;
}

.request-id {
    color: #175cd3;
    font-weight: 800;
}

.device-name {
    color: #101828;
    font-weight: 700;
}

.muted {
    display: block;
    margin-top: 5px;
    color: #667085;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.status {
    display: inline-flex;
    align-items: center;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}

.status.pending {
    color: #b54708;
    background: #fffaeb;
}

.status.progress {
    color: #175cd3;
    background: #eff8ff;
}

.status.approved {
    color: #027a48;
    background: #ecfdf3;
}

.status.completed {
    color: #027a48;
    background: #d1fadf;
}

.status.rejected {
    color: #b42318;
    background: #fef3f2;
}

.status.default {
    color: #475467;
    background: #f2f4f7;
}

/* PHOTO PREVIEW */
.photo-preview {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 125px;
}

.photo-thumb {
    width: 54px;
    height: 54px;
    flex-shrink: 0;
    object-fit: cover;
    background: #f2f4f7;
    border: 1px solid #e4e7ec;
    border-radius: 9px;
    cursor: zoom-in;
}

.photo-count {
    color: #475467;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.view-photos {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 5px;
    padding: 6px 9px;
    color: #175cd3;
    background: #eff8ff;
    border: 1px solid #d1e9ff;
    border-radius: 7px;
    cursor: pointer;
    font-size: 11px;
    font-weight: 700;
}

.no-photo {
    color: #98a2b3;
    font-size: 12px;
}

/* EMPTY */
.empty-state {
    padding: 55px 20px;
    text-align: center;
}

.empty-state .empty-icon {
    margin-bottom: 12px;
    font-size: 35px;
}

.empty-state h3 {
    margin: 0 0 8px;
    color: #101828;
    font-size: 17px;
}

.empty-state p {
    margin: 0;
    color: #667085;
    font-size: 13px;
}

/* MANAGE MODAL */
.modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(16,24,40,.60);
}

.modal-overlay.active {
    display: flex;
}

.modal {
    width: 100%;
    max-width: 560px;
    max-height: 90vh;
    overflow-y: auto;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 20px 60px rgba(0,0,0,.20);
}

.modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    padding: 22px 24px;
    border-bottom: 1px solid #eaecf0;
}

.modal-header h2 {
    margin: 0;
    color: #101828;
    font-size: 19px;
}

.modal-header p {
    margin: 7px 0 0;
    color: #667085;
    font-size: 12px;
}

.modal-close {
    width: 34px;
    height: 34px;
    color: #475467;
    background: #f2f4f7;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 20px;
}

.modal-body {
    display: grid;
    gap: 18px;
    padding: 24px;
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 18px 24px;
    background: #f9fafb;
    border-top: 1px solid #eaecf0;
}

.help-text {
    margin-top: 6px;
    color: #667085;
    font-size: 11px;
    line-height: 1.5;
}

/* PHOTO GALLERY MODAL */
.gallery-modal {
    width: 100%;
    max-width: 850px;
    max-height: 92vh;
    overflow-y: auto;
    padding: 20px;
    background: #fff;
    border-radius: 16px;
}

.gallery-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 16px;
}

.gallery-top h2 {
    margin: 0;
    color: #101828;
    font-size: 18px;
}

.gallery-main {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 280px;
    max-height: 62vh;
    overflow: hidden;
    background: #f2f4f7;
    border-radius: 12px;
}

.gallery-main img {
    display: block;
    max-width: 100%;
    max-height: 62vh;
    object-fit: contain;
}

.gallery-thumbnails {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}

.gallery-thumbnails img {
    width: 75px;
    height: 75px;
    object-fit: cover;
    border: 2px solid transparent;
    border-radius: 9px;
    cursor: pointer;
}

.gallery-thumbnails img.active {
    border-color: #175cd3;
}

@media (max-width: 1250px) {
    .device-requests-page {
        padding: 22px;
    }

    .stats {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .filters {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }
}

@media (max-width: 768px) {
    .device-requests-page {
        width: 100%;
        margin-left: 0;
        padding: 16px;
    }

    .topbar {
        align-items: flex-start;
    }

    .stats {
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 12px;
    }

    .stat-card {
        padding: 16px;
    }

    .stat-number {
        font-size: 25px;
    }

    .filters {
        grid-template-columns: 1fr;
    }

    .panel {
        padding: 16px;
    }

    .date-label {
        width: 100%;
    }

    .modal-overlay {
        padding: 10px;
    }

    .modal-body {
        padding: 18px;
    }

    .modal-header,
    .modal-footer {
        padding: 16px 18px;
    }
}

@media (max-width: 380px) {
    .stats {
        grid-template-columns: 1fr;
    }
}
</style>

</head>

<body>

<?php include __DIR__ . "/../partials/menu.php"; ?>

<main class="device-requests-page">

    <header class="topbar">

        <div>
            <p class="eyebrow">Store Management</p>

            <h1>Device Requests</h1>

            <p class="subtitle">
                Review customer devices, photos, manage offers and update request status.
            </p>
        </div>

        <div class="date-label">
            📅 <?= e(date('d M Y')) ?>
        </div>

    </header>

    <?php if ($flashMessage !== ''): ?>

        <div class="flash <?= e($flashType) ?>">
            <?= e($flashMessage) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->
    <section class="stats">

        <article class="stat-card">

            <div class="stat-top">
                <span class="stat-label">Total Requests</span>
                <span class="stat-icon">📋</span>
            </div>

            <div class="stat-number">
                <?= number_format($totalRequests) ?>
            </div>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <span class="stat-label">Pending</span>
                <span class="stat-icon">⏳</span>
            </div>

            <div class="stat-number">
                <?= number_format($pendingRequests) ?>
            </div>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <span class="stat-label">In Progress</span>
                <span class="stat-icon">⚙️</span>
            </div>

            <div class="stat-number">
                <?= number_format($progressRequests) ?>
            </div>

        </article>

        <article class="stat-card">

            <div class="stat-top">
                <span class="stat-label">Completed</span>
                <span class="stat-icon">✅</span>
            </div>

            <div class="stat-number">
                <?= number_format($completedRequests) ?>
            </div>

        </article>

    </section>

    <!-- SEARCH -->
    <section class="panel">

        <div class="panel-heading">
            <h2>Search & Filters</h2>
        </div>

        <form class="filters" method="GET">

            <div class="field">

                <label for="search">Search requests</label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    placeholder="Name, email, brand, model..."
                    value="<?= e($search) ?>"
                >

            </div>

            <div class="field">

                <label for="status">Request Status</label>

                <select id="status" name="status">

                    <option value="">All statuses</option>

                    <?php foreach ($statusOptions as $option): ?>

                        <option
                            value="<?= e($option) ?>"
                            <?= $statusFilter === $option ? 'selected' : '' ?>
                        >
                            <?= e(statusLabel($option)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="field">

                <label for="device_type">Device Type</label>

                <select id="device_type" name="device_type">

                    <option value="">All devices</option>

                    <?php foreach ($deviceTypes as $deviceType): ?>

                        <option
                            value="<?= e($deviceType) ?>"
                            <?= $typeFilter === $deviceType ? 'selected' : '' ?>
                        >
                            <?= e($deviceType) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button class="btn btn-primary" type="submit">
                🔎 Search
            </button>

            <a class="btn btn-light" href="index.php">
                Reset
            </a>

        </form>

    </section>

    <!-- REQUEST TABLE -->
    <section class="panel">

        <div class="panel-heading">

            <h2>All Device Requests</h2>

            <span class="result-count">
                <?= number_format(count($requests)) ?> result(s)
            </span>

        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Request ID</th>
                        <th>Device</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Photos</th>
                        <th>Offer Price</th>
                        <th>Status</th>
                        <th>Date Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$requests): ?>

                    <tr>
                        <td colspan="9">

                            <div class="empty-state">

                                <div class="empty-icon">📭</div>

                                <h3>No device requests found</h3>

                                <p>
                                    Try changing your search or filter settings.
                                </p>

                            </div>

                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($requests as $request): ?>

                        <?php

                        $customerName =
                            $request['customer_name']
                            ?? $request['guest_name']
                            ?? $request['account_name']
                            ?? 'Not provided';

                        $customerEmail =
                            $request['customer_email']
                            ?? $request['guest_email']
                            ?? $request['account_email']
                            ?? '';

                        $deviceName = trim(
                            ($request['brand'] ?? '') . ' ' .
                            ($request['model'] ?? '')
                        );

                        if ($deviceName === '') {
                            $deviceName = 'Device details unavailable';
                        }

                        $createdAt = $request['created_at'] ?? '';

                        $requestImages = getDeviceImages($request);

                        $galleryJson = json_encode(
                            $requestImages,
                            JSON_HEX_TAG |
                            JSON_HEX_APOS |
                            JSON_HEX_QUOT |
                            JSON_HEX_AMP
                        );

                        ?>

                        <tr>

                            <td>
                                <span class="request-id">
                                    #DR-<?= (int)$request['id'] ?>
                                </span>
                            </td>

                            <td>

                                <span class="device-name">
                                    <?= e($deviceName) ?>
                                </span>

                                <span class="muted">
                                    <?= e($request['device_type'] ?? 'Device') ?>
                                </span>

                            </td>

                            <td>

                                <strong>
                                    <?= e($customerName) ?>
                                </strong>

                                <?php if ($customerEmail !== ''): ?>

                                    <span class="muted">
                                        <?= e($customerEmail) ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= e($request['contact_phone'] ?? '—') ?>
                            </td>

                            <!-- CUSTOMER PHOTOS -->
                            <td>

                                <?php if ($requestImages): ?>

                                    <div class="photo-preview">

                                        <img
                                            src="<?= e($requestImages[0]) ?>"
                                            class="photo-thumb"
                                            alt="Customer device photo"
                                            loading="lazy"
                                            onclick='openGallery(<?= $galleryJson ?>, 0)'
                                            onerror="this.style.display='none'"
                                        >

                                        <div>

                                            <span class="photo-count">
                                                <?= count($requestImages) ?>
                                                photo(s)
                                            </span>

                                            <br>

                                            <button
                                                type="button"
                                                class="view-photos"
                                                onclick='openGallery(<?= $galleryJson ?>, 0)'
                                            >
                                                View Photos
                                            </button>

                                        </div>

                                    </div>

                                <?php else: ?>

                                    <span class="no-photo">
                                        No photos
                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- OFFER PRICE -->
                            <td>

                                <?php if (
                                    isset($request['offer_price']) &&
                                    $request['offer_price'] !== null &&
                                    $request['offer_price'] !== ''
                                ): ?>

                                    <strong>
                                        <?= e(money($request['offer_price'])) ?>
                                    </strong>

                                <?php else: ?>

                                    <span class="muted">
                                        Not set
                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- STATUS -->
                            <td>

                                <span class="status <?= e(statusClass($request['status'] ?? '')) ?>">
                                    <?= e(statusLabel($request['status'] ?? 'Unknown')) ?>
                                </span>

                            </td>

                            <!-- DATE -->
                            <td>

                                <?= $createdAt !== ''
                                    ? e(date('d M Y', strtotime($createdAt)))
                                    : '—'
                                ?>

                                <?php if ($createdAt !== ''): ?>

                                    <span class="muted">
                                        <?= e(date('h:i A', strtotime($createdAt))) ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- MANAGE -->
                            <td>

                                <button
                                    type="button"
                                    class="btn btn-manage"
                                    data-request="<?= e(json_encode([
                                        'id' => (int)$request['id'],
                                        'device' => $deviceName,
                                        'status' => $request['status'] ?? '',
                                        'offer_price' => $request['offer_price'] ?? '',
                                        'admin_notes' => $request['admin_notes'] ?? ''
                                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>"
                                    onclick="openManageModal(this)"
                                >
                                    Manage
                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<!-- MANAGE REQUEST MODAL -->
<div class="modal-overlay" id="manageModal" aria-hidden="true">

    <div class="modal" role="dialog" aria-modal="true">

        <div class="modal-header">

            <div>

                <h2 id="modalTitle">
                    Manage Request
                </h2>

                <p id="modalSubtitle">
                    Update status and offer details.
                </p>

            </div>

            <button
                type="button"
                class="modal-close"
                onclick="closeManageModal()"
                aria-label="Close"
            >&times;</button>

        </div>

        <form method="POST">

            <input
                type="hidden"
                name="action"
                value="update_request"
            >

            <input
                type="hidden"
                name="request_id"
                id="request_id"
            >

            <div class="modal-body">

                <div class="field">

                    <label for="modal_status">
                        Request Status *
                    </label>

                    <select
                        id="modal_status"
                        name="status"
                        required
                    >

                        <?php foreach ($statusOptions as $option): ?>

                            <option value="<?= e($option) ?>">
                                <?= e(statusLabel($option)) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="field">

                    <label for="modal_offer_price">
                        Offer Price (PKR)
                    </label>

                    <input
                        type="number"
                        id="modal_offer_price"
                        name="offer_price"
                        min="0"
                        step="0.01"
                        placeholder="Enter offer price"
                    >

                    <p class="help-text">
                        Leave blank if you do not want to set an offer.
                    </p>

                </div>

                <div class="field">

                    <label for="modal_admin_notes">
                        Admin Notes
                    </label>

                    <textarea
                        id="modal_admin_notes"
                        name="admin_notes"
                        rows="4"
                        placeholder="Write notes about this request..."
                    ></textarea>

                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-light"
                    onclick="closeManageModal()"
                >
                    Cancel
                </button>

                <button type="submit" class="btn btn-primary">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

<!-- CUSTOMER PHOTO GALLERY -->
<div class="modal-overlay" id="galleryModal" aria-hidden="true">

    <div class="gallery-modal">

        <div class="gallery-top">

            <h2>Customer Device Photos</h2>

            <button
                type="button"
                class="modal-close"
                onclick="closeGallery()"
                aria-label="Close gallery"
            >&times;</button>

        </div>

        <div class="gallery-main">

            <img
                src=""
                id="galleryMainImage"
                alt="Customer device"
            >

        </div>

        <div
            class="gallery-thumbnails"
            id="galleryThumbnails"
        ></div>

    </div>

</div>

<script>
/* =========================================
   MANAGE MODAL
========================================= */
const manageModal = document.getElementById('manageModal');

function openManageModal(button) {

    let request;

    try {
        request = JSON.parse(button.dataset.request);
    } catch (error) {
        alert('Unable to load request details.');
        return;
    }

    document.getElementById('request_id').value = request.id;

    document.getElementById('modalTitle').textContent =
        'Manage Request #' + request.id;

    document.getElementById('modalSubtitle').textContent =
        request.device || 'Update device request';

    document.getElementById('modal_status').value =
        request.status || '';

    document.getElementById('modal_offer_price').value =
        request.offer_price ?? '';

    document.getElementById('modal_admin_notes').value =
        request.admin_notes ?? '';

    manageModal.classList.add('active');

    manageModal.setAttribute('aria-hidden', 'false');

    document.body.style.overflow = 'hidden';
}

function closeManageModal() {

    manageModal.classList.remove('active');

    manageModal.setAttribute('aria-hidden', 'true');

    document.body.style.overflow = '';
}

manageModal.addEventListener('click', function(event) {

    if (event.target === manageModal) {
        closeManageModal();
    }

});

/* =========================================
   CUSTOMER PHOTO GALLERY
========================================= */
const galleryModal = document.getElementById('galleryModal');

const galleryMainImage =
    document.getElementById('galleryMainImage');

const galleryThumbnails =
    document.getElementById('galleryThumbnails');

function openGallery(images, selectedIndex = 0) {

    if (!Array.isArray(images) || images.length === 0) {
        alert('No photos available.');
        return;
    }

    galleryThumbnails.innerHTML = '';

    images.forEach(function(src, index) {

        const thumbnail = document.createElement('img');

        thumbnail.src = src;

        thumbnail.alt = 'Device photo ' + (index + 1);

        thumbnail.addEventListener('click', function() {
            showGalleryImage(src, index);
        });

        galleryThumbnails.appendChild(thumbnail);

    });

    showGalleryImage(
        images[selectedIndex] || images[0],
        selectedIndex
    );

    galleryModal.classList.add('active');

    galleryModal.setAttribute('aria-hidden', 'false');

    document.body.style.overflow = 'hidden';
}

function showGalleryImage(src, index) {

    galleryMainImage.src = src;

    const thumbnails =
        galleryThumbnails.querySelectorAll('img');

    thumbnails.forEach(function(image, i) {

        image.classList.toggle('active', i === index);

    });
}

function closeGallery() {

    galleryModal.classList.remove('active');

    galleryModal.setAttribute('aria-hidden', 'true');

    galleryMainImage.src = '';

    document.body.style.overflow = '';
}

galleryModal.addEventListener('click', function(event) {

    if (event.target === galleryModal) {
        closeGallery();
    }

});

/* =========================================
   ESCAPE KEY
========================================= */
document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        closeManageModal();
        closeGallery();
    }

});
</script>

</body>
</html>
