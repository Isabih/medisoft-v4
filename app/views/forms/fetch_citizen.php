<?php
// app/views/forms/fetch_citizen.php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../../config/hie.php'; // Adjust as needed

$db  = new Database();
$pdo = $db->connect();

// ===============================
// 1. READ & VALIDATE INPUT
// ===============================
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (json_last_error() !== JSON_ERROR_NONE) {
  echo json_encode([
    'status'  => 'error',
    'message' => 'Invalid JSON payload'
  ]);
  exit;
}

$documentType   = strtoupper(trim($data['documentType'] ?? ''));
$documentNumber = trim($data['documentNumber'] ?? '');

// ===============================
// 2. FETCH FOSAID
// ===============================
$stmt = $pdo->prepare("SELECT fosaid FROM address WHERE address_id = 1");
$stmt->execute();
$fosa = $stmt->fetch(PDO::FETCH_ASSOC);
$fosaid = isset($fosa['fosaid'])
  ? str_pad((string) $fosa['fosaid'], 4, '0', STR_PAD_LEFT)
  : '0023';

// ===============================
// 3. BASIC VALIDATION
// ===============================
if ($documentType === '') {
  echo json_encode(['status' => 'error', 'message' => 'Missing document type']);
  exit;
}

if ($documentType !== 'TEMPID' && $documentNumber === '') {
  echo json_encode(['status' => 'error', 'message' => 'Missing document number']);
  exit;
}

// ===============================
// 3b. 8 Dec 2026: ANSWERS KEPT ON THE SERVER
// Every "Open care" asked the national HIE again (over the internet, up to 3 calls of 5 s each) for the same
// citizen's record and photo. A successful answer is now kept on the server and reused: 30 days for the photo shown
// in the care header (purpose = photo), 1 day for the registration lookup. Only real HIE answers are kept (never an
// error, never an offline TEMPID). Stored outside the web folder (PHP temp dir), one file per document.
// ===============================
$purpose = strtolower(trim((string) ($data['purpose'] ?? '')));
$citizenCacheFile = null;
if ($documentType !== 'TEMPID' && $documentNumber !== '') {
  $cacheDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_citizen_cache';
  if (!is_dir($cacheDir)) @mkdir($cacheDir, 0700, true);
  if (is_dir($cacheDir)) {
    $citizenCacheFile = $cacheDir . DIRECTORY_SEPARATOR . sha1($documentType . '|' . $documentNumber) . '.json';
    $maxAge = $purpose === 'photo' ? 30 * 86400 : 86400;
    if (is_file($citizenCacheFile) && (time() - (int) @filemtime($citizenCacheFile)) < $maxAge) {
      $cached = (string) @file_get_contents($citizenCacheFile);
      if ($cached !== '' && json_decode($cached, true)) { echo $cached; exit; }
    }
    ob_start(function ($out) use ($citizenCacheFile) {
      $j = json_decode((string) $out, true);
      if (is_array($j) && ($j['status'] ?? '') === 'ok' && empty($j['offline']) && ($j['source'] ?? '') !== 'LOCAL') {
        @file_put_contents($citizenCacheFile, $out, LOCK_EX);
      }
      return $out;
    });
  }
}

function hieGetCitizen($hieUrl, $user, $pass, $documentType, $documentNumber, $fosaid)
{
  $payload = json_encode([
    'documentType'   => $documentType,
    'documentNumber' => $documentNumber,
    'fosaid'         => $fosaid,
  ]);
  $ch = curl_init(rtrim((string) $hieUrl, '/') . '/api/v1/citizens/getCitizen');
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
      'Authorization: Basic ' . base64_encode($user . ':' . $pass),
      'Content-Type: application/json',
    ],
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT        => 5,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
  ]);
  $response = curl_exec($ch);
  curl_close($ch);
  $decoded = json_decode((string) $response, true);
  return is_array($decoded) ? $decoded : null;
}

