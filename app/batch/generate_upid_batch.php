<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../models/PatientUPID.php';
require_once __DIR__ . '/../controllers/UPIDController.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
$db = new Database();
$conn = $db->connect();
$model = new PatientUPID($conn);
$controller = new UPIDController($model);

$patients = $model->getPatientsWithoutUPID();

foreach ($patients as $patient) {
  $nida = $patient['nida'];
  $pid = $patient['patient_id'];

  if (!empty($nida)) {
    if (strpos($nida, '11') === 0 || strpos($nida, '12') === 0 || strpos($nida, '21') === 0 || strpos($nida, '22') === 0 ) {
      $result = $controller->generateUPID("NID", $nida, $pid);
      echo "Patient ID: $pid => " . ($result['success'] ? "UPID: " . $result['upid'] : "❌ " . $result['message']) . PHP_EOL;
    } elseif (strpos($nida, 'TP') === 0) {
      $result = $controller->generateUPID("TEMPID", $nida, $pid);
      echo "Patient ID: $pid => " . ($result['success'] ? "UPID: " . $result['upid'] : "❌ " . $result['message']) . PHP_EOL;
    }
  }
}
