<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';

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
// 4. UPI → CLIENT REGISTRY
// ===============================
if ($documentType === 'UPI') {

  $url = 'http://197.243.24.138:5001/clientregistry/Patient?identifier=' . urlencode($documentNumber);
  // $url = 'https://devhie.moh.gov.rw:5000/clientregistry/Patient?identifier=' . urlencode($documentNumber);

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      'Authorization: Basic ' . base64_encode('medisoft:medisoft@hie2024'),
      // 'Authorization: Basic ' . base64_encode('MRS_MEDISOFT:Medisoft@hie2025'),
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
    echo json_encode([
      'status' => 'ok',
      'source' => 'CLIENT_REGISTRY',
      'data'   => $decoded['entry'][0]['resource']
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

$ch = curl_init('http://197.243.24.138:5001/api/v1/citizens/getCitizen');
// $ch = curl_init('https://devhie.moh.gov.rw:5001/api/v1/citizens/getCitizen');
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST           => true,
  CURLOPT_POSTFIELDS     => $payload,
  CURLOPT_HTTPHEADER     => [
    'Authorization: Basic ' . base64_encode('medisoft:medisoft@hie2024'),
    // 'Authorization: Basic ' . base64_encode('MRS_MEDISOFT:Medisoft@hie2025'),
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
