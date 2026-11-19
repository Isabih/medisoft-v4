<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$db   = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;
$date       = $_GET['date'] ?? date("Y-m-d");
$service    = $_GET['service'] ?? 1;

$page       = max(1, intval($_GET['page'] ?? 1));
$limit      = max(1, intval($_GET['limit'] ?? 50)); // fetch more for safety
$offset     = ($page - 1) * $limit;

if (!$patient_id) {
	echo json_encode(["status" => "error", "message" => "Missing patient_id"]);
	exit;
}

// Define only the vitals we want
$allowedVitals = [1, 2, 3, 27, 28, 29, 20, 11, 12, 30, 5];
// bmi, height, weight, systolic, diastolic, oxygen, muac, pain, temp

try {
	// count total
	// $countStmt = $conn->prepare("
    //     SELECT COUNT(*) 
    //     FROM vital_sign 
    //     WHERE patient_id = ? AND date = ? AND service = ? AND vital_id IN (" . implode(",", $allowedVitals) . ")
    // ");
	$countStmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM vital_sign 
        WHERE patient_id = ? AND date = ? AND vital_id IN (" . implode(",", $allowedVitals) . ")
    ");
	$countStmt->execute([$patient_id, $date]);
	// $countStmt->execute([$patient_id, $date, $service]);
	$totalRows = $countStmt->fetchColumn();

	// fetch only allowed vitals
	$sql = "
        SELECT vital_id, value, date, created_at
        FROM vital_sign
        WHERE patient_id = :pid
          AND date = :date
          AND vital_id IN (" . implode(",", $allowedVitals) . ")
        ORDER BY created_at DESC
        LIMIT $limit OFFSET $offset
    ";
	// $sql = "
    //     SELECT vital_id, value, date, created_at
    //     FROM vital_sign
    //     WHERE patient_id = :pid
    //       AND date = :date
    //       AND service = :service
    //       AND vital_id IN (" . implode(",", $allowedVitals) . ")
    //     ORDER BY created_at DESC
    //     LIMIT $limit OFFSET $offset
    // ";

	$stmt = $conn->prepare($sql);
	$stmt->bindValue(":pid", $patient_id, PDO::PARAM_INT);
	$stmt->bindValue(":date", $date, PDO::PARAM_STR);
	// $stmt->bindValue(":service", $service, PDO::PARAM_INT);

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