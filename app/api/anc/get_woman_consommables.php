<?php
// app/api/anc/get_woman_consommables.php
require_once __DIR__ . '/../../../link2.php';

$db = new Database();
$conn = $db->connect();

if (!isset($_GET['patient_id'])) {
  echo json_encode(["error" => "Missing patient_id"]);
  exit;
}

$patient_id = (int) $_GET['patient_id'];
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');


$sql = "SELECT  
            o.order_id,
            o.item,
            o.quantity,
            o.date,
            c.name_consommable,
            o.service
        FROM orders o
        INNER JOIN consommables c ON c.id = o.item
        WHERE o.client_id = ? AND DATE(o.date) = ?
          AND o.type = 'consommable'
          AND o.service = 2 AND o.deleted = 0
        ORDER BY o.date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$patient_id , $date]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rows);