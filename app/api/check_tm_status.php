<?php
// check_tm_status.php
require_once __DIR__ . '/../../link2.php';  // your PDO database connection
header('Content-Type: application/json');

try {
    $client_id = $_POST['client_id'] ?? null;
    $tm_item = $_POST['tm_item'] ?? null;
    $date = $_POST['date'] ?? null;

    if (!$client_id || !$tm_item || !$date) {
        echo json_encode(['status' => 'error', 'message' => 'Missing client_id, tm_item, or date']);
        exit;
    }

    $sql = "SELECT deleted FROM orders WHERE client_id = :client_id AND item = :item AND date = :date LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':client_id' => $client_id,
        ':item' => $tm_item,
        ':date' => $date
    ]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['status' => 'not_found']);
    } elseif ($order['deleted'] == 1) {
        echo json_encode(['status' => 'deleted']);
    } else {
        echo json_encode(['status' => 'exists']);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
