<?php

function getStoreBankTransferSettings(mysqli $conn): array
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            bank_name,
            account_title,
            account_number,
            bank_transfer_enabled,
            is_test_account
         FROM payment_settings
         WHERE id = 1
         LIMIT 1"
    );

    if (!$stmt) {
        error_log('Bank transfer settings query prepare failed: ' . mysqli_error($conn));
        throw new RuntimeException('Unable to load payment settings.');
    }

    if (!mysqli_stmt_execute($stmt)) {
        error_log('Bank transfer settings query failed: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Unable to load payment settings.');
    }

    $result = mysqli_stmt_get_result($stmt);
    $settings = mysqli_fetch_assoc($result) ?: [
        'bank_name' => '',
        'account_title' => '',
        'account_number' => '',
        'bank_transfer_enabled' => 0,
        'is_test_account' => 0
    ];

    mysqli_stmt_close($stmt);

    return $settings;
}
