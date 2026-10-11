<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');

try {
    $pdo = db();
    
    // Get patient ID from query parameter
    $patientId = $_GET['id'] ?? null;
    
    if (!$patientId) {
        echo json_encode([
            'success' => false,
            'message' => 'Patient ID is required'
        ]);
        exit;
    }
    
    // Query the patients table for insurance_code
    $sql = "SELECT id, patient_code, insurance_code FROM ncd_patients WHERE id = :id LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $patientId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        echo json_encode([
            'success' => false,
            'message' => 'Patient not found'
        ]);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'patient_id' => $result['id'],
        'patient_code' => $result['patient_code'],
        'insurance_code' => $result['insurance_code']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
