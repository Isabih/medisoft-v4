<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $_POST['client_id'] ?? '';
    $from_service_id = $_POST['from_service_id'] ?? null;
    $to_service_id = $_POST['to_service_id'] ?? '';
    $transfer_date = $_POST['transfer_date'] ?? '';
    $reason = $_POST['reason'] ?? '';
    $user_id = $_SESSION['user_id'] ?? null;
    
    if (empty($client_id) || empty($to_service_id) || empty($reason) || empty($transfer_date)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        exit;
    }
    
    try {
        // Check if patient already has this service today
        $stmt = $mysqli->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND service_id = ? AND date = ?");
        $stmt->bind_param("sis", $client_id, $to_service_id, $transfer_date);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->fetch_row()[0];
        
        if ($exists == 0) {
            // Get next token number for this patient on this date
            $stmt = $mysqli->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND date = ?");
            $stmt->bind_param("ss", $client_id, $transfer_date);
            $stmt->execute();
            $result = $stmt->get_result();
            $token = $result->fetch_row()[0] + 1;
            
            // Add patient to new service
            $stmt = $mysqli->prepare("INSERT INTO clientts (client_id, service_id, date, token, time, user_id) VALUES (?, ?, ?, ?, NOW(), ?)");
            $stmt->bind_param("sisii", $client_id, $to_service_id, $transfer_date, $token, $user_id);
            $stmt->execute();
        }
        
        // Store transfer reason in internal_transfers table
        $stmt = $mysqli->prepare("INSERT INTO internal_transfers (client_id, from_service_id, to_service_id, transfer_date, transfer_reason, transferred_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siissi", $client_id, $from_service_id, $to_service_id, $transfer_date, $reason, $user_id);
        $stmt->execute();
        
        echo json_encode([
            'status' => 'success', 
            'message' => 'Patient transferred successfully'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Transfer failed: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}

$mysqli->close();
?>