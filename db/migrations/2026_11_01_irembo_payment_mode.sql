CREATE TABLE IF NOT EXISTS irembo_payment_mode (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    active_mode ENUM('central', 'local') NOT NULL DEFAULT 'central',
    local_verified TINYINT(1) NOT NULL DEFAULT 0,
    changed_by VARCHAR(100) DEFAULT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO irembo_payment_mode
    (id, active_mode, local_verified)
VALUES
    (1, 'central', 0)
ON DUPLICATE KEY UPDATE id = id;
