<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';

try {

    $database = new Database();
    $pdo = $database->connect();

    $input = json_decode(file_get_contents('php://input'), true);

    $invoiceNumber = trim($input['invoiceNumber'] ?? '');
    $client_id     = (int)($input['client_id'] ?? 0);
    $date          = trim($input['date'] ?? '');

    if (!$invoiceNumber) {
        throw new Exception('Invoice number is required.');
    }

    if (!$client_id || !$date) {
        throw new Exception('Client ID and date are required.');
    }

    $pdo->beginTransaction();

    // Generate receipt id
    $stmt = $pdo->query("
        SELECT MAX(receipt_id) AS last_id
        FROM receipts
    ");

    $last = $stmt->fetch(PDO::FETCH_ASSOC);

    $new_receipt_id = ($last && $last['last_id'])
        ? ((int)$last['last_id'] + 1)
        : 1;

    // Get all unpaid orders
    $orders = $pdo->prepare("
        SELECT order_id
        FROM orders
        WHERE client_id = :client_id
          AND date = :date
          AND status = 'finished'
          AND deleted = 0
    ");

    $orders->execute([
        ':client_id' => $client_id,
        ':date'      => $date
    ]);

    $orderList = $orders->fetchAll(PDO::FETCH_COLUMN);

    if (empty($orderList)) {
        throw new Exception('No finished orders found.');
    }

    // Create receipt rows
    $insertReceipt = $pdo->prepare("
        INSERT INTO receipts
        (
            receipt_id,
            client_id,
            order_id,
            receipt_date,
            irembo_invoice,
            irembo_status
        )
        VALUES
        (
            :receipt_id,
            :client_id,
            :order_id,
            :receipt_date,
            :invoice,
            1
        )
    ");

    foreach ($orderList as $order_id) {
        $insertReceipt->execute([
            ':receipt_id'   => $new_receipt_id,
            ':client_id'    => $client_id,
            ':order_id'     => (int)$order_id,
            ':receipt_date' => $date,
            ':invoice'      => $invoiceNumber
        ]);
    }

    // Mark orders paid
    $updateOrders = $pdo->prepare("
        UPDATE orders
        SET status = 1
        WHERE client_id = :client_id
          AND date = :date
          AND status = 'finished'
    ");

    $updateOrders->execute([
        ':client_id' => $client_id,
        ':date'      => $date
    ]);

    $pdo->commit();

    echo json_encode([
        'status'      => 'success',
        'receipt_id'  => $new_receipt_id,
        'total_items' => count($orderList),
        'message'     => 'Payment confirmed successfully.'
    ]);
} catch (Exception $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);

    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ]);
}