<?php
// app/api/lab_results/get_rapid_tests.php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . "/../../../link2.php";

try {
	$client_id = $_GET['client_id'] ?? null;
	$date = $_GET['date'] ?? null;
	$service = $_GET['service'] ?? null;

	if (!$client_id || !$date || !$service) {
		echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
		exit;
	}

	$database = new Database();
	$db = $database->connect();

	if (!$db) {
		echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
		exit;
	}
	      //   "item": "60",
        // "quantity": 1,
        // "order_id": 310990,
        // "unityp": 1072,
        // "tot": 1072,
        // "act": "Capillary blood sugar",
        // "pos_neg_result": "1",
        // "comment": "",
        // "result_interpretation": "positive"

	$sql = "SELECT o.order_id, o.item, o.quantity, o.unityp, 
                   (o.quantity * o.unityp) as tot,
                   lr.comment as result_interpretation, lr.pos_neg_result,lr.comment,
                   a.act
            FROM orders o
            LEFT JOIN lab_results lr ON o.client_id = lr.client_id 
                AND o.item = lr.exam_id AND o.date = lr.date
            LEFT JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = :client_id 
                AND o.date = :date 
                AND o.service = :service
                AND o.type = 'laboratoire'
                AND (o.deleted IS NULL OR o.deleted = 0)
								AND lr.exam_id IN (168)
            ORDER BY o.order_id DESC";

	$stmt = $db->prepare($sql);
	$stmt->execute([
		':client_id' => $client_id,
		':date' => $date,
		':service' => $service
	]);

	$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
	echo json_encode($results);
} catch (Exception $e) {
	echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
