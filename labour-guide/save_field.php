<?php
// save_field.php
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok'=>false,'error'=>'Invalid method']); exit;
  }

  $db = (new Database())->connect();

  // Whitelist columns we allow to write (prevent SQL injection via column name)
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

  // Normalize empty strings to NULL for date/time/number-ish fields if desired
  $nullIfEmpty = [
    'ruptured_membranes_date','time_of_entry','active_labour_date',
    'gravida','para','live_children','abortions','stillbirths',
    'companions','pain_relief','oral_fluid'
  ];
  $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

  // If we already have an id, update that row
  if ($id !== '' && ctype_digit($id) && (int)$id > 0) {
    $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
    $stmt->execute();
    echo json_encode(['ok'=>true, 'id'=>(int)$id]); exit;
  }

  // Otherwise create a new row with just this one field set.
  // NOTE: patient_name is NOT NULL in many schemas; set empty to '' to satisfy NOT NULL.
  // You can adjust to make patient_name NULLABLE if preferred.
  $fallbackPatientName = ($field === 'patient_name') ? $paramValue : '';

  $columns = ['patient_name', $field];
  $placeholders = [':patient_name', ':fieldval'];

  // Avoid inserting patient_name twice if field is patient_name
  if ($field === 'patient_name') {
    $columns = ['patient_name'];
    $placeholders = [':patient_name'];
  }

  $sql = "INSERT INTO labour_care_entries (" . implode(',', $columns) . ")
          VALUES (" . implode(',', $placeholders) . ")";
  $stmt = $db->prepare($sql);

  if ($field === 'patient_name') {
    $stmt->bindValue(':patient_name', $fallbackPatientName);
  } else {
    $stmt->bindValue(':patient_name', $fallbackPatientName);
    $stmt->bindValue(':fieldval', $paramValue);
  }

  $stmt->execute();
  $newId = (int)$db->lastInsertId();
  echo json_encode(['ok'=>true, 'id'=>$newId]); exit;

} catch (Throwable $e) {
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]); exit;
}
