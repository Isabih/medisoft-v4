<?php
require_once __DIR__ . '/../models/UpdateComplete.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complete = new Complete();

    $client_id = $_POST['client_id'] ?? null;
    $item = $_POST['tm_item'] ?? null;
    $date = $_POST['date'] ?? null;

    if (!$client_id || !$item || !$date) {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
        exit;
    }

<<<<<<< HEAD
    $db = $complete->getDb(); // ✅ Now this works
=======
    $db = $complete->getDb();
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

    // Check if TM exists
    $stmt = $db->prepare("SELECT deleted FROM orders WHERE client_id = :client_id AND item = :item AND date = :date ORDER BY order_id DESC LIMIT 1");
    $stmt->execute([
        ':client_id' => $client_id,
        ':item' => $item,
        ':date' => $date
    ]);

    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing && $existing['deleted'] == 0) {
        // Already exists → delete it
        $response = $complete->deleteTm();
        $response['action'] = 'deleted';
    } else {
        // Does not exist → insert it
        $response = $complete->insertTm();
        $response['action'] = 'inserted';
    }

    echo json_encode($response);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
