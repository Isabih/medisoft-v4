<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';

PaymentApiSecurity::requireStaff(['admin', 'accountant']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed',
    ]);
    exit;
}

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/PaymentPreflightService.php';

try {
    $clientId = filter_input(
        INPUT_GET,
        'client_id',
        FILTER_VALIDATE_INT
    );

    $date = (string) ($_GET['date'] ?? '');

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if (
        !$clientId ||
        !$parsedDate ||
        $parsedDate->format('Y-m-d') !== $date
    ) {
        throw new InvalidArgumentException(
            'Invalid patient or visit date.'
        );
    }

    $pdo = (new Database())->connect();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $invoice = (new PaymentPreflightService($pdo))
        ->check($clientId, $date);

    $orderIds = array_map(
        'intval',
        array_column($invoice['items'], 'order_id')
    );

    if (!$orderIds || $invoice['order_count'] !== count($orderIds)) {
        throw new RuntimeException('Invalid outstanding order list.');
    }

    $placeholders = implode(
        ',',
        array_fill(0, count($orderIds), '?')
    );

    $receiptStmt = $pdo->prepare("
        SELECT DISTINCT order_id
        FROM receipts
        WHERE order_id IN ($placeholders)
          AND deleted = 0
    ");

    $receiptStmt->execute($orderIds);

    $receiptedOrders = array_map(
        'intval',
        $receiptStmt->fetchAll(PDO::FETCH_COLUMN)
    );

    $transactionStmt = $pdo->prepare("
        SELECT DISTINCT pti.order_id
        FROM payment_transaction_items pti
        JOIN payment_transactions pt
          ON pt.id = pti.payment_transaction_id
        WHERE pti.order_id IN ($placeholders)
          AND pt.status IN ('PENDING', 'PAID')
    ");

    $transactionStmt->execute($orderIds);

    $reservedOrders = array_map(
        'intval',
        $transactionStmt->fetchAll(PDO::FETCH_COLUMN)
    );

    $canProceed =
        empty($receiptedOrders) &&
        empty($reservedOrders) &&
        $invoice['coverage_passed'] &&
        (float) $invoice['payable_amount'] > 0;

    echo json_encode([
        'status' => 'success',
        'payment_method' => 'CASH',
        'client_id' => $clientId,
        'visit_date' => $date,
        'insurance' => $invoice['insurance'],
        'currency' => 'RWF',
        'payable_amount' => $invoice['payable_amount'],
        'order_count' => $invoice['order_count'],
        'order_ids' => $orderIds,
        'snapshot_hash' => $invoice['order_snapshot_hash'],
        'can_proceed' => $canProceed,
        'already_receipted_orders' => $receiptedOrders,
        'reserved_orders' => $reservedOrders,
        'message' => $canProceed
            ? 'Invoice is eligible for cashier review.'
            : 'Invoice requires review before payment.',
    ], JSON_THROW_ON_ERROR);
} catch (InvalidArgumentException $e) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);
} catch (Throwable $e) {
    error_log('Cash validation failed: ' . $e->getMessage());

    http_response_code(409);

    echo json_encode([
        'status' => 'error',
        'message' => 'Invoice cannot be validated. Please review the visit.',
    ]);
}
