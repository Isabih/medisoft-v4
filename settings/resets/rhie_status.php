<?php 
/* Admin only - the same server-side gate as every settings/ page
   (settings/admin_guard.php): not logged in -> login, logged in but not
   admin -> no.php ("Access denied"). Must run before anything else: this
   script changes data. */
require_once __DIR__ . '/../admin_guard.php';
medisoft_require_admin();
// update rhie_status to 2 (uploaded) for all encounters that were successfully uploaded to HIE in all tables consern

require_once __DIR__ . '/../../link2.php';

if (!isset($_POST['rhie_status'])) {
  die("Invalid Request.");
}

$table = $_POST['rhie_status'];
$allowed_tables = [
  'clientts',
  'encounter_main',
  'orders',
  'encounter_patients',
  'vital_sign',

];
if (!in_array($table, $allowed_tables)) {
  die("Invalid Table Name.");
}

try {
  $db = new Database();
  $conn = $db->connect();

  if ($table === 'orders' || $table === 'vital_sign') {
    $sql = "UPDATE $table SET rhie_status = 0 WHERE rhie_status IN (1, 2)";
  } else {
    $sql = "UPDATE $table SET rhie_status = 2 WHERE rhie_status = 1";
  }
  $stmt = $conn->prepare($sql);
  $stmt->execute();

  // redirect to admin panel with success message
  header("Location: ../tables.php?update=1&rhie_status=" . urlencode($table));
} catch (PDOException $e) {
  echo "<h3 style='color:red;'>Error: " . $e->getMessage() . "</h3>";
}