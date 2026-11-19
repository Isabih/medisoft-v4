<?php
require_once __DIR__ . '/config/database.php';
$pdo = HivDatabase::pdo();
if (!$pdo) die("No DB connection");

$sql = "SELECT c.token, c.client_id, s.service, cl.beneficiary as clientName, cl.sex, cl.nida 
        FROM clientts c 
        LEFT JOIN services s ON c.service_id = s.id
        LEFT JOIN clients cl ON c.client_id = cl.client_id
        WHERE c.date = CURDATE() AND c.discharge = 0";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

print_r($rows);
