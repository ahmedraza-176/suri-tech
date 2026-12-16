
<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService
{
    private $config;

    public function __construct()
    {
        $configPath = __DIR__ . '/../../config/mail.php';

        if (!file_exists($configPath)) {
            throw new Exception("Mail configuration file not found.");
        }

        $this->config = require $configPath;

        if (!is_array($this->config)) {
            throw new Exception("Invalid mail configuration.");
        }
    }

    /*
    =========================================
    SEND EMAIL
    =========================================
    */

    public function sendEmail(
        $recipientEmail,
        $recipientName,
        $subject,
        $message,
        $htmlContent = null,
        $inlineImages = []
    ) {

        $recipientEmail = trim((string) $recipientEmail);

        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {

            error_log("Invalid recipient email: " . $recipientEmail);

            return [
                'success' => false,
                'message' => 'Invalid recipient email address.'
            ];
        }

        $mail = new PHPMailer(true);

        try {

            // SMTP SETTINGS
            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->SMTPSecure = $this->config['encryption'];
            $mail->Port = (int) $this->config['port'];

            $mail->CharSet = 'UTF-8';

            // Keep SMTP debugging disabled in normal use.
            $mail->SMTPDebug = 0;

            // SENDER
            $mail->setFrom(
                $this->config['from_email'],
                $this->config['from_name']
            );

            // RECIPIENT
            $mail->addAddress(
                $recipientEmail,
                $recipientName
            );

            foreach ($inlineImages as $contentId => $imagePath) {
                $mail->addEmbeddedImage(
                    $imagePath,
                    $contentId,
                    basename($imagePath)
                );
            }

            // SAFE CONTENT
            $safeName = htmlspecialchars(
                $recipientName,
                ENT_QUOTES,
                'UTF-8'
            );

            $safeMessage = nl2br(
                htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                )
            );
            $messageContent = $htmlContent !== null
                ? $htmlContent
                : '<p style="color:#475569;font-size:15px;line-height:1.8;">' .
                    $safeMessage .
                    '</p>';

            // EMAIL FORMAT
            $mail->isHTML(true);
            $mail->Subject = $subject;

            // PROFESSIONAL EMAIL TEMPLATE
            $mail->Body = '
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Suri\'s Tech</title>
            </head>

            <body style="
                margin:0;
                padding:25px 12px;
                background:#f1f5f9;
                font-family:Arial,Helvetica,sans-serif;
            ">

                <div style="
                    max-width:600px;
                    margin:0 auto;
                    background:#ffffff;
                    border-radius:12px;
                    overflow:hidden;
                    border:1px solid #e2e8f0;
                ">

                    <div style="
                        background:#155eef;
                        padding:30px 20px;
                        text-align:center;
                        color:#ffffff;
                    ">

                        <h1 style="margin:0;font-size:27px;">
                            Suri\'s Tech
                        </h1>

                        <p style="margin:8px 0 0;font-size:14px;">
                            Your Trusted Technology Store
                        </p>

                    </div>

                    <div style="padding:30px 25px;">

                        <h2 style="
                            color:#172b4d;
                            font-size:21px;
                            margin-top:0;
                        ">
                            Hello ' . $safeName . ',
                        </h2>

                        ' . $messageContent . '

                        <div style="
                            margin-top:25px;
                            padding:18px;
                            background:#f8fafc;
                            border-radius:8px;
                            text-align:center;
                        ">

                            <p style="
                                margin:0;
                                color:#64748b;
                                font-size:13px;
                            ">
                                Need assistance with your order?
                            </p>

                            <p style="
                                margin:8px 0 0;
                                color:#155eef;
                                font-size:14px;
                                font-weight:bold;
                            ">
                                Contact Suri\'s Tech Support
                            </p>

                        </div>

                        <p style="
                            margin-top:28px;
                            color:#334155;
                            font-size:14px;
                        ">
                            Thank you for choosing Suri\'s Tech!
                        </p>

                    </div>

                    <div style="
                        padding:20px;
                        text-align:center;
                        background:#f8fafc;
                        border-top:1px solid #e2e8f0;
                    ">

                        <p style="
                            margin:0;
                            color:#64748b;
                            font-size:12px;
                        ">
                            © ' . date('Y') . ' Suri\'s Tech.
                            All rights reserved.
                        </p>

                        <p style="
                            margin:7px 0 0;
                            color:#94a3b8;
                            font-size:11px;
                        ">
                            This is an automated email notification.
                        </p>

                    </div>

                </div>

            </body>
            </html>
            ';

            $mail->AltBody = $message;

            // SEND EMAIL
            $mail->send();

            error_log(
                "Email sent successfully to: " . $recipientEmail
            );

            return [
                'success' => true,
                'message' => 'Email sent successfully.'
            ];

        } catch (\Throwable $e) {

            error_log("EMAIL SENDING FAILED");
            error_log("Recipient: " . $recipientEmail);
            error_log("Subject: " . $subject);
            error_log("Error: " . $e->getMessage());
            error_log("PHPMailer Error: " . $mail->ErrorInfo);

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /*
    =========================================
    CUSTOMER ORDER EMAIL
    =========================================
    */

    public function sendOrderEmail(
        $customerEmail,
        $customerName,
        $orderNumber,
        $orderStatus,
        $totalAmount,
        $orderItems = []
    ) {

        $subject = "Order Update - #{$orderNumber} | Suri's Tech";

        $message = "
Your order has been successfully updated.

ORDER DETAILS
--------------------------------

Order Number: #{$orderNumber}

Order Status: {$orderStatus}

Total Amount: Rs. " . number_format(
            (float) $totalAmount,
            2
        ) . "

--------------------------------

Thank you for shopping with Suri's Tech.

We appreciate your trust in our store.
";

        $inlineImages = [];
        $itemsHtml = '';
        $itemsText = '';
        $projectRoot = dirname(__DIR__, 2);

        foreach ($orderItems as $index => $item) {
            $productName = trim((string) ($item['product_name'] ?? $item['name'] ?? 'Product'));
            $quantity = max(0, (int) ($item['quantity'] ?? 0));
            $price = (float) ($item['price'] ?? $item['final_price'] ?? 0);
            $imageName = trim((string) ($item['product_image'] ?? $item['image'] ?? ''));
            $safeProductName = htmlspecialchars($productName, ENT_QUOTES, 'UTF-8');
            $imageHtml = '';

            if ($imageName !== '') {
                $imagePath = $projectRoot . DIRECTORY_SEPARATOR .
                    'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR .
                    basename($imageName);

                if (is_file($imagePath)) {
                    $contentId = 'order-product-' . (int) $index;
                    $inlineImages[$contentId] = $imagePath;
                    $imageHtml = '<img src="cid:' . $contentId . '" alt="' .
                        $safeProductName . '" width="88" height="88" ' .
                        'style="display:block;width:88px;height:88px;object-fit:contain;' .
                        'border-radius:8px;background:#ffffff;border:1px solid #e2e8f0;">';
                }
            }

            $itemsHtml .= '
                <tr>
                    <td style="padding:12px 10px;border-bottom:1px solid #e2e8f0;width:108px;">' .
                        ($imageHtml !== '' ? $imageHtml : '<span style="color:#64748b;font-size:12px;">Image unavailable</span>') .
                    '</td>
                    <td style="padding:12px 10px;border-bottom:1px solid #e2e8f0;color:#172b4d;font-size:14px;font-weight:bold;">' .
                        $safeProductName .
                    '</td>
                    <td style="padding:12px 10px;border-bottom:1px solid #e2e8f0;color:#475569;font-size:13px;text-align:center;">' .
                        $quantity .
                    '</td>
                    <td style="padding:12px 10px;border-bottom:1px solid #e2e8f0;color:#172b4d;font-size:13px;text-align:right;white-space:nowrap;">Rs. ' .
                        number_format($price, 2) .
                    '</td>
                </tr>';

            $itemsText .= $productName . ' | Qty: ' . $quantity .
                ' | Rs. ' . number_format($price, 2) . "\n";
        }

        if ($itemsHtml !== '') {
            $message .= "\n\nORDER ITEMS\n--------------------------------\n" . $itemsText;
            $itemsHtml = '
                <h3 style="margin:26px 0 10px;color:#172b4d;font-size:16px;">Products in this order</h3>
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:8px;">
                    <thead>
                        <tr style="background:#f8fafc;">
                            <th style="padding:10px;text-align:left;color:#64748b;font-size:12px;">Photo</th>
                            <th style="padding:10px;text-align:left;color:#64748b;font-size:12px;">Product</th>
                            <th style="padding:10px;text-align:center;color:#64748b;font-size:12px;">Qty</th>
                            <th style="padding:10px;text-align:right;color:#64748b;font-size:12px;">Price</th>
                        </tr>
                    </thead>
                    <tbody>' . $itemsHtml . '</tbody>
                </table>';
        }

        $htmlContent = '
            <p style="color:#475569;font-size:15px;line-height:1.8;">
                Your order has been successfully updated.
            </p>
            <div style="padding:18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;color:#334155;font-size:14px;line-height:1.8;">
                <strong>Order Number:</strong> #' . htmlspecialchars((string) $orderNumber, ENT_QUOTES, 'UTF-8') . '<br>
                <strong>Order Status:</strong> ' . htmlspecialchars((string) $orderStatus, ENT_QUOTES, 'UTF-8') . '<br>
                <strong>Total Amount:</strong> Rs. ' . number_format((float) $totalAmount, 2) . '
            </div>' . $itemsHtml . '
            <p style="margin-top:24px;color:#475569;font-size:14px;line-height:1.7;">
                Thank you for shopping with Suri\'s Tech. We appreciate your trust in our store.
            </p>';

        return $this->sendEmail(
            $customerEmail,
            $customerName,
            $subject,
            $message,
            $htmlContent,
            $inlineImages
        );
    }

    /*
    =========================================
    ADMIN NEW ORDER EMAIL
    =========================================
    */

    public function sendAdminOrderEmail(
        $orderNumber,
        $customerName,
        $customerEmail,
        $totalAmount
    ) {

        $adminEmail = $this->config['admin_email'];

        $subject = "New Order Received - #{$orderNumber}";

        $message = "
A new customer order has been received.

NEW ORDER DETAILS
--------------------------------

Order Number: #{$orderNumber}

Customer Name: {$customerName}

Customer Email: {$customerEmail}

Order Total: Rs. " . number_format(
            (float) $totalAmount,
            2
        ) . "

--------------------------------

Please check the order in your admin panel.
";

        return $this->sendEmail(
            $adminEmail,
            "Suri's Tech Admin",
            $subject,
            $message
        );
    }
}
