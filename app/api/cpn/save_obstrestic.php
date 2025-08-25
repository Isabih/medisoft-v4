<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

$database = new Database();
$dbh = $database->connect();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // Fetch the latest data for the given client ID
        $clientId = $_GET['client_id'] ?? null;

        if (!$clientId) {
            echo json_encode(['success' => false, 'message' => 'Missing client_id']);
            exit;
        }

        $stmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([':client_id' => $clientId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No data found']);
        }
    } elseif ($method === 'POST') {
        // Handle POST request for inserting/updating data
        $rawData = file_get_contents("php://input");
        $postData = json_decode($rawData, true);

        if (!$postData || !isset($postData['client_id'])) {
            throw new Exception("Invalid or missing client_id.");
        }

        $clientId = $postData['client_id'];

        // Build the INSERT/UPDATE query for cpns dynamically
        $columns = ['client_id', 'created_at'];
        $placeholders = [':client_id', 'NOW()'];
        $updateParts = [];
        $params = [':client_id' => $clientId];

        foreach ($postData as $key => $value) {
            if ($key === 'client_id') continue;
            $columns[] = $key;
            $placeholders[] = ':' . $key;
            $params[':' . $key] = ($value === '') ? null : $value;

            $updateParts[] = "`$key` = VALUES(`$key`)";
        }

        // Always update updated_at on duplicate
        $updateParts[] = "updated_at = NOW()";

        // Insert/Update data in cpns
        $sql = "INSERT INTO cpns (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ") ON DUPLICATE KEY UPDATE " . implode(', ', $updateParts);

        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);

        // Insert data into cpns_2 with 0 values for 'value' and 'vitael_id'
        $stmt2 = $dbh->prepare("INSERT INTO cpns_2 (client_id, contact, pofa, risk, urinary, value, vitael_id, date, created_at)
            VALUES (:client_id, :contact, :pofa, :risk, :urinary, 0, 0, :date, NOW())");

        $stmt2->execute([
            ':client_id' => $clientId,
            ':contact'   => $postData['contact'] ?? null,
            ':pofa'      => $postData['pofa'] ?? null,
            ':risk'      => $postData['risk'] ?? null,
            ':urinary'   => $postData['urinary'] ?? null,
            ':date'      => date('Y-m-d') // Set current date for `date` field
        ]);

        // Check if the cpns_2 insert was successful
        if ($stmt2->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => '✅ Data inserted/updated successfully.',
                'data' => $postData
            ]);
        } else {
            throw new Exception("❌ No rows were inserted into cpns_2. Please check the data.");
        }
    } else {
        throw new Exception("Unsupported request method.");
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
}
?>
