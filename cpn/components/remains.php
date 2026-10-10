<!-- from other contact file -->
<?php
include_once '../../link.php';

$client_id = $_GET['client_id'] ?? '';
$age_gestation = "";

if ($client_id && $created_at) {
  $stmt = $conn->prepare("SELECT age_gestation FROM cpns WHERE client_id = ? LIMIT 1");
  $stmt->bind_param("s", $client_id);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($row = $result->fetch_assoc()) {
    $age_gestation = $row['age_gestation'];
  }
}
?>