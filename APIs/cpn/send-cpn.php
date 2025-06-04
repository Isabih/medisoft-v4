<?php
// send-cpn.php
// -----------------------------------------------------
// Usage: POST raw JSON to this endpoint to insert into
// the `cpns` table. Returns JSON responses.
// -----------------------------------------------------

header('Content-Type: application/json');

// 1) Include your MySQLi connection
include __DIR__ . '/../../link.php';  // adjust path if needed

// 2) Read raw JSON from request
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

// 3) List of expected fields
$required = [
    'client_id',
    'marital_status',
    'parity',
    'n_children_alive',
    'n_stillbirth',
    'n_abortion',
    'n_caesarian',
    'last_born_birthdate',
    'last_born_a_d',
    'lmp',
    'edd',
    'age_gest',
    'accompany',
    'accompany_by',
    'muac',
    'ultrasound',
    'pofa',
    'alv',
    'ppfp_counselling',
    'ppfp_counselling_method',
    'date_vac',
    'itbn',
    'itbn_date',
    'arv',
    'pmtct',
    'observation'
];

// 4) Verify presence of all keys
$errors = [];
foreach ($required as $field) {
    if (!array_key_exists($field, $data)) {
        $errors[] = "Missing field: $field.";
    }
}

// If any missing, return 422
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'errors'  => $errors
    ]);
    exit;
}

// 5) Extract & sanitize values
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

// 6) Field‐by‐field validation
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
$datesToCheck = [
    'last_born_birthdate' => $last_born_birthdate,
    'lmp'                 => $lmp,
    'edd'                 => $edd,
    'date_vac'            => $date_vac,
    'itbn_date'           => $itbn_date
];
foreach ($datesToCheck as $field => $val) {
    if ($val !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
        $errors[] = "$field must be in YYYY-MM-DD format.";
    }
}
if (!in_array($last_born_a_d, [0,1], true)) {
    $errors[] = "last_born_a_d must be 0 (Alive) or 1 (Dead).";
}
if ($age_gest < 0) {
    $errors[] = "age_gest must be a non-negative integer.";
}
if (!in_array($accompany, [0,1], true)) {
    $errors[] = "accompany must be 0 (No) or 1 (Yes).";
}
if ($accompany === 1 && $accompany_by === '') {
    $errors[] = "accompany_by is required when accompany=1.";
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
    $errors[] = "alv must be a non-negative integer.";
}
if (!in_array($ppfp_counselling, [0,1], true)) {
    $errors[] = "ppfp_counselling must be 0 or 1.";
}
if ($ppfp_counselling === 1 && $ppfp_counselling_method === '') {
    $errors[] = "ppfp_counselling_method is required when ppfp_counselling=1.";
}
if (!in_array($itbn, [0,1], true)) {
    $errors[] = "itbn must be 0 or 1.";
}
if ($itbn === 1 && $itbn_date === '') {
    $errors[] = "itbn_date is required when itbn=1.";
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

// 7) Return validation errors if any
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'errors'  => $errors
    ]);
    exit;
}

// 8) Prepare the INSERT statement (27 columns including created_at)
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
    ?,?,?,?,?,?,?,?,      # 1-8
    ?,?,?,?,?,            # 9-13
    ?,?,?,?,?,?,?,?,? ,   # 14-20
    ?,?,?,?,?,?,          # 21-26
    NOW()                 # created_at
)
";

// 9) Prepare statement
$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to prepare statement: ' . mysqli_error($link)
    ]);
    exit;
}

// 10) Build the types string (26 characters for 26 placeholders)
// Breakdown (1–26):
// 1: i  client_id
// 2: i  marital_status
// 3: i  parity
// 4: i  n_children_alive
// 5: i  n_stillbirth
// 6: i  n_abortion
// 7: i  n_caesarian
// 8: s  last_born_birthdate
// 9: i  last_born_a_d
// 10: s lmp
// 11: s edd
// 12: i age_gest
// 13: i accompany
// 14: s accompany_by
// 15: s muac
// 16: s ultrasound
// 17: s pofa
// 18: i alv
// 19: i ppfp_counselling
// 20: s ppfp_counselling_method
// 21: s date_vac
// 22: i itbn
// 23: s itbn_date
// 24: i arv
// 25: i pmtct
// 26: s observation

$types = 'iiiiiiisissiissssii ssisiis';
// Remove spaces: "iiiiiiisissiissssiissisiis"
$types = str_replace(' ', '', $types);

// 11) Bind parameters in exactly the above order
mysqli_stmt_bind_param(
    $stmt,
    $types,
    $client_id,                // i
    $marital_status,           // i
    $parity,                   // i
    $n_children_alive,         // i
    $n_stillbirth,             // i
    $n_abortion,               // i
    $n_caesarian,              // i
    $last_born_birthdate,      // s
    $last_born_a_d,            // i
    $lmp,                      // s
    $edd,                      // s
    $age_gest,                 // i
    $accompany,                // i
    $accompany_by,             // s
    $muac,                     // s
    $ultrasound,               // s
    $pofa,                     // s
    $alv,                      // i
    $ppfp_counselling,         // i
    $ppfp_counselling_method,  // s
    $date_vac,                 // s
    $itbn,                     // i
    $itbn_date,                // s
    $arv,                      // i
    $pmtct,                    // i
    $observation               // s
);

// 12) Execute and return JSON
if (mysqli_stmt_execute($stmt)) {
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'CPNS record created successfully.',
        'data'    => [
            'id'        => mysqli_insert_id($link),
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
