<?php
// File: /hie/medisoft/APIs/cpn/index.php
// THIS IS A JSON API ENDPOINT FOR INSERTING CPNS DATA

// Set JSON response header
header('Content-Type: application/json');

// Include database connection
include __DIR__ . '/../../link.php';

// Read raw JSON input
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

// Prepare response structure
$response = [
    'success' => false,
    'errors'  => [],
    'data'    => null
];

// Verify JSON decoding
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    $response['errors'][] = 'Invalid JSON payload.';
    echo json_encode($response);
    exit;
}

// Required field: client_id
$client_id = isset($data['client_id']) ? (int)$data['client_id'] : 0;
if ($client_id <= 0) {
    http_response_code(400);
    $response['errors'][] = 'client_id is required and must be a positive integer.';
    echo json_encode($response);
    exit;
}

// Map input values (use null-coalescing to handle missing keys)
$marital_status            = $data['marital_status']            ?? null;
$parity                    = $data['parity']                    ?? null;
$n_children_alive          = $data['n_children_alive']          ?? null;
$n_stillbirth              = $data['n_stillbirth']              ?? null;
$n_abortion                = $data['n_abortion']                ?? null;
$n_caesarian               = $data['n_caesarian']               ?? null;
$last_born_birthdate       = $data['last_born_birthdate']       ?? null;
$last_born_a_d             = $data['last_born_a_d']             ?? null;
$lmp                       = $data['lmp']                       ?? null;
$edd                       = $data['edd']                       ?? null;
$age_gest                  = $data['age_gest']                  ?? null;
$accompany                 = isset($data['accompany']) ? (int)$data['accompany'] : 0;
$accompany_by              = trim($data['accompany_by']          ?? '');
$muac                      = trim($data['muac']                  ?? '');
$ultrasound                = trim($data['ultrasound']            ?? '');
$pofa                      = trim($data['pofa']                  ?? '');
$alv                       = $data['alv']                       ?? null;
$ppfp_counselling          = isset($data['ppfp_counselling']) ? (int)$data['ppfp_counselling'] : 0;
$ppfp_counselling_method   = $data['ppfp_counselling_method']   ?? null;
$date_vac                  = $data['date_vac']                  ?? null;
$itbn                      = isset($data['itbn']) ? (int)$data['itbn'] : 0;
$itbn_date                 = $data['itbn_date']                 ?? null;
$arv                       = isset($data['arv']) ? (int)$data['arv'] : 0;
$pmtct                     = isset($data['pmtct']) ? (int)$data['pmtct'] : 0;
$observation               = trim($data['observation']          ?? '');

// Helper: validate date format YYYY-MM-DD
function isValidDate($date) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
}

