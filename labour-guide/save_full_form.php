<?php
// save_entry.php  (JSON single-field autosave)
ini_set('display_errors', 0);
header('Content-Type: application/json');

require __DIR__ . '/../link2.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok'=>false,'error'=>'Invalid method']); exit;
  }

  $db = (new Database())->connect();

  // Only these columns can be edited
  $allowed = [
    'patient_id','patient_name','ruptured_membranes_date','time_of_entry','labour_onset',
    'active_labour_date','gravida','para','live_children','abortions','stillbirths',
    'companions','pain_relief','oral_fluid','posture',
    'baseline_fhr','fhr_accdec','amniotic_fluid','fetal_position','caput','moulding',
    'pulse','respirations','systolic_bp','diastolic_bp','temperature','urine_findings','urine_volume',
    'contractions_10min','contraction_duration',
    'oxytocin','medicine','iv_fluids','assessment','plan','notes'
  ];

  $id    = isset($_POST['id']) ? trim($_POST['id']) : '';
  $field = isset($_POST['field']) ? trim($_POST['field']) : '';
  $value = isset($_POST['value']) ? trim($_POST['value']) : '';

  if (!$field || !in_array($field, $allowed, true)) {
    echo json_encode(['ok'=>false,'error'=>'Invalid field']); exit;
  }

  // Convert some empty strings to NULL (dates, numbers, checkbox-like fields)
  $nullIfEmpty = [
    'ruptured_membranes_date','time_of_entry','active_labour_date',
    'gravida','para','live_children','abortions','stillbirths',
    'companions','pain_relief','oral_fluid'
  ];
  $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

  // UPDATE path
  if ($id !== '' && ctype_digit($id) && (int)$id > 0) {
    $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode(['ok'=>true,'id'=>(int)$id,'op'=>'update']); exit;
  }

  // INSERT path (first blur) — ensure NOT NULL patient_name is satisfied
  // If the very first field isn't patient_name, store empty string for patient_name.
  $fallbackName = ($field === 'patient_name') ? $paramValue : '';

  if ($field === 'patient_name') {
    $sql = "INSERT INTO labour_care_entries (patient_name) VALUES (:patient_name)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':patient_name', $fallbackName);
  } else {
    $sql = "INSERT INTO labour_care_entries (patient_name, `$field`) VALUES (:patient_name, :fieldval)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':patient_name', $fallbackName);
    $stmt->bindValue(':fieldval', $paramValue);
  }

  $stmt->execute();
  $newId = (int)$db->lastInsertId();
  echo json_encode(['ok'=>true,'id'=>$newId,'op'=>'insert']); exit;

} catch (Throwable $e) {
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]); exit;
}
?>