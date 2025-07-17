<?php
// app/api/cpn/save_pmtct.php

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

require_once '../../../link.php'; // Your PDO connection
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

// Extract and sanitize data
$data = [
    'arv'                     => $postData['arv'] ?? null,
    'hiv_partner_test'        => $postData['hiv_selection'] ?? null,
    'hiv_partner_test_date'   => $postData['hiv_partner_date'] ?? null,
    'referred_pmtct'          => $postData['PMTCT'] ?? null,
    'syphilis_partner_test'   => $postData['syphilis'] ?? null,
    'syphilis_test_date'      => $postData['syphilis_date'] ?? null,
    'hiv_second_test'         => $postData['hiv_second_test'] ?? null,
    'hiv_second_test_date'    => $postData['hiv_second_test_date'] ?? null,
    'hiv_third_test'          => $postData['hiv_third_test'] ?? null,
    'hiv_third_test_date'     => $postData['hiv_third_test_date'] ?? null
];

// Validation
$requiredFields = ['arv', 'hiv_partner_test', 'hiv_partner_test_date', 'referred_pmtct',
                   'syphilis_partner_test', 'syphilis_test_date',
                   'hiv_second_test', 'hiv_second_test_date',
                   'hiv_third_test', 'hiv_third_test_date'];

foreach ($requiredFields as $field) {
    if ($data[$field] === null || $data[$field] === '') {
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
            arv,
            hiv_partner_test,
            hiv_partner_test_date,
            referred_pmtct,
            syphilis_partner_test,
            syphilis_test_date,
            hiv_second_test,
            hiv_second_test_date,
            hiv_third_test,
            hiv_third_test_date
        ) VALUES (
            :arv,
            :hiv_partner_test,
            :hiv_partner_test_date,
            :referred_pmtct,
            :syphilis_partner_test,
            :syphilis_test_date,
            :hiv_second_test,
            :hiv_second_test_date,
            :hiv_third_test,
            :hiv_third_test_date
        )
    ");

    $stmt->execute($data);

    echo json_encode([
        'success' => true,
        'message' => 'PMTCT data saved successfully.',
        'data' => $data
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
