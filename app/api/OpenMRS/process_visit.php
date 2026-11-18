<?php
require_once 'config/database.php';
require_once 'includes/OpenMRSApi.php';

// Start session
session_start();

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Initialize variables
$errors = [];

// Validate required fields
$patientUuid = $_POST['patient_uuid'] ? $_GET['patient_uuid'] : '';
$patientId = $_POST['patient_id'] ? $_GET['patient_id'] : '';

if (empty($patientUuid)) {
    $errors[] = 'Patient UUID is required';
}

$requiredFields = ['visit_location', 'visit_type', 'visit_date', 'service'];
foreach ($requiredFields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = ucwords(str_replace('_', ' ', $field)) . ' is required';
    }
}

if (!empty($errors)) {
    $errorMessage = implode(', ', $errors);
    header('Location: create_visit.php?patient_uuid=' . urlencode($patientUuid) . '&patient_id=' . urlencode($patientId) . '&error=' . urlencode($errorMessage));
    exit();
}

// Prepare visit data
$visitLocation = trim($_POST['visit_location']);
$visitType = trim($_POST['visit_type']);
$visitDate = trim($_POST['visit_date']);
$service = trim($_POST['service']);

// Convert datetime-local format to ISO 8601
$visitDatetime = date('Y-m-d\TH:i:s.000O', strtotime($visitDate));

try {
    // Initialize OpenMRS API
    $openMRS = new OpenMRSApi();
    
    // Test OpenMRS connection
    $connectionTest = $openMRS->testConnection();
    if (!$connectionTest['success']) {
        throw new Exception('Unable to connect to OpenMRS: ' . $connectionTest['error']);
    }
    
    // Create visit in OpenMRS
    $visitData = [
        'visitType' => $visitType,
        'location' => $visitLocation,
        'startDatetime' => $visitDatetime
    ];
    
    $visitResult = $openMRS->createVisit($patientUuid, $visitData);
    
    if (!$visitResult['success']) {
        throw new Exception('Failed to create visit: ' . $visitResult['error']);
    }
    
    $visitUuid = $visitResult['visitUuid'];
    
    // Create encounter (service) for the visit
    $encounterData = [
        'patient' => $patientUuid,
        'encounterType' => $service,
        'location' => $visitLocation,
        'visit' => $visitUuid,
        'encounterDatetime' => $visitDatetime
    ];
    
    $encounterResult = $openMRS->createEncounter($encounterData);
    
    if (!$encounterResult['success']) {
        // Visit was created but encounter failed - log warning
        error_log("Warning: Visit created but encounter failed: " . $encounterResult['error']);
    }
    
    // // Store visit in local database
    // $pdo = getDbConnection();
    
    // // Create visits table if not exists
    // $createTableSQL = "CREATE TABLE IF NOT EXISTS patient_visits (
    //     id INT AUTO_INCREMENT PRIMARY KEY,
    //     patient_uuid VARCHAR(255) NOT NULL,
    //     visit_uuid VARCHAR(255) NOT NULL,
    //     visit_type VARCHAR(255) NOT NULL,
    //     visit_location VARCHAR(255) NOT NULL,
    //     visit_datetime DATETIME NOT NULL,
    //     service_type VARCHAR(255) NULL,
    //     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    //     INDEX idx_patient_uuid (patient_uuid),
    //     INDEX idx_visit_uuid (visit_uuid)
    // )";
    // $pdo->exec($createTableSQL);
    
    // $sql = "INSERT INTO patient_visits (
    //     patient_uuid, visit_uuid, visit_type, visit_location, 
    //     visit_datetime, service_type, created_at
    // ) VALUES (
    //     :patient_uuid, :visit_uuid, :visit_type, :visit_location, 
    //     :visit_datetime, :service_type, NOW()
    // )";
    
    // $stmt = $pdo->prepare($sql);
    // $stmt->execute([
    //     'patient_uuid' => $patientUuid,
    //     'visit_uuid' => $visitUuid,
    //     'visit_type' => $visitType,
    //     'visit_location' => $visitLocation,
    //     'visit_datetime' => date('Y-m-d H:i:s', strtotime($visitDate)),
    //     'service_type' => $service
    // ]);
    
    // Redirect to success page
    header('Location: create_visit.php?patient_uuid=' . urlencode($patientUuid) . '&patient_id=' . urlencode($patientId) . '&success=1');
    exit();
    
} catch (Exception $e) {
    // Log the error
    error_log("Visit Creation Error: " . $e->getMessage());
    
    // // Redirect with error message
    // header('Location: create_visit.php?patient_uuid=' . urlencode($patientUuid) . '&patient_id=' . urlencode($patientId) . '&error=' . urlencode('Visit creation failed: ' . $e->getMessage()));
    // exit();
}
?>
