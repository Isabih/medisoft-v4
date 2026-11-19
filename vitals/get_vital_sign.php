<?php
// vitals/get_vital_sign.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
require_once __DIR__ . '/../link2.php';

$clientId = $_GET['client_id'] ?? null;

if (!$clientId) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "client_id is required"]);
    exit;
}

$db = (new OnlineDatabase())->connect();

/* Check patient existence */
$sql = "SELECT patient_id, beneficiary, family_name, given_name
        FROM vital_sign_online
        WHERE patient_id = :id
        LIMIT 1";

$stmt = $db->prepare($sql);
$stmt->execute([':id' => $clientId]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$patient) {
    echo json_encode([
        "status" => "success",
        "patient" => [
            "patient_id" => $clientId,
            "ms_patient_id" => "0025" . $clientId
        ],
        "required_fields" => [
            "patient_id",
            "vital_name",
            "vital_value",
            "measurement_time"
        ],
        "optional_fields" => [
            "beneficiary",
            "family_name",
            "given_name",
            "fosaid",
            "status"
        ]
    ]);
    exit;
}

echo json_encode([
    "status" => "success",
    "patient" => $patient,
    "required_fields" => [
        "patient_id",
        "vital_name",
        "vital_value",
        "measurement_time"
    ],
    "optional_fields" => [
        "beneficiary",
        "family_name",
        "given_name",
        "fosaid",
        "status"
    ]
]);
