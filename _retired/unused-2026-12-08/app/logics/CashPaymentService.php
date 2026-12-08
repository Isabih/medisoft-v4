<?php

declare(strict_types=1);

class CashPaymentService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function preview(int $clientId, string $date): array
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $clientId <= 0 ||
            !$parsed ||
            $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Invalid client ID or payment date.'
            );
        }

        $stmt = $this->pdo->prepare("
            SELECT
                o.order_id,
                o.type,
                o.item,
                o.quantity,
                o.unityp,
                o.insured,
                o.status,
                ROUND(o.quantity * o.unityp, 2) AS line_total
            FROM orders o
            WHERE o.client_id = :client_id
              AND o.date = :date
              AND o.deleted = 0
            ORDER BY o.order_id
        ");

        $stmt->execute([
            ':client_id' => (string) $clientId,
            ':date' => $date,
        ]);

        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

        $unpaidOrders = [];
        $paidOrders = 0;
        $otherOrders = 0;
        $rawTotal = 0.0;

        foreach ($orders as $order) {
            if ($order['status'] === 'finished') {
                $unpaidOrders[] = (int) $order['order_id'];
                $rawTotal += (float) $order['line_total'];
            } elseif ((string) $order['status'] === '1') {
                $paidOrders++;
            } else {
                $otherOrders++;
            }
        }

        $receiptCount = (int) $receipts['receipt_count'];

        $eligible = count($unpaidOrders) > 0
            && $paidOrders === 0
            && $otherOrders === 0
            && $receiptCount === 0;

        return [
            'client_id' => $clientId,
            'date' => $date,
            'eligible_for_cash' => $eligible,
            'total_orders' => count($orders),
            'unpaid_orders' => count($unpaidOrders),
            'paid_orders' => $paidOrders,
            'other_orders' => $otherOrders,
            'existing_receipts' => $receiptCount,
            'latest_receipt_id' => $receipts['latest_receipt_id'],
            'unpaid_order_ids' => $unpaidOrders,
            'raw_order_total' => round($rawTotal, 2),
            'message' => $eligible
                ? 'Orders are eligible for payment validation.'
                : 'Payment requires review or has already been processed.',
        ];
    }
}
