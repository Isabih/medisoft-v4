<?php
require_once __DIR__ . '/../includes/bootstrap.php';require_once __DIR__ . '/../link.php';

header('Content-Type: application/json');

try {
    $pdo = db();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    $insuranceType = $input['insuranceType'] ?? null;
    $identifier = $input['identifier'] ?? null;
    $fosaid = $input['fosaid'] ?? '1';
    
    if (!$insuranceType || !$identifier) {
        echo json_encode([
            'success' => false,
            'message' => 'Insurance type and identifier are required'
        ]);
        exit;
    }
    
    // Map insurance types
    $insuranceMap = [
        'musa' => 1,
        'rama' => 2,
        'cbhi' => 1
    ];
    
    $insuranceCode = $insuranceMap[strtolower($insuranceType)] ?? null;
    
    if (!$insuranceCode) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid insurance type. Supported types: MUSA, RAMA, CBHI'
        ]);
        exit;
    }
    
    // First, try to find patient in Hearts360 using the identifier
    $sqlHearts = "SELECT id, patient_code, full_name, insurance_code FROM ncd_patients 
                  WHERE (patient_code = :identifier OR id = :id) 
                  LIMIT 1";
    $stmtHearts = $pdo->prepare($sqlHearts);
    $stmtHearts->execute([
        ':identifier' => $identifier,
        ':id' => $identifier
    ]);
    $patientHearts = $stmtHearts->fetch(PDO::FETCH_ASSOC);
    
    if (!$patientHearts) {
        echo json_encode([
            'success' => false,
            'message' => 'Patient not found in Hearts360'
        ]);
        exit;
    }
    
    // Verify insurance code matches what we're checking
    $patientInsuranceCode = (int)($patientHearts['insurance_code'] ?? 0);
    
    if ($patientInsuranceCode !== $insuranceCode) {
        echo json_encode([
            'success' => false,
            'message' => 'Patient insurance type does not match requested type',
            'patient_insurance' => $patientInsuranceCode,
            'requested_insurance' => $insuranceCode
        ]);
        exit;
    }
    
    // Now check eligibility against Medisoft database
    // Connect to Medisoft kinyinya_25_new database
    $mediConfig = [
        'driver' => 'mysql',
        'host' => getenv('MEDISOFT_HOST') ?: DB_HOST,
        'port' => getenv('MEDISOFT_PORT') ?: '3306',
        'database' => getenv('MEDISOFT_DB') ?: DB_NAME,
        'username' => getenv('MEDISOFT_USER') ?: DB_USER,
        'password' => getenv('MEDISOFT_PASS') ?: DB_PASS,
        'charset' => 'utf8mb4'
    ];
    
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $mediConfig['host'],
            $mediConfig['port'],
            $mediConfig['database'],
            $mediConfig['charset']
        );
        
        $mediPdo = new PDO($dsn, $mediConfig['username'], $mediConfig['password']);
        $mediPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Query Medisoft patients table to check insurance status
        // Join with insurances table to get eligibility information
        $sqlMediasoft = "SELECT 
                            p.id as patient_id,
                            p.patient_code,
                            p.full_name,
                            p.insurance_code as insurance_type_code,
                            i.id as insurance_id,
                            i.name as insurance_name,
                            i.status as insurance_status,
                            p.created_at
                        FROM ncd_patients p
                        LEFT JOIN insurances i ON i.id = p.insurance_code
                        WHERE (p.patient_code = :identifier OR p.id = :id)
                        AND p.insurance_code = :insurance_code
                        LIMIT 1";
        
        $stmtMediasoft = $mediPdo->prepare($sqlMediasoft);
        $stmtMediasoft->execute([
            ':identifier' => $identifier,
            ':id' => $identifier,
            ':insurance_code' => $insuranceCode
        ]);
        
        $patientMediasoft = $stmtMediasoft->fetch(PDO::FETCH_ASSOC);
        
        if (!$patientMediasoft) {
            echo json_encode([
                'success' => false,
                'message' => 'Patient eligibility record not found in Medisoft system'
            ]);
            exit;
        }
        
        // Check if insurance is active
        $isActive = ($patientMediasoft['insurance_status'] === 'active' || 
                    $patientMediasoft['insurance_status'] === '1' || 
                    !empty($patientMediasoft['insurance_id']));
        
        if ($isActive) {
            echo json_encode([
                'success' => true,
                'data' => [
                    'name' => $patientMediasoft['full_name'] ?? $patientMediasoft['insurance_name'],
                    'status' => 'Verified',
                    'insurance_type' => strtoupper($insuranceType),
                    'patient_code' => $patientMediasoft['patient_code'],
                    'enrolled_date' => $patientMediasoft['created_at']
                ],
                'message' => 'Patient is eligible for ' . strtoupper($insuranceType) . ' services'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Patient insurance status is inactive or expired'
            ]);
        }
        
    } catch (Exception $e) {
        // If Medisoft connection fails, use Hearts360 data as fallback
        if ($patientHearts['insurance_code'] == $insuranceCode) {
            echo json_encode([
                'success' => true,
                'data' => [
                    'name' => $patientHearts['full_name'],
                    'status' => 'Active in Hearts360',
                    'insurance_type' => strtoupper($insuranceType),
                    'patient_code' => $patientHearts['patient_code']
                ],
                'message' => 'Patient eligibility verified in Hearts360'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Medisoft database connection failed and local verification unsuccessful'
            ]);
        }
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>

