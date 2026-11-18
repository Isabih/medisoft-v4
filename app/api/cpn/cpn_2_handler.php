<?php
declare(strict_types=1);

header('Content-Type: application/json');

// --- DB bootstrap ---
$paths = [
    __DIR__ . '/../../../link2.php',
    __DIR__ . '/../../../link.php',
];
$dbLoaded = false;
foreach ($paths as $p) {
    if (is_file($p)) { 
        require_once $p; 
        $dbLoaded = true; 
        break; 
    }
}

if (!$dbLoaded || !class_exists('Database')) {
    echo json_encode([
        'success' => false,
        'message' => 'Database bootstrap failed.'
    ]);
    exit;
}

try {
    $database = new Database();
    $dbh = $database->connect();
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ✅ Detect request method
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $clientId = $_GET['client_id'] ?? '';

        if ($clientId === '') {
            echo json_encode([
                'success' => false,
                'message' => 'Client ID is required.'
            ]);
            exit;
        }

        // ✅ Fetch only rows where fields are NOT NULL and NOT empty
        $stmt = $dbh->prepare("
            SELECT created_at, contact, risk, pofa, urinary
            FROM cpns_2
            WHERE client_id = ?
              AND contact IS NOT NULL AND TRIM(contact) <> ''
              AND risk IS NOT NULL AND TRIM(risk) <> ''
              AND pofa IS NOT NULL
              AND urinary IS NOT NULL
            ORDER BY created_at DESC
        ");
        $stmt->execute([$clientId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'history' => $rows
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid request method. Use GET.'
        ]);
    }

} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
