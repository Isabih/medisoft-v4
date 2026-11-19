<?php

declare(strict_types=1);

require_once __DIR__ . '/PaymentPreflightService.php';
require_once __DIR__ . '/MedisoftCentralPaymentClient.php';

class IremboPaymentReconciliationService
{
    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );
    }

    public function reconcile(int $paymentId): array
    {
        if ($paymentId <= 0) {
            throw new InvalidArgumentException('Invalid payment ID.');
        }

        $billId = 'MED-' . $paymentId;

        // This lookup must represent a centrally verified gateway update.
        // Do not invoke reconciliation until the central update workflow
        // has been implemented and has confirmed the gateway amount.
        $central = (new MedisoftCentralPaymentClient())->request(
            'GET',
            '/health-center/payments/lookup',
            ['local_bill_id' => $billId]
        );

        if (
            ($central['local_bill_id'] ?? '') !== $billId ||
            !isset($central['amount']) ||
            !is_numeric($central['amount']) ||
            strtoupper((string) ($central['currency'] ?? '')) !== 'RWF' ||
            strtoupper((string) ($central['payment_status'] ?? '')) !== 'NEW'
        ) {
            throw new RuntimeException(
                'Central invoice requires verification before reconciliation.'
            );
        }

        $gatewayAmount = number_format(
            (float) $central['amount'], 2, '.', ''
        );

        $lock = $this->pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lock->execute(['medisoft_receipt_sequence']);

        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Payment system is busy.');
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("
                SELECT *
                FROM payment_transactions
                WHERE id = ?
                  AND payment_method = 'IREMBO'
                FOR UPDATE
            ");
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$payment ||
                $payment['status'] !== 'PENDING' ||
                !$payment['irembo_invoice'] ||
                (string) $payment['irembo_invoice'] !==
                    (string) ($central['invoice_number'] ?? '') ||
                (string) $payment['currency'] !== 'RWF'
            ) {
                throw new RuntimeException(
                    'Local payment is not eligible for reconciliation.'
                );
            }

            $orders = $this->pdo->prepare("
                SELECT order_id
                FROM orders
                WHERE client_id = ?
                  AND date = ?
                  AND deleted = 0
                  AND status = 'finished'
                ORDER BY order_id
                FOR UPDATE
            ");

            $orders->execute([
                $payment['client_id'],
                $payment['visit_date'],
            ]);

            $lockedIds = array_map(
                'intval',
                $orders->fetchAll(PDO::FETCH_COLUMN)
            );

            $invoice = (new PaymentPreflightService($this->pdo))
                ->check(
                    (int) $payment['client_id'],
                    (string) $payment['visit_date']
                );

            $items = $invoice['items'];

            $itemIds = array_map(
                'intval',
                array_column($items, 'order_id')
            );

            sort($lockedIds);
            sort($itemIds);

            if (!$itemIds || $lockedIds !== $itemIds) {
                throw new RuntimeException(
                    'Patient orders changed during reconciliation.'
                );
            }

            $currentAmount = number_format(
                (float) $invoice['payable_amount'], 2, '.', ''
            );

            if (
                $currentAmount !== $gatewayAmount ||
                !str_ends_with($currentAmount, '.00')
            ) {
                throw new RuntimeException(
                    'Current bill and central invoice amounts differ.'
                );
            }

            $marks = implode(',', array_fill(0, count($itemIds), '?'));

            $receipts = $this->pdo->prepare("
                SELECT 1 FROM receipts
                WHERE order_id IN ($marks)
                  AND deleted = 0
                LIMIT 1
            ");
            $receipts->execute($itemIds);

            if ($receipts->fetchColumn() !== false) {
                throw new RuntimeException(
                    'One or more orders have already been receipted.'
                );
            }

            $existing = $this->pdo->prepare("
                SELECT 1
                FROM payment_transaction_items i
                JOIN payment_transactions t
                  ON t.id = i.payment_transaction_id
                WHERE i.order_id IN ($marks)
                  AND i.payment_transaction_id <> ?
                  AND t.status IN ('PENDING', 'PAID')
                LIMIT 1
            ");

            $existing->execute([...$itemIds, $paymentId]);

            if ($existing->fetchColumn() !== false) {
                throw new RuntimeException(
                    'An order belongs to another active payment.'
                );
            }

            $this->pdo->prepare("
                DELETE FROM payment_transaction_items
                WHERE payment_transaction_id = ?
            ")->execute([$paymentId]);

            $insert = $this->pdo->prepare("
                INSERT INTO payment_transaction_items
                (payment_transaction_id, order_id, item_name,
                 quantity, unit_price, line_total, insured)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($items as $item) {
                $insert->execute([
                    $paymentId,
                    $item['order_id'],
                    $item['item_name'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['line_total'],
                    $item['insured'],
                ]);
            }

            $update = $this->pdo->prepare("
                UPDATE payment_transactions
                SET expected_amount = ?,
                    snapshot_hash = ?
                WHERE id = ?
                  AND status = 'PENDING'
                  AND payment_method = 'IREMBO'
            ");

            $update->execute([
                $currentAmount,
                $invoice['payment_fingerprint'],
                $paymentId,
            ]);

            if ($update->rowCount() !== 1) {
                throw new RuntimeException(
                    'Local payment update was not completed.'
                );
            }

            $this->pdo->commit();

            return [
                'status' => 'success',
                'payment_id' => $paymentId,
                'amount' => $currentAmount,
                'order_count' => count($items),
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        } finally {
            $this->pdo->query(
                "SELECT RELEASE_LOCK('medisoft_receipt_sequence')"
            )->fetchColumn();
        }
    }
}
