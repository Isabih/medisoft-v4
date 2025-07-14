<?php
// apis/cpn/save_obstrestic.php

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed.'
    ]);
    exit;
}

// Database connection
require_once '../../link.php'; // Assumes $dbh is defined in this file
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Read the raw input data and decode JSON
$input = file_get_contents('php://input');
$postData = json_decode($input, true);

// Validate JSON decoding
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON input.'
    ]);
    exit;
}

// Prepare data with null coalescence to prevent undefined index
$data = [
    'martial_status'   => $postData['martial_status'] ?? null,
    'gestite'          => $postData['gestite'] ?? null,
    'parite'           => $postData['parite'] ?? null,
    'alive'            => $postData['alive'] ?? null,
    'stillbirth'       => $postData['stillbirth'] ?? null,
    'abortion'         => $postData['abortion'] ?? null,
    'caesarian'        => $postData['caesarian'] ?? null,
    'last_born_bd'     => $postData['last_born_bd'] ?? null,
    'last_born'        => $postData['last_born'] ?? null,
    'ddr'              => $postData['ddr'] ?? null,
    'dpa'              => $postData['dpa'] ?? null,
    'age_gestation'    => $postData['age_gestation'] ?? null
];

// Optional validation: Ensure required fields are present
$requiredFields = ['martial_status', 'gestite', 'parite', 'alive'];
foreach ($requiredFields as $field) {
    if ($data[$field] === null || $data[$field] === '') {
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
            martial_status, gestite, parite, alive,
            stillbirth, abortion, caesarian, last_born_bd,
            last_born, ddr, dpa, age_gestation
        ) VALUES (
            :martial_status, :gestite, :parite, :alive,
            :stillbirth, :abortion, :caesarian, :last_born_bd,
            :last_born, :ddr, :dpa, :age_gestation
        )
    ");

    $stmt->execute($data);

    echo json_encode([
        'success' => true,
        'message' => 'Obstetric data saved successfully.',
        'data'    => $data
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
