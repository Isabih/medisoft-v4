<?php

declare(strict_types=1);

require_once __DIR__ . '/ReceiptNumberAllocator.php';

class CashSettlementService
{
    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    public function settleConfirmedCash(int $clientId, string $date): array
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $clientId <= 0 ||
            !$parsed ||
            $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException('Invalid client or date.');
        }

        $allocator = new ReceiptNumberAllocator();

        return $allocator->run(
            $this->pdo,
            function (PDO $pdo, int $receiptId) use ($clientId, $date) {

                // Lock the visit's orders, including already paid orders.
                $stmt = $pdo->prepare("
                    SELECT order_id, status
                    FROM orders
                    WHERE client_id = ?
                      AND date = ?
                      AND deleted = 0
                    ORDER BY order_id
                    FOR UPDATE
                ");

                $stmt->execute([(string) $clientId, $date]);

                $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $orderIds = [];

                foreach ($orders as $order) {
                    if ((string) $order['status'] === 'finished') {
                        $orderIds[] = (int) $order['order_id'];
                    }
                }

                if (!$orderIds) {
                    throw new RuntimeException(
                        'No unpaid orders found for this visit.'
                    );
                }

                $placeholders = implode(
                    ',',
                    array_fill(0, count($orderIds), '?')
                );

                // Block orders already included in a receipt.
                $receiptCheck = $pdo->prepare("
                    SELECT 1
                    FROM receipts
                    WHERE order_id IN ($placeholders)
                      AND deleted = 0
                    LIMIT 1
                ");

                $receiptCheck->execute($orderIds);

                if ($receiptCheck->fetchColumn() !== false) {
                    throw new RuntimeException(
                        'An unpaid order already has a receipt.'
                    );
                }

                // Block orders reserved by pending Irembo/CASH payments.
                $pendingCheck = $pdo->prepare("
                    SELECT pt.id
                    FROM payment_transactions pt
                    JOIN payment_transaction_items pti
                      ON pti.payment_transaction_id = pt.id
                    WHERE pti.order_id IN ($placeholders)
                      AND pt.status IN ('PENDING', 'PAID')
                    LIMIT 1
                ");

                $pendingCheck->execute($orderIds);

                if ($pendingCheck->fetchColumn() !== false) {
                    throw new RuntimeException(
                        'An order already belongs to an active payment.'
                    );
                }

                $insert = $pdo->prepare("
                    INSERT INTO receipts
                        (receipt_id, client_id, order_id, receipt_date)
                    VALUES (?, ?, ?, ?)
                ");

                $update = $pdo->prepare("
                    UPDATE orders
                    SET status = '1'
                    WHERE order_id = ?
                      AND client_id = ?
                      AND date = ?
                      AND status = 'finished'
                      AND deleted = 0
                ");

                foreach ($orderIds as $orderId) {
                    $update->execute([
                        $orderId,
                        (string) $clientId,
                        $date,
                    ]);

                    if ($update->rowCount() !== 1) {
                        throw new RuntimeException(
                            'Order changed during payment settlement.'
                        );
                    }

                    $insert->execute([
                        $receiptId,
                        $clientId,
                        $orderId,
                        $date,
                    ]);
                }

                return [
                    'status' => 'success',
                    'payment_method' => 'CASH',
                    'receipt_id' => $receiptId,
                    'client_id' => $clientId,
                    'date' => $date,
                    'total_items' => count($orderIds),
                    'order_ids' => $orderIds,
                    'payment_status' => 'PAID',
                ];
            }
        );
    }
}
