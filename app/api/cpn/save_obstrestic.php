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
require_once '../../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Decode JSON input
$input = file_get_contents('php://input');
$postData = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON payload.'
    ]);
    exit;
}

// Required field
$clientId = $postData['client_id'] ?? null;
if (!$clientId) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required field: client_id'
    ]);
    exit;
}

$today = date('Y-m-d');

// Check if record exists for this client and today's date
$stmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id AND created_at = :today LIMIT 1");
$stmt->execute([
    ':client_id' => $clientId,
    ':today'     => $today
]);

$existingRecord = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existingRecord) {
    // Prepare UPDATE
    $fieldsToUpdate = [];
    $updateValues = [];

    foreach ($postData as $key => $value) {
        if ($key !== 'client_id' && $value !== null && array_key_exists($key, $existingRecord)) {
            $fieldsToUpdate[] = "`$key` = :$key";
            $updateValues[":$key"] = $value;
        }
    }

    if (!empty($fieldsToUpdate)) {
        $updateValues[':client_id'] = $clientId;
        $updateValues[':today'] = $today;
        $updateSql = "UPDATE cpns SET " . implode(', ', $fieldsToUpdate) . " WHERE client_id = :client_id AND created_at = :today";

        $stmt = $dbh->prepare($updateSql);
        $stmt->execute($updateValues);

        echo json_encode([
            'success' => true,
            'message' => 'Obstetric data updated successfully.',
            'data'    => $postData
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'message' => 'No new data provided to update.'
        ]);
    }
} else {
    // Insert new record
    $columns = ['client_id', 'created_at'];
    $placeholders = [':client_id', ':created_at'];
    $values = [
        ':client_id'   => $clientId,
        ':created_at'  => $today
    ];

    foreach ($postData as $key => $value) {
        if ($key !== 'client_id' && $value !== null) {
            $columns[] = $key;
            $placeholders[] = ':' . $key;
            $values[':' . $key] = $value;
        }
    }

    $insertSql = "INSERT INTO cpns (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
    $stmt = $dbh->prepare($insertSql);
    $stmt->execute($values);

    echo json_encode([
        'success' => true,
        'message' => 'Obstetric data inserted successfully.',
        'data'    => $postData
    ]);
}
