<?php
// send-cpn.php
// Expects JSON payload via POST. Returns JSON response.

header('Content-Type: application/json');

// 1) Include DB connection
include __DIR__ . '/../../link.php';  // adjust path to your mysqli connection

// 2) Read raw JSON from request body
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON payload.'
    ]);
    exit;
}

// 3) Validate required fields in $data
$required = [
    'client_id', 'marital_status', 'parity', 'n_children_alive',
    'n_stillbirth', 'n_abortion', 'n_caesarian',
    'last_born_birthdate', 'last_born_a_d', 'lmp', 'edd', 'age_gest',
    'accompany', 'accompany_by', 'muac', 'ultrasound', 'pofa', 'alv',
    'ppfp_counselling', 'ppfp_counselling_method', 'date_vac', 'itbn',
    'itbn_date', 'arv', 'pmtct', 'observation'
];

$errors = [];

// 4) Check each required key exists (even if empty string allowed in some)
foreach ($required as $field) {
    if (!array_key_exists($field, $data)) {
        $errors[] = "Missing field: $field.";
    }
}

// 5) Early exit on missing fields
if ($errors) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'errors'  => $errors
    ]);
    exit;
}

// 6) Extract & sanitize
$client_id               = (int) $data['client_id'];
$marital_status          = (int) $data['marital_status'];
$parity                  = (int) $data['parity'];
$n_children_alive        = (int) $data['n_children_alive'];
$n_stillbirth            = (int) $data['n_stillbirth'];
$n_abortion              = (int) $data['n_abortion'];
$n_caesarian             = (int) $data['n_caesarian'];
$last_born_birthdate     = trim($data['last_born_birthdate']);
$last_born_a_d           = (int) $data['last_born_a_d'];
$lmp                     = trim($data['lmp']);
$edd                     = trim($data['edd']);
$age_gest                = (int) $data['age_gest'];
$accompany               = (int) $data['accompany'];
$accompany_by            = trim($data['accompany_by']);
$muac                    = trim($data['muac']);
$ultrasound              = trim($data['ultrasound']);
$pofa                    = trim($data['pofa']);
$alv                     = (int) $data['alv'];
$ppfp_counselling        = (int) $data['ppfp_counselling'];
$ppfp_counselling_method = trim($data['ppfp_counselling_method']);
$date_vac                = trim($data['date_vac']);
$itbn                    = (int) $data['itbn'];
$itbn_date               = trim($data['itbn_date']);
$arv                     = (int) $data['arv'];
$pmtct                   = (int) $data['pmtct'];
$observation             = trim($data['observation']);

// 7) Field‐by‐field validation
if ($client_id <= 0) {
    $errors[] = "client_id must be a positive integer.";
}
if (!in_array($marital_status, [0,1,2,3], true)) {
    $errors[] = "marital_status must be 0 (Single), 1 (Married), 2 (Divorced), or 3 (Widower).";
}
if ($parity < 0) {
    $errors[] = "parity must be a non‐negative integer.";
}
if ($n_children_alive < 0) {
    $errors[] = "n_children_alive must be a non‐negative integer.";
}
if ($n_stillbirth < 0) {
    $errors[] = "n_stillbirth must be a non‐negative integer.";
}
if ($n_abortion < 0) {
    $errors[] = "n_abortion must be a non‐negative integer.";
}
if ($n_caesarian < 0) {
    $errors[] = "n_caesarian must be a non‐negative integer.";
}
// date format checks (YYYY‐MM‐DD)
foreach (['last_born_birthdate','lmp','edd','date_vac','itbn_date'] as $d) {
    if ($$d !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $$d)) {
        $errors[] = "$d format must be YYYY‐MM‐DD.";
    }
}
if (!in_array($last_born_a_d, [0,1], true)) {
    $errors[] = "last_born_a_d must be 0 (Alive) or 1 (Dead).";
}
if ($age_gest < 0) {
    $errors[] = "age_gest must be a non‐negative integer.";
}
if (!in_array($accompany, [0,1], true)) {
    $errors[] = "accompany must be 0 (No) or 1 (Yes).";
}
if ($accompany === 1 && $accompany_by === '') {
    $errors[] = "accompany_by is required if accompany=1.";
}
if ($muac === '') {
    $errors[] = "muac is required.";
}
if ($ultrasound === '') {
    $errors[] = "ultrasound is required.";
}
if ($pofa === '') {
    $errors[] = "pofa is required.";
}
if ($alv < 0) {
    $errors[] = "alv must be a non‐negative integer.";
}
if (!in_array($ppfp_counselling, [0,1], true)) {
    $errors[] = "ppfp_counselling must be 0 (No) or 1 (Yes).";
}
if ($ppfp_counselling === 1 && $ppfp_counselling_method === '') {
    $errors[] = "ppfp_counselling_method is required if ppfp_counselling=1.";
}
if (!in_array($itbn, [0,1], true)) {
    $errors[] = "itbn must be 0 (No) or 1 (Yes).";
}
if ($itbn === 1 && $itbn_date === '') {
    $errors[] = "itbn_date is required if itbn=1.";
}
if (!in_array($arv, [0,1], true)) {
    $errors[] = "arv must be 0 or 1.";
}
if (!in_array($pmtct, [0,1], true)) {
    $errors[] = "pmtct must be 0 or 1.";
}
if ($observation === '') {
    $errors[] = "observation is required.";
}

// 8) On validation errors → 422 JSON response
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'errors'  => $errors
    ]);
    exit;
}

// 9) Insert into cpns (26 placeholders + NOW() for created_at)
$sql = "
INSERT INTO cpns (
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
    ?,?,?,?,?,?,?,?, ?,?,?,?,?,?,?, ?,?,?,?, ?,?,?,?,?,?,?, ?, NOW()
)
";

$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to prepare statement: ' . mysqli_error($link)
    ]);
    exit;
}

// 10) Types string must be exactly 26 characters, matching the 26 “?” placeholders
$types = 'iiiiiiisissiissssii ssisiis'; 
// Removing spaces from above manual example:  
$types = 'iiiiiiisissiissssiissisiis';

// Bind parameters in correct order (26 total)
mysqli_stmt_bind_param(
    $stmt,
    $types,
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

// 11) Execute & return JSON
if (mysqli_stmt_execute($stmt)) {
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'CPNS record created successfully.',
        'data'    => [
            'id' => mysqli_insert_id($link),
            'client_id' => $client_id
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . mysqli_stmt_error($stmt)
    ]);
}

mysqli_stmt_close($stmt);
