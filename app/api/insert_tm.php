<?php
require_once __DIR__ . '/../models/UpdateComplete.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complete = new Complete();
    // Percentage mode (Settings > Insurance Billing, address.percentage = 1): no TM-MUSA ticket
    // - the configured patient share is billed instead (same item rule as insertTm()).
    $item = $_POST['tm_item'] ?? 'TM-' . ($_POST['insu'] ?? 'UNKNOWN');
    if (strtoupper(trim($item)) === 'TM-MUSA'
        && (int) $complete->getDb()->query("SELECT percentage FROM address WHERE address_id = 1")->fetchColumn() === 1) {
        echo json_encode(['status' => 'error', 'message' => 'Ticket Moderateur is not used: MUSA is billed by Percentage (Settings > Insurance Billing).']);
        exit;
    }
    $response = $complete->insertTm();
    echo json_encode($response);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}