
<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../vendor/autoload.php';

$mailConfig = require __DIR__ . '/mail.php';


/* =========================================
   COMMON SMTP MAILER
========================================= */

function createSuriMailer($recipientEmail, $recipientName)
{
    global $mailConfig;

    $mail = new PHPMailer(true);

    $mail->isSMTP();

    $mail->Host = $mailConfig['host'];
    $mail->SMTPAuth = true;

    $mail->Username = $mailConfig['username'];
    $mail->Password = $mailConfig['password'];

    $mail->Port = (int)$mailConfig['port'];

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    $mail->setFrom(
        $mailConfig['from_email'],
        $mailConfig['from_name']
    );

    $mail->addAddress($recipientEmail, $recipientName);

    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    return $mail;
}


/* =========================================
   LOGIN OTP EMAIL
========================================= */

function sendLoginOTP($recipientEmail, $recipientName, $otp)
{
    try {

        $mail = createSuriMailer($recipientEmail, $recipientName);

        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars((string)$otp, ENT_QUOTES, 'UTF-8');

        $mail->Subject = "Your Suri's Tech Login OTP";

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;padding:25px;max-width:500px;margin:auto;border:1px solid #ddd;border-radius:12px;'>

                <h2 style='color:#1572e8;'>Suri's Tech</h2>

                <h3>Email Verification</h3>

                <p>Hello {$safeName},</p>

                <p>Your login verification code is:</p>

                <h1 style='letter-spacing:10px;text-align:center;background:#f1f5f9;padding:20px;'>
                    {$safeOtp}
                </h1>

                <p>This OTP expires in 5 minutes.</p>

                <p>If you did not request this code, ignore this email.</p>

            </div>
        ";

        $mail->AltBody = "Your login OTP is {$safeOtp}. It expires in 5 minutes.";

        $mail->send();

        return true;

    } catch (\Throwable $e) {

        error_log('OTP Email Error: ' . $e->getMessage());

        return false;
    }
}


/* =========================================
   WELCOME EMAIL
========================================= */

function sendWelcomeEmail($recipientEmail, $recipientName)
{
    try {

        $mail = createSuriMailer($recipientEmail, $recipientName);

        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');

        $mail->Subject = "Welcome to Suri's Tech!";

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;padding:30px;max-width:600px;margin:auto;border:1px solid #e5e7eb;border-radius:12px;'>

                <h2 style='color:#1572e8;'>Suri's Tech</h2>

                <p style='color:#64748b;'>Your Trusted Technology Store</p>

                <hr style='border:0;border-top:1px solid #eee;'>

                <h3>Hello {$safeName},</h3>

                <p>Welcome to Suri's Tech!</p>

                <p>Your account has been successfully registered with Suri's Tech.</p>

                <p>Thank you for joining us. We're happy to have you as a customer!</p>

                <p>You can now log in to your account and explore our products.</p>

                <br>

                <p>Best Regards,</p>

                <strong>Suri's Tech Team</strong>

                <hr style='border:0;border-top:1px solid #eee;'>

                <p style='font-size:12px;color:#888;text-align:center;'>
                    © 2026 Suri's Tech. All rights reserved.
                </p>

            </div>
        ";

        $mail->AltBody = "Hello {$safeName}, Welcome to Suri's Tech! Your account has been successfully registered.";

        $mail->send();

        return true;

    } catch (\Throwable $e) {

        error_log('Welcome Email Error: ' . $e->getMessage());

        return false;
    }
}


/* =========================================
   LOGIN SUCCESS EMAIL
========================================= */

function sendLoginSuccessEmail($recipientEmail, $recipientName)
{
    try {

        $mail = createSuriMailer($recipientEmail, $recipientName);

        $safeName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');

        $supportUrl = 'https://yourwebsite.com/contact.php';

        $mail->Subject = "Your Suri's Tech Account Was Signed In";

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;padding:30px;max-width:600px;margin:auto;border:1px solid #e5e7eb;border-radius:12px;'>

                <h2 style='color:#1572e8;'>Suri's Tech</h2>

                <p style='color:#64748b;'>Your Trusted Technology Store</p>

                <hr style='border:0;border-top:1px solid #eee;'>

                <h3>Hello {$safeName},</h3>

                <p>Your Suri's Tech account was successfully signed in.</p>

                <p>
                    If this was not you, please change your password
                    and contact support.
                </p>

                <br>

                <p><strong>Need assistance with your order?</strong></p>

                <a href='{$supportUrl}'
                   style='display:inline-block;background:#1572e8;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:6px;font-weight:bold;'>
                    Contact Suri's Tech Support
                </a>

                <br><br>

                <p>Thank you for choosing Suri's Tech!</p>

                <strong>Suri's Tech Team</strong>

                <hr style='border:0;border-top:1px solid #eee;'>

                <p style='font-size:12px;color:#888;text-align:center;'>
                    © 2026 Suri's Tech. All rights reserved.
                </p>

            </div>
        ";

        $mail->AltBody = "
            Hello {$safeName},

            Your Suri's Tech account was successfully signed in.

            If this was not you, please change your password
            and contact support.

            Contact Support: {$supportUrl}

            Thank you for choosing Suri's Tech!
        ";

        $mail->send();

        return true;

    } catch (\Throwable $e) {

        error_log('Login Success Email Error: ' . $e->getMessage());

        return false;
    }
}


