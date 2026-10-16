<?php

declare(strict_types=1);

require_once __DIR__ . '/PaymentOrderSnapshotService.php';

class PaymentTransactionService
{
    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function createPendingIrembo(
        int $clientId,
        string $date,
        int $createdBy,
        callable $resolvePayableAmount
    ): array {
        if ($clientId <= 0 || $createdBy <= 0) {
            throw new InvalidArgumentException('Invalid patient or user.');
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Invalid visit date.');
        }

        $lockName = 'medisoft_visit_' .
            substr(hash('sha256', $clientId . '|' . $date), 0, 32);

        $lock = $this->pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lock->execute([$lockName]);

        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Payment visit is busy.');
        }

        try {
            $this->pdo->beginTransaction();

            $ordersLock = $this->pdo->prepare("
                SELECT order_id
                FROM orders
                WHERE client_id = ?
                  AND date = ?
                  AND deleted = 0
                ORDER BY order_id
                FOR UPDATE
            ");
            $ordersLock->execute([(string) $clientId, $date]);
            $ordersLock->fetchAll(PDO::FETCH_COLUMN);
            $ordersLock->closeCursor();

            $snapshot = (new PaymentOrderSnapshotService($this->pdo))
                ->build($clientId, $date);

            $orderIds = array_column($snapshot['items'], 'order_id');

            if (!$orderIds) {
                throw new RuntimeException('No unpaid orders to process.');
            }

            $placeholders = implode(
                ',',
                array_fill(0, count($orderIds), '?')
            );

            // Reject an order already reserved by another pending
            // transaction, or settled through our new payment flow.
            $check = $this->pdo->prepare("
                SELECT pt.id
                FROM payment_transactions pt
                JOIN payment_transaction_items pti
                    ON pti.payment_transaction_id = pt.id
                WHERE pt.status IN ('PENDING', 'PAID')
                  AND pti.order_id IN ($placeholders)
                LIMIT 1
                FOR UPDATE
            ");

            $check->execute($orderIds);

            if ($check->fetchColumn() !== false) {
                throw new RuntimeException(
                    'One or more orders already have a payment transaction.'
                );
            }

            // Existing receipts may belong to an earlier payment.
            // Only block when they cover the orders being paid now.
            $receiptCheck = $this->pdo->prepare("
                SELECT 1
                FROM receipts
                WHERE deleted = 0
                  AND order_id IN ($placeholders)
                LIMIT 1
            ");

            $receiptCheck->execute($orderIds);

            if ($receiptCheck->fetchColumn() !== false) {
                throw new RuntimeException(
                    'One or more orders already have a receipt.'
                );
            }

            // Only a trusted server-side invoice adapter may supply this.
            $amount = $resolvePayableAmount(
                $this->pdo,
                $clientId,
                $date
            );

            if (
                !is_string($amount) ||
                !preg_match('/^\d{1,13}\.\d{2}$/', $amount) ||
                (float) $amount <= 0
            ) {
                throw new RuntimeException(
                    'Invalid server-calculated payable amount.'
                );
            }

            $fingerprint = hash(
                'sha256',
                $snapshot['snapshot_hash'] . '|RWF|' . $amount
            );

            $key = bin2hex(random_bytes(24));

            $insert = $this->pdo->prepare("
                INSERT INTO payment_transactions
                    (client_id, visit_date, payment_method,
                     status, expected_amount, currency,
                     idempotency_key, snapshot_hash, created_by)
                VALUES
                    (?, ?, 'IREMBO', 'PENDING', ?, 'RWF', ?, ?, ?)
            ");

            $insert->execute([
                $clientId,
                $date,
                $amount,
                $key,
                $fingerprint,
                $createdBy,
            ]);

            $transactionId = (int) $this->pdo->lastInsertId();

            $insertItem = $this->pdo->prepare("
                INSERT INTO payment_transaction_items
                    (payment_transaction_id, order_id, item_name,
                     quantity, unit_price, line_total, insured)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($snapshot['items'] as $item) {
                $insertItem->execute([
                    $transactionId,
                    $item['order_id'],
                    $item['item_name'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['line_total'],
                    $item['insured'],
                ]);
            }

            $this->pdo->commit();

            return [
                'status' => 'PENDING',
                'transaction_id' => $transactionId,
                'client_id' => $clientId,
                'visit_date' => $date,
                'expected_amount' => $amount,
                'currency' => 'RWF',
                'order_count' => $snapshot['order_count'],
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        } finally {
            $release = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);
            $release->fetchColumn();
        }
    }
}
