<?php
require __DIR__ . '/../link2.php';
header('Content-Type: application/json');

try {
  $patient_id = intval($_GET['patient_id'] ?? 0);
  if (!$patient_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing patient_id']);
    exit;
  }

  $db = (new Database())->connect();

  $stmt = $db->prepare("SELECT 
      id, 
      names AS newborn_names,
      CASE sex WHEN 1 THEN 'Female' WHEN 2 THEN 'Male' ELSE 'Unknown' END AS newborn_sex,
      CASE state_newborn WHEN 1 THEN 'Alive' WHEN 2 THEN 'Stillborn' ELSE '' END AS newborn_state,
      height AS newborn_height_cm,
      weight AS newborn_weight_kg
    FROM newborn_details 
    WHERE patient_id = ? 
    ORDER BY id ASC");

  $stmt->execute([$patient_id]);
  $newborns = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode(['status' => 'success', 'data' => $newborns]);
} catch (Exception $e) {
  echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
