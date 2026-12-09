<?php
session_start();
header('Content-Type: application/json');

function getAuthorizationHeader() {
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['HTTP_AUTHORIZATION']);
    }
    if (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        foreach ($requestHeaders as $key => $value) {
            if (strtolower($key) === 'authorization') {
                return trim($value);
            }
        }
    }
    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }
    return null;
}

$authHeader = getAuthorizationHeader();
$token = null;
if ($authHeader) {
    if (stripos($authHeader, 'bearer ') === 0) {
        $token = trim(substr($authHeader, 7));
    } else {
        $token = trim($authHeader);
    }
}

if (!$token) {
  http_response_code(401);
  echo json_encode(['error' => 'Unauthorized']);
  exit;
}

// Get request body
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['facility_id']) || !isset($input['order_number'])) {
  http_response_code(400);
  echo json_encode(['error' => 'Missing facility_id or order_number']);
  exit;
}

$facilityId = $input['facility_id'];
$orderNumber = $input['order_number'];

// Call the API endpoint
// $apiUrl = 'http://197.243.23.190:8089/api/integration/delivery-details'; //Testing
$apiUrl = 'https://api.rms.rw/emr/api/integration/delivery-details';

$payload = json_encode([
  'facility_id' => $facilityId,
  'order_number' => $orderNumber
]);

$ch = curl_init($apiUrl);

// Use cacert.pem for SSL verification
$caBundle = __DIR__ . '/../pharmacy/stock/api/cacert.pem';
if (!file_exists($caBundle)) {
    $caBundle = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
}

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
  'Content-Type: application/json',
  'Authorization: Bearer ' . $token
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

if (file_exists($caBundle)) {
    curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
  http_response_code(500);
  echo json_encode(['error' => 'API request failed: ' . $curlError]);
  exit;
}

if ($httpCode === 200) {
  http_response_code(200);
  echo $response;
} elseif ($httpCode === 401) {
  http_response_code(401);
  echo json_encode(['error' => 'Unauthorized']);
} elseif ($httpCode === 404) {
  http_response_code(404);
  echo json_encode(['error' => 'Delivery details not found']);
} else {
  http_response_code($httpCode);
  $decodedResponse = json_decode($response, true);
  echo json_encode($decodedResponse ?? ['error' => 'API returned an error']);
}
