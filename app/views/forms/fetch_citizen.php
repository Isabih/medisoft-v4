<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';

$db = new Database();
$pdo = $db->connect();

// ===============================
// 1. READ INPUT
// ===============================
$data = json_decode(file_get_contents('php://input'), true);

$documentType   = strtoupper(trim($data['documentType'] ?? 'NID'));
$documentNumber = $data['documentNumber'] ?? null;
$fosaid = $pdo
->prepare("SELECT fosaid FROM addresses WHERE address_id = 1");
$fosaid->execute();
$fosaid = $fosaid->fetch(PDO::FETCH_ASSOC);
$fosaid = $fosaid ? $fosaid['fosaid'] : '0023';

// ===============================
// 2. VALIDATION
// ===============================
if (!$documentType) {
  echo json_encode(['status' => 'error', 'message' => 'Missing document type']);
  exit;
}

if ($documentType !== 'TEMPID' && ($documentNumber === null || $documentNumber === '')) {
  echo json_encode(['status' => 'error', 'message' => 'Missing document number']);
  exit;
}

// ===============================
// 3A. UPI → CLIENT REGISTRY
// ===============================
if ($documentType === 'UPI') {

  $upi = trim($documentNumber);

  if ($upi === '') {
    echo json_encode([
      'status' => 'error',
      'message' => 'Missing UPI'
    ]);
    exit;
  }

  $url = 'https://197.243.24.138:5001/clientregistry/Patient?identifier=' . urlencode($upi);

  $ch = curl_init($url);

  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      'Authorization: Basic ' . base64_encode('medisoft:medisoft@hie2024'),
      'Accept: application/json'
    ],
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 5,

    // DEV ONLY
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
  ]);

  $response = curl_exec($ch);
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  $decoded = json_decode($response, true);

  if (
    $httpCode === 200 &&
    isset($decoded['entry'][0]['resource'])
  ) {
    echo json_encode([
      'status' => 'ok',
      'source' => 'CLIENT_REGISTRY',
      'data' => $decoded['entry'][0]['resource']
    ]);
    exit;
  }

  echo json_encode([
    'status' => 'error',
    'message' => 'UPI not found in Client Registry'
  ]);
  exit;
}


// ===============================
// 3. CALL HIE
// ===============================
$payload = json_encode([
  'documentType'   => $documentType,
  'documentNumber' => $documentNumber,
  'fosaid'         => $fosaid
]);

$ch = curl_init('http://197.243.24.138:5001/api/v1/citizens/getCitizen');

curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER    => true,
  CURLOPT_POST              => true,
  CURLOPT_POSTFIELDS        => $payload,
  CURLOPT_HTTPHEADER        => [
    'Authorization: Basic ' . base64_encode('medisoft:medisoft@hie2024'),
    'Content-Type: application/json'
  ],

  // 🔥 SPEED OPTIMIZATION
  CURLOPT_CONNECTTIMEOUT    => 3,  // time to connect (seconds)
  CURLOPT_TIMEOUT           => 5,  // total request time (seconds)

  // DEV ONLY
  CURLOPT_SSL_VERIFYPEER    => false,
  CURLOPT_SSL_VERIFYHOST    => false,
]);

$response = curl_exec($ch);
$curlErr  = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// ===============================
// 4. DETECT SYSTEM DOWN
// ===============================
$systemDown = false;

if ($response === false || $httpCode === 0) {
  $systemDown = true;
}

$decoded = json_decode($response, true);

if (
  isset($decoded['message']) &&
  (
    stripos($decoded['message'], 'timed out') !== false ||
    stripos($decoded['message'], '0 bytes') !== false
  )
) {
  $systemDown = true;
}

// ===============================
// 5. IF HIE IS UP & DATA OK → RETURN IT
// ===============================
if (!$systemDown && is_array($decoded) && ($decoded['status'] ?? '') === 'ok') {
    // ---- Generate TEMPID ----
  $lastId = $pdo->query("SELECT MAX(patient_id) FROM patients")->fetchColumn() ?? 0;
  $nextId = str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
  $random = rand(1000, 9999);
  $tempid = "TP-$nextId-$fosaid-$random";

  echo json_encode([
    'status' => 'ok',
    'source' => 'HIE',
    'data'   => $decoded['data']
  ]);
  exit;
}

// ===============================
// 6. IF SYSTEM DOWN → CREATE LOCAL TEMPID
// ===============================
if ($systemDown) {

  // ---- Generate TEMPID ----
  $lastId = $pdo->query("SELECT MAX(patient_id) FROM patients")->fetchColumn() ?? 0;
  $nextId = str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
  $random = rand(1000, 9999);
  $tempid = "TP-$nextId-$fosaid-$random";

  // ---- Generate LOCAL UPID ----
  $mmdd = date('md');

  do {
    $rnd  = rand(1000, 9999);
    $upid = "UP-$mmdd-$fosaid-$rnd";
    $chk  = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
    $chk->execute([$upid]);
  } while ($chk->fetchColumn() > 0);

  // ---- Save locally ----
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
// 7. REAL ERROR (NOT SYSTEM DOWN)
// ===============================
echo json_encode([
  'status'  => 'error',
  'message' => $decoded['message'] ?? 'Citizen not found'
]);
exit;
