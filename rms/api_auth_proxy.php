<?php
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['username']) || !isset($input['password'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Username and password required']);
    exit;
}

// $baseUrl = 'http://197.243.23.190:8089'; //testing
$baseUrl = 'https://api.rms.rw/emr'; //production
$url = $baseUrl . '/api/authenticate';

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
            'Accept: application/json'
        ],
        'content' => json_encode([
            'username' => $input['username'],
            'password' => $input['password']
        ]),
        'ignore_errors' => true,
        'timeout' => 10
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
