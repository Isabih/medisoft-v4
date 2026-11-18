<?php
header('Content-Type: application/json');

session_start();

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['username']) || !isset($input['password'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Username and password required']);
    exit;
}

// $baseUrl = 'http://197.243.24.244:8086'; // testing
// $baseUrl = 'https://api.rms.rw/emr'; // old production
$baseUrl = 'https://api.rms.rw/emr'; // production
$url = $baseUrl . '/api/authenticate';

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
    ]
];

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

if ($statusCode >= 200 && $statusCode < 300) {
    $decoded = json_decode($response, true);
    if (is_array($decoded) && isset($decoded['token'])) {
        $_SESSION['rms_auth_token'] = $decoded['token'];
        $_SESSION['rms_auth_raw'] = $decoded;
        $_SESSION['rms_auth_ts'] = time();
    }
}

http_response_code($statusCode);
echo $response;
?>