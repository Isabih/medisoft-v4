<?php
/**
 * Exit patient from care
 * 
 * POST /api/exit-from-care.php
 * 
 * Body: {
 *   patient_id: number,
 *   exit_reason: 'drop_out' | 'died' | 'transfer_out' | 'refuse_medication' | 'other',
 *   notes: string (optional)
 * }
 * 
 * Returns: { success: bool, message: string, patient_id: number }
 */

require_once __DIR__ . '/../includes/bootstrap.php';require_once __DIR__ . '/../link.php';


require_method(['POST']);

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['patient_id']) || !isset($input['exit_reason'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields: patient_id, exit_reason']);
        exit;
    }

    $patient_id = (int)$input['patient_id'];
    $exit_reason = (string)$input['exit_reason'];
    $notes = isset($input['notes']) ? trim((string)$input['notes']) : null;

    // Validate exit_reason
    $valid_reasons = ['drop_out', 'died', 'transfer_out', 'refuse_medication', 'other'];
    if (!in_array($exit_reason, $valid_reasons)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid exit_reason']);
        exit;
    }

        // Get Hearts360 database connection
        $db = db();

        $hasPatientsCareStatus = (bool) run_select(
                "SELECT 1
                     FROM information_schema.columns
                    WHERE table_schema = DATABASE()
                        AND table_name = 'ncd_patients'
                        AND column_name = 'care_status'
                    LIMIT 1"
        );
        $hasPatientsExitReason = (bool) run_select(
                "SELECT 1
                     FROM information_schema.columns
                    WHERE table_schema = DATABASE()
                        AND table_name = 'ncd_patients'
                        AND column_name = 'exit_reason'
                    LIMIT 1"
        );
        $hasPatientsExitDate = (bool) run_select(
                "SELECT 1
                     FROM information_schema.columns
                    WHERE table_schema = DATABASE()
                        AND table_name = 'ncd_patients'
                        AND column_name = 'exit_date'
                    LIMIT 1"
        );

    // Verify patient exists
    $patientSelect = $hasPatientsCareStatus
        ? 'SELECT id, patient_code, care_status FROM ncd_patients WHERE id = :id LIMIT 1'
        : 'SELECT id, patient_code FROM ncd_patients WHERE id = :id LIMIT 1';
    $stmt = $db->prepare($patientSelect);
    $stmt->execute(['id' => $patient_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$patient) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Patient not found']);
        exit;
    }

    $mappedCareStatus = $exit_reason === 'died'
        ? 'deceased'
        : ($exit_reason === 'transfer_out' ? 'transferred' : 'dropped_out');

    // Update Hearts360 patients table
    $setParts = ['is_active = 0'];
    $params = ['id' => $patient_id];
    if ($hasPatientsExitReason) {
        $setParts[] = 'exit_reason = :exit_reason';
        $params['exit_reason'] = $exit_reason;
    }
    if ($hasPatientsExitDate) {
        $setParts[] = 'exit_date = NOW()';
    }
    if ($hasPatientsCareStatus) {
        $setParts[] = 'care_status = :care_status';
        $params['care_status'] = $mappedCareStatus;
    }
    $patientUpdate = 'UPDATE ncd_patients SET ' . implode(', ', $setParts) . ' WHERE id = :id';
    $result = $db->prepare($patientUpdate);
    $result->execute($params);

    // Keep NCD enrollment status aligned so active lists exclude the patient.
    $enroll = $db->prepare(
        "UPDATE ncd_program_enrollments
            SET care_status = :care_status,
                is_active = 0,
                updated_at = NOW()
          WHERE patient_id = :id AND program = 'ncd'"
    );
    $enroll->execute([
        'care_status' => $mappedCareStatus,
        'id' => $patient_id,
    ]);

    // Try to update Medisoft database
    try {
        $medisoft_host = getenv('MEDISOFT_HOST') ?: '127.0.0.1';
        $medisoft_port = getenv('MEDISOFT_PORT') ?: '3306';
        $medisoft_db = getenv('MEDISOFT_DB') ?: DB_NAME;
        $medisoft_user = getenv('MEDISOFT_USER') ?: 'root';
        $medisoft_pass = getenv('MEDISOFT_PASS') ?: '';

        $medisoft = new PDO(
            "mysql:host={$medisoft_host};port={$medisoft_port};dbname={$medisoft_db};charset=utf8mb4",
            $medisoft_user,
            $medisoft_pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5
            ]
        );

        // Ensure ncds.status exists (Active/Exited) before updating.
        $medisoft->exec("ALTER TABLE ncds ADD COLUMN IF NOT EXISTS status ENUM('Active','Exited') NOT NULL DEFAULT 'Active'");

        // Check if ncds table has status column
        $columns = $medisoft->query("SHOW COLUMNS FROM ncds")->fetchAll(PDO::FETCH_COLUMN);
        
        if (in_array('status', $columns)) {
            // Update status in Medisoft ncds table
            $msStmt = $medisoft->prepare('UPDATE ncds SET status = :status WHERE patient_code = :patient_code');
            $msStmt->execute([
                'status' => 'Exited',
                'patient_code' => (string)$patient['patient_code'],
            ]);
        }

    } catch (Exception $e) {
        // Log error but don't fail - Medisoft is optional
        error_log('Medisoft update failed: ' . $e->getMessage());
    }

    json_response([
        'success' => true,
        'message' => 'Patient successfully exited from care',
        'patient_id' => $patient_id,
        'exit_reason' => $exit_reason,
        'care_status' => $mappedCareStatus,
        'exit_date' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
