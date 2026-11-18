<?php
// app/api/anc/get_partner_consommables.php
require_once __DIR__ . '/../../../link2.php';

$db = new Database();
$conn = $db->connect();

if (!isset($_GET['partner_id'])) {
  echo json_encode(["error" => "Missing partner_id"]);
  exit;
}

$partner_id = (int)$_GET['partner_id'];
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
          AND o.type = 'consommable' AND o.service = 2 AND o.deleted = 0
        ORDER BY o.date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$partner_id , $date]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rows);