// Begin validations
if (!is_numeric($marital_status)) {
    $response['errors'][] = 'marital_status is required and must be an integer.';
}
if (!is_numeric($parity)) {
    $response['errors'][] = 'parity is required and must be an integer.';
}
if (!is_numeric($n_children_alive)) {
    $response['errors'][] = 'n_children_alive is required and must be an integer.';
}
if (!is_numeric($n_stillbirth)) {
    $response['errors'][] = 'n_stillbirth is required and must be an integer.';
}
if (!is_numeric($n_abortion)) {
    $response['errors'][] = 'n_abortion is required and must be an integer.';
}
if (!is_numeric($n_caesarian)) {
    $response['errors'][] = 'n_caesarian is required and must be an integer.';
}
if ($last_born_birthdate !== null && $last_born_birthdate !== '' && !isValidDate($last_born_birthdate)) {
    $response['errors'][] = 'last_born_birthdate must be in YYYY-MM-DD format if provided.';
}
if (!in_array($last_born_a_d, ['0', '1'], true)) {
    $response['errors'][] = 'last_born_a_d is required and must be 0 or 1.';
}
if (!$lmp || !isValidDate($lmp)) {
    $response['errors'][] = 'lmp is required and must be in YYYY-MM-DD format.';
}
if (!$edd || !isValidDate($edd)) {
    $response['errors'][] = 'edd is required and must be in YYYY-MM-DD format.';
}
if (!is_numeric($age_gest)) {
    $response['errors'][] = 'age_gest is required and must be an integer.';
}
if (!in_array($accompany, [0, 1], true)) {
    $response['errors'][] = 'accompany must be 0 or 1.';
}
if ($accompany === 1 && $accompany_by === '') {
    $response['errors'][] = 'accompany_by is required when accompany is 1.';
}
if ($muac === '') {
    $response['errors'][] = 'muac is required.';
}
if ($ultrasound === '') {
    $response['errors'][] = 'ultrasound is required.';
}
if ($pofa === '') {
    $response['errors'][] = 'pofa is required.';
}
if (!is_numeric($alv)) {
    $response['errors'][] = 'alv is required and must be an integer.';
}
if ($ppfp_counselling === 1 && ($ppfp_counselling_method === null || $ppfp_counselling_method === '')) {
    $response['errors'][] = 'ppfp_counselling_method is required when ppfp_counselling is 1.';
}
if ($date_vac !== null && $date_vac !== '' && !isValidDate($date_vac)) {
    $response['errors'][] = 'date_vac must be in YYYY-MM-DD format if provided.';
}
if (!in_array($itbn, [0, 1], true)) {
    $response['errors'][] = 'itbn must be 0 or 1.';
}
if ($itbn === 1 && ($itbn_date === null || $itbn_date === '' || !isValidDate($itbn_date))) {
    $response['errors'][] = 'itbn_date is required and must be in YYYY-MM-DD format when itbn is 1.';
}
if ($itbn_date !== null && $itbn_date !== '' && !isValidDate($itbn_date)) {
    $response['errors'][] = 'itbn_date must be in YYYY-MM-DD format if provided.';
}
if (!in_array($arv, [0, 1], true)) {
    $response['errors'][] = 'arv must be 0 or 1.';
}
if (!in_array($pmtct, [0, 1], true)) {
    $response['errors'][] = 'pmtct must be 0 or 1.';
}

// If there are validation errors, return them
if (!empty($response['errors'])) {
    http_response_code(422);
    echo json_encode($response);
    exit;
}

// Insert into database
$stmt = mysqli_prepare($link, "
    INSERT INTO cpns (
        client_id, marital_status, parity, n_children_alive,
        n_stillbirth, n_abortion, n_caesarian, last_born_birthdate,
        last_born_a_d, lmp, edd, age_gest, accompany, accompany_by,
        muac, ultrasound, pofa, alv, ppfp_counselling,
        ppfp_counselling_method, date_vac, itbn, itbn_date,
        arv, pmtct, observation, created_at
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
    )
");
mysqli_stmt_bind_param(
    $stmt,
    'iiiiiiisississssisssisss',
    $client_id,
    $marital_status,
    $parity,
    $n_children_alive,
    $n_stillbirth,
    $n_abortion,
    $n_caesarian,
    $last_born_birthdate,
    $last_born_a_d,
    $lmp,
    $edd,
    $age_gest,
    $accompany,
    $accompany_by,
    $muac,
    $ultrasound,
    $pofa,
    $alv,
    $ppfp_counselling,
    $ppfp_counselling_method,
    $date_vac,
    $itbn,
    $itbn_date,
    $arv,
    $pmtct,
    $observation
);

if (mysqli_stmt_execute($stmt)) {
    $insertedId = mysqli_insert_id($link);
    $response['success'] = true;
    $response['data'] = [
        'id'      => $insertedId,
        'message' => 'CPNS record created successfully.'
    ];
    echo json_encode($response);
} else {
    http_response_code(500);
    $response['errors'][] = 'Database insertion error: ' . mysqli_stmt_error($stmt);
    echo json_encode($response);
}
mysqli_stmt_close($stmt);
