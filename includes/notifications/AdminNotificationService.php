<?php

class AdminNotificationService
{
    private static function insert(
        mysqli $connection,
        ?int $userId,
        string $fullName,
        string $email,
        string $eventType,
        string $title,
        string $action
    ): bool {
        $message = $fullName . ' (' . $email . ') ' . $action . '.';

        if ($userId === null) {
            $stmt = $connection->prepare(
                'INSERT INTO admin_notifications (user_id, event_type, title, message)
                 VALUES (NULL, ?, ?, ?)'
            );
        } else {
            $stmt = $connection->prepare(
                'INSERT INTO admin_notifications (user_id, event_type, title, message)
                 VALUES (?, ?, ?, ?)'
            );
        }

        if (!$stmt) {
            error_log('Admin notification prepare error: ' . $connection->error);
            return false;
        }

        if ($userId === null) {
            $stmt->bind_param('sss', $eventType, $title, $message);
        } else {
            $stmt->bind_param('isss', $userId, $eventType, $title, $message);
        }

        $success = $stmt->execute();
        if (!$success) {
            error_log('Admin notification insert error: ' . $stmt->error);
        }
        $stmt->close();

        return $success;
    }

    public static function recordCustomerEvent(
        mysqli $connection,
        int $userId,
        string $fullName,
        string $email,
        string $eventType
    ): bool {
        $eventDetails = [
            'customer_registered' => [
                'title' => 'New customer registered',
                'action' => 'created an account',
            ],
            'customer_login' => [
                'title' => 'Customer logged in',
                'action' => 'logged in',
            ],
            'customer_logout' => [
                'title' => 'Customer logged out',
                'action' => 'logged out',
            ],
        ];

        if (!isset($eventDetails[$eventType])) {
            error_log('Admin notification was not created: invalid customer event type.');
            return false;
        }

        $title = $eventDetails[$eventType]['title'];
        return self::insert(
            $connection,
            $userId,
            $fullName,
            $email,
            $eventType,
            $title,
            $eventDetails[$eventType]['action']
        );
    }

    public static function recordGuestEvent(
        mysqli $connection,
        string $fullName,
        string $email,
        string $eventType
    ): bool {
        $eventDetails = [
            'guest_order_placed' => [
                'title' => 'Guest order placed',
                'action' => 'placed an order as a guest',
            ],
            'guest_device_request' => [
                'title' => 'Guest device request submitted',
                'action' => 'submitted a device purchase request as a guest',
            ],
        ];

        if (!isset($eventDetails[$eventType])) {
            error_log('Admin guest notification was not created: invalid event type.');
            return false;
        }

        return self::insert(
            $connection,
            null,
            $fullName,
            $email,
            $eventType,
            $eventDetails[$eventType]['title'],
            $eventDetails[$eventType]['action']
        );
    }
}
