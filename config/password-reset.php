<?php

function ensurePasswordResetTable(mysqli $conn): bool
{
    $sql = "
        CREATE TABLE IF NOT EXISTS password_resets (
            id INT NOT NULL AUTO_INCREMENT,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY password_resets_user_id_unique (user_id),
            UNIQUE KEY password_resets_token_hash_unique (token_hash),
            CONSTRAINT password_resets_user_fk
                FOREIGN KEY (user_id) REFERENCES users (id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ";

    if (!mysqli_query($conn, $sql)) {
        error_log("Password reset table setup failed: " . mysqli_error($conn));
        return false;
    }

    return true;
}
