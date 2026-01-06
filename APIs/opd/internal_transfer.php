<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';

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
        $database = new Database();
        $pdo = $database->connect();
        
        // Begin transaction
        $pdo->beginTransaction();
        
        // 1. Record the transfer reason
        $stmt = $pdo->prepare("INSERT INTO internal_transfers (client_id, from_service_id, to_service_id, transfer_date, transfer_reason, transferred_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$client_id, $from_service_id, $to_service_id, $transfer_date, $reason, $user_id]);
        
        // 2. Check if patient already has this service today
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND service_id = ? AND date = ?");
        $stmt->execute([$client_id, $to_service_id, $transfer_date]);
        $exists = $stmt->fetchColumn();
        
        if ($exists == 0) {
            // 3. Get next token number for this patient on this date
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND date = ?");
            $stmt->execute([$client_id, $transfer_date]);
            $token = $stmt->fetchColumn() + 1;
            
            // 4. Add patient to new service
            $stmt = $pdo->prepare("INSERT INTO clientts (client_id, service_id, date, token, time, user_id) VALUES (?, ?, ?, ?, NOW(), ?)");
            $stmt->execute([$client_id, $to_service_id, $transfer_date, $token, $user_id]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        echo json_encode([
            'status' => 'success', 
            'message' => 'Patient transferred successfully',
            'redirect_url' => "../consultation/consultation.php?service={$to_service_id}&client_id={$client_id}&date={$transfer_date}"
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        echo json_encode(['status' => 'error', 'message' => 'Transfer failed: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>