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
        $db = new Database();
        $pdo = $db->connect();
        
        // Check if patient already has this service today
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND service_id = ? AND date = ?");
        $stmt->execute([$client_id, $to_service_id, $transfer_date]);
        $exists = $stmt->fetchColumn();
        
        if ($exists == 0) {
            // Get next token number for this patient on this date
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND date = ?");
            $stmt->execute([$client_id, $transfer_date]);
            $token = $stmt->fetchColumn() + 1;

              $patientCode = str_pad($client_id, 6, '0', STR_PAD_LEFT);

  /* ==============================
     GET FOSA
  =============================== */
  $stmt = $pdo->query("SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1");
  $fosaid = str_pad((int)$stmt->fetchColumn(), 4, '0', STR_PAD_LEFT);

  /* ==============================
     FORMAT DATE & VISIT CODE
  =============================== */
  $year  = date('y', strtotime($transfer_date));
  $month = date('m', strtotime($transfer_date));
  $day   = date('d', strtotime($transfer_date));

  $visit = "v-$year$month$day-$fosaid-$patientCode";
            
            // Add patient to new service
            $stmt = $pdo->prepare("INSERT INTO clientts (client_id, service_id, date, token, visits, time, user_id) VALUES (?, ?, ?, ?, ?, NOW(), ?)");
            $stmt->execute([$client_id, $to_service_id, $transfer_date, $token, $visit, $user_id]);
        }
        
        // Store transfer reason in internal_transfers table
        $stmt = $pdo->prepare("INSERT INTO internal_transfers (client_id, from_service_id, to_service_id, transfer_date, transfer_reason, transferred_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$client_id, $from_service_id, $to_service_id, $transfer_date, $reason, $user_id]);
        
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
?>