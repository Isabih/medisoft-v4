<?php
// cpn/anc/php/save_vitals.php
/**
 * Save Vitals Endpoint
 * 
 * Handles the saving of patient vital signs with validation and security measures.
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
    
    $db = new Database();
    $pdo = $db->connect();
    // Test the connection
    $pdo->query('SELECT 1')->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Database connection error: ' . $e->getMessage());
    send_json_response([
        'status' => 'error',
        'message' => 'Database connection failed. Please try again later.'
    ], 500);
}

// Get and validate input
$input = json_decode(file_get_contents('php://input'), true);

if (json_last_error() !== JSON_ERROR_NONE) {
    send_json_response([
        'status' => 'error',
        'message' => 'Invalid JSON input'
    ], 400);
}

$client_id = filter_var($input['client_id'] ?? 0, FILTER_VALIDATE_INT);
$vitals = $input['vitals'] ?? [];

// Input validation
if (!$client_id || $client_id < 1) {
    send_json_response([
        'status' => 'error',
        'message' => 'Valid client ID is required'
    ], 400);
}

if (!is_array($vitals) || empty($vitals)) {
    send_json_response([
        'status' => 'error',
        'message' => 'Vitals data is required'
    ], 400);
}

// Sanitize and validate vitals data
$vitals = [
    'temperature' => filter_var($vitals['temperature'] ?? null, FILTER_VALIDATE_FLOAT, [
        'options' => ['min_range' => 30, 'max_range' => 45] // Reasonable range for human temperature
    ]),
    'heart_rate' => filter_var($vitals['heart_rate'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 30, 'max_range' => 200]
    ]),
    'respiratory_rate' => filter_var($vitals['respiratory_rate'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 6, 'max_range' => 60]
    ]),
    'blood_pressure' => filter_var($vitals['blood_pressure'] ?? null, FILTER_SANITIZE_STRING),
    'weight' => filter_var($vitals['weight'] ?? null, FILTER_VALIDATE_FLOAT, [
        'options' => ['min_range' => 0.5, 'max_range' => 300] // kg
    ]),
    'height' => filter_var($vitals['height'] ?? null, FILTER_VALIDATE_FLOAT, [
        'options' => ['min_range' => 30, 'max_range' => 250] // cm
    ]),
    'bmi' => filter_var($vitals['bmi'] ?? null, FILTER_VALIDATE_FLOAT, [
        'options' => ['min_range' => 10, 'max_range' => 70]
    ]),
    'muac' => filter_var($vitals['muac'] ?? null, FILTER_VALIDATE_FLOAT, [
        'options' => ['min_range' => 5, 'max_range' => 50] // cm
    ]),
    'pallor' => filter_var($vitals['pallor'] ?? null, FILTER_SANITIZE_STRING),
    'edema' => filter_var($vitals['edema'] ?? null, FILTER_SANITIZE_STRING),
    'other_obs' => filter_var($vitals['other_obs'] ?? '', FILTER_SANITIZE_STRING)
];

// Start transaction for data consistency
try {
    $pdo->beginTransaction();
    
    // First, verify the client exists
    $stmt = $pdo->prepare("SELECT id FROM patients WHERE id = :client_id LIMIT 1");
    $stmt->execute([':client_id' => $client_id]);
    
    if (!$stmt->fetch()) {
        throw new Exception('Patient not found');
    }
    
    // Prepare the SQL statement
    $stmt = $pdo->prepare("
        INSERT INTO anc_vitals 
        (client_id, temperature, heart_rate, respiratory_rate, blood_pressure, 
         weight, height, bmi, muac, pallor, edema, other_obs, created_at, created_by)
        VALUES 
        (:client_id, :temperature, :heart_rate, :respiratory_rate, :blood_pressure, 
         :weight, :height, :bmi, :muac, :pallor, :edema, :other_obs, NOW(), :created_by)
    ");

    // Get user ID from session or default to system
    $created_by = $_SESSION['user_id'] ?? 0;
    
    // Execute with validated and sanitized data
    $result = $stmt->execute([
        ':client_id' => $client_id,
        ':temperature' => $vitals['temperature'],
        ':heart_rate' => $vitals['heart_rate'],
        ':respiratory_rate' => $vitals['respiratory_rate'],
        ':blood_pressure' => $vitals['blood_pressure'],
        ':weight' => $vitals['weight'],
        ':height' => $vitals['height'],
        ':bmi' => $vitals['bmi'],
        ':muac' => $vitals['muac'],
        ':pallor' => $vitals['pallor'],
        ':edema' => $vitals['edema'],
        ':other_obs' => $vitals['other_obs'],
        ':created_by' => $created_by
    ]);

    if (!$result) {
        throw new Exception('Failed to save vitals');
    }
    
    // Get the ID of the newly created record
    $vitalId = $pdo->lastInsertId();
    
    // Log the action
    try {
        $logStmt = $pdo->prepare("
            INSERT INTO audit_log 
            (user_id, action, entity_type, entity_id, details, ip_address, user_agent)
            VALUES 
            (:user_id, 'create', 'vitals', :entity_id, :details, :ip_address, :user_agent)
        ");
        
        $logStmt->execute([
            ':user_id' => $created_by,
            ':entity_id' => $vitalId,
            ':details' => json_encode(['client_id' => $client_id]),
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Exception $logError) {
        // Don't fail the main operation if logging fails
        error_log('Failed to log vitals creation: ' . $logError->getMessage());
    }
    
    $pdo->commit();
    
    send_json_response([
        'status' => 'success',
        'message' => 'Vitals saved successfully',
        'vital_id' => $vitalId
    ]);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log('Error saving vitals: ' . $e->getMessage());
    
    send_json_response([
        'status' => 'error',
        'message' => 'Failed to save vitals. ' . $e->getMessage()
    ], 500);
}
