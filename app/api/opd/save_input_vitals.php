<?php
header("Content-Type: application/json");
include_once "../../../link2.php";
session_start();

$db   = new Database();
$conn = $db->connect();
$input = json_decode(file_get_contents("php://input"), true);
$patient_id = $input['patient_id'] ?? null;
$vitals     = $input['vitals'] ?? null; // Expecting array: [['vital_id'=>2,'value'=>170], ...]
$service    = $input['service'] ?? 1;
$user_id    = $_SESSION['user_id'] ?? 1;
$date       = $input['date'] ?? date("Y-m-d");
// ADDED: age of the patient this save is for, passed through by
// vitals/js/triage.js from #global-patient-age - used below to relax the
// Systolic/Diastolic requirement for a PCIME patient under 5, matching
// updateBpFieldsVisibility() in triage.js which hides (and so never
// submits) those two fields for that same patient.
$age        = $input['age'] ?? null;

// -------- VALIDATION --------
function validateVital($vital_id, $value)
{
  $value = floatval($value);
  switch ((int)$vital_id) {
    case 2:
      return $value >= 30 && $value <= 300;   // Height
    case 3:
      return $value >= 1 && $value <= 500;    // Weight
    case 1:
      return $value >= 5 && $value <= 80;     // BMI
    case 27:
      return $value >= 5 && $value <= 60;     // MUAC
    case 28:
      return $value >= 0 && $value <= 10;     // Pain
    case 29:
      return $value >= 25 && $value <= 45;    // Temp
    case 20:
      return $value >= 50 && $value <= 100;   // Oxygen
    case 11:
      return $value >= 50 && $value <= 250;   // Systolic
    case 12:
      return $value >= 30 && $value <= 150;   // Diastolic
    case 30:
      return $value >= 30 && $value <= 200;   // Heart Rate
    default:
      return true;
  }
}

// -------- CHECK REQUIRED FIELDS --------
if (!$patient_id || !$vitals || !is_array($vitals)) {
  echo json_encode(["status" => "error", "message" => "Missing patient or vitals data"]);
  exit;
}

// -------- CHECK ALL MANDATORY VITALS --------
$required_vitals = [1, 2, 3, 27, 28, 29, 20, 11, 12, 30]; // list of all required vital_ids

/* -----------------------------------------------------------------------
 * MODIFIED: Systolic (11) and Diastolic (12) are dropped from the
 * mandatory list for a PCIME patient under 5 - service id 7 is PCIME (see
 * the $consltation switch in vitals/triage-consult.php). Before this, a
 * PCIME-under-5 save always failed with "All vitals are mandatory"
 * because the front end correctly hides & skips Systolic/Diastolic for
 * that patient (updateBpFieldsVisibility() in triage.js), but this list
 * still demanded them regardless.
 * ---------------------------------------------------------------------- */
$isPcimeService = ((string)$service === '7');
/* 16 Oct 2026 (PLANS/09-nutrition): a child seen on a NUTRITION visit opens the adult page with the nutrition
   profile (no PCIME redirect), and that profile omits BP under 5 like PCIME (care-profiles.js bpOptionalUnder5).
   The Nutrition id is read by name from `services`, never typed. */
if (!$isPcimeService) {
  require_once __DIR__ . '/../../models/nutrition/NutritionService.php';
  try { $isPcimeService = NutritionService::is($conn, $service); } catch (Throwable $e) { /* no services read: PCIME rule only */ }
}
$isUnder5       = $age !== null && $age !== '' && is_numeric($age) && floatval($age) < 5;

if ($isPcimeService && $isUnder5) {
  $required_vitals = array_values(array_diff($required_vitals, [11, 12]));
}

$submitted_ids   = array_column($vitals, 'vital_id');

$missing = array_diff($required_vitals, $submitted_ids);
if (!empty($missing)) {
  echo json_encode(["status" => "error", "message" => "All vitals are mandatory"]);
  exit;
}

try {
  // Use transaction for atomic save
  $conn->beginTransaction();

  $stmt = $conn->prepare("INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id) VALUES (?, ?, ?, ?, ?, ?)");

  foreach ($vitals as $v) {
    $vital_id = $v['vital_id'];
    $value    = $v['value'];

    // Validate
    if (!validateVital($vital_id, $value)) {
      $conn->rollBack();
      echo json_encode(["status" => "error", "message" => "Invalid value for vital_id $vital_id"]);
      exit;
    }

    // Insert new record (allow multiple per day)
    $stmt->execute([$patient_id, $vital_id, $value, $date, $service, $user_id]);
  }

  $conn->commit();
  echo json_encode(["status" => "success", "message" => "All vitals saved successfully"]);
} catch (PDOException $e) {
  $conn->rollBack();
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}