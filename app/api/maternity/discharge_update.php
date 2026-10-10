<?php
require_once __DIR__ . '/../../../link2.php';

error_reporting(1 | 0);
ini_set('display_errors', '1');

$client = $_POST["client"] ?? NULL;
$date   = $_POST["date"] ?? date('Y-m-d');

if (!$client || !$date) {
  echo json_encode(["status" => "error", "message" => "Missing parameters", "client" => $client, "date" => $date]);
  exit;
}

$db = (new Database())->connect();

$sql = "UPDATE clientts SET token_end = now() 
  WHERE client_id = :client AND date = :date AND service_id = 5";

$stmt = $db->prepare($sql);
$stmt->execute([
  ":client" => $client,
  ":date"   => $date
]);

// Record an explicit maternity discharge marker, separate from token_end (which
// "Complete" also sets), so the maternity record locks only on a real discharge.
// Wrapped so a site that has not yet run the maternity_discharge migration still
// discharges normally (the marker is simply not written until the table exists).
try {
  if (session_status() === PHP_SESSION_NONE) session_start();
  $by = $_SESSION['user_id'] ?? null;
  $mark = $db->prepare("INSERT INTO maternity_discharge (client_id, `date`, discharged_at, discharged_by)
                        VALUES (:client, :date, now(), :by)
                        ON DUPLICATE KEY UPDATE discharged_at = now(), discharged_by = VALUES(discharged_by)");
  $mark->execute([":client" => $client, ":date" => $date, ":by" => $by]);
} catch (Throwable $e) { /* marker table not present yet; discharge via token_end still succeeded */ }

echo json_encode(["status" => "success"]);
exit;
