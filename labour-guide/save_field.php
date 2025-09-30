<?php
// save_field.php
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';
$patient_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 3;

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok'=>false,'error'=>'Invalid method']); exit;
  }

  $db = (new Database())->connect();

  // Whitelist allowed columns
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

  $nullIfEmpty = [
    'ruptured_membranes_date','time_of_entry','active_labour_date',
    'gravida','para','live_children','abortions','stillbirths',
    'companions','pain_relief','oral_fluid'
  ];
  $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

  // 1. If we already have explicit id, just update
  if ($id !== '' && ctype_digit($id) && (int)$id > 0) {
    $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
    $stmt->execute();
    echo json_encode(['ok'=>true, 'id'=>(int)$id]); exit;
  }

  // 2. Otherwise, check if this client already has a record
  $stmt = $db->prepare("SELECT id FROM labour_care_entries WHERE patient_id = :cid LIMIT 1");
  $stmt->execute([':cid' => $patient_id]);
  $existing = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($existing) {
    // Update existing row for this client
    $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE patient_id = :cid";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':cid', $patient_id, PDO::PARAM_INT);
    $stmt->execute();
    echo json_encode(['ok'=>true, 'id'=>$existing['id']]); exit;
  }

  // 3. Otherwise insert a new one (first time for this client)
  $fallbackPatientName = ($field === 'patient_name') ? $paramValue : '';

  $sql = "INSERT INTO labour_care_entries (patient_id, patient_name, `$field`)
          VALUES (:cid, :pname, :val)";
  $stmt = $db->prepare($sql);
  $stmt->bindValue(':cid', $patient_id, PDO::PARAM_INT);
  $stmt->bindValue(':pname', $fallbackPatientName);
  $stmt->bindValue(':val', $paramValue);
  $stmt->execute();

  $newId = (int)$db->lastInsertId();
  echo json_encode(['ok'=>true, 'id'=>$newId]); exit;

} catch (Throwable $e) {
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]); exit;
}
