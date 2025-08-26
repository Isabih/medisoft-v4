<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../link2.php'; // DB connection

$database = new Database();
$dbh = $database->connect();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    /* ------------------------------
       GET: Sync cpns → cpns_2 then fetch
    -------------------------------*/
    if ($method === 'GET') {
        $clientId = $_GET['client_id'] ?? '';

        if (!$clientId) {
            echo json_encode([
                'success' => false,
                'message' => 'Client ID is required.'
            ]);
            exit;
        }

        // Fetch latest record from cpns
        $stmtCpns = $dbh->prepare("
            SELECT contact, risk, pofa, urinary
            FROM cpns
            WHERE client_id = ?
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmtCpns->execute([$clientId]);
        $cpnsRow = $stmtCpns->fetch(PDO::FETCH_ASSOC);

        if ($cpnsRow) {
            // Insert or update into cpns_2
            $stmtInsert = $dbh->prepare("
                INSERT INTO cpns_2 (client_id, contact, risk, pofa, urinary, created_at)
                VALUES (:client_id, :contact, :risk, :pofa, :urinary, NOW())
                ON DUPLICATE KEY UPDATE
                    contact = VALUES(contact),
                    risk    = VALUES(risk),
                    pofa    = VALUES(pofa),
                    urinary = VALUES(urinary)
            ");
            $stmtInsert->execute([
                ':client_id' => $clientId,
                ':contact'   => $cpnsRow['contact'] ?? null,
                ':risk'      => $cpnsRow['risk'] ?? null,
                ':pofa'      => $cpnsRow['pofa'] ?? null,
                ':urinary'   => $cpnsRow['urinary'] ?? null
            ]);
        }

        // Fetch updated history from cpns_2
        $stmtCpns2 = $dbh->prepare("
            SELECT created_at, contact, risk, pofa, urinary
            FROM cpns_2
            WHERE client_id = ?
            ORDER BY created_at DESC
        ");
        $stmtCpns2->execute([$clientId]);
        $rows = $stmtCpns2->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'history' => $rows
        ]);

    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid request method.'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
