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

echo json_encode(["status" => "success"]);
exit;
