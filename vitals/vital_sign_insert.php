<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../link2.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

/* =========================================================
   BASIC AUTH
========================================================= */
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

/* =========================================================
   READ INPUT
========================================================= */
$data = json_decode(file_get_contents("php://input"), true);

/* =========================================================
   VALIDATION
========================================================= */
$required = [
  'patient_id',
  'vital_name',
  'vital_value',
  'measurement_time',
  'status'
];

foreach ($required as $field) {
  if (!isset($data[$field]) || trim($data[$field]) === '') {
    http_response_code(400);
    echo json_encode([
      "status" => "error",
      "message" => "$field is required"
    ]);
    exit;
  }
}

/* =========================================================
   DB CONNECTION (ONLINE)
========================================================= */
$db = (new OnlineDatabase())->connect();

/* =========================================================
   RESOLVE FOSAID (FROM DB IF NOT PROVIDED)
========================================================= */
if (!empty($data['fosaid'])) {
  $fosaid = trim($data['fosaid']);
} else {
  $stmt = $db->query("SELECT fosaid FROM address LIMIT 1");
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  $fosaid = $row['fosaid'] ?? '0025';
}

/* =========================================================
   RESOLVE MS_PATIENT_ID (CRITICAL FIX)
========================================================= */
$rawPatientId = trim((string)$data['patient_id']);

if (!empty($data['ms_patient_id'])) {
  // Explicit MS patient id wins
  $ms_patient_id = trim($data['ms_patient_id']);
} elseif (strpos($rawPatientId, '-') !== false) {
  // patient_id already formatted as MS ID
  $ms_patient_id = $rawPatientId;
} else {
  // build MS ID from fosaid + patient_id
  $ms_patient_id = $fosaid . '-' . $rawPatientId;
}

/* =========================================================
   DUPLICATE CHECK
   Rule: MS_patient_id + vital_name + measurement_time
========================================================= */
$checkDuplicate = $db->prepare("
    SELECT 1
    FROM vital_sign_online
    WHERE MS_patient_id = :ms_patient_id
      AND vital_name = :vital_name
      AND measurement_time = :measurement_time
    LIMIT 1
");

$checkDuplicate->execute([
  ':ms_patient_id'       => $ms_patient_id,
  ':vital_name'          => $data['vital_name'],
  ':measurement_time'    => $data['measurement_time']
]);

if ($checkDuplicate->fetch()) {
  http_response_code(409);
  echo json_encode([
    "status" => "error",
    "error_code" => "DUPLICATE_VITAL",
    "message" => "Vital already recorded for this patient and time",
    "details" => [
      "MS_patient_id" => $ms_patient_id,
      "vital_name" => $data['vital_name'],
      "measurement_time" => $data['measurement_time']
    ]
  ]);
  exit;
}

/* =========================================================
   INSERT NEW VITAL
========================================================= */
$sql = "
INSERT INTO vital_sign_online (
    patient_id,
    MS_patient_id,
    beneficiary,
    family_name,
    given_name,
    vital_name,
    vital_value,
    explanation,
    measurement_time,
    fosaid,
    status,
    is_downloaded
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
    :status,
    0
)";

try {
  $stmt = $db->prepare($sql);
  $stmt->execute([
    ':patient_id'       => $rawPatientId,
    ':ms_patient_id'    => $ms_patient_id,
    ':beneficiary'      => $data['beneficiary'] ?? null,
    ':family_name'      => $data['family_name'] ?? null,
    ':given_name'       => $data['given_name'] ?? null,
    ':vital_name'       => $data['vital_name'],
    ':vital_value'      => $data['vital_value'],
    ':explanation'      => $data['explanation'] ?? null,
    ':measurement_time' => $data['measurement_time'],
    ':fosaid'           => $fosaid,
    ':status'           => $data['status']
  ]);

  echo json_encode([
    "status" => "success",
    "message" => "Vital sign recorded successfully",
    "MS_patient_id" => $ms_patient_id
  ]);
} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode([
    "status" => "error",
    "message" => "Database error",
    "debug" => $e->getMessage() // remove in production
  ]);
}
