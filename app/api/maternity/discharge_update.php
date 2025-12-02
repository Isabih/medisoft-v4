<?php
require_once __DIR__ . '/../../../link2.php';

$client = $_POST["client"] ?? null;
$date   = $_POST["date"] ?? null;

if (!$client || !$date) {
    echo json_encode(["status" => "error", "message" => "Missing parameters"]);
    exit;
}

$db = (new Database())->connect();

$sql = "UPDATE clientts SET token_end = NOW() 
        WHERE client = :client AND date = :date";

$stmt = $db->prepare($sql);
$stmt->execute([
    ":client" => $client,
    ":date"   => $date
]);

echo json_encode(["status" => "success"]);
exit;
