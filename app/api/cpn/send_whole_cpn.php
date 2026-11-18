<?php
/**
 * send-cpn.php
 * -----------------------------------------------------
 * Professional API endpoint for inserting CPNS records
 * Usage: POST raw JSON to this endpoint to insert into
 * the `cpns` table. Returns JSON responses.
 * -----------------------------------------------------
 */

// Set response headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Only POST requests are accepted.'
    ]);
    exit;
}

try {
    // Include database connection
    include __DIR__ . '/../../link.php';
    
    if (!isset($link) || !($link instanceof mysqli)) {
        throw new Exception('Database connection not available');
    }

    // Read and validate raw JSON input
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'No JSON payload received.'
        ]);
        exit;
    }

    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON format: ' . json_last_error_msg()
        ]);
        exit;
    }

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'JSON payload must be an object.'
        ]);
        exit;
    }

    // Define required fields with their expected types
    $required_fields = [
        'client_id' => 'integer',
        'marital_status' => 'integer',
        'parity' => 'integer',
        'n_children_alive' => 'integer',
        'n_stillbirth' => 'integer',
        'n_abortion' => 'integer',
        'n_caesarian' => 'integer',
        'last_born_birthdate' => 'string',
        'last_born_a_d' => 'integer',
        'lmp' => 'string',
        'edd' => 'string',
        'age_gest' => 'integer',
        'accompany' => 'integer',
        'accompany_by' => 'string',
        'muac' => 'string',
        'ultrasound' => 'string',
        'pofa' => 'string',
        'alv' => 'integer',
        'ppfp_counselling' => 'integer',
        'ppfp_counselling_method' => 'string',
        'date_vac' => 'string',
        'itbn' => 'integer',
        'itbn_date' => 'string',
        'arv' => 'integer',
        'pmtct' => 'integer',
        'observation' => 'string'
    ];

    // Validate presence of all required fields
    $errors = [];
    foreach ($required_fields as $field => $type) {
        if (!array_key_exists($field, $data)) {
            $errors[] = "Missing required field: {$field}";
        }
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $errors
        ]);
        exit;
    }

    // Sanitize and validate field values
    $client_id = filter_var($data['client_id'], FILTER_VALIDATE_INT);
    $marital_status = filter_var($data['marital_status'], FILTER_VALIDATE_INT);
    $parity = filter_var($data['parity'], FILTER_VALIDATE_INT);
    $n_children_alive = filter_var($data['n_children_alive'], FILTER_VALIDATE_INT);
    $n_stillbirth = filter_var($data['n_stillbirth'], FILTER_VALIDATE_INT);
    $n_abortion = filter_var($data['n_abortion'], FILTER_VALIDATE_INT);
    $n_caesarian = filter_var($data['n_caesarian'], FILTER_VALIDATE_INT);
    $last_born_birthdate = trim($data['last_born_birthdate']);
    $last_born_a_d = filter_var($data['last_born_a_d'], FILTER_VALIDATE_INT);
    $lmp = trim($data['lmp']);
    $edd = trim($data['edd']);
    $age_gest = filter_var($data['age_gest'], FILTER_VALIDATE_INT);
    $accompany = filter_var($data['accompany'], FILTER_VALIDATE_INT);
    $accompany_by = trim($data['accompany_by']);
    $muac = trim($data['muac']);
    $ultrasound = trim($data['ultrasound']);
    $pofa = trim($data['pofa']);
    $alv = filter_var($data['alv'], FILTER_VALIDATE_INT);
    $ppfp_counselling = filter_var($data['ppfp_counselling'], FILTER_VALIDATE_INT);
    $ppfp_counselling_method = trim($data['ppfp_counselling_method']);
    $date_vac = trim($data['date_vac']);
    $itbn = filter_var($data['itbn'], FILTER_VALIDATE_INT);
    $itbn_date = trim($data['itbn_date']);
    $arv = filter_var($data['arv'], FILTER_VALIDATE_INT);
    $pmtct = filter_var($data['pmtct'], FILTER_VALIDATE_INT);
    $observation = trim($data['observation']);

    // Comprehensive field validation
    if ($client_id === false || $client_id <= 0) {
        $errors[] = "client_id must be a positive integer";
    }

    if ($marital_status === false || !in_array($marital_status, [0, 1, 2, 3])) {
        $errors[] = "marital_status must be 0 (Single), 1 (Married), 2 (Divorced), or 3 (Widower)";
    }

    if ($parity === false || $parity < 0) {
        $errors[] = "parity must be a non-negative integer";
    }

    if ($n_children_alive === false || $n_children_alive < 0) {
        $errors[] = "n_children_alive must be a non-negative integer";
    }

    if ($n_stillbirth === false || $n_stillbirth < 0) {
        $errors[] = "n_stillbirth must be a non-negative integer";
    }

    if ($n_abortion === false || $n_abortion < 0) {
        $errors[] = "n_abortion must be a non-negative integer";
    }

    if ($n_caesarian === false || $n_caesarian < 0) {
        $errors[] = "n_caesarian must be a non-negative integer";
    }

    // Validate date fields
    $date_fields = [
        'last_born_birthdate' => $last_born_birthdate,
        'lmp' => $lmp,
        'edd' => $edd,
        'date_vac' => $date_vac,
        'itbn_date' => $itbn_date
    ];

    foreach ($date_fields as $field_name => $date_value) {
        if (!empty($date_value)) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_value)) {
                $errors[] = "{$field_name} must be in YYYY-MM-DD format or empty";
            } else {
                // Validate actual date
                $date_parts = explode('-', $date_value);
                if (!checkdate($date_parts[1], $date_parts[2], $date_parts[0])) {
                    $errors[] = "{$field_name} contains an invalid date";
                }
            }
        }
    }

    if ($last_born_a_d === false || !in_array($last_born_a_d, [0, 1])) {
        $errors[] = "last_born_a_d must be 0 (Alive) or 1 (Dead)";
    }

    if ($age_gest === false || $age_gest < 0) {
        $errors[] = "age_gest must be a non-negative integer";
    }

    if ($accompany === false || !in_array($accompany, [0, 1])) {
        $errors[] = "accompany must be 0 (No) or 1 (Yes)";
    }

    if ($accompany === 1 && empty($accompany_by)) {
        $errors[] = "accompany_by is required when accompany is 1";
    }

    if (empty($muac)) {
        $errors[] = "muac is required";
    }

    if (empty($ultrasound)) {
        $errors[] = "ultrasound is required";
    }

    if (empty($pofa)) {
        $errors[] = "pofa is required";
    }

    if ($alv === false || $alv < 0) {
        $errors[] = "alv must be a non-negative integer";
    }

    if ($ppfp_counselling === false || !in_array($ppfp_counselling, [0, 1])) {
        $errors[] = "ppfp_counselling must be 0 or 1";
    }

    if ($ppfp_counselling === 1 && empty($ppfp_counselling_method)) {
        $errors[] = "ppfp_counselling_method is required when ppfp_counselling is 1";
    }

    if ($itbn === false || !in_array($itbn, [0, 1])) {
        $errors[] = "itbn must be 0 or 1";
    }

    if ($itbn === 1 && empty($itbn_date)) {
        $errors[] = "itbn_date is required when itbn is 1";
    }

    if ($arv === false || !in_array($arv, [0, 1])) {
        $errors[] = "arv must be 0 or 1";
    }

    if ($pmtct === false || !in_array($pmtct, [0, 1])) {
        $errors[] = "pmtct must be 0 or 1";
    }

    if (empty($observation)) {
        $errors[] = "observation is required";
    }

    // Return validation errors if any
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $errors
        ]);
        exit;
    }

    // Prepare the corrected INSERT statement
    $sql = "INSERT INTO cpns (
        client_id,
        marital_status,
        parity,
        n_children_alive,
        n_stillbirth,
        n_abortion,
        n_caesarian,
        last_born_birthdate,
        last_born_a_d,
        lmp,
        edd,
        age_gest,
        accompany,
        accompany_by,
        muac,
        ultrasound,
        pofa,
        alv,
        ppfp_counselling,
        ppfp_counselling_method, 
        date_vac,
        itbn,
        itbn_date,
        arv,
        pmtct,
        observation,
        created_at
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, NOW()
    )";

    // Prepare statement
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . mysqli_error($link));
    }

    // Define parameter types (26 parameters + NOW() for created_at)
    // i = integer, s = string
    $types = "iiiiiiisisississsiissisiis";

    // Bind parameters in the exact order as defined in the SQL
    mysqli_stmt_bind_param(
        $stmt,
        $types,
        $client_id,                 // i
        $marital_status,            // i
        $parity,                    // i
        $n_children_alive,          // i
        $n_stillbirth,              // i
        $n_abortion,                // i
        $n_caesarian,               // i
        $last_born_birthdate,       // s
        $last_born_a_d,             // i
        $lmp,                       // s
        $edd,                       // s
        $age_gest,                  // i
        $accompany,                 // i
        $accompany_by,              // s
        $muac,                      // s
        $ultrasound,                // s
        $pofa,                      // s
        $alv,                       // i
        $ppfp_counselling,          // i
        $ppfp_counselling_method,   // s
        $date_vac,                  // s
        $itbn,                      // i
        $itbn_date,                 // s
        $arv,                       // i
        $pmtct,                     // i
        $observation                // s
    );

    // Execute the statement
    if (mysqli_stmt_execute($stmt)) {
        $insert_id = mysqli_insert_id($link);
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'CPNS record created successfully',
            'data' => [
                'id' => $insert_id,
                'client_id' => $client_id,
                'created_at' => date('Y-m-d H:i:s')
            ]
        ]);
    } else {
        throw new Exception('Database execution error: ' . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
} finally {
    // Close database connection if it exists
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        mysqli_stmt_close($stmt);
    }
}
?>