<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../link2.php';

$data = json_decode(file_get_contents("php://input"), true);

/* ---------------- VALIDATION ---------------- */
$required = ['patient_id', 'vital_name', 'vital_value', 'measurement_time'];

foreach ($required as $field) {
    if (!isset($data[$field]) || $data[$field] === '') {
        http_response_code(400);
        echo json_encode([
            "status" => "error",
            "message" => "$field is required"
        ]);
        exit;
    }
}

/* ---------------- CONNECTION ---------------- */
$db = (new OnlineDatabase())->connect();

/* ---------------- CONSTANTS ---------------- */
$fosaid = $data['fosaid'] ?? '0025';
$ms_patient_id = $data['ms_patient_id'] ?? ($fosaid . $data['patient_id']);

/* ---------------- STEP 1: CHECK PATIENT EXISTS ---------------- */
/*
  IMPORTANT:
  This assumes you have a PATIENT registry table.
  If vital_sign_online is the only table, we check existence by patient_id presence.
*/

$checkPatient = $db->prepare("
    SELECT 1
    FROM vital_sign_online
    WHERE patient_id = :patient_id
    LIMIT 1
");

$checkPatient->execute([
    ':patient_id' => $data['patient_id']
]);

if ($checkPatient->rowCount() === 0) {
    http_response_code(404);
    echo json_encode([
        "status" => "error",
        "message" => "Patient does not exist"
    ]);
    exit;
}

/* ---------------- STEP 2: OPTIONAL CHECK (INFORMATIONAL) ---------------- */
/*
  This check is ONLY informational.
  Whether vital exists or not, we still INSERT a new record.
*/
$checkVital = $db->prepare("
    SELECT COUNT(*) 
    FROM vital_sign_online
    WHERE patient_id = :patient_id
      AND vital_name = :vital_name
");

$checkVital->execute([
    ':patient_id' => $data['patient_id'],
    ':vital_name' => $data['vital_name']
]);

$vitalExists = $checkVital->fetchColumn() > 0;

/* ---------------- STEP 3: INSERT NEW RECORD ---------------- */
$sql = "INSERT INTO vital_sign_online (
    patient_id,
    ms_patient_id,
    beneficiary,
    family_name,
    given_name,
    vital_name,
    vital_value,
    measurement_time,
    fosaid,
    status
) VALUES (
    :patient_id,
    :ms_patient_id,
    :beneficiary,
    :family_name,
    :given_name,
    :vital_name,
    :vital_value,
    :measurement_time,
    :fosaid,
    :status
)
";

$stmt = $db->prepare($sql);
$stmt->execute([
    ':patient_id'       => $data['patient_id'],
    ':ms_patient_id'    => $ms_patient_id,
    ':beneficiary'      => $data['beneficiary'] ?? null,
    ':family_name'      => $data['family_name'] ?? null,
    ':given_name'       => $data['given_name'] ?? null,
    ':vital_name'       => $data['vital_name'],
    ':vital_value'      => $data['vital_value'],
    ':measurement_time' => $data['measurement_time'],
    ':fosaid'           => $fosaid,
    ':status'           => $data['status'] ?? '1'
]);

echo json_encode([
    "status" => "success",
    "message" => "Vital sign recorded successfully",
    "vital_already_existed" => $vitalExists
]);
