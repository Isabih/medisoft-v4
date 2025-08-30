<?php
declare(strict_types=1);

header('Content-Type: application/json');

// --- DB bootstrap (tries link2.php first, then link.php) ---
$paths = [
    __DIR__ . '/../../../link2.php',
    __DIR__ . '/../../../link.php',
];
$dbLoaded = false;
foreach ($paths as $p) {
    if (is_file($p)) { require_once $p; $dbLoaded = true; break; }
}
if (!$dbLoaded || !class_exists('Database')) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database bootstrap failed.']);
    exit;
}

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

        $dt = date('Y-m-d'); // Example date, replace with actual date logic if needed
        // Insert/Update data in cpns
        $sql = "INSERT INTO cpns (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ") ON DUPLICATE KEY UPDATE " . implode(', ', $updateParts);

        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);

        // CHECk if client_id exist update else INSERT INTO cpns_2
        $stmtCheck = $dbh->prepare("SELECT COUNT(*) FROM cpns_2 WHERE client_id = :client_id AND date = :date AND (value = 0 OR value IS NULL) AND (vitael_id = 0 OR vitael_id IS NULL)");
        $stmtCheck->execute([':client_id' => $clientId, ':date' => $dt]);
        $exists = $stmtCheck->fetchColumn() > 0;
        if ($exists) {
            // If exists, we can choose to update or skip. Here we skip.
            $stmt2 = $dbh->prepare("UPDATE cpns_2 SET contact = :contact, pofa = :pofa, risk = :risk, urinary = :urinary, created_at = NOW() WHERE client_id = :client_id AND date = :date AND (value = 0 OR value IS NULL) AND (vitael_id = 0 OR vitael_id IS NULL)");
            $stmt2->execute([
                ':client_id' => $clientId,
                ':contact'   => $postData['contact'] ?? null,
                ':pofa'      => $postData['pofa'] ?? null,
                ':risk'      => $postData['risk'] ?? null,
                ':urinary'   => $postData['urinary'] ?? null,
                ':date'      => $dt // Set current date for `date` field
            ]);
            echo json_encode([
                'success' => true,
                'message' => '✅ Data in cpns updated successfully. cpns_2 entry already exists.',
                'data' => $postData
            ]);
            exit;
        }else{

            $stmt2 = $dbh->prepare("INSERT INTO cpns_2 (client_id, contact, pofa, risk, urinary, value, vitael_id, date, created_at)
            VALUES (:client_id, :contact, :pofa, :risk, :urinary, 0, 0, :date, NOW())");

            $stmt2->execute([
                ':client_id' => $clientId,
                ':contact'   => $postData['contact'] ?? null,
                ':pofa'      => $postData['pofa'] ?? null,
                ':risk'      => $postData['risk'] ?? null,
                ':urinary'   => $postData['urinary'] ?? null,
                ':date'      => $dt // Set current date for `date` field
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
        }



    } else {
        throw new Exception("Unsupported request method.");
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
}
?>
