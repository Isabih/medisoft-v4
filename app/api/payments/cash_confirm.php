<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';

PaymentApiSecurity::requireStaff(['admin', 'accountant']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

PaymentApiSecurity::requireCsrf();

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/PaymentPreflightService.php';
require_once __DIR__ . '/../../logics/ReceiptNumberAllocator.php';

try {
    $data = json_decode(
        file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $clientId = filter_var(
        $data['client_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $date = (string) ($data['date'] ?? '');
    $expectedHash = (string) ($data['snapshot_hash'] ?? '');
    $amountReceived = (string) ($data['amount_received'] ?? '');
    $key = (string) ($data['idempotency_key'] ?? '');

    $validDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if (
        !$clientId ||
        !$validDate ||
        $validDate->format('Y-m-d') !== $date ||
        !preg_match('/^[a-f0-9]{64}$/', $expectedHash) ||
        !preg_match('/^\d+(\.\d{1,2})?$/', $amountReceived) ||
        !preg_match('/^[a-f0-9-]{36}$/', $key)
    ) {
        throw new InvalidArgumentException('Invalid payment request.');
    }

    $pdo = (new Database())->connect();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $database = $pdo->query('SELECT DATABASE()')->fetchColumn();

    if (
        !defined('DB_NAME') ||
        !is_string($database) ||
        !hash_equals((string) DB_NAME, $database)
    ) {
        throw new RuntimeException('Unexpected database connection.');
    }

    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');

    $result = (new ReceiptNumberAllocator())->run(
        $pdo,
        function (PDO $pdo, int $receiptId) use (
            $clientId,
            $date,
            $expectedHash,
            $amountReceived,
            $key
        ): array {
            $existing = $pdo->prepare("
                SELECT id, status, receipt_id
                FROM payment_transactions
                WHERE idempotency_key = ?
                LIMIT 1
            ");

            $existing->execute([$key]);

            if ($existing->fetch()) {
                throw new RuntimeException(
                    'This payment request was already processed. Refresh the page.'
                );
            }

            $lock = $pdo->prepare("
                SELECT order_id, status
                FROM orders
                WHERE client_id = ?
                  AND date = ?
                  AND deleted = 0
                ORDER BY order_id
                FOR UPDATE
            ");

            $lock->execute([$clientId, $date]);

            $lockedOrders = $lock->fetchAll(PDO::FETCH_ASSOC);

            $unpaidIds = [];

            foreach ($lockedOrders as $row) {
                if ((string) $row['status'] === 'finished') {
                    $unpaidIds[] = (int) $row['order_id'];
                }
            }

            if (!$unpaidIds) {
                throw new RuntimeException('No outstanding orders.');
            }

            $invoice = (new PaymentPreflightService($pdo))
                ->check($clientId, $date);

            $invoiceIds = array_map(
                'intval',
                array_column($invoice['items'], 'order_id')
            );

            sort($invoiceIds);
            sort($unpaidIds);

            if ($invoiceIds !== $unpaidIds) {
                throw new RuntimeException('Outstanding orders changed.');
            }

            if (
                !hash_equals(
                    $invoice['order_snapshot_hash'],
                    $expectedHash
                )
            ) {
                throw new RuntimeException(
                    'Invoice changed. Refresh before payment.'
                );
            }

            $due = number_format(
                (float) $invoice['payable_amount'],
                2,
                '.',
                ''
            );

            $received = number_format(
                (float) $amountReceived,
                2,
                '.',
                ''
            );

            if ($due !== $received || (float) $due <= 0) {
                throw new RuntimeException(
                    'Received amount does not match the invoice.'
                );
            }

            $placeholders = implode(
                ',',
                array_fill(0, count($unpaidIds), '?')
            );

            $receiptCheck = $pdo->prepare("
                SELECT 1
                FROM receipts
                WHERE order_id IN ($placeholders)
                  AND deleted = 0
                LIMIT 1
            ");

            $receiptCheck->execute($unpaidIds);

            if ($receiptCheck->fetchColumn() !== false) {
                throw new RuntimeException('An order already has a receipt.');
            }

            $paymentCheck = $pdo->prepare("
                SELECT 1
                FROM payment_transaction_items pti
                JOIN payment_transactions pt
                  ON pt.id = pti.payment_transaction_id
                WHERE pti.order_id IN ($placeholders)
                  AND pt.status IN ('PENDING', 'PAID')
                LIMIT 1
            ");

            $paymentCheck->execute($unpaidIds);

            if ($paymentCheck->fetchColumn() !== false) {
                throw new RuntimeException(
                    'An order already belongs to an active payment.'
                );
            }

            $transaction = $pdo->prepare("
                INSERT INTO payment_transactions
                (
                    client_id,
                    visit_date,
                    payment_method,
                    status,
                    expected_amount,
                    currency,
                    receipt_id,
                    idempotency_key,
                    snapshot_hash,
                    created_by,
                    confirmed_at
                )
                VALUES (?, ?, 'CASH', 'PAID', ?, 'RWF', ?, ?, ?, ?, NOW())
            ");

            $transaction->execute([
                $clientId,
                $date,
                $due,
                $receiptId,
                $key,
                $invoice['payment_fingerprint'],
                $_SESSION['user_id']
            ]);

            $paymentId = (int) $pdo->lastInsertId();

            $itemInsert = $pdo->prepare("
                INSERT INTO payment_transaction_items
                (
                    payment_transaction_id,
                    order_id,
                    item_name,
                    quantity,
                    unit_price,
                    line_total,
                    insured
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $receiptInsert = $pdo->prepare("
                INSERT INTO receipts
                (receipt_id, client_id, order_id, receipt_date)
                VALUES (?, ?, ?, ?)
            ");

            $orderUpdate = $pdo->prepare("
                UPDATE orders
                SET status = '1'
                WHERE order_id = ?
                  AND client_id = ?
                  AND date = ?
                  AND status = 'finished'
                  AND deleted = 0
            ");

            foreach ($invoice['items'] as $item) {
                $orderId = (int) $item['order_id'];

                $itemInsert->execute([
                    $paymentId,
                    $orderId,
                    (string) $item['item_name'],
                    $item['quantity'],
                    $item['unit_price'],
                    $item['line_total'],
                    $item['insured']
                ]);

                $orderUpdate->execute([$orderId, $clientId, $date]);

                if ($orderUpdate->rowCount() !== 1) {
                    throw new RuntimeException('Order status changed.');
                }

                $receiptInsert->execute([
                    $receiptId,
                    $clientId,
                    $orderId,
                    $date
                ]);
            }

            return [
                'status' => 'success',
                'payment_method' => 'CASH',
                'payment_id' => $paymentId,
                'receipt_id' => $receiptId,
                'amount_paid' => $due,
                'currency' => 'RWF',
                'order_count' => count($unpaidIds)
            ];
        }
    );

    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log('CASH confirmation: ' . $e->getMessage());

    http_response_code(409);

    echo json_encode([
        'status' => 'error',
        'message' => $e instanceof InvalidArgumentException
            ? 'Invalid payment request.'
            : 'Payment could not be confirmed. Refresh and review the invoice.'
    ]);
}
