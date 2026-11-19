<?php
// File: generate_or_get_upid.php

header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php'; // Adjust this path to your actual database config
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed


$database = new Database();
$pdo = $database->connect();

// Read the input (POST data)
$input = json_decode(file_get_contents("php://input"), true);
$nationalId = $input['national_id'] ?? null;

if (!$nationalId) {
    echo json_encode(["success" => false, "message" => "No national ID provided."]);
    exit;
}

$data = json_encode([
    "documentType" => "NID", // <-- Correct for your system!
    "documentNumber" => $nationalId
]);

$url = $hie_url . '/api/v1/citizens/getCitizen';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($data)
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $res = json_decode($response, true);
    if (isset($res['status']) && $res['status'] === 'ok' && isset($res['data']['upi'])) {
        // Found in HIE - return real UPID
        echo json_encode([
            "success" => true,
            "message" => "User found in HIE.",
            "upid" => $res['data']['upi']
        ]);
        exit;
    }
}

// Not found in HIE? Generate TEMP UPID

function formatNumber($num) {
    return str_pad((int)$num, 4, "0", STR_PAD_LEFT);
}

// Get next patient ID
$stmt = $pdo->query("SELECT MAX(patient_id) AS last_id FROM patients");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$lastId = $row['last_id'] ?? 0;
$nextId = $lastId + 1;
$idPart = formatNumber($nextId);

// Get FOSA ID
$fosaStmt = $pdo->query("SELECT fosaid FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid = formatNumber($fosaRow['fosaid'] ?? 0);

// Generate random 4-digit number
$random = rand(1000, 9999);

// Build the TEMP UPID
$temp_upid = "TP-$idPart-$fosaid-$random";

echo json_encode([
    "success" => true,
    "message" => "No user found in HIE. Temp UPID generated.",
    "temp_upid" => $temp_upid
]);