// ===============================
// 4. UPI → CLIENT REGISTRY, then getCitizen by UPID
// ===============================
if ($documentType === 'UPI') {

  $url = $hie_url.'/clientregistry/Patient?identifier=' . urlencode($documentNumber);

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      'Authorization: Basic ' . base64_encode($hie_username.':'.$hie_password),
      'Accept: application/json'
    ],
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT        => 5,

    // DEV ONLY
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
  ]);

  $response = curl_exec($ch);
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $decoded = json_decode($response, true);

  if ($httpCode === 200 && isset($decoded['entry'][0]['resource'])) {
    $resource = $decoded['entry'][0]['resource'];
    $photo = null;

    // Prefer FHIR photo if present
    if (!empty($resource['photo'][0]['data'])) {
      $photo = $resource['photo'][0]['data'];
    } else {
      // Enrich with getCitizen photo using NID from registry identifiers
      $nidFromCr = '';
      foreach ($resource['identifier'] ?? [] as $id) {
        $system = strtoupper((string) ($id['system'] ?? ''));
        $value = trim((string) ($id['value'] ?? ''));
        if (($system === 'NID' || str_contains($system, 'NATIONAL')) && strlen($value) === 16) {
          $nidFromCr = $value;
          break;
        }
      }
      if ($nidFromCr !== '') {
        $photoPayload = json_encode([
          'documentType'   => 'NID',
          'documentNumber' => $nidFromCr,
          'fosaid'         => $fosaid,
        ]);
        $chPhoto = curl_init($hie_url . '/api/v1/citizens/getCitizen');
        curl_setopt_array($chPhoto, [
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_POST           => true,
          CURLOPT_POSTFIELDS     => $photoPayload,
          CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . base64_encode($hie_username . ':' . $hie_password),
            'Content-Type: application/json',
          ],
          CURLOPT_CONNECTTIMEOUT => 3,
          CURLOPT_TIMEOUT        => 5,
          CURLOPT_SSL_VERIFYPEER => false,
          CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $photoResponse = curl_exec($chPhoto);
        curl_close($chPhoto);
        $photoDecoded = json_decode((string) $photoResponse, true);
        if (($photoDecoded['status'] ?? '') === 'ok' && !empty($photoDecoded['data']['photo'])) {
          $photo = $photoDecoded['data']['photo'];
        }
      }
      // UPID itself can return the photo from getCitizen
      if (!$photo && $documentNumber !== '') {
        $upiCitizen = hieGetCitizen($hie_url, $hie_username, $hie_password, 'UPI', $documentNumber, $fosaid);
        if (($upiCitizen['status'] ?? '') === 'ok' && !empty($upiCitizen['data']['photo'])) {
          $photo = $upiCitizen['data']['photo'];
        }
      }
    }

    $out = [
      'status' => 'ok',
      'source' => 'CLIENT_REGISTRY',
      'data'   => $resource,
    ];
    if ($photo) {
      $out['photo'] = $photo;
    }
    echo json_encode($out);
    exit;
  }

  // Registry miss: the UPID can still pull the citizen photo from getCitizen
  $upiCitizen = hieGetCitizen($hie_url, $hie_username, $hie_password, 'UPI', $documentNumber, $fosaid);
  if (($upiCitizen['status'] ?? '') === 'ok' && !empty($upiCitizen['data'])) {
    echo json_encode([
      'status' => 'ok',
      'source' => 'HIE',
      'data'   => $upiCitizen['data'],
    ]);
    exit;
  }

  echo json_encode([
    'status'  => 'error',
    'message' => 'UPI not found in Client Registry'
  ]);
  exit;
}

// ===============================
// 5. CALL HIE
// ===============================
$payload = json_encode([
  'documentType'   => $documentType,
  'documentNumber' => $documentNumber,
  'fosaid'         => $fosaid
]);

$ch = curl_init($hie_url.'/api/v1/citizens/getCitizen');
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST           => true,
  CURLOPT_POSTFIELDS     => $payload,
  CURLOPT_HTTPHEADER     => [
    'Authorization: Basic ' . base64_encode($hie_username.':'.$hie_password),
    'Content-Type: application/json'
  ],
  CURLOPT_CONNECTTIMEOUT => 3,
  CURLOPT_TIMEOUT        => 5,

  // DEV ONLY
  CURLOPT_SSL_VERIFYPEER => false,
  CURLOPT_SSL_VERIFYHOST => false,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// ===============================
// 6. DETECT SYSTEM DOWN
// ===============================
$systemDown = false;
$decoded    = json_decode($response, true);

if ($response === false || $httpCode === 0) {
  $systemDown = true;
}

if (
  isset($decoded['message']) &&
  (stripos($decoded['message'], 'timeout') !== false ||
    stripos($decoded['message'], '0 bytes') !== false)
) {
  $systemDown = true;
}

// ===============================
// 7. HIE OK → RETURN DATA
// ===============================
if (!$systemDown && ($decoded['status'] ?? '') === 'ok') {
  echo json_encode([
    'status' => 'ok',
    'source' => 'HIE',
    'data'   => $decoded['data']
  ]);
  exit;
}

// 8 Dec 2026: the photo shown when a patient is opened only wants the photo. It used to fall through to the block
// below and create a TEMPID and a new upids row on EVERY open while the HIE was slow (1 014 such rows had piled up).
if ($systemDown && $purpose === 'photo') {
  echo json_encode(['status' => 'error', 'message' => 'National HIE not reachable - photo not loaded']);
  exit;
}

// ===============================
// 8. SYSTEM DOWN → CREATE TEMPID + LOCAL UPID
// ===============================
if ($systemDown) {

  $lastId = (int) $pdo->query("SELECT MAX(patient_id) FROM patients")->fetchColumn();
  $nextId = str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
  $random = rand(1000, 9999);
  $tempid = "TP-$nextId-$fosaid-$random";

  // Generate local UPID
  $mmdd = date('md');
  do {
    $rnd  = rand(1000, 9999);
    $upid = "UP-$mmdd-$fosaid-$rnd";
    $chk  = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
    $chk->execute([$upid]);
  } while ($chk->fetchColumn() > 0);

  $insert = $pdo->prepare("
        INSERT INTO upids (upid, document_type, document_number, client_id, status)
        VALUES (?, 'TEMPID', ?, 0, 9)
    ");
  $insert->execute([$upid, $tempid]);

  echo json_encode([
    'status'  => 'ok',
    'source'  => 'LOCAL',
    'offline' => true,
    'data'    => [
      'documentType'   => 'TEMPID',
      'documentNumber' => $tempid,
      'upi'            => $upid
    ]
  ]);
  exit;
}

// ===============================
// 9. REAL ERROR
// ===============================
echo json_encode([
  'status'  => 'error',
  'message' => $decoded['message'] ?? 'Citizen not found'
]);
exit;
