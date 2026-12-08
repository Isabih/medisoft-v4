<?php
header('Content-Type: application/json');
ini_set('max_execution_time', 300000);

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

if (!isset($input['orderNumber']) || !isset($input['facilityId']) || !isset($input['orderDetails'])) {
    http_response_code(400);
    echo json_encode(['error' => 'orderNumber, facilityId, program, and orderDetails are required']);
    exit;
}

if (isset($input['status']) && $input['status'] === 'pending approval') {
    http_response_code(305);
    echo json_encode(['error' => 'Pendindg approval order - not sent to API']);
    exit;
}

if (!isset($input['user'])) {
    session_start();
    $input['user'] = isset($_SESSION['name']) ? $_SESSION['name'] : 'system_user';
}

// $baseUrl = 'http://197.243.23.190:8089'; //Testing
$baseUrl = 'https://api.rms.rw/emr';
$url = $baseUrl . '/api/integration/submit-order';

// Use cacert.pem for SSL verification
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
        'timeout' => 180000
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'cafile' => file_exists($caBundle) ? $caBundle : null,
    ]
];

if (!file_exists($caBundle)) {
    unset($options['ssl']['cafile']);
}

$context = stream_context_create($options);
$response = @file_get_contents($url, false, $context);

if ($response === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to connect to API server']);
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

error_log("API Request to " . $url);
error_log("Token: " . substr($token, 0, 20) . "...");
error_log("Payload: " . json_encode($input));
error_log("Response Status: " . $statusCode);
error_log("Response Body: " . $response);

http_response_code($statusCode);
echo $response;
