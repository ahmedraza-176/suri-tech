
<?php

/**
 * SURI'S TECH - NOTIFICATION SERVICE
 *
 * Central service for:
 * Email, WhatsApp and SMS notifications.
 */

require_once __DIR__ . '/../../config/connection.php';


class NotificationService
{
    private $conn;

    public function __construct($connection)
    {
        $this->conn = $connection;
    }


    /**
     * Create notification record
     */
    public function createNotification(
        $userId,
        $orderId,
        $type,
        $title,
        $message
    ) {
        $sql = "
            INSERT INTO notifications
            (
                user_id,
                order_id,
                notification_type,
                title,
                message
            )
            VALUES (?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log("Notification prepare error: " . mysqli_error($this->conn));
            return false;
        }

        mysqli_stmt_bind_param(
            $stmt,
            "iisss",
            $userId,
            $orderId,
            $type,
            $title,
            $message
        );

        if (!mysqli_stmt_execute($stmt)) {
            error_log("Notification insert error: " . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            return false;
        }

        $notificationId = mysqli_insert_id($this->conn);

        mysqli_stmt_close($stmt);

        return $notificationId;
    }


    /**
     * Save delivery log
     */
    public function saveDeliveryLog(
        $notificationId,
        $channel,
        $recipient,
        $status,
        $response = null
    ) {
        $allowedChannels = ['email', 'whatsapp', 'sms'];

        $allowedStatuses = ['pending', 'sent', 'failed'];

        if (
            !in_array($channel, $allowedChannels, true) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            return false;
        }

        $sql = "
            INSERT INTO notification_logs
            (
                notification_id,
                channel,
                recipient,
                delivery_status,
                provider_response,
                sent_at
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $sentAt = ($status === 'sent')
            ? date('Y-m-d H:i:s')
            : null;

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log("Notification log prepare error: " . mysqli_error($this->conn));
            return false;
        }

        mysqli_stmt_bind_param(
            $stmt,
            "isssss",
            $notificationId,
            $channel,
            $recipient,
            $status,
            $response,
            $sentAt
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log("Notification log error: " . mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        return $success;
    }


    /**
     * Get notification settings
     */
    public function getSettings()
    {
        $settings = [];

        $sql = "
            SELECT channel, is_enabled
            FROM notification_settings
        ";

        $result = mysqli_query($this->conn, $sql);

        if (!$result) {
            error_log("Notification settings error: " . mysqli_error($this->conn));
            return $settings;
        }

        while ($row = mysqli_fetch_assoc($result)) {
            $settings[$row['channel']] = (int) $row['is_enabled'];
        }

        return $settings;
    }


    /**
     * Check if notification channel is enabled
     */
    public function isChannelEnabled($channel)
    {
        $settings = $this->getSettings();

        return isset($settings[$channel])
            && $settings[$channel] === 1;
    }


    /**
     * Get customer details using user ID
     */
    public function getCustomer($userId)
    {
        $sql = "
            SELECT id, name, email, phone
            FROM users
            WHERE id = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "i", $userId);

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        $customer = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        return $customer ?: false;
    }


    /**
     * Send notification through configured channels
     *
     * Actual sending methods will be connected
     * in the next implementation steps.
     */
    public function notifyCustomer(
        $userId,
        $orderId,
        $type,
        $title,
        $message
    ) {
        $customer = $this->getCustomer($userId);

        if (!$customer) {
            return [
                'success' => false,
                'message' => 'Customer not found.'
            ];
        }

        $notificationId = $this->createNotification(
            $userId,
            $orderId,
            $type,
            $title,
            $message
        );

        if (!$notificationId) {
            return [
                'success' => false,
                'message' => 'Notification could not be created.'
            ];
        }

        $channels = $this->getSettings();

        $results = [];

        foreach (['email', 'whatsapp', 'sms'] as $channel) {

            if (empty($channels[$channel])) {
                $results[$channel] = 'disabled';
                continue;
            }

            $recipient = '';

            if ($channel === 'email') {
                $recipient = $customer['email'] ?? '';
            } else {
                $recipient = $customer['phone'] ?? '';
            }

            if ($recipient === '') {
                $this->saveDeliveryLog(
                    $notificationId,
                    $channel,
                    'not available',
                    'failed',
                    'Customer contact information is missing.'
                );

                $results[$channel] = 'failed';
                continue;
            }

            // Sending integration will be added
            // through EmailService, WhatsAppService
            // and SMSService.

            $this->saveDeliveryLog(
                $notificationId,
                $channel,
                $recipient,
                'pending',
                'Sending service not connected yet.'
            );

            $results[$channel] = 'pending';
        }

        return [
            'success' => true,
            'notification_id' => $notificationId,
            'channels' => $results
        ];
    }
}
