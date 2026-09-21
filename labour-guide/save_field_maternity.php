<?php
require __DIR__ . '/../api_auth_guard.php';
// save_field_maternity.php
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Invalid request method']);
    exit;
  }


  $db = (new Database())->connect();
  $patient_id = isset($data['patient_id']) ? trim($data['patient_id']) : '';

  // 🔹 Allowed fields based on the maternity form
  $allowed = [
    'patient_id',
    'mother_id',
    'mother_name',
    'admission_date',
    'postnatal',
    'anc_number',
    'facility',
    'dob',
    'hcp_id',
    'age',
    'practitioner_name',
    'hof_id',
    'hof_name',
    'district',
    'sector',
    'cell',
    'village',
    'area',
    'asm',
    'lmp',
    'gestity',
    'edd',
    'parity',
    'foetus',
    'gestational_age_weeks',
    'hiv_status_admission',
    'hiv_status_partner',
    'number_c_section',
    'pregnancy_terms',
    'lastborn_dob',
    'vaginal_discharge',
    'specify_discharge',
    'number_premature',
    'number_still_births',
    'number_abortions',
    'gynecological_history',
    'family_history',
    'social_history',
    'surgical_history',
    'alcohol_tobacco',
    'alcohol_tobacco_comment',
    'medical_history',
    'sti_screening',
    'hepatitis_status',
    'hbv_result',
    'any_allergy',
    'which_allergy',
    'family_planning',
    'fp_user_type',
    'which_method',
    'temperature',
    'inspection',
    'spo2',
    'other_observations',
    'respiratory_rate',
    'general_state',
    'compainion_choice',
    'prolonged_labor',
    'date_time_delivery',
    'labor_onset',
    'uterotonic_3stage',
    'placenta_delivery',
    'received_intrenvenous',
    'qualification_provider',
    'term_delivery',
    'mode_delivery',
    'post_abortion',
    'maternal_outcome',
    'delivery_location',
    'labor_augmentation',
    'indaction_labor',
    'induction_specify',
    'specify_mother_complications',
    'age_pregnancy',
    'maternal_death_cause',
    'cause_pph',
    'other_cause',
    'calibrated_drapes',
    'pph_management_given',
    'hypertensive_disorder',
    'specify_disorder',
    'proteinuria',
    'time_diagnosis',
    'noted_complications',
    'hyper_management_given',
    'quanty_blood_loss',
    'placenta_delivery_time',
    'bp_diastolic',
    'bp_systolic',
    'hyper_outcome',
    'postpartum_hemorrhage',
    'maternity_comment',
    'arv_initiated_during_labor',
    'tdf_abc_3tc_dtg',
    'arv_initiation_date',
    'rpr_result',
    'hiv_testing',
    'mothers_tracnet',
    'azt_nvp_syrup',
    'service_follow_up_notified',
    'place_postnatal_follow_up',
    'previous_pregnancy_info',
    'previous_pregnancy_pathologies',
    'history_newborn_death',
    'vih_syphilis_tests',
    'antenatal_consultations',
    'complication_newborn',
    'late_postpartum_mother',
    'specify_complication',
    'delivery_episiotomy',
    'immidiate_oxytocin',
    'tetanus_vaccination',
    'late_postpartum_newborn',
    'family_planning_method',
    'health_insurance_type',
    'insurance_specify',
    'infant_feeding_choice',
    'patient_status',
    'hospitalization_days',
    'service_follow_up_notified',
    'discharge_date',
    'clinical_summary',
    'discharging_services',
    'comment'
  ];

  // Parse raw JSON input
  $data = json_decode(file_get_contents('php://input'), true);

  $id = isset($data['id']) ? trim($data['id']) : '';
  $patient_id = isset($data['patient_id']) ? trim($data['patient_id']) : '';
  $field = isset($data['field']) ? trim($data['field']) : '';
  $value = array_key_exists('value', $data) ? trim((string) $data['value']) : '';

  // 🔹 Validate field
  if ($field === '' || !in_array($field, $allowed, true)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid field']);
    exit;
  }

  if ($patient_id === '') {
    echo json_encode(['ok' => false, 'error' => 'Missing patient ID']);
    exit;
  }

  // 🔹 Fields that can be NULL if blank
  $nullIfEmpty = [
    'admission_date',
    'dob',
    'lpm',
    'edd',
    'lastborn_dob'
  ];

  $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

  // -----------------------------------------
  // 1️⃣ If explicit record ID is provided → update by ID
  // -----------------------------------------
  if ($id !== '' && ctype_digit($id) && (int) $id > 0) {

    if ($field === 'patient_id') {
      $sql = "UPDATE maternity SET patient_id = :newpid WHERE id = :id";
      $stmt = $db->prepare($sql);
      $stmt->bindValue(':newpid', $paramValue);
      $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
      $stmt->execute();
      echo json_encode(['ok' => true, 'id' => (int) $id, 'op' => 'update']);
      exit;
    }

    $sql = "UPDATE maternity SET `$field` = :val WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode(['ok' => true, 'id' => (int) $id, 'op' => 'update']);
    exit;
  }

  // -----------------------------------------
  // 2️⃣ No ID → check if a row already exists for this patient_id
  // -----------------------------------------
  $stmt = $db->prepare("SELECT id FROM maternity WHERE patient_id = :pid LIMIT 1");
  $stmt->execute([':pid' => $patient_id]);
  $existing = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($existing) {
    // Update existing record
    if ($field === 'patient_id') {
      $sql = "UPDATE maternity SET patient_id = :newpid WHERE patient_id = :pid";
      $stmt = $db->prepare($sql);
      $stmt->bindValue(':newpid', $paramValue);
      $stmt->bindValue(':pid', $patient_id);
      $stmt->execute();
      echo json_encode(['ok' => true, 'id' => (int) $existing['id'], 'op' => 'update']);
      exit;
    }

    $sql = "UPDATE maternity SET `$field` = :val WHERE patient_id = :pid";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':pid', $patient_id);
    $stmt->execute();

    echo json_encode(['ok' => true, 'id' => (int) $existing['id'], 'op' => 'update']);
    exit;
  }

  // -----------------------------------------
  // 3️⃣ No existing row → insert new
  // -----------------------------------------
  if ($field === 'patient_id') {
    $stmt = $db->prepare("INSERT INTO maternity (patient_id) VALUES (:pid)");
    $stmt->execute([':pid' => $patient_id]);
  } else {
    $sql = "INSERT INTO maternity (patient_id, `$field`) VALUES (:pid, :val)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':pid', $patient_id);
    $stmt->bindValue(':val', $paramValue);
    $stmt->execute();
  }

  $newId = (int) $db->lastInsertId();
  echo json_encode(['ok' => true, 'id' => $newId, 'op' => 'insert']);
  exit;
} catch (Throwable $e) {
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
  exit;
}