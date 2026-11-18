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
$insuranceData = [];

// Validate required fields
$patientUuid = $_POST['patient_uuid'] ?? '';
if (empty($patientUuid)) {
    $errors[] = 'Patient UUID is required';
}

$requiredFields = ['insurance_name', 'card_number'];
foreach ($requiredFields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = ucwords(str_replace('_', ' ', $field)) . ' is required';
    }
}

if (!empty($errors)) {
    $errorMessage = implode(', ', $errors);
    header('Location: insurance_policy.php?patient_uuid=' . urlencode($patientUuid) . '&error=' . urlencode($errorMessage));
    exit();
}

// Sanitize and prepare insurance data
$insuranceData = [
    'insurance_name' => trim($_POST['insurance_name']),
    'card_number' => trim($_POST['card_number']),
    'coverage_start_date' => trim($_POST['coverage_start_date'] ?? ''),
    'coverage_end_date' => trim($_POST['coverage_end_date'] ?? ''),
    'has_third_part' => isset($_POST['has_third_part']) ? '1' : '0',
    'company_name' => trim($_POST['company_name'] ?? ''),
    'head_household_name' => trim($_POST['head_household_name'] ?? ''),
    'family_code' => trim($_POST['family_code'] ?? ''),
    'category' => trim($_POST['category'] ?? '')
];

// Validate dates if provided
if (!empty($insuranceData['coverage_start_date'])) {
    $startDate = DateTime::createFromFormat('Y-m-d', $insuranceData['coverage_start_date']);
    if (!$startDate || $startDate->format('Y-m-d') !== $insuranceData['coverage_start_date']) {
        header('Location: insurance_policy.php?patient_uuid=' . urlencode($patientUuid) . '&error=' . urlencode('Invalid coverage start date'));
        exit();
    }
}

if (!empty($insuranceData['coverage_end_date'])) {
    $endDate = DateTime::createFromFormat('Y-m-d', $insuranceData['coverage_end_date']);
    if (!$endDate || $endDate->format('Y-m-d') !== $insuranceData['coverage_end_date']) {
        header('Location: insurance_policy.php?patient_uuid=' . urlencode($patientUuid) . '&error=' . urlencode('Invalid coverage end date'));
        exit();
    }
    
    // Check if end date is after start date
    if (!empty($insuranceData['coverage_start_date']) && $endDate < $startDate) {
        header('Location: insurance_policy.php?patient_uuid=' . urlencode($patientUuid) . '&error=' . urlencode('Coverage end date must be after start date'));
        exit();
    }
}

try {
    // Initialize OpenMRS API
    $openMRS = new OpenMRSApi();
    
    // Test OpenMRS connection
    $connectionTest = $openMRS->testConnection();
    if (!$connectionTest['success']) {
        throw new Exception('Unable to connect to OpenMRS: ' . $connectionTest['error']);
    }
    
    // Create insurance policy in OpenMRS
    $openMRSResult = $openMRS->createInsurancePolicy($patientUuid, $insuranceData);
    
    if (!$openMRSResult['success']) {
        throw new Exception('Failed to create insurance policy in OpenMRS: ' . $openMRSResult['error']);
    }
    
    // Store insurance policy in local database
    $pdo = getDbConnection();
    
    // Check if insurance_policies table exists, create if not
    $createTableSQL = "CREATE TABLE IF NOT EXISTS insurance_policies (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_uuid VARCHAR(255) NOT NULL,
        insurance_name VARCHAR(255) NOT NULL,
        card_number VARCHAR(100) NOT NULL,
        coverage_start_date DATE NULL,
        coverage_end_date DATE NULL,
        has_third_part TINYINT(1) DEFAULT 0,
        company_name VARCHAR(255) NULL,
        head_household_name VARCHAR(255) NULL,
        family_code VARCHAR(100) NULL,
        category VARCHAR(50) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_patient_uuid (patient_uuid)
    )";
    $pdo->exec($createTableSQL);
    
    $sql = "INSERT INTO insurance_policies (
        patient_uuid, insurance_name, card_number, coverage_start_date, 
        coverage_end_date, has_third_part, company_name, head_household_name, 
        family_code, category, created_at
    ) VALUES (
        :patient_uuid, :insurance_name, :card_number, :coverage_start_date, 
        :coverage_end_date, :has_third_part, :company_name, :head_household_name, 
        :family_code, :category, NOW()
    )";
    
    $stmt = $pdo->prepare($sql);
    
    $params = array_merge($insuranceData, [
        'patient_uuid' => $patientUuid,
        'coverage_start_date' => !empty($insuranceData['coverage_start_date']) ? $insuranceData['coverage_start_date'] : null,
        'coverage_end_date' => !empty($insuranceData['coverage_end_date']) ? $insuranceData['coverage_end_date'] : null
    ]);
    
    $stmt->execute($params);
    
    // Get the local database ID
    $insuranceId = $pdo->lastInsertId();
    
    // Redirect to success page
    header('Location: insurance_policy.php?patient_uuid=' . urlencode($patientUuid) . '&success=1');
    exit();
    
} catch (Exception $e) {
    // Log the error
    error_log("Insurance Policy Creation Error: " . $e->getMessage());
    
    // Redirect with error message
    header('Location: insurance_policy.php?patient_uuid=' . urlencode($patientUuid) . '&error=' . urlencode('Insurance policy creation failed: ' . $e->getMessage()));
    exit();
}
?>
