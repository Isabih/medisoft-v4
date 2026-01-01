<?php
// app/views/forms/fetch_citizen.php
header('Content-Type: application/json');

// Read JSON input
$data = json_decode(file_get_contents('php://input'), true);

// Validate input
if (empty($data['documentNumber'])) {
  echo json_encode([
    'status' => 'error',
    'message' => 'Missing document number'
  ]);
  exit;
}

// Prepare payload for HIE
$payload = json_encode([
  'documentType'   => $data['documentType'] ?? 'NID',
  'documentNumber' => $data['documentNumber'],
  'fosaid'         => '0023'
]);

$ch = curl_init('https://devhie.moh.gov.rw:5000/api/v1/citizens/getCitizen');

curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST           => true,
  CURLOPT_POSTFIELDS     => $payload,
  CURLOPT_HTTPHEADER     => [
    'Authorization: Basic ' . base64_encode('MRS_MEDISOFT:Medisoft@hie2025'),
    'Content-Type: application/json'
  ],
  CURLOPT_TIMEOUT        => 20,

  // DEV ONLY
  CURLOPT_SSL_VERIFYPEER => false,
  CURLOPT_SSL_VERIFYHOST => false,
]);

$response = curl_exec($ch);

// CURL error
if ($response === false) {
  echo json_encode([
    'status'  => 'error',
    'message' => curl_error($ch)
  ]);
  curl_close($ch);
  exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// HTTP error
if ($httpCode !== 200) {
  echo json_encode([
    'status'  => 'error',
    'message' => "HIE returned HTTP $httpCode"
  ]);
  exit;
}

// ✅ SUCCESS — return HIE response ONLY
echo $response;
