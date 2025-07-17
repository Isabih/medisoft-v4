<?php
// app/api/cpn/save_risk_factors.php

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed.'
    ]);
    exit;
}

require_once '../../../link.php'; 
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Decode JSON input
$input = file_get_contents('php://input');
$postData = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON input.'
    ]);
    exit;
}

// Sanitize and collect input fields
$data = [
    'muac'    => $postData['muac'] ?? null,
    'risk'    => $postData['risk'] ?? null,
    'urinary' => $postData['urinary'] ?? null,
    'pofa'    => $postData['pofa'] ?? null
];

// Validation
$requiredFields = ['muac', 'risk', 'urinary', 'pofa'];

foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => "Missing required field: $field"
        ]);
        exit;
    }
}

try {
    $stmt = $dbh->prepare("
        INSERT INTO cpns (muac, risk, urinary, pofa)
        VALUES (:muac, :risk, :urinary, :pofa)
    ");

    $stmt->execute($data);

    echo json_encode([
        'success' => true,
        'message' => 'Risk factors data saved successfully.',
        'data'    => $data
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
