<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

$database = new Database();
$dbh = $database->connect();

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $today = date('Y-m-d');

    if ($method === 'GET') {
        $clientId = $_GET['client_id'] ?? null;
        $date = $_GET['date'] ?? $today;

        if (!$clientId) {
            throw new Exception("Missing client_id in GET.");
        }

        $stmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id AND created_at = :date LIMIT 1");
        $stmt->execute([':client_id' => $clientId, ':date' => $date]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No data found for client_id on this date.']);
        }
    } elseif ($method === 'POST') {
        $rawData = file_get_contents("php://input");
        $postData = json_decode($rawData, true);

        if (!$postData || !isset($postData['client_id'])) {
            throw new Exception("Invalid or missing client_id.");
        }

        $clientId = $postData['client_id'];

        $checkStmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id AND created_at = :today LIMIT 1");
        $checkStmt->execute([':client_id' => $clientId, ':today' => $today]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // UPDATE
            $updateParts = [];
            $updateValues = [':client_id' => $clientId, ':today' => $today];
            $hasChanges = false;
            $cpns2Changes = [];

            foreach ($postData as $key => $value) {
                if ($key === 'client_id') continue;
                $value = ($value === '') ? null : $value;

                if (!array_key_exists($key, $existing) || $existing[$key] != $value) {
                    $updateParts[] = "`$key` = :$key";
                    $updateValues[":$key"] = $value;
                    $hasChanges = true;

                    // Track if the key is relevant to cpns_2
                    if (in_array($key, ['contact', 'pofa', 'risk', 'urinary'])) {
                        $cpns2Changes[$key] = $value;
                    }
                }
            }

            if ($hasChanges) {
                $updateParts[] = "`updated_at` = :updated_at";
                $updateValues[':updated_at'] = $today;

                $sql = "UPDATE cpns SET " . implode(', ', $updateParts) . " WHERE client_id = :client_id AND created_at = :today";
                $stmt = $dbh->prepare($sql);
                $stmt->execute($updateValues);

                // ✅ Update cpns_2 only if relevant fields changed
                if (!empty($cpns2Changes)) {
                    $setParts = [];
                    $params = [':client_id' => $clientId, ':created_at' => $today];
                    foreach ($cpns2Changes as $key => $val) {
                        $setParts[] = "`$key` = :$key";
                        $params[":$key"] = $val;
                    }

                    $sql2 = "UPDATE cpns_2 SET " . implode(', ', $setParts) . " WHERE client_id = :client_id AND created_at = :created_at";
                    $stmt2 = $dbh->prepare($sql2);
                    $stmt2->execute($params);
                }

                echo json_encode(['success' => true, 'message' => ' Data updated.', 'data' => $postData]);
            } else {
                echo json_encode(['success' => true, 'message' => 'ℹ️ No changes detected.', 'data' => $postData]);
            }

        } else {
            // INSERT into cpns
            $columns = ['client_id', 'created_at'];
            $placeholders = [':client_id', ':created_at'];
            $insertValues = [':client_id' => $clientId, ':created_at' => $today];

            foreach ($postData as $key => $value) {
                if ($key === 'client_id') continue;
                $columns[] = $key;
                $placeholders[] = ':' . $key;
                $insertValues[':' . $key] = ($value === '') ? null : $value;
            }

            $sql = "INSERT INTO cpns (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $dbh->prepare($sql);
            $stmt->execute($insertValues);

            // ✅ Also insert into cpns_2
            $stmt2 = $dbh->prepare("INSERT INTO cpns_2 (client_id, contact, pofa, risk, urinary, created_at)
                VALUES (:client_id, :contact, :pofa, :risk, :urinary, :created_at)");

            $stmt2->execute([
                ':client_id' => $clientId,
                ':contact' => $postData['contact'] ?? null,
                ':pofa' => $postData['pofa'] ?? null,
                ':risk' => $postData['risk'] ?? null,
                ':urinary' => $postData['urinary'] ?? null,
                ':created_at' => $today
            ]);

            echo json_encode(['success' => true, 'message' => 'Data inserted.', 'data' => $postData]);
        }
    } else {
        throw new Exception("Unsupported request method.");
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
}
