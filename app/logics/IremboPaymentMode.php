<?php
declare(strict_types=1);

final class IremboPaymentMode
{
    public static function ensureConfigured(PDO $pdo): void
    {
        try {
            $hasMode = $pdo->query(
                "SELECT 1 FROM irembo_payment_mode WHERE id = 1"
            )->fetchColumn();
        } catch (PDOException $e) {
            $errorNumber = (int) ($e->errorInfo[1] ?? 0);
            if ($errorNumber !== 1146 && (string) $e->getCode() !== '42S02') {
                throw $e;
            }

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS irembo_payment_mode (
                    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
                    active_mode ENUM('central', 'local') NOT NULL DEFAULT 'central',
                    local_verified TINYINT(1) NOT NULL DEFAULT 0,
                    changed_by VARCHAR(100) DEFAULT NULL,
                    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
                    CHECK (id = 1)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $hasMode = false;
        }

        if ($hasMode === false) {
            $pdo->exec("
                INSERT INTO irembo_payment_mode
                    (id, active_mode, local_verified)
                VALUES (1, 'central', 0)
                ON DUPLICATE KEY UPDATE id = id
            ");
        }
    }

    public static function current(PDO $pdo): string
    {
        self::ensureConfigured($pdo);

        $stmt = $pdo->query(
            "SELECT active_mode FROM irembo_payment_mode WHERE id = 1"
        );

        $mode = $stmt->fetchColumn();

        if (!in_array($mode, ['central', 'local'], true)) {
            throw new RuntimeException('Payment mode not configured.');
        }

        return $mode;
    }

    public static function requireCentral(PDO $pdo): void
    {
        if (self::current($pdo) !== 'central') {
            throw new RuntimeException(
                'Central IremboPay is not the active payment mode.'
            );
        }
    }
}
