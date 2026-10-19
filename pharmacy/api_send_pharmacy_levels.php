<?php
// API endpoint to trigger pharmacy export. Returns JSON.

require_once __DIR__ . '/send_pharmacy_levels.php';

header('Content-Type: application/json; charset=utf-8');

$input = file_get_contents('php://input');
$body = json_decode($input, true) ?: [];

$options = [
    'start' => $body['start'] ?? ($body['reportingStart'] ?? null),
    'end' => $body['end'] ?? ($body['reportingEnd'] ?? null),
    'facility_id' => $body['facility_id'] ?? null,
    'facility_name' => $body['facility_name'] ?? null,
    'submitted_by' => $body['submitted_by'] ?? null,
    'url' => $body['api_url'] ?? null,
    'api_key' => $body['api_key'] ?? null,
];

// Call the run_send_pharmacy_levels helper defined in send_pharmacy_levels.php
$result = run_send_pharmacy_levels($options);

echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

?>