/* =========================================
   DEVICE REQUEST CONFIRMATION EMAIL
   CUSTOMER EMAIL WITH INLINE PHOTOS
========================================= */

function sendDeviceRequestConfirmationEmail(
    $recipientEmail,
    $recipientName,
    $requestId,
    array $device,
    array $imageNames = []
) {
    try {

        $mail = createSuriMailer($recipientEmail, $recipientName);

        $safe = static function ($value) {
            return htmlspecialchars(
                (string)($value ?? ''),
                ENT_QUOTES,
                'UTF-8'
            );
        };

        $safeName = $safe($recipientName);
        $safeId = $safe($requestId);
        $safeType = $safe($device['device_type'] ?? '');
        $safeBrand = $safe($device['brand'] ?? '');
        $safeModel = $safe($device['model'] ?? '');
        $safeCondition = $safe($device['condition_type'] ?? '');

        $safePrice = number_format(
            (float)($device['expected_price'] ?? 0),
            0
        );

        /* =====================================
           CUSTOMER INLINE PHOTOS
        ===================================== */

        $uploadDirectory = dirname(__DIR__) . '/uploads/device-requests/';

        $photosHtml = '';
        $attachedCount = 0;
        $totalImageSize = 0;

        // Maximum total original image size: 18 MB
        $maxImageSize = 18 * 1024 * 1024;

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        foreach ($imageNames as $index => $imageName) {

            /* Validate filename */
            if (
                !is_string($imageName) ||
                basename($imageName) !== $imageName ||
                !preg_match(
                    '/^[a-f0-9]{32}\.(jpg|png|webp)$/i',
                    $imageName
                )
            ) {
                continue;
            }

            $imagePath = $uploadDirectory . $imageName;

            if (!is_file($imagePath) || !is_readable($imagePath)) {
                continue;
            }

            /* Verify actual image MIME type */
            $imageInfo = @getimagesize($imagePath);

            if (
                !$imageInfo ||
                !in_array(
                    $imageInfo['mime'] ?? '',
                    $allowedMimeTypes,
                    true
                )
            ) {
                error_log('Invalid customer email image: ' . $imageName);
                continue;
            }

            $fileSize = filesize($imagePath);

            if (
                $fileSize === false ||
                $totalImageSize + $fileSize > $maxImageSize
            ) {
                error_log('Customer email image size limit reached.');
                continue;
            }

            $cid = 'customer_device_photo_' . $index . '_' .
                substr(hash('sha256', $imageName), 0, 12);

            try {

                $mail->addEmbeddedImage(
                    $imagePath,
                    $cid,
                    $imageName,
                    'base64',
                    $imageInfo['mime']
                );

                $photoNumber = $attachedCount + 1;

                $photosHtml .= "
                    <div style='margin:15px 0;padding:12px;border:1px solid #e5e7eb;border-radius:10px;text-align:center;'>

                        <img
                            src='cid:{$cid}'
                            alt='Your Uploaded Device Photo {$photoNumber}'
                            style='max-width:100%;width:400px;height:auto;border-radius:8px;display:block;margin:auto;'
                        >

                        <p style='font-size:12px;color:#64748b;margin-bottom:0;'>
                            Device Photo {$photoNumber}
                        </p>

                    </div>
                ";

                $totalImageSize += $fileSize;
                $attachedCount++;

            } catch (\Throwable $imageError) {

                error_log(
                    'Customer inline image error: ' .
                    $imageError->getMessage()
                );
            }
        }

        if ($attachedCount === 0) {

            $photosHtml = "
                <p style='color:#64748b;'>
                    No device photos were attached to this request.
                </p>
            ";
        }

        /* =====================================
           EMAIL SUBJECT
        ===================================== */

        $mail->Subject = "Device Request Received - Suri's Tech";

        /* =====================================
           CUSTOMER EMAIL BODY
        ===================================== */

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:30px;border:1px solid #e5e7eb;border-radius:12px;color:#17243a;'>

                <h2 style='color:#1572e8;'>Suri's Tech</h2>

                <p style='color:#64748b;'>Your Trusted Technology Store</p>

                <hr style='border:0;border-top:1px solid #eee;'>

                <h3>Hello {$safeName},</h3>

                <p>
                    Thank you for submitting your device sale request.
                    We have successfully received it.
                </p>

                <div style='padding:18px;background:#f3f7fc;border-radius:10px;'>

                    <h3 style='margin-top:0;'>Request Details</h3>

                    <p><strong>Request ID:</strong> #{$safeId}</p>

                    <p><strong>Device Type:</strong> {$safeType}</p>

                    <p><strong>Brand:</strong> {$safeBrand}</p>

                    <p><strong>Model:</strong> {$safeModel}</p>

                    <p><strong>Condition:</strong> {$safeCondition}</p>

                    <p><strong>Your Expected Price:</strong> PKR {$safePrice}</p>

                    <p>
                        <strong>Current Status:</strong>
                        <span style='color:#d97706;font-weight:bold;'>
                            Pending Review
                        </span>
                    </p>

                </div>

                <br>

                <h3 style='color:#1572e8;'>
                    Your Uploaded Device Photos ({$attachedCount})
                </h3>

                {$photosHtml}

                <p>
                    Our team will review your device information and contact
                    you if we can make a purchase offer.
                </p>

                <p>
                    Please remember that submitting a request does not
                    guarantee a purchase or a specific price.
                </p>

                <p>Thank you for choosing Suri's Tech!</p>

                <strong>Suri's Tech Team</strong>

                <hr style='border:0;border-top:1px solid #eee;'>

                <p style='font-size:12px;color:#888;text-align:center;'>
                    © 2026 Suri's Tech. All rights reserved.
                </p>

            </div>
        ";

        /* =====================================
           PLAIN TEXT EMAIL
        ===================================== */

        $mail->AltBody = "
            Hello {$recipientName},

            Your device sale request #{$requestId} has been received.

            Device: {$device['device_type']} {$device['brand']} {$device['model']}

            Condition: {$device['condition_type']}

            Expected Price: PKR {$safePrice}

            Current Status: Pending Review.

            Uploaded Photos: {$attachedCount}

            Our team will review your request and contact you if we can
            make a purchase offer.

            Thank you for choosing Suri's Tech!
        ";

        $mail->send();

        return true;

    } catch (\Throwable $e) {

        error_log(
            'Device Request Confirmation Email Error: ' .
            $e->getMessage()
        );

        return false;
    }
}


