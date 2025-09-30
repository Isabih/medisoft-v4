<?php
// lnr_save_field.php
ini_set('display_errors', 0);
header('Content-Type: application/json');

require __DIR__ . '/../link2.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok'=>false,'error'=>'Invalid method']); exit;
  }

  $db = (new Database())->connect();

  // Whitelist fields we allow writing (matches lnr_index.php data-field attrs)
  $allowed = [
    'labour_date','labour_time','mode_childbirth','conducted_by','uterotonics','dose',
    'placenta_time','placenta_mode','administration_time','placenta_complete','fundus_contracted',
    'blood_loss_ml','perineum','repaired_by','complications',
    'pph_present','pph_management','pph_blood_loss_ml','pph_date','pph_time',
    'lmp_date','ga_weeks','newborn_outcome','cord_cut_time','apgar_1min','apgar_5min',
    'resuscitation','gender','weight_kg','skin_to_skin','bf_within_1h','congenital_malformations',
    'discharge_date','discharge_time','patient_name'
  ];

  $id    = isset($_POST['id']) ? trim($_POST['id']) : '';
  $field = isset($_POST['field']) ? trim($_POST['field']) : '';
  $value = isset($_POST['value']) ? trim($_POST['value']) : '';

  if (!$field || !in_array($field, $allowed, true)) {
    echo json_encode(['ok'=>false,'error'=>'Invalid field']); exit;
  }

  // Normalize to NULL for some fields if empty
  $nullIfEmpty = [
    'labour_date','labour_time','placenta_time','administration_time',
    'pph_date','pph_time','lmp_date','cord_cut_time','discharge_date','discharge_time',
    'blood_loss_ml','pph_blood_loss_ml','ga_weeks','apgar_1min','apgar_5min','weight_kg'
  ];
  $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

  // UPDATE existing
  if ($id !== '' && ctype_digit($id) && (int)$id > 0) {
    $sql = "UPDATE labour_newborn_records SET `$field` = :val WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode(['ok'=>true,'id'=>(int)$id,'op'=>'update']); exit;
  }

  // INSERT new (first blur)
  $fallbackName = ($field === 'patient_name') ? $paramValue : '';

  if ($field === 'patient_name') {
    $sql = "INSERT INTO labour_newborn_records (patient_name) VALUES (:patient_name)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':patient_name', $fallbackName);
  } else {
    $sql = "INSERT INTO labour_newborn_records (patient_name, `$field`) VALUES (:patient_name, :fieldval)";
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
