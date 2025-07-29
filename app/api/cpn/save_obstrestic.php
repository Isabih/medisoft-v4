<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

$database = new Database();
$dbh = $database->connect();

try {
    $rawData = file_get_contents("php://input");
    $postData = json_decode($rawData, true);

    if (!$postData || !isset($postData['client_id'])) {
        throw new Exception("Invalid or missing client_id.");
    }

    $clientId = $postData['client_id'];
    $today = date('Y-m-d');

    // Check if client already exists for today
    $checkStmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id AND created_at = :today LIMIT 1");
    $checkStmt->execute([':client_id' => $clientId, ':today' => $today]);
    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Prepare update only for fields that are changed
        $updateParts = [];
        $updateValues = [':client_id' => $clientId, ':today' => $today];
        $hasChanges = false;

        foreach ($postData as $key => $value) {
            if ($key === 'client_id') continue;

            $value = ($value === '') ? null : $value;

            if (!array_key_exists($key, $existing) || $existing[$key] != $value) {
                $updateParts[] = "`$key` = :$key";
                $updateValues[":$key"] = $value;
                $hasChanges = true;
            }
        }

        // If any field was changed, update within updated_at timestamp
        if ($hasChanges) {
            $updateParts[] = "`updated_at` = :updated_at";
            $updateValues[':updated_at'] = $today;

            $sql = "UPDATE cpns SET " . implode(', ', $updateParts) . " WHERE client_id = :client_id AND created_at = :today";
            $stmt = $dbh->prepare($sql);
            $stmt->execute($updateValues);

            echo json_encode(['success' => true, 'message' => '✅ Data updated.', 'data' => $postData]);
        } else {
            echo json_encode(['success' => true, 'message' => 'ℹ️ No changes detected.', 'data' => $postData]);
        }

    } else {
        // New insert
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

        echo json_encode(['success' => true, 'message' => '✅ Data inserted.', 'data' => $postData]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
}