/* =========================================
   ADMIN DEVICE REQUEST EMAIL
   WITH INLINE UPLOADED PHOTOS
========================================= */

function sendAdminDeviceRequestEmail(
    $requestId,
    array $customer,
    array $device,
    array $imageNames = []
) {
    try {

        global $mailConfig;

        $adminEmail = $mailConfig['admin_email']
            ?? $mailConfig['username'];

        if (
            !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)
        ) {
            throw new RuntimeException('Invalid admin email address.');
        }

        $mail = createSuriMailer(
            $adminEmail,
            'Suri Tech Admin'
        );

        $safe = static function ($value) {
            return htmlspecialchars(
                (string)($value ?? ''),
                ENT_QUOTES,
                'UTF-8'
            );
        };

        $safeRequestId = $safe($requestId);
        $safeCustomerName = $safe($customer['name'] ?? '');
        $safeCustomerEmail = $safe($customer['email'] ?? '');
        $safeCustomerPhone = $safe($customer['phone'] ?? '');

        $safeDeviceType = $safe($device['device_type'] ?? '');
        $safeBrand = $safe($device['brand'] ?? '');
        $safeModel = $safe($device['model'] ?? '');
        $safeProcessor = $safe($device['processor'] ?? '');
        $safeRam = $safe($device['ram'] ?? '');
        $safeStorage = $safe($device['storage'] ?? '');
        $safeCondition = $safe($device['condition_type'] ?? '');
        $safeDescription = nl2br($safe($device['description'] ?? ''));

        $safePrice = number_format(
            (float)($device['expected_price'] ?? 0),
            0
        );

        /* =====================================
           ADMIN INLINE PHOTOS
        ===================================== */

        $uploadDirectory = dirname(__DIR__) . '/uploads/device-requests/';

        $photosHtml = '';
        $attachedCount = 0;
        $totalImageSize = 0;

        $maxImageSize = 18 * 1024 * 1024;

        $allowedMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        foreach ($imageNames as $index => $imageName) {

            if (
                !is_string($imageName) ||
                basename($imageName) !== $imageName ||
                !preg_match(
                    '/^[a-f0-9]{32}\.(jpg|png|webp)$/i',
                    $imageName
                )
            ) {
                continue;
            }

            $imagePath = $uploadDirectory . $imageName;

            if (!is_file($imagePath) || !is_readable($imagePath)) {
                continue;
            }

            $imageInfo = @getimagesize($imagePath);

            if (
                !$imageInfo ||
                !in_array(
                    $imageInfo['mime'] ?? '',
                    $allowedMimeTypes,
                    true
                )
            ) {
                continue;
            }

            $fileSize = filesize($imagePath);

            if (
                $fileSize === false ||
                $totalImageSize + $fileSize > $maxImageSize
            ) {
                error_log('Admin email image size limit reached.');
                continue;
            }

            $cid = 'admin_device_photo_' . $index . '_' .
                substr(hash('sha256', $imageName), 0, 12);

            try {

                $mail->addEmbeddedImage(
                    $imagePath,
                    $cid,
                    $imageName,
                    'base64',
                    $imageInfo['mime']
                );

                $photoNumber = $attachedCount + 1;

                $photosHtml .= "
                    <div style='margin:15px 0;padding:12px;border:1px solid #e5e7eb;border-radius:10px;text-align:center;'>

                        <img
                            src='cid:{$cid}'
                            alt='Device Photo {$photoNumber}'
                            style='max-width:100%;width:400px;height:auto;border-radius:8px;display:block;margin:auto;'
                        >

                        <p style='font-size:12px;color:#64748b;'>
                            Device Photo {$photoNumber}
                        </p>

                    </div>
                ";

                $totalImageSize += $fileSize;
                $attachedCount++;

            } catch (\Throwable $imageError) {

                error_log(
                    'Admin inline image error: ' .
                    $imageError->getMessage()
                );
            }
        }

        if ($attachedCount === 0) {

            $photosHtml = "
                <p style='color:#64748b;'>
                    No device photos were attached.
                </p>
            ";
        }

        /* =====================================
           ADMIN EMAIL SUBJECT
        ===================================== */

        $mail->Subject = "New Device Purchase Request #{$safeRequestId}";

        /* =====================================
           ADMIN EMAIL BODY
        ===================================== */

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;max-width:650px;margin:auto;padding:30px;border:1px solid #e5e7eb;border-radius:12px;color:#17243a;'>

                <h2 style='color:#1572e8;'>Suri's Tech</h2>

                <p style='color:#64748b;'>New Device Purchase Request</p>

                <hr style='border:0;border-top:1px solid #eee;'>

                <h3>Request #{$safeRequestId}</h3>

                <div style='padding:18px;background:#f3f7fc;border-radius:10px;'>

                    <h3>Customer Details</h3>

                    <p><strong>Name:</strong> {$safeCustomerName}</p>

                    <p><strong>Email:</strong> {$safeCustomerEmail}</p>

                    <p><strong>Phone:</strong> {$safeCustomerPhone}</p>

                </div>

                <br>

                <div style='padding:18px;background:#f8fafc;border-radius:10px;'>

                    <h3>Device Details</h3>

                    <p><strong>Device Type:</strong> {$safeDeviceType}</p>

                    <p><strong>Brand:</strong> {$safeBrand}</p>

                    <p><strong>Model:</strong> {$safeModel}</p>

                    <p><strong>Processor:</strong> {$safeProcessor}</p>

                    <p><strong>RAM:</strong> {$safeRam}</p>

                    <p><strong>Storage:</strong> {$safeStorage}</p>

                    <p><strong>Condition:</strong> {$safeCondition}</p>

                    <p><strong>Expected Price:</strong> PKR {$safePrice}</p>

                    <p><strong>Description:</strong><br>{$safeDescription}</p>

                </div>

                <br>

                <h3 style='color:#1572e8;'>
                    Uploaded Device Photos ({$attachedCount})
                </h3>

                {$photosHtml}

                <p>
                    Please review this request from the admin dashboard.
                </p>

                <hr style='border:0;border-top:1px solid #eee;'>

                <p style='font-size:12px;color:#888;text-align:center;'>
                    © 2026 Suri's Tech. All rights reserved.
                </p>

            </div>
        ";

        $mail->AltBody = "
            New Device Purchase Request #{$requestId}

            Customer: {$customer['name']}
            Email: {$customer['email']}
            Phone: {$customer['phone']}

            Device: {$device['device_type']} {$device['brand']} {$device['model']}
            Condition: {$device['condition_type']}
            Expected Price: PKR {$safePrice}

            Uploaded Photos: {$attachedCount}
        ";

        $mail->send();

        return true;

    } catch (\Throwable $e) {

        error_log(
            'Admin Device Request Email Error: ' .
            $e->getMessage()
        );

        return false;
    }
}
