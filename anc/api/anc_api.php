<?php
require __DIR__ . '/../../api_auth_guard.php';
// Generic CRUD API for ANC resources
// URL: /anc/api/anc_api.php?action=list&resource=anc_consultation&patient_id=123
// POST JSON for save: {resource, data:{...}} with optional primary key to update
ini_set('display_errors', 1);
error_reporting(E_ALL);

// CORS headers for cross-origin requests
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

header('Content-Type: application/json');
require_once(__DIR__ . '/../../link2.php');

$db = new Database();
$pdo = $db->connect();

// Apply the ANC vaccination appointment migration automatically for existing installations.
require_once __DIR__ . '/../../care/api/lib/anc_vaccination_schema.php';
anc_vaccination_ensure_schema($pdo);

$resources = [
  // resource => [table, pk, columns]


  "anc_patient_details" => [
    "anc_patient_details",
    "anc_patient_details_id",
    ["patient_id", "upid", "religion", "marital_status", "blood_group", "phone_number", "accompanied_by_partner", "partner_name", "partner_hiv_status", "partner_hiv_type", "partner_on_art", "partner_art_start_date", "visit_date", "invoiced", "gravida", "abortions", "lmp_date", "edd_date", "age_of_last_born", "term_deliveries", "alive_children", "premature_deliveries", "parity_with_alive_births", "months_since_last_born", "number_of_abortions", "pregnancy_weeks"]
  ],
  "anc_consultation" => [
    "anc_consultation",
    "anc_consultation_id",
    ["patient_id", "practitioner_name", "catchment_area", "visit_date", "is_risky", "comment"]
  ],
  "anc_general_info" => [
    "anc_general_info",
    "anc_general_info_id",
    ["patient_id", "consultation_id", "surgical_cervical_trauma", "kidney_history", "taking_medicines", "specify_medicines", "diabetes_history", "diabetes_medication", "diabetes_medication_specify", "lung_disease_history", "medical_allergies", "allergy_spec", "hypertension_history", "hypertension_medication", "hypertension_medication_specify", "alcohol_use", "mental_illness", "tobacco_use", "hiv_test", "heart_disease_history", "heart_disease_type", "heart_disease_med_specify", "torch_screening", "sti_screening", "is_risky", "hiv_status_type", "on_art", "art_start_date"]
  ],
  "anc_previous_pregnancy" => [
    "anc_previous_pregnancy",
    "anc_previous_pregnancy_id",
    ["patient_id", "consultation_id", "premature_delivery", "macrosomia", "congenital_malformation", "hypertension_disorders", "hypertension_specific", "previous_cs", "previous_cs_date", "multiple_pregnancy", "ante_post_bleeding", "stillbirth_or_neonatal_death", "fp_before_pregnancy", "fp_method", "recurrent_pregnancy_loss", "lt_25kg_term"]
  ],
  "anc_obstetrical_history" => [
    "anc_obstetrical_history",
    "anc_obstetrical_history_id",
    ["patient_id", "consultation_id", "pregnancy_number", "ante_post_bleeding", "gest_age_at_birth", "outcome", "hypertension_disorders", "birth_weight_kg", "fetuses_count", "child_alive_now", "delivery_mode", "child_death_time_months"]
  ],
  "anc_current_pregnancy" => [
    "anc_current_pregnancy",
    "anc_current_pregnancy_id",
    ["patient_id", "consultation_id", "age_risk", "vaginal_bleeding"]
  ],
  "anc_lab_orders" => [
    "anc_lab_orders",
    "anc_lab_order_id",
    ["patient_id", "consultation_id", "who", "lab_test_code", "lab_test_name", "clinical_info", "request_reason", "is_billable", "non_insured_consumables", "test_requested", "invoiced", "requested_at"]
  ],
  "anc_rapid_tests" => [
    "anc_rapid_tests",
    "anc_rapid_test_id",
    ["patient_id", "consultation_id", "who", "rapid_test_code", "rapid_test_name", "result_value", "result_select", "result_type", "item_code", "item", "performed_at"]
  ],
  "anc_final_diagnosis" => [
    "anc_final_diagnosis",
    "anc_final_diagnosis_id",
    ["patient_id", "consultation_id", "department", "treatment_action"]
  ],
  "anc_med_admin" => [
    "anc_med_admin",
    "anc_med_admin_id",
    ["patient_id", "consultation_id", "drug_presentation", "route", "drug_name", "practitioner_name", "administered_at", "end_at", "dosage"]
  ],
  "anc_consumables" => [
    "anc_consumables",
    "anc_consumable_id",
    ["patient_id", "consultation_id", "who", "item_code", "stock_qty", "name_desc", "qty", "uom", "inv_date", "invoiced", "dispensed", "comment", "patient_code", "company"]
  ],
  "anc_followup" => [
    "anc_followup",
    "anc_followup_id",
    ["patient_id", "consultation_id", "visit_type", "health_concern_details", "visit_label", "followup_date", "rendezvous", "practitioner", "practitioner_name", "consultation_type", "is_risky"]
  ],
  "anc_ultrasound" => [
    "anc_ultrasound",
    "anc_ultrasound_id",
    ["patient_id", "consultation_id", "lmp", "edd", "pregnancy_weeks", "ultrasound", "ultrasound_results", "preg_location", "fhr_present", "fhr_value", "fetuses_count", "fetal_presentation", "placental_location", "estimated_fetal_weight", "crown_rump_length", "afi_cm", "est_gest_age", "ultrasound_edd"]
  ],
  "anc_vitals" => [
    "anc_vitals",
    "anc_vitals_id",
    ["patient_id", "consultation_id", "temperature", "height_cm", "weight_kg", "bmi", "bmi_status", "muac_cm", "rr", "hr", "bp", "bp_status", "fundal_height_cm", "fetal_presentation", "fetal_heartbeat_bpm", "fetal_movement"]
  ],
  "anc_lab_panel" => [
    "anc_lab_panel",
    "anc_lab_panel_id",
    ["patient_id", "consultation_id", "glucosuria", "albuminuria", "hiv_mother", "rpr_mother", "hepatitis_b", "rbc", "ecbu", "gs_rhesus", "hemoglobin", "malaria", "hiv_father", "rpr_father", "hepatitis_c", "wbc", "glycemia", "platelets", "additional_info"]
  ],
  "anc_prevention_education" => [
    "anc_prevention_education",
    "anc_prevention_education_id",
    ["patient_id", "consultation_id", "iron_folic", "mebendazole", "uti_treatment", "mms", "calcium", "mosquito_net", "visit_completed", "edu_family_planning", "edu_ppfp", "edu_malaria_prevention", "edu_hiv_prevention", "edu_nutrition", "edu_birth_preparedness", "edu_anc_calendar", "edu_preg_complications", "edu_danger_signs", "edu_mental_health", "edu_avoid_violence", "edu_avoid_tobacco_alcohol_meds", "edu_caffeine", "edu_hygiene", "vital_signs_fetched"]
  ],
  "anc_vaccinations" => [
    "anc_vaccinations",
    "anc_vaccination_id",
    ["patient_id", "consultation_id", "taken_on", "vaccine", "dosage", "next_appointment", "patient_code", "practitioner", "practitioner_name", "dispensed", "invoiced", "company"]
  ],
  "anc_discharge" => [
    "anc_discharge",
    "anc_discharge_id",
    ["patient_id", "status", "discharge_date", "service", "clinical_summary"]
  ]
];

