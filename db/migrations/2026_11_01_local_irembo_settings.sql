CREATE TABLE IF NOT EXISTS local_irembo_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    fosa_id VARCHAR(20) NOT NULL,
    payment_account_identifier VARCHAR(150) NOT NULL,
    item_code VARCHAR(150) NOT NULL,
    public_key VARCHAR(500) NOT NULL,
    secret_ciphertext TEXT NOT NULL,
    callback_url VARCHAR(500) DEFAULT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
