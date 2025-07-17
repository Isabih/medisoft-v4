<?php
// app/api/cpn/save_accompaniment.php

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

// Get JSON input
$input = file_get_contents('php://input');
$postData = json_decode($input, true);

// Validate JSON
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON input.'
    ]);
    exit;
}

// Extract inputs
$accompany      = $postData['accompany'] ?? null;
$accompany_on   = $postData['accompany_on'] ?? null;
$accompany_hiv  = $postData['accompany_hiv'] ?? null;
$accompany_fp   = $postData['accompany_fp'] ?? null;

// Validation
$requiredFields = ['accompany', 'accompany_on', 'accompany_hiv', 'accompany_fp'];
foreach ($requiredFields as $field) {
    if ($postData[$field] === null || $postData[$field] === '') {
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
        INSERT INTO cpns (
            accompany, accompany_on, accompany_hiv, accompany_fp
        ) VALUES (
            :accompany, :accompany_on, :accompany_hiv, :accompany_fp
        )
    ");
    $stmt->execute([
        ':accompany' => $accompany,
        ':accompany_on' => $accompany_on,
        ':accompany_hiv' => $accompany_hiv,
        ':accompany_fp' => $accompany_fp
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Accompaniment data saved successfully.',
        'data' => [
            'accompany' => $accompany,
            'accompany_on' => $accompany_on,
            'accompany_hiv' => $accompany_hiv,
            'accompany_fp' => $accompany_fp
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
