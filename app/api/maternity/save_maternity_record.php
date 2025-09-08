<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php';

try {
    $database = new Database();
    $dbh = $database->connect();
    if ($dbh instanceof PDO) {
        $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    $rawData  = file_get_contents('php://input');
    $postData = json_decode($rawData, true);

    if (!$postData || !isset($postData['client_id'])) {
        throw new Exception('Invalid data or missing client_id');
    }

    $clientId   = $postData['client_id'];
    $recordDate = !empty($postData['record_date']) ? $postData['record_date'] : date('Y-m-d');

    // Only allow known columns from the payload to be persisted
    $ALLOWED_COLS = ['family_planning', 'infant_feeding']; // <-- add more columns here as you add fields

    // 1) Does a row exist for this client_id + record_date?
    $stmt = $dbh->prepare(
        'SELECT 1 FROM maternal_records WHERE client_id = :client_id AND record_date = :record_date LIMIT 1'
    );
    $stmt->execute([':client_id' => $clientId, ':record_date' => $recordDate]);
    $exists = (bool) $stmt->fetchColumn();

    if ($exists) {
        // ---------- UPDATE ----------
        $updateParts  = [];
        $updateValues = [':client_id' => $clientId, ':record_date' => $recordDate];

        foreach ($postData as $key => $value) {
            // Skip keys that are not stored columns or are used for identity
            if ($key === 'client_id' || $key === 'record_date') continue;
            if (!in_array($key, $ALLOWED_COLS, true)) continue;

            $updateParts[] = "`$key` = :$key";
            $updateValues[":$key"] = ($value === '') ? null : $value;
        }

        if (!empty($updateParts)) {
            $sql = 'UPDATE maternal_records SET ' . implode(', ', $updateParts)
                 . ' WHERE client_id = :client_id AND record_date = :record_date';
            $stmt = $dbh->prepare($sql);
            $stmt->execute($updateValues);
        }

        echo json_encode([
            'success' => true,
            'message' => '✅ Data updated successfully.',
            'data'    => ['client_id' => $clientId, 'record_date' => $recordDate] + array_intersect_key($postData, array_flip($ALLOWED_COLS)),
        ]);
    } else {
        // ---------- INSERT ----------
        $columns       = ['client_id', 'record_date'];
        $placeholders  = [':client_id', ':record_date'];
        $insertValues  = [':client_id' => $clientId, ':record_date' => $recordDate];

        foreach ($postData as $key => $value) {
            if ($key === 'client_id' || $key === 'record_date') continue;
            if (!in_array($key, $ALLOWED_COLS, true)) continue;

            $columns[]      = $key;
            $placeholders[] = ':' . $key;
            $insertValues[':' . $key] = ($value === '') ? null : $value;
        }

        $sql = 'INSERT INTO maternal_records (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $dbh->prepare($sql);
        $stmt->execute($insertValues);

        echo json_encode([
            'success' => true,
            'message' => '✅ Data inserted successfully.',
            'data'    => ['client_id' => $clientId, 'record_date' => $recordDate] + array_intersect_key($postData, array_flip($ALLOWED_COLS)),
        ]);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => '❌ Error: ' . $e->getMessage()]);
}
