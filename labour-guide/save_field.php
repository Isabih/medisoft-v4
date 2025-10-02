<?php
// save_field.php
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok'=>false,'error'=>'Invalid method']);
    exit;
  }

  $db = (new Database())->connect();

  // Whitelist allowed columns (labour care + newborn fields)
  $allowed = [
    // Labour Care Tracking
    'ruptured_membranes_date','time_of_entry','fosaid','labour_onset','active_labour_date',
    'gravida','para','live_children','abortions','stillbirths',
    'companions','pain_relief','oral_fluid','posture',
    'baseline_fhr','fhr_accdec','amniotic_fluid','fetal_position','caput','moulding',
    'pulse','respirations','systolic_bp','diastolic_bp','temperature',
    'urine_findings','urine_volume',
    'contractions_10min','contraction_duration',
    'oxytocin','medicine','iv_fluids','assessment','plan','notes',

    // Labour & Newborn Records
    'labour_date','labour_time','mode_childbirth','conducted_by','uterotonics','dose',
    'placenta_time','placenta_mode','administration_time','placenta_complete',
    'fundus_contracted','blood_loss_ml','perineum','repaired_by','complications',
    'pph_present','pph_management','pph_blood_loss_ml','pph_date','pph_time',
    'lmp_date','ga_weeks','newborn_outcome','cord_cut_time',
    'apgar_1min','apgar_5min','resuscitation','gender','weight_kg',
    'skin_to_skin','bf_within_1h','congenital_malformations',
    'discharge_date','discharge_time'
  ];

  $id         = isset($_POST['id']) ? trim($_POST['id']) : '';
  $fosaid         = isset($_POST['fosaid']) ? trim($_POST['fosaid']) : '';
  $patient_id = isset($_POST['patient_id']) ? trim($_POST['patient_id']) : '';
  $field      = isset($_POST['field']) ? trim($_POST['field']) : '';
  $value      = isset($_POST['value']) ? trim($_POST['value']) : '';

  if (!$field || !in_array($field, $allowed, true)) {
    echo json_encode(['ok'=>false,'error'=>'Invalid field']);
    exit;
  }
  if (!$patient_id) {
    echo json_encode(['ok'=>false,'error'=>'Missing patient_id']);
    exit;
  }

  // Convert empty strings to NULL for certain fields
  $nullIfEmpty = [
    'ruptured_membranes_date','time_of_entry','fosaid','active_labour_date',
    'gravida','para','live_children','abortions','stillbirths',
    'companions','pain_relief','oral_fluid',
    'labour_date','labour_time','placenta_time','administration_time',
    'pph_date','pph_time','cord_cut_time','discharge_date','discharge_time',
    'apgar_1min','apgar_5min','weight_kg'
  ];
  $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

  // 1. If we already have explicit id, just update
  if ($id !== '' && ctype_digit($id) && (int)$id > 0) {
    $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
    $stmt->execute();
    echo json_encode(['ok'=>true, 'id'=>(int)$id]);
    exit;
  }

  // 2. Otherwise, check if this patient already has a record
  $stmt = $db->prepare("SELECT id FROM labour_care_entries WHERE patient_id = :cid LIMIT 1");
  $stmt->execute([':cid' => $patient_id]);
  $existing = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($existing) {
    // Update existing row for this patient
    $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE patient_id = :cid";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':cid', $patient_id);
    $stmt->execute();
    echo json_encode(['ok'=>true, 'id'=>$existing['id']]);
    exit;
  }

  // 3. Otherwise insert a new record
  $sql = "INSERT INTO labour_care_entries (patient_id, `$field`)
          VALUES (:cid, :val)";
  $stmt = $db->prepare($sql);
  $stmt->bindValue(':cid', $patient_id);
  $stmt->bindValue(':val', $paramValue);
  $stmt->execute();

  $newId = (int)$db->lastInsertId();
  echo json_encode(['ok'=>true, 'id'=>$newId]);
  exit;

} catch (Throwable $e) {
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
  exit;
}
