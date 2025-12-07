<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$db   = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;
$date       = $_GET['date'] ?? date("Y-m-d");
$service    = $_GET['service'] ?? 1;

$page       = max(1, intval($_GET['page'] ?? 1));
$limit      = max(1, intval($_GET['limit'] ?? 10));
$offset     = ($page - 1) * $limit;

if (!$patient_id) {
	echo json_encode(["status" => "error", "message" => "Missing patient_id"]);
	exit;
}

try {

	// count for pagination
	$countStmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM vital_sign 
        WHERE patient_id = ? AND date = ? AND service = ?
    ");
	$countStmt->execute([$patient_id, $date, $service]);
	$totalRows = $countStmt->fetchColumn();

	// SAFE — limit & offset inserted directly as integers
	$sql = "
        SELECT vital_id, value, date, created_at
        FROM vital_sign
        WHERE patient_id = :pid
          AND date = :date
          AND service = :service
        ORDER BY created_at DESC
        LIMIT $limit OFFSET $offset
    ";

	$stmt = $conn->prepare($sql);
	$stmt->bindValue(":pid", $patient_id, PDO::PARAM_INT);
	$stmt->bindValue(":date", $date, PDO::PARAM_STR);
	$stmt->bindValue(":service", $service, PDO::PARAM_INT);

	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	echo json_encode([
		"status" => "success",
		"data"   => $rows,
		"page"   => $page,
		"limit"  => $limit,
		"total"  => $totalRows,
		"pages"  => ceil($totalRows / $limit)
	]);
} catch (PDOException $e) {
	echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}