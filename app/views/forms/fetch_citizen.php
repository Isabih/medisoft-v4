<?php
// app/views/forms/fetch_citizen.php
header('Content-Type: application/json');

// Read JSON input
$data = json_decode(file_get_contents('php://input'), true);

// Normalize inputs
$documentType   = strtoupper(trim($data['documentType'] ?? 'NID'));
$documentNumber = $data['documentNumber'] ?? null;

// Validate documentType
if (!$documentType) {
  echo json_encode([
    'status' => 'error',
    'message' => 'Missing document type'
  ]);
  exit;
}

// Validate documentNumber
if ($documentType !== 'TEMPID' && ($documentNumber === null || $documentNumber === '')) {
  echo json_encode([
    'status' => 'error',
    'message' => 'Missing document number'
  ]);
  exit;
}

// Prepare payload for HIE
$payload = json_encode([
  'documentType'   => $documentType,
  'documentNumber' => $documentNumber,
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

// Try to decode HIE response
$decoded = json_decode($response, true);

// If JSON is valid and status is ok → ACCEPT IT
if (json_last_error() === JSON_ERROR_NONE && ($decoded['status'] ?? '') === 'ok') {
  echo $response;
  exit;
}

// Otherwise treat as error
echo json_encode([
  'status'  => 'error',
  'http'    => $httpCode,
  'message' => $decoded['message'] ?? 'HIE request failed'
]);
exit;

