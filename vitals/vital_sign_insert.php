<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../link2.php';

/* ---------------- BASIC AUTH ---------------- */
if (
  !isset($_SERVER['PHP_AUTH_USER']) ||
  !isset($_SERVER['PHP_AUTH_PW']) ||
  $_SERVER['PHP_AUTH_USER'] !== 'zakhealth' ||
  $_SERVER['PHP_AUTH_PW']   !== 'Zakhealth_2026'
) {
  http_response_code(401);
  header('WWW-Authenticate: Basic realm="ZakHealth API"');
  echo json_encode([
    "status" => "error",
    "message" => "Unauthorized"
  ]);
  exit;
}

/* ---------------- READ INPUT ---------------- */
$data = json_decode(file_get_contents("php://input"), true);

/* ---------------- VALIDATION ---------------- */
$required = ['ms_patient_id', 'vital_name', 'vital_value', 'measurement_time'];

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

/* ---------------- CHECK PATIENT EXISTS ---------------- */
$checkPatient = $db->prepare("SELECT 1
    FROM vital_sign_online
    WHERE ms_patient_id = :ms_patient_id
    LIMIT 1
");

$checkPatient->execute([
  ':ms_patient_id' => $ms_patient_id
]);

if ($checkPatient->rowCount() === 0) {
  http_response_code(404);
  echo json_encode([
    "status" => "error",
    "message" => "Patient does not exist"
  ]);
  exit;
}

/* ---------------- INSERT NEW VITAL (HISTORY) ---------------- */
$sql = "INSERT INTO vital_sign_online (
    patient_id,
    ms_patient_id,
    beneficiary,
    family_name,
    given_name,
    vital_name,
    vital_value,
    explanation,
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
    :explanation,
    :measurement_time,
    :fosaid,
    :status
)
";

try {
  $stmt = $db->prepare($sql);
  $stmt->execute([
    ':patient_id'       => $data['patient_id'],
    ':ms_patient_id'    => $ms_patient_id,
    ':beneficiary'      => $data['beneficiary'] ?? null,
    ':family_name'      => $data['family_name'] ?? null,
    ':given_name'       => $data['given_name'] ?? null,
    ':vital_name'       => $data['vital_name'],
    ':vital_value'      => $data['vital_value'],
    ':explanation'      => $data['explanation'] ?? null,
    ':measurement_time' => $data['measurement_time'],
    ':fosaid'           => $fosaid,
    ':status'           => $data['status'] ?? '1'
  ]);

  echo json_encode([
    "status" => "success",
    "message" => "Vital sign recorded successfully"
  ]);
} catch (PDOException $e) {

  /* Duplicate (unique key) */
  if ($e->getCode() == 23000) {
    http_response_code(409);
    echo json_encode([
      "status" => "error",
      "message" => "Vital already recorded for this time"
    ]);
    exit;
  }

  http_response_code(500);
  echo json_encode([
    "status" => "error",
    "message" => "Database error"
  ]);
}
