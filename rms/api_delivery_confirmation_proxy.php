<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

include(__DIR__ . '/../link.php');
include(__DIR__ . '/delivery_confirmation_save_helper.php');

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
if (!$input || !is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

// $baseUrl = 'http://197.243.23.190:8089'; //Testing
$baseUrl = 'http://197.243.23.190:9099';
$url = $baseUrl . '/api/integration/delivery-confirmation';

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

$decodedResponse = json_decode($response, true);

if ($statusCode === 200) {
    $saveResult = saveDeliveryConfirmationLocal($link, $input);
    if (!$saveResult['success']) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Remote API succeeded but local save failed',
            'localSaveError' => $saveResult['error'],
            'remoteResponse' => $decodedResponse !== null ? $decodedResponse : $response
        ]);
        exit;
    }

    // The delivery is already confirmed with RMS and recorded locally at this point - a
    // problem applying it to the stock ledger is reported inside `localStock`, never as a
    // request failure, since the confirmation itself must not be undone by a stock hiccup.
    try {
        $stockResult = applyDeliveryToStock($link, $saveResult['confirmationId'], $input);
    } catch (Exception $e) {
        $stockResult = ['applied' => [], 'skipped' => [], 'alreadyApplied' => false, 'error' => $e->getMessage()];
    }

    $out = is_array($decodedResponse) ? $decodedResponse : ['raw' => $response];
    $out['localStock'] = $stockResult;

    http_response_code(200);
    echo json_encode($out);
    exit;
}

http_response_code($statusCode);
echo $response;
?>
