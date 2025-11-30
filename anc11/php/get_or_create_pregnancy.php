<?php
/**
 * Get or Create Pregnancy Record
 * 
 * This script handles the creation and retrieval of pregnancy records.
 * It ensures proper validation and security measures are in place.
 */

// Security headers
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Include database connection
require_once __DIR__ . '/../../link2.php';

// Function to send JSON response
function send_json_response($data, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode($data);
    exit;
}

// Initialize database connection
try {
    if (!class_exists('Database')) {
        throw new Exception('Database class not found');
    }
    
    $pdo = (new Database())->connect();
    // Test the connection
    $pdo->query('SELECT 1')->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Database connection error: ' . $e->getMessage());
    send_json_response([
        'status' => 'error',
        'message' => 'Database connection failed. Please try again later.'
    ], 500);
}

// Input validation
$client = filter_input(INPUT_GET, 'client', FILTER_VALIDATE_INT);
if (!$client || $client < 1) {
    send_json_response([
        'status' => 'error',
        'message' => 'Valid client ID is required'
    ], 400);
}

/*
CREATE TABLE IF NOT EXISTS anc_pregnancy (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  registration_date DATE NOT NULL DEFAULT (CURRENT_DATE),
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(patient_id), INDEX(status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
*/

// Start transaction for data consistency
try {
    $pdo->beginTransaction();
    
    // Check for existing open pregnancy
    $stmt = $pdo->prepare(
        "SELECT id, created_at 
         FROM anc_pregnancy 
         WHERE patient_id = :patient_id AND status = 'open' 
         ORDER BY id DESC 
         LIMIT 1"
    );
    $stmt->execute([':patient_id' => $client]);
    $existingPregnancy = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingPregnancy) {
        $pdo->commit();
        send_json_response([
            'status' => 'success',
            'pregnancy_id' => (int)$existingPregnancy['id'],
            'created_at' => $existingPregnancy['created_at']
        ]);
    }
    
    // Create new pregnancy record
    $stmt = $pdo->prepare(
        "INSERT INTO anc_pregnancy (patient_id, registration_date, status) 
         VALUES (:patient_id, CURDATE(), 'open')"
    );
    $stmt->execute([':patient_id' => $client]);
    
    $pregnancyId = (int)$pdo->lastInsertId();
    
    if ($pregnancyId === 0) {
        throw new Exception('Failed to create new pregnancy record');
    }
    
    $pdo->commit();
    
    send_json_response([
        'status' => 'success',
        'pregnancy_id' => $pregnancyId,
        'message' => 'New pregnancy record created'
    ]);
    
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log('Error in get_or_create_pregnancy: ' . $e->getMessage());
    
    send_json_response([
        'status' => 'error',
        'message' => 'An error occurred while processing your request.'
    ], 500);
}
