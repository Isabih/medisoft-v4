<?php

declare(strict_types=1);

class PaymentStatusService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getStatus(int $clientId, string $date): array
    {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $clientId <= 0 ||
            !$parsedDate ||
            $parsedDate->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Valid client ID and date are required.'
            );
        }

        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(status = 'finished'), 0) AS unpaid_orders,
                COALESCE(SUM(status = '1'), 0) AS paid_orders
            FROM orders
            WHERE client_id = :client_id
              AND date = :date
              AND deleted = 0
        ");

        $stmt->execute([
            ':client_id' => (string) $clientId,
            ':date' => $date,
        ]);

        $orders = $stmt->fetch(PDO::FETCH_ASSOC);

        $receiptStmt = $this->pdo->prepare("
            SELECT
                COUNT(*) AS receipt_rows,
                COUNT(DISTINCT receipt_id) AS receipt_count,
                MAX(receipt_id) AS latest_receipt_id
            FROM receipts
            WHERE client_id = :client_id
              AND receipt_date = :date
              AND deleted = 0
        ");

        $receiptStmt->execute([
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        $receipts = $receiptStmt->fetch(PDO::FETCH_ASSOC);

        $total = (int) $orders['total_orders'];
        $unpaid = (int) $orders['unpaid_orders'];
        $paid = (int) $orders['paid_orders'];
        $receiptCount = (int) $receipts['receipt_count'];

        if ($total === 0) {
            $status = 'NO_ORDERS';
        } elseif ($unpaid > 0 && $paid > 0) {
            $status = 'PARTIAL';
        } elseif ($unpaid > 0) {
            $status = 'UNPAID';
        } elseif ($paid === $total && $receiptCount > 0) {
            $status = 'PAID';
        } else {
            $status = 'REVIEW';
        }

        return [
            'client_id' => $clientId,
            'date' => $date,
            'status' => $status,
            'total_orders' => $total,
            'unpaid_orders' => $unpaid,
            'paid_orders' => $paid,
            'receipt_count' => $receiptCount,
            'latest_receipt_id' => $receipts['latest_receipt_id'],
        ];
    }
}
