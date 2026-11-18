<?php
session_start();
/* Admin only - the same server-side gate as every settings/ page
   (settings/admin_guard.php): not logged in -> login, logged in but not
   admin -> no.php ("Access denied"). Must run before anything else: this
   script changes data. */
require_once __DIR__ . '/../admin_guard.php';
medisoft_require_admin();
// if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == 1) {
//   die("Access Denied.");
// }

require __DIR__.'/../../link2.php';

if (!isset($_POST['table'])) {
  die("Invalid Request.");
}

$table = $_POST['table'];
$allowed_tables = [
  'clientts',
  'diag_client',
  'diag_client_s',
  'encounter_patients',
  'encounter_main',
  'evaluations',
  'evaluations_old',
  'evaluations_red',
  'evaluations_yellow',
  'hospitals',
  'lab_results',
  'ncds',
  'orders',
  'patients',
  'posologies',
  'receipts',
  'recyclebin',
  'upid_patients',
  'appointement',
  'users',
  'anc_consultation',
  'anc_current_pregnancy',
  'anc_followup',
  'anc_general_info',
  'anc_lab_panel',
  'anc_prevention_education',
  'anc_previous_pregnancy',
  'anc_ultrasound',
  'anc_vitals',
  'anc_obstetrical_history',
  'anc_vaccinations',
  'anc_patient_details',
  'encounter_main',
  'encounter_patients',
  'vital_sign'
];

if (!in_array($table, $allowed_tables)) {
  die("Unauthorized table.");
}

try {
  $db = new Database();
  $conn = $db->connect();

  if ($table === 'users') {
    $sql = "DELETE FROM users WHERE username != 'admin'";
  } else {
    $sql = "DELETE FROM $table; ALTER TABLE $table AUTO_INCREMENT = 1;";
  }

  $conn->exec($sql);
  // redirect to admin panel with success message
  header("Location: ../tables.php?success=1&table=" . urlencode($table));
} catch (PDOException $e) {
  echo "<h3 style='color:red;'>Error: " . $e->getMessage() . "</h3>";
}
