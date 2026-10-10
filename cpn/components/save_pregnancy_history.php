<?php
header('Content-Type: application/json');
require __DIR__ . '/../../link2.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok' => false, 'error' => 'Invalid request method']);
        exit;
    }

    $db = (new Database())->connect();

    $client_id = $_POST['client_id'] ?? '';
    if (!$client_id) {
        echo json_encode(['ok' => false, 'error' => 'Missing client_id']);
        exit;
    }

    // Define which table fields you allow
    $allowedCols = [
        'pregnancy_no',
        'baby_count',
        'gest_age',
        'delivery_mode',
        'hypertension',
        'bleeding',
        'outcome',
        'weight',
        'child_alive',
        'child_death'
    ];

    // Collect arrays from POST
    $data = [];
    foreach ($allowedCols as $col) {
        // Because HTML names are e.g. "pregnancy_no[]"
        $data[$col] = $_POST[$col] ?? [];
        if (!is_array($data[$col])) {
            echo json_encode(['ok' => false, 'error' => "Expected array for $col"]);
            exit;
        }
    }

    // Number of rows to insert
    $rowCount = count($data['pregnancy_no']);

    // Basic sanity check: all arrays same length
    foreach ($allowedCols as $col) {
        if (count($data[$col]) !== $rowCount) {
            echo json_encode(['ok' => false, 'error' => "Mismatched counts in $col"]);
            exit;
        }
    }

    $db->beginTransaction();

    // Delete existing for this client (optional, or use upsert logic)
    $del = $db->prepare("DELETE FROM pregnancy_history WHERE client_id = :cid");
    $del->execute([':cid' => $client_id]);

    // Prepare insert
    $colsList = implode(", ", array_merge(['client_id'], $allowedCols));
    $placeholders = implode(", ", array_map(fn($c) => ":" . $c, array_merge(['client_id'], $allowedCols)));
    $sql = "INSERT INTO pregnancy_history ($colsList) VALUES ($placeholders)";
    $stmt = $db->prepare($sql);

    for ($i = 0; $i < $rowCount; $i++) {
        $params = ['client_id' => $client_id];
        foreach ($allowedCols as $col) {
            $params[$col] = $data[$col][$i];
        }
        $stmt->execute($params);
    }

    $db->commit();

    echo json_encode(['ok' => true, 'rows' => $rowCount]);
} catch (Throwable $e) {
    if ($db && $db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
?>
