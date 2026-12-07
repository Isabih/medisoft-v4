-- IremboPay / cash payment register (25 Nov 2026): payment_transactions + payment_transaction_items.
-- Until now these tables were only in database/payment_migrations/001_payment_transactions.sql, run by hand, so a
-- database set up without that step (nyanza_0040) had no payment_transactions and the next migration
-- (2026_11_01_payment_gateway_source.sql, which adds a column to it) failed. Named to sort just before that file.
-- Idempotent: CREATE TABLE IF NOT EXISTS, nothing happens on a database that already has the tables.

CREATE TABLE IF NOT EXISTS payment_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    client_id INT NOT NULL,
    visit_date DATE NOT NULL,
    payment_method ENUM('CASH', 'IREMBO') NOT NULL,
    status ENUM(
        'PENDING',
        'PAID',
        'FAILED',
        'CANCELLED'
    ) NOT NULL DEFAULT 'PENDING',
    expected_amount DECIMAL(15,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'RWF',
    irembo_invoice VARCHAR(100) DEFAULT NULL,
    receipt_id INT DEFAULT NULL,
    idempotency_key VARCHAR(100) NOT NULL,
    snapshot_hash CHAR(64) NOT NULL,
    created_by INT DEFAULT NULL,
    confirmed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_idempotency (idempotency_key),
    UNIQUE KEY uq_irembo_invoice (irembo_invoice),
    KEY idx_payment_visit (client_id, visit_date),
    KEY idx_payment_status (status),
    KEY idx_payment_receipt (receipt_id)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS payment_transaction_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_transaction_id BIGINT UNSIGNED NOT NULL,
    order_id INT NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    quantity DECIMAL(15,3) NOT NULL,
    unit_price DECIMAL(15,2) NOT NULL,
    line_total DECIMAL(15,2) NOT NULL,
    insured TINYINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY uq_payment_order (
        payment_transaction_id,
        order_id
    ),

    KEY idx_payment_order (order_id),

    CONSTRAINT fk_payment_transaction_items
        FOREIGN KEY (payment_transaction_id)
        REFERENCES payment_transactions(id)
        ON DELETE RESTRICT

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
