<?php
header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['order_number'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Order number is required']);
    exit;
}

$orderNumber = $input['order_number'];
$status = $input['status'] ?? 'delivered';

include(__DIR__ . '/../link.php');
$updateQuery = "UPDATE purchase_orders SET status = ?, updated_at = NOW() WHERE order_number = ?";

$stmt = $link->prepare($updateQuery);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $link->error]);
    exit;
}

$stmt->bind_param('ss', $status, $orderNumber);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Purchase order status updated successfully',
            'order_number' => $orderNumber,
            'new_status' => $status
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Purchase order not found']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database update error: ' . $stmt->error]);
}

$stmt->close();
?>
