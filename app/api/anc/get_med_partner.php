<?php
// app/api/anc/get_med_partner.php
require_once __DIR__ . '/../../../link2.php';

$db = new Database();
$conn = $db->connect();

if (!isset($_GET['partner_id'])) {
    echo json_encode(["error" => "Missing partner_id"]);
    exit;
}

// $patient_id = (int) $_GET['patient_id'];
$partner_id = (int)$_GET['partner_id'];

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$sql = "SELECT  
            o.order_id,
            o.item,
            o.quantity,
            o.date,
            pr.description AS drug_description,
            u.fullname AS practitioner_name,
            pos.posologie AS dosage,
            pos.duration AS duration
        FROM orders o
        INNER JOIN products pr ON pr.prod_id = o.item
        LEFT JOIN posologies pos 
            ON pos.prod_id = o.item 
            AND pos.client_id = o.client_id 
            AND DATE(pos.date) = DATE(o.date)
        LEFT JOIN users u ON u.id = o.user
        WHERE o.client_id = ?
          AND o.type = 'med'
          AND o.service = 2
          AND DATE(o.date) = ?
        ORDER BY o.date DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$partner_id, $date]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rows);