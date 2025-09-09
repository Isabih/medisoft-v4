<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

$database = new Database();
$dbh = $database->connect();

try {
    $rawData = file_get_contents("php://input");
    $postData = json_decode($rawData, true);

    if (!$postData || !isset($postData['client_id'])) {
        throw new Exception("Invalid data or missing client_id");
    }

    $clientId = $postData['client_id'];
    $today = date('Y-m-d');

    $stmt = $dbh->prepare("SELECT * FROM maternal_records WHERE client_id = :client_id AND record_date = :today LIMIT 1");
    $stmt->execute([':client_id' => $clientId, ':today' => $today]);

    if ($stmt->fetch()) {
        // UPDATE
        $updateParts = [];
        $updateValues = [':client_id' => $clientId, ':today' => $today];

        foreach ($postData as $key => $value) {
            if ($key === 'client_id') continue;
            $updateParts[] = "`$key` = :$key";
            $updateValues[":$key"] = ($value === '') ? null : $value;
        }

        if (!empty($updateParts)) {
            $sql = "UPDATE maternal_records SET " . implode(', ', $updateParts) . " WHERE client_id = :client_id AND record_date = :today";
            $stmt = $dbh->prepare($sql);
            $stmt->execute($updateValues);
        }

        echo json_encode(['success' => true, 'message' => '✅ Data updated successfully.', 'data' => $postData]);
    } else {
        // INSERT
        $columns = ['client_id', 'record_date'];
        $placeholders = [':client_id', ':record_date'];
        $insertValues = [':client_id' => $clientId, ':record_date' => $today];

        foreach ($postData as $key => $value) {
            if ($key === 'client_id') continue;
            $columns[] = $key;
            $placeholders[] = ':' . $key;
            $insertValues[':' . $key] = ($value === '') ? null : $value;
        }

        $sql = "INSERT INTO maternal_records (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $dbh->prepare($sql);
        $stmt->execute($insertValues);

        echo json_encode(['success' => true, 'message' => '✅ Data inserted successfully.', 'data' => $postData]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
}
