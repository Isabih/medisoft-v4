<?php
require_once __DIR__ . '/../../link2.php';
$db = new Database();
$conn = $db->connect();

if (!isset($_GET['partner_id'])) {
    echo json_encode(["error" => "Missing partner_id"]);
    exit;
}

$partner_id = (int)$_GET['partner_id'];

$sql = "SELECT beneficiary FROM patients WHERE patient_id = ?";
$stmt = $conn->prepare($sql);
$stmt->execute([$partner_id]);
$partner = $stmt->fetch(PDO::FETCH_ASSOC);

if ($partner) {
    echo json_encode(["success" => true, "name" => $partner['beneficiary']]);
} else {
    echo json_encode(["success" => false, "name" => ""]);
}