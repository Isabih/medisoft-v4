<?php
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
    echo json_encode(['error' => 'No token provided']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['facilityId']) || !isset($input['program']) || !isset($input['npcCodes'])) {
    http_response_code(400);
    echo json_encode(['error' => 'facilityId, program, and npcCodes are required']);
    exit;
}

// $baseUrl = 'http://197.243.23.190:8089'; //Testing
$baseUrl = 'https://api.rms.rw/emr'; //Production
$url = $baseUrl . '/api/integration/prices';

// Use cacert.pem for SSL verification (same as rms_auth.php and rms_catalogue.php)
$caBundle = __DIR__ . '/../pharmacy/stock/api/cacert.pem';
if (!file_exists($caBundle)) {
    $caBundle = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
}

$options = [
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $token
        ],
        'content' => json_encode($input),
        'ignore_errors' => true,
        'timeout' => 10
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'cafile' => file_exists($caBundle) ? $caBundle : null,
    ]
];

// Remove cafile if bundle doesn't exist
if (!file_exists($caBundle)) {
    unset($options['ssl']['cafile']);
}

$context = stream_context_create($options);
$response = @file_get_contents($url, false, $context);

if ($response === false) {
    $error = error_get_last();
    $errMsg = $error ? $error['message'] : 'Failed to connect to API server';
    http_response_code(500);
    echo json_encode(['error' => 'Failed to connect to API server', 'detail' => $errMsg]);
    exit;
}

$statusCode = 200;
if (!empty($http_response_header)) {
    foreach ($http_response_header as $header) {
        if (strpos($header, 'HTTP') === 0) {
            preg_match('/HTTP\/\d\.\d (\d{3})/', $header, $matches);
            if (!empty($matches[1])) {
                $statusCode = (int)$matches[1];
            }
        }
    }
}

http_response_code($statusCode);
echo $response;
?>
