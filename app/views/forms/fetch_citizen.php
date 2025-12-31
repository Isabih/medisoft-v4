<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if (empty($input['documentNumber'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Document number required']);
    exit;
}

$payload = json_encode([
    "documentType"   => "NID",
    "documentNumber" => $input['documentNumber'],
    "fosaid"         => "0023"
]);

$ch = curl_init("https://devhie.moh.gov.rw:5000/api/v1/citizens/getCitizen");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        "Authorization: Basic TVJTX01FRElTT0ZUOk1lZGlzb2Z0QGhpZTIwMjU=",
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_TIMEOUT        => 15
]);

$response = curl_exec($ch);

if (curl_errno($ch)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => curl_error($ch)]);
    exit;
}

curl_close($ch);

echo $response;
