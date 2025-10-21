<?php
// save_field_maternity.php
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Invalid request method']);
    exit;
  }

  $db = (new Database())->connect();

  // 🔹 Allowed fields based on the maternity form
  $allowed = [
    'patient_id','mother_id','mother_name','admission_date','postnatal','anc_number',
    'facility','dob','hcp_id','age','practitioner_name','hof_id','hof_name',
    'district','sector','cell','village','area','asm',
    'lpm','gestity','edd','parity','foetus','gestational_age_weeks',
    'hiv_status_admission','hiv_status_partner','number_c_section','pregnancy_terms',
    'lastborn_dob','vaginal_discharge','number_premature','number_still_births',
    'number_abortions'
  ];

  // 🔹 Inputs
  $id         = isset($_POST['id']) ? trim($_POST['id']) : '';
  $patient_id = isset($_POST['patient_id']) ? trim($_POST['patient_id']) : '';
  $field      = isset($_POST['field']) ? trim($_POST['field']) : '';
  $value      = array_key_exists('value', $_POST) ? trim((string)$_POST['value']) : '';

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
  if ($id !== '' && ctype_digit($id) && (int)$id > 0) {

    if ($field === 'patient_id') {
      $sql = "UPDATE maternity SET patient_id = :newpid WHERE id = :id";
      $stmt = $db->prepare($sql);
      $stmt->bindValue(':newpid', $paramValue);
      $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
      $stmt->execute();
      echo json_encode(['ok' => true, 'id' => (int)$id, 'op' => 'update']);
      exit;
    }

    $sql = "UPDATE maternity SET `$field` = :val WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode(['ok' => true, 'id' => (int)$id, 'op' => 'update']);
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
      echo json_encode(['ok' => true, 'id' => (int)$existing['id'], 'op' => 'update']);
      exit;
    }

    $sql = "UPDATE maternity SET `$field` = :val WHERE patient_id = :pid";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':val', $paramValue);
    $stmt->bindValue(':pid', $patient_id);
    $stmt->execute();

    echo json_encode(['ok' => true, 'id' => (int)$existing['id'], 'op' => 'update']);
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

  $newId = (int)$db->lastInsertId();
  echo json_encode(['ok' => true, 'id' => $newId, 'op' => 'insert']);
  exit;
} catch (Throwable $e) {
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
  exit;
}
