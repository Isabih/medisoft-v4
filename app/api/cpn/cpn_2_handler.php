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

    $client_id = isset($_GET['client_id']) ? trim((string)$_GET['client_id']) : '';
    if ($client_id === '') {
        echo json_encode([]); // no client => no rows
        exit;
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
