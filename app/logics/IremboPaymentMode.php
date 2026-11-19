<?php
declare(strict_types=1);

final class IremboPaymentMode
{
    public static function current(PDO $pdo): string
    {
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
