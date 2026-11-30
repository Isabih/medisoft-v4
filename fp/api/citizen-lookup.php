<?php
/* =============================================================================
   /api/citizen-lookup.php - resolve a citizen from the national registry (HIE)
   -----------------------------------------------------------------------------
   Same call the NCD module makes (hearts360/api/citizen-lookup.php, itself
   ported from insurances/create_upids.php), so FP registration gets the UPID,
   names, sex, date of birth and residence from the registry instead of asking
   the nurse to retype them.

     GET api/citizen-lookup.php?document_number=1197...        (National ID)
     GET api/citizen-lookup.php?document_number=...&document_type=UPI

   Success: { ok: true, data: { upid, surname, post_names, full_name, sex,
              date_of_birth, district, sector, cell, father_name,
              document_type, document_number } }

   No credentials live here: the HIE URL and login come from the Medisoft
   install's config/hie.php, exactly as the other HIE callers do.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$hieConfig = __DIR__ . '/../../config/hie.php';
if (is_file($hieConfig)) require $hieConfig;
if (empty($hie_url) || empty($hie_username)) {
    json_error('HIE is not configured on this server (config/hie.php not found or incomplete).', 503);
}

$docNum  = trim((string)($_GET['document_number'] ?? ''));
$docType = strtoupper(trim((string)($_GET['document_type'] ?? 'NID'))) ?: 'NID';
if ($docNum === '') json_error('document_number is required', 422);
if ($docType === 'NID' && !preg_match('/^\d{16}$/', $docNum)) json_error('A National ID must be exactly 16 digits.', 422);

/* The registry wants the facility id as FOUR digits (as Medisoft sends it). */
$fosaid = db()->query('SELECT fosaid FROM address ORDER BY address_id LIMIT 1')->fetchColumn();
if (!$fosaid) json_error('Facility FOSA id is not set (medisoft address.fosaid).', 503);
$fosaid = str_pad((string)(int)$fosaid, 4, '0', STR_PAD_LEFT);

if ($docType === 'UPI') {
    $url = rtrim($hie_url, '/') . '/clientregistry/Patient?identifier=' . urlencode($docNum);
    $payload = null;
} else {
    $url = rtrim($hie_url, '/') . '/api/v1/citizens/getCitizen';
    $payload = json_encode(['documentType' => $docType, 'documentNumber' => $docNum, 'fosaid' => $fosaid]);
}

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($ch, CURLOPT_USERPWD, $hie_username . ':' . ($hie_password ?? ''));
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);   /* bounded: a slow registry must not hang the form */
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
if ($payload !== null) {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)]);
}
$response = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false) json_error('Could not reach the registry. Check the internet connection and try again.', 504);
if ($httpCode !== 200)   json_error('Registry returned HTTP ' . $httpCode . '. Check the ID and try again.', 502);

$result = json_decode($response, true);
if (!is_array($result)) json_error('Registry returned an unreadable response.', 502);

$out = null;
if ($docType === 'UPI') {
    $res = $result['entry'][0]['resource'] ?? null;
    if ($res) {
        $ids = [];
        foreach (($res['identifier'] ?? []) as $i) {
            if (isset($i['system'])) $ids[$i['system']] = $i['value'] ?? null;
        }
        $out = [
            'upid' => $res['id'] ?? null, 'surname' => $res['name'][0]['family'] ?? '',
            'post_names' => $res['name'][0]['given'][0] ?? '', 'sex' => $res['gender'] ?? '',
            'date_of_birth' => $res['birthDate'] ?? '', 'district' => $res['address'][0]['city'] ?? '',
            'sector' => '', 'cell' => '', 'father_name' => '',
            'document_type' => 'NID', 'document_number' => $ids['NID'] ?? $docNum,
        ];
    }
} elseif (($result['status'] ?? '') === 'ok' && !empty($result['data'])) {
    $c = $result['data'];
    $out = [
        'upid' => $c['upi'] ?? null, 'surname' => $c['surName'] ?? '', 'post_names' => $c['postNames'] ?? '',
        'sex' => $c['sex'] ?? '',
        'date_of_birth' => !empty($c['dateOfBirth']) ? date('Y-m-d', strtotime($c['dateOfBirth'])) : '',
        'district' => $c['domicileDistrict'] ?? '', 'sector' => $c['domicileSector'] ?? '',
        'cell' => $c['domicileCell'] ?? '', 'father_name' => $c['fatherName'] ?? '',
        'document_type' => $docType, 'document_number' => $c['documentNumber'] ?? $docNum,
    ];
}
if (!$out) json_error('No citizen found for that ID. Check the number and try again.', 404);

$out['full_name'] = trim(trim((string)$out['surname']) . ' ' . trim((string)$out['post_names']));
json_ok($out);
