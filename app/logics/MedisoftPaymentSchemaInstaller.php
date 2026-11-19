<?php

declare(strict_types=1);

final class MedisoftPaymentSchemaInstaller
{
    public static function ensure(PDO $pdo): void
    {
        $pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $tables = [
            'payment_transactions' => [
                'id',
                'client_id',
                'visit_date',
                'payment_method',
                'gateway_source',
                'status',
                'expected_amount',
                'currency',
                'receipt_id',
                'idempotency_key',
                'snapshot_hash',
                'created_by',
                'confirmed_at',
                'irembo_invoice',
            ],
            'payment_transaction_items' => [
                'id',
                'payment_transaction_id',
                'order_id',
                'item_name',
                'quantity',
                'unit_price',
                'line_total',
                'insured',
            ],
        ];

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS payment_transactions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                client_id BIGINT NOT NULL,
                visit_date DATE NOT NULL,
                payment_method VARCHAR(20) NOT NULL,
                gateway_source ENUM('central', 'local') NULL,
                status VARCHAR(20) NOT NULL,
                expected_amount DECIMAL(15,2) NOT NULL,
                currency CHAR(3) NOT NULL DEFAULT 'RWF',
                receipt_id VARCHAR(100) NULL,
                idempotency_key VARCHAR(100) NOT NULL,
                snapshot_hash CHAR(64) NOT NULL,
                created_by BIGINT NOT NULL,
                irembo_invoice VARCHAR(100) NULL,
                confirmed_at DATETIME NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL
                    DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,

                PRIMARY KEY (id),
                UNIQUE KEY uq_payment_idempotency (idempotency_key),
                UNIQUE KEY uq_payment_invoice (irembo_invoice),
                KEY idx_payment_visit (client_id, visit_date, payment_method),
                KEY idx_payment_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS payment_transaction_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                payment_transaction_id BIGINT UNSIGNED NOT NULL,
                order_id BIGINT NOT NULL,
                item_name VARCHAR(255) NOT NULL,
                quantity DECIMAL(12,3) NOT NULL,
                unit_price DECIMAL(15,2) NOT NULL,
                line_total DECIMAL(15,2) NOT NULL,
                insured TINYINT(1) NOT NULL DEFAULT 0,

                PRIMARY KEY (id),
                UNIQUE KEY uq_transaction_order (
                    payment_transaction_id,
                    order_id
                ),
                KEY idx_payment_order (order_id),

                CONSTRAINT fk_medisoft_payment_items_transaction
                    FOREIGN KEY (payment_transaction_id)
                    REFERENCES payment_transactions(id)
                    ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Ensure columns used by verified Irembo receipt finalization.
        // Existing values, payments and receipts are preserved.
        foreach ([
            'payer_phone' => 'VARCHAR(20) NULL',
            'payer_phone_source' => 'VARCHAR(64) NULL',
        ] as $column => $definition) {
            $check = $pdo->prepare("
                SELECT COUNT(*)
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'payment_transactions'
                  AND COLUMN_NAME = ?
            ");
            $check->execute([$column]);

            if ((int) $check->fetchColumn() === 0) {
                $pdo->exec(
                    "ALTER TABLE payment_transactions " .
                    "ADD COLUMN `{$column}` {$definition}"
                );
            }
        }

        foreach ($tables as $table => $requiredColumns) {
            $stmt = $pdo->prepare("
                SELECT COLUMN_NAME
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
            ");

            $stmt->execute([$table]);

            $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $missing = array_diff($requiredColumns, $existing);

            if ($table === 'payment_transactions' &&
                in_array('gateway_source', $missing, true)) {
                $pdo->exec("
                    ALTER TABLE payment_transactions
                    ADD COLUMN gateway_source ENUM('central', 'local') NULL
                    AFTER payment_method
                ");
                $missing = array_diff($missing, ['gateway_source']);
            }

            if ($missing) {
                throw new RuntimeException(
                    "Payment table {$table} is incompatible. Missing: " .
                    implode(', ', $missing)
                );
            }
        }
    }
}
