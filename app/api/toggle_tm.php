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

    $db = $complete->getDb();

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
        // In Percentage mode (address.percentage = 1, Settings > Insurance
        // Billing) MUSA has no ticket to add - the configured patient share is
        // billed instead - so refuse to create one.
        if ($item === 'TM-MUSA') {
            $mode = $db->query("SELECT percentage FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC);
            if ($mode && (int) $mode['percentage'] === 1) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'The health center bills MUSA by percentage: Ticket Moderateur is not available.'
                ]);
                exit;
            }
        }

        // Does not exist → insert it
        $response = $complete->insertTm();
        $response['action'] = 'inserted';
    }

    echo json_encode($response);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}