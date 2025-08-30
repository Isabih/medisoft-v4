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
    echo json_encode(['error' => true, 'message' => 'Database bootstrap failed.']);
    exit;
}

try {
    $database = new Database();
    $dbh = $database->connect();
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($method === 'GET') {
        $clientId = $_GET['client_id'] ?? '';

        if ($clientId) {
            $stmt = $dbh->prepare("SELECT created_at, contact, risk, pofa, urinary FROM cpns_2 WHERE client_id = ? AND contact IS NOT NULL ORDER BY created_at DESC");
            $stmt->execute([$clientId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'history' => $rows
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Client ID is required.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid request method.'
        ]);
    }

    $sql = "SELECT date, contact, risk, pofa, urinary
            FROM cpns_2
            WHERE client_id = :client_id
            ORDER BY date DESC";
    $stmt = $dbh->prepare($sql);
    $stmt->execute([':client_id' => $client_id]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows);
} catch (Throwable $e) {
    echo json_encode(['error' => true, 'message' => 'Database error: ' . $e->getMessage()]);
}
