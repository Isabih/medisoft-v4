<?php
require __DIR__ . '/../api_auth_guard.php';
// lnr_save_field.php
ini_set('display_errors', 0);
header('Content-Type: application/json');

require __DIR__ . '/../link2.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Invalid method']);
    exit;
  }

  // ---- Require a real patient_id (NO DEFAULTS) ----
  // Prefer POST (hidden input on the form), fall back to GET ?client_id=... if provided.
  $rawPid = $_POST['patient_id'] ?? $_GET['client_id'] ?? null;

  if ($rawPid === null || !preg_match('/^\d+$/', (string)$rawPid)) {
    echo json_encode(['ok' => false, 'error' => 'Missing or invalid patient_id']);
    exit;
  }

  $patient_id = (int)$rawPid;
  if ($patient_id <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid patient_id']);
    exit;
  }

  $db = (new Database())->connect();

  // Whitelist fields we allow writing (matches lnr_index.php data-field attrs)
  $allowed = [
    'labour_date','labour_time','mode_childbirth','conducted_by','uterotonics','dose',
    'placenta_time','placenta_mode','administration_time','placenta_complete','fundus_contracted',
    'blood_loss_ml','perineum','repaired_by','complications','pph_present','pph_management',
    'pph_blood_loss_ml','pph_date','pph_time','lmp_date','ga_weeks','newborn_outcome',
    'cord_cut_time','apgar_1min','apgar_5min','resuscitation','gender','weight_kg',
    'skin_to_skin','bf_within_1h','congenital_malformations','discharge_date','discharge_time',
    'patient_name'
  ];

  $field = isset($_POST['field']) ? trim($_POST['field']) : '';
  $value = isset($_POST['value']) ? trim($_POST['value']) : '';

  if ($field === '' || !in_array($field, $allowed, true)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid field']);
    exit;
  }

  // Normalize to NULL for some fields if empty
  $nullIfEmpty = [
    'labour_date','labour_time','placenta_time','administration_time','pph_date','pph_time',
    'lmp_date','cord_cut_time','discharge_date','discharge_time','blood_loss_ml',
    'pph_blood_loss_ml','ga_weeks','apgar_1min','apgar_5min','weight_kg'
  ];
  $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

  // Optional patient_name override (non-empty only)
  $incomingPatientName = isset($_POST['patient_name']) ? trim($_POST['patient_name']) : '';

  // Check if a row exists for this patient_id
  $check = $db->prepare("SELECT id FROM labour_newborn_records WHERE patient_id = :pid LIMIT 1");
  $check->execute([':pid' => $patient_id]);
  $existing = $check->fetch(PDO::FETCH_ASSOC);

  if ($existing) {
    // Update the target field
    $sql = "UPDATE labour_newborn_records SET `$field` = :val WHERE patient_id = :pid";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':pid', $patient_id, PDO::PARAM_INT);
    $stmt->execute();

    // If a non-empty patient_name is provided, update it too
    if ($incomingPatientName !== '' && $field !== 'patient_name') {
      $pn = $db->prepare("UPDATE labour_newborn_records SET patient_name = :pn WHERE patient_id = :pid");
      $pn->execute([':pn' => $incomingPatientName, ':pid' => $patient_id]);
    }

    echo json_encode(['ok' => true, 'id' => (int)$existing['id'], 'op' => 'update']);
    exit;
  }

  // No existing row — insert a new one with this patient_id
  if ($field === 'patient_name') {
    $sql = "INSERT INTO labour_newborn_records (patient_id, patient_name) VALUES (:pid, :patient_name)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':pid', $patient_id, PDO::PARAM_INT);
    $stmt->bindValue(':patient_name', $paramValue);
  } else {
    $sql = "INSERT INTO labour_newborn_records (patient_id, patient_name, `$field`)
            VALUES (:pid, :patient_name, :fieldval)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':pid', $patient_id, PDO::PARAM_INT);
    $stmt->bindValue(':patient_name', $incomingPatientName !== '' ? $incomingPatientName : '');
    $stmt->bindValue(':fieldval', $paramValue);
  }

  $stmt->execute();
  $newId = (int)$db->lastInsertId();
  echo json_encode(['ok' => true, 'id' => $newId, 'op' => 'insert']);
  exit;

} catch (Throwable $e) {
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
  exit;
}