function ok($data)
{
  echo json_encode(["status" => "success", "data" => $data]);
  exit;
}
function err($msg, $code = 400)
{
  http_response_code($code);
  echo json_encode(["status" => "error", "message" => $msg]);
  exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$resource = $_GET['resource'] ?? ($_POST['resource'] ?? '');
if (!$action || !$resource || !isset($resources[$resource])) err("Invalid action or resource");

list($table, $pk, $columns) = $resources[$resource];

if ($action === 'list') {
  $patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
  if ($patient_id <= 0) {
    // Return empty list silently; UI will show friendly warnings when no patient is selected
    ok([]);
  }
  $sql = "SELECT * FROM `$table` WHERE patient_id = :pid";
  $params = [":pid" => $patient_id];
  if (isset($_GET['consultation_id']) && $_GET['consultation_id'] !== '') {
    $sql .= " AND consultation_id = :cid";
    $params[":cid"] = (int)$_GET['consultation_id'];
  }
  if (isset($_GET['who'])) {
    $sql .= " AND who = :who";
    $params[":who"] = $_GET['who'];
  }
  $sql .= " ORDER BY $pk DESC";
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  ok($stmt->fetchAll());
} elseif ($action === 'get') {
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if ($id <= 0) err("id required");
  $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE `$pk` = ?");
  $stmt->execute([$id]);
  ok($stmt->fetch());
} elseif ($action === 'delete') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  error_log("ANC API DELETE: resource=$resource, id=$id, table=$table, pk=$pk");
  if ($id <= 0) err("id required");
  $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$pk` = ?");
  $stmt->execute([$id]);
  error_log("ANC API DELETE SUCCESS: deleted id=$id from $table");
  ok(["deleted" => $id]);
} elseif ($action === 'save') {
  // Accept JSON or form-data
  $raw = file_get_contents('php://input');
  $payload = [];
  if ($raw) {
    $j = json_decode($raw, true);
    if (is_array($j)) $payload = $j;
  }
  if (!$payload) $payload = $_POST;

  $data = $payload['data'] ?? $payload;
  if (!is_array($data)) err("No data provided");

  // filter columns
  $filtered = [];
  foreach ($columns as $col) {
    if (array_key_exists($col, $data)) {
      $filtered[$col] = $data[$col];
    }
  }

  // Normalize empty strings to NULL for DB columns that accept NULL (prevents ENUM '' errors)
  foreach ($filtered as $k => $v) {
    if ($v === '' || $v === '... Select ...') {
      $filtered[$k] = null;
    }
  }

  // Set safe defaults when omitted (only if the column exists for this resource)
  if (in_array('accompanied_by_partner', $columns, true) && !isset($filtered['accompanied_by_partner'])) {
    $filtered['accompanied_by_partner'] = 0;
  }
  if (in_array('invoiced', $columns, true) && !isset($filtered['invoiced'])) {
    $filtered['invoiced'] = 0;
  }
  if (in_array('abortions', $columns, true) && !isset($filtered['abortions'])) {
    $filtered['abortions'] = 0;
  }

  $id = isset($data[$pk]) ? (int)$data[$pk] : 0;
  if ($id > 0) {
    // UPDATE
    if (!$filtered) err("Nothing to update");
    $set = [];
    foreach ($filtered as $c => $v) {
      $set[] = "`$c` = :$c";
    }
    $sql = "UPDATE `$table` SET " . implode(",", $set) . " WHERE `$pk` = :id";
    try {
      $stmt = $pdo->prepare($sql);
      $filtered['id'] = $id;
      $stmt->execute($filtered);
    } catch (PDOException $e) {
      err("DB update failed: " . $e->getMessage());
    }
    /* 16 Nov 2026: ANC vitals are also written to vital_sign, so the visit shows in the hospital-wide vital history */
    if ($resource === 'anc_vitals') {
      require_once __DIR__ . '/../../app/models/VitalSignMirror.php';
      VitalSignMirror::fromAnc($pdo, $id);
    }
    ok(["updated" => $id]);
  } else {
    // INSERT
    error_log("ANC API INSERT: resource=$resource, filtered=" . json_encode($filtered));
    if (!isset($filtered['patient_id'])) err("patient_id required");
    // Validate required fields for each resource
    $validationErrors = [];

    if ($resource === 'anc_patient_details') {
      $required = ['visit_date' => 'Visit Date', 'gravida' => 'Gravida', 'lmp_date' => 'LMP Date', 'edd_date' => 'EDD Date'];
      foreach ($required as $field => $label) {
        if (!isset($filtered[$field]) || $filtered[$field] === null || $filtered[$field] === '') {
          $validationErrors[] = $label;
        }
      }
      // Cast numeric fields
      $filtered['patient_id'] = (int)$filtered['patient_id'];
      if (isset($filtered['gravida'])) $filtered['gravida'] = (int)$filtered['gravida'];
      if (isset($filtered['abortions'])) $filtered['abortions'] = (int)$filtered['abortions'];
      if (isset($filtered['accompanied_by_partner'])) $filtered['accompanied_by_partner'] = (int)$filtered['accompanied_by_partner'];
      if (isset($filtered['invoiced'])) $filtered['invoiced'] = (int)$filtered['invoiced'];
    }

    if ($resource === 'anc_consultation') {
      $required = ['catchment_area' => 'Catchment Area', 'visit_date' => 'Visit Date'];
      foreach ($required as $field => $label) {
        if (!isset($filtered[$field]) || $filtered[$field] === null || $filtered[$field] === '') {
          $validationErrors[] = $label;
        }
      }
    }

    if ($resource === 'anc_general_info') {
      $required = [
        'surgical_cervical_trauma' => 'Surgical history or cervical trauma',
        'kidney_history' => 'History of kidney problems',
        'taking_medicines' => 'Taking medicines',
        'diabetes_history' => 'History of Diabetes',
        'lung_disease_history' => 'Lung disease history',
        'medical_allergies' => 'Medical allergies',
        'hypertension_history' => 'History/current hypertension',
        'alcohol_use' => 'Alcohol use',
        'mental_illness' => 'Mental illness',
        'heart_disease_history' => 'History of heart disease'

      ];
      foreach ($required as $field => $label) {
        if (!isset($filtered[$field]) || $filtered[$field] === null || $filtered[$field] === '' || $filtered[$field] === '... Select ...') {
          $validationErrors[] = $label;
        }
      }

      // Special handling for fields that can be empty/optional
      $optionalFields = ['tobacco_use', 'hiv_test', 'torch_screening', 'sti_screening', 'specify_medicines', 'diabetes_medication', 'diabetes_medication_specify', 'hypertension_medication', 'hypertension_medication_specify', 'heart_disease_type', 'heart_disease_med_specify', 'allergy_spec', 'is_risky'];
      foreach ($optionalFields as $field) {
        if (!isset($filtered[$field]) || $filtered[$field] === '' || $filtered[$field] === '... Select ...') {
          $filtered[$field] = null;
        }
      }
    }

    if (!empty($validationErrors)) {
      err("Please fill in the following required fields: " . implode(', ', $validationErrors));
    }
    $fields = array_keys($filtered);
    $placeholders = array_map(fn($c) => ":$c", $fields);
    $sql = "INSERT INTO `$table` (`" . implode("`,`", $fields) . "`) VALUES (" . implode(",", $placeholders) . ")";
    try {
      $stmt = $pdo->prepare($sql);
      $stmt->execute($filtered);
      $newId = (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
      error_log("ANC API INSERT ERROR: " . $e->getMessage());
      err("DB insert failed: " . $e->getMessage());
    }
    /* 16 Nov 2026: ANC vitals are also written to vital_sign (same moment, same reading) */
    if ($resource === 'anc_vitals') {
      require_once __DIR__ . '/../../app/models/VitalSignMirror.php';
      VitalSignMirror::fromAnc($pdo, $newId);
    }
    ok(["inserted" => $newId, "pk" => $pk]);
  }
} else {
  err("Unsupported action");
}
