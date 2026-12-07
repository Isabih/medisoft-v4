<?php
/* =============================================================================
   citizen-lookup.php — resolve a citizen from the national registry (HIE)
   -----------------------------------------------------------------------------
   Ported from hearts360 to support HIV Care patient registration with UPID
   generation from the national registry.
   
   GET/POST api/citizen-lookup.php?document_number=1197...&document_type=NID
   
   Returns, on success:
     { ok: true, data: { upid, surname, post_names, full_name, sex,
                         date_of_birth, district, sector, cell, father_name,
                         document_type, document_number } }
   ============================================================================= */
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/bootstrap.php';

function json_error($message, $code = 500, $context = []) {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $message, 'context' => $context]);
    exit;
}

function json_response($data) {
    echo json_encode($data);
    exit;
}

function query_param($key, $default = '') {
    return $_GET[$key] ?? $default;
}

// ---- input ------------------------------------------------------------
$body   = ($_SERVER['REQUEST_METHOD'] === 'POST') ? request_json() : [];
$docNum = trim((string) ($body['document_number'] ?? query_param('document_number', '')));
$docType = strtoupper(trim((string) ($body['document_type'] ?? query_param('document_type', 'NID'))));
if ($docType === '') { $docType = 'NID'; }

if ($docType === 'NID' && !preg_match('/^\d{16}$/', $docNum)) {
    json_error('A National ID must be exactly 16 digits.', 422);
}
if ($docNum === '') { json_error('document_number is required', 422); }

// ---- credentials ------------------------------------------------------
// Load HIE configuration from Medisoft
$hieConfigs = [
    __DIR__ . '/../../config/hie.php',
    __DIR__ . '/../../../config/hie.php',
];
$hie_url = $hie_username = $hie_password = null;
$loaded = false;
foreach ($hieConfigs as $cfg) {
    if (is_file($cfg)) { require $cfg; $loaded = true; break; }
}
if (!$loaded || empty($hie_url) || empty($hie_username)) {
    json_error('HIE is not configured on this server (config/hie.php not found or incomplete).', 503);
}

// ---- facility id, as Medisoft sends it --------------------------------
try {
    $fid = db()->query("SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1");
    $fosaid = $fid ? $fid->fetch_assoc()['fosaid'] ?? null : null;
} catch (Exception $e) {
    $fosaid = null;
}
if (!$fosaid) { json_error('Facility FOSA id is not set (medisoft address.fosaid).', 503); }
$fosaid = (string) (int) $fosaid;
if (strlen($fosaid) < 4) { $fosaid = str_pad($fosaid, 4, '0', STR_PAD_LEFT); }

// ---- call the registry ------------------------------------------------
if ($docType === 'UPI') {
    $url = rtrim($hie_url, '/') . '/clientregistry/Patient?identifier=' . urlencode($docNum);
    $payload = null;
} else {
    $url = rtrim($hie_url, '/') . '/api/v1/citizens/getCitizen';
    $payload = json_encode([
        'documentType'   => $docType,
        'documentNumber' => $docNum,
        'fosaid'         => $fosaid,
    ]);
}

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($ch, CURLOPT_USERPWD, $hie_username . ':' . $hie_password);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
if ($payload !== null) {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload),
    ]);
}
$response = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false) {
    json_error('Could not reach the registry. Check the internet connection and try again.', 504,
               ['detail' => substr($curlErr, 0, 120)]);
}
if ($httpCode !== 200) {
    $detail = is_string($response) ? substr(trim($response), 0, 300) : '';
    json_error('Registry returned HTTP ' . $httpCode . '. Check the ID and try again.', 502,
               ['registry_status' => $httpCode, 'registry_body' => $detail, 'fosaid_sent' => $fosaid]);
}

$result = json_decode($response, true);
if (!is_array($result)) { json_error('Registry returned an unreadable response.', 502); }

// ---- normalise --------------------------------------------------------
$out = null;

if ($docType === 'UPI') {
    $res = $result['entry'][0]['resource'] ?? null;
    if ($res) {
        $ids = [];
        foreach (($res['identifier'] ?? []) as $i) {
            if (isset($i['system'])) { $ids[$i['system']] = $i['value'] ?? null; }
        }
        $out = [
            'upid'            => $res['id'] ?? null,
            'surname'         => $res['name'][0]['family'] ?? '',
            'post_names'      => $res['name'][0]['given'][0] ?? '',
            'sex'             => $res['gender'] ?? '',
            'date_of_birth'   => $res['birthDate'] ?? '',
            'district'        => $res['address'][0]['city'] ?? '',
            'sector'          => '',
            'cell'            => '',
            'father_name'     => '',
            'document_type'   => 'NID',
            'document_number' => $ids['NID'] ?? $docNum,
        ];
    }
} elseif (($result['status'] ?? '') === 'ok' && !empty($result['data'])) {
    $c = $result['data'];
    $dob = !empty($c['dateOfBirth']) ? date('Y-m-d', strtotime($c['dateOfBirth'])) : '';
    $out = [
        'upid'            => $c['upi'] ?? null,
        'surname'         => $c['surName'] ?? '',
        'post_names'      => $c['postNames'] ?? '',
        'sex'             => $c['sex'] ?? '',
        'date_of_birth'   => $dob,
        'district'        => $c['domicileDistrict'] ?? '',
        'sector'          => $c['domicileSector'] ?? '',
        'cell'            => $c['domicileCell'] ?? '',
        'father_name'     => $c['fatherName'] ?? '',
        'document_type'   => $docType,
        'document_number' => $c['documentNumber'] ?? $docNum,
    ];
}

if (!$out) {
    json_error('No citizen found for that ID. Check the number and try again.', 404);
}

$out['full_name'] = trim(trim((string) $out['surname']) . ' ' . trim((string) $out['post_names']));
json_response(['ok' => true, 'data' => $out]);
