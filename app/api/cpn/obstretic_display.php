<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

$database = new Database();
$dbh = $database->connect();

try {
    // Validate method and input
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405); // Method Not Allowed
        echo json_encode(['success' => false, 'message' => 'Only GET method is allowed.']);
        exit;
    }

    if (!isset($_GET['client_id'])) {
        throw new Exception("Missing client_id in query.");
    }

    $clientId = $_GET['client_id'];
    $today = date('Y-m-d');

    $stmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id AND created_at = :today LIMIT 1");
    $stmt->execute([':client_id' => $clientId, ':today' => $today]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $data ?: null
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
}

// ✅ Handle cpns_2 separately (only specific fields)
// 		$stmt2 = $dbh->prepare("INSERT INTO cpns_2 (client_id, contact, pofa, risk, urinary, created_at)
// 			VALUES (:client_id, :contact, :pofa, :risk, :urinary, NOW())
// 		");

// 		$stmt2->execute([
// 			':client_id' => $clientId,
// 			':contact'   => $postData['contact'] ?? null,
// 			':pofa'      => $postData['pofa'] ?? null,
// 			':risk'      => $postData['risk'] ?? null,
// 			':urinary'   => $postData['urinary'] ?? null,
// 		]);

// 		echo json_encode([
// 			'success' => true,
// 			'message' => '✅ Data inserted/updated successfully.',
// 			'data' => $postData
// 		]);
// 	} else {
// 		throw new Exception("Unsupported request method.");
// 	}
// } catch (Exception $e) {
// 	echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
// }