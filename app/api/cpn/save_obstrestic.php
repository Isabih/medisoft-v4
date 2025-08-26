<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

$database = new Database();
$dbh = $database->connect();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $clientId = $_GET['client_id'] ?? null;

        if (!$clientId) {
            echo json_encode(['success' => false, 'message' => 'Missing client_id']);
            exit;
        }

        $stmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([':client_id' => $clientId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode(
            $data
                ? ['success' => true, 'data' => $data]
                : ['success' => false, 'message' => 'No data found']
        );

    } elseif ($method === 'POST') {
    $rawData = file_get_contents("php://input");
    $postData = json_decode($rawData, true);

    if (!$postData || !isset($postData['client_id'])) {
        throw new Exception("Invalid or missing client_id.");
    }

    $clientId = $postData['client_id'];
    $today = date('Y-m-d');

    //check if there's a record for client_id with today's date
    $checkStmt = $dbh->prepare("
        SELECT id FROM cpns
        WHERE client_id = :client_id AND DATE(created_at) = :today
        LIMIT 1
    ");
    $checkStmt->execute([
        ':client_id' => $clientId,
        ':today' => $today
    ]);
    $exists = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($exists) {
        // Build UPDATE query for changed columns
        $updateParts = [];
        $params = [
            ':id' => $exists['id']
        ];
        foreach ($postData as $key => $value) {
            if ($key === 'client_id') continue;
            $updateParts[] = "`$key` = :$key";
            $params[':' . $key] = ($value === '') ? null : $value;
        }
        $updateParts[] = "`updated_at` = NOW()";

        $sql = "UPDATE cpns SET " . implode(', ', $updateParts) . " WHERE id = :id";
        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'success' => true,
            'message' => '✅ Data updated for today.',
            'data' => $postData
        ]);

    } else {
        // INSERT new row if it's a new day or first entry
        $columns = ['client_id', 'created_at'];
        $placeholders = [':client_id', 'NOW()'];
        $params = [':client_id' => $clientId];

        foreach ($postData as $key => $value) {
            if ($key === 'client_id') continue;
            $columns[] = $key;
            $placeholders[] = ':' . $key;
            $params[':' . $key] = ($value === '') ? null : $value;
        }

        $sql = "INSERT INTO cpns (" . implode(', ', $columns) . ")
                VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'success' => true,
            'message' => '✅ New data inserted for today.',
            'data' => $postData
        ]);
    }
}
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}