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
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database bootstrap failed.']);
    exit;
}

try {
    $database = new Database();
    $dbh = $database->connect();
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // ---------- GET: return latest cpns snapshot for a client ----------
    if ($method === 'GET') {
        $clientId = $_GET['client_id'] ?? null;
        if (!$clientId) {
            echo json_encode(['success' => false, 'message' => 'Missing client_id']);
            exit;
        }

        $stmt = $dbh->prepare("SELECT * FROM cpns WHERE client_id = :client_id ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([':client_id' => $clientId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode($data ? ['success' => true, 'data' => $data]
                               : ['success' => false, 'message' => 'No data found']);
        exit;
    }

    // ---------- POST: upsert cpns (today) + upsert cpns_2 (by date) ----------
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        exit;
    }

    // Accept JSON, x-www-form-urlencoded, multipart
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $postData = [];
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $postData = json_decode($raw, true) ?: [];
    } else {
        // multipart/form-data or application/x-www-form-urlencoded
        $postData = $_POST ?: [];
        if (!$postData) {
            // fallback if php://input contains a querystring
            $raw = file_get_contents('php://input');
            if ($raw) { parse_str($raw, $postData); }
        }
    }

    if (!$postData || !isset($postData['client_id'])) {
        throw new Exception('Invalid or missing client_id.');
    }

    $clientId = trim((string)$postData['client_id']);
    // date used for cpns_2; default to today if not provided
    $dateParam = isset($postData['date']) && $postData['date'] !== ''
        ? date('Y-m-d', strtotime((string)$postData['date']))
        : date('Y-m-d');

    // Normalize booleans to 0/1
    $to01 = function($v) {
        if ($v === null || $v === '') return null;
        $truthy = ['1','true','TRUE','y','Y','yes','YES','on','ON','P']; // P as "Positive"
        return in_array((string)$v, $truthy, true) ? 1 : 0;
    };

    $contact  = $postData['contact']  ?? null;
    $risk     = $postData['risk']     ?? null;
    $pofa     = array_key_exists('pofa', $postData) ? $to01($postData['pofa']) : null;
    $urinary  = array_key_exists('urinary', $postData) ? $to01($postData['urinary']) : null;

    // Fields that belong ONLY to cpns_2, never to cpns
    $cpns2Only = ['date','contact','risk','pofa','urinary'];

    $dbh->beginTransaction();

    // 1) Upsert into cpns for "today" (exclude cpns_2-only keys)
    $today = date('Y-m-d');

    $checkCpns = $dbh->prepare("
        SELECT id FROM cpns
        WHERE client_id = :client_id AND DATE(created_at) = :today
        LIMIT 1
    ");
    $checkCpns->execute([':client_id' => $clientId, ':today' => $today]);
    $existsCpns = $checkCpns->fetch(PDO::FETCH_ASSOC);

    if ($existsCpns) {
        // UPDATE cpns dynamically from payload (excluding cpns_2-only & client_id)
        $updateParts = [];
        $params = [':id' => $existsCpns['id']];
        foreach ($postData as $key => $value) {
            if ($key === 'client_id' || in_array($key, $cpns2Only, true)) continue;
            $updateParts[] = "`$key` = :$key";
            $params[":$key"] = ($value === '') ? null : $value;
        }
        if (!empty($updateParts)) {
            $updateParts[] = "`updated_at` = NOW()";
            $sql = "UPDATE cpns SET " . implode(', ', $updateParts) . " WHERE id = :id";
            $stmt = $dbh->prepare($sql);
            $stmt->execute($params);
        }
        $cpnsMessage = '😁amakuru yahinduwe neza.';
    } else {
        // INSERT cpns from payload (excluding cpns_2-only & client_id)
        $columns = ['client_id', 'created_at'];
        $placeholders = [':client_id', 'NOW()'];
        $params = [':client_id' => $clientId];

        foreach ($postData as $key => $value) {
            if ($key === 'client_id' || in_array($key, $cpns2Only, true)) continue;
            $columns[] = $key;
            $placeholders[] = ':' . $key;
            $params[":$key"] = ($value === '') ? null : $value;
        }

        $sql = "INSERT INTO cpns (" . implode(', ', $columns) . ")
                VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);

        $cpnsMessage = '🙂‍↔️ amakuru yabitswe neza.';
    }

    // 2) Upsert into cpns_2 by (client_id, date) if any cpns_2 field provided
    $hasCpns2Payload = ($contact !== null) || ($risk !== null) || ($pofa !== null) || ($urinary !== null);
    if ($hasCpns2Payload) {
        $check2 = $dbh->prepare("
            SELECT id FROM cpns_2
            WHERE client_id = :client_id AND date = :date
            LIMIT 1
        ");
        $check2->execute([':client_id' => $clientId, ':date' => $dateParam]);
        $exists2 = $check2->fetch(PDO::FETCH_ASSOC);

        if ($exists2) {
            $sql2 = "UPDATE cpns_2 SET
                        contact = :contact,
                        risk    = :risk,
                        pofa    = :pofa,
                        urinary = :urinary
                     WHERE id = :id";
            $stmt2 = $dbh->prepare($sql2);
            $stmt2->execute([
                ':contact' => $contact,
                ':risk'    => $risk,
                ':pofa'    => $pofa,
                ':urinary' => $urinary,
                ':id'      => $exists2['id']
            ]);
        } else {
            $sql2 = "INSERT INTO cpns_2 (client_id, date, contact, risk, pofa, urinary)
                     VALUES (:client_id, :date, :contact, :risk, :pofa, :urinary)";
            $stmt2 = $dbh->prepare($sql2);
            $stmt2->execute([
                ':client_id' => $clientId,
                ':date'      => $dateParam,
                ':contact'   => $contact,
                ':risk'      => $risk,
                ':pofa'      => $pofa,
                ':urinary'   => $urinary
            ]);
        }
    }

    $dbh->commit();

    echo json_encode([
        'success' => true,
        'message' => $cpnsMessage,
        'data'    => [
            'client_id' => $clientId,
            'date'      => $dateParam,
            'contact'   => $contact,
            'risk'      => $risk,
            'pofa'      => $pofa,
            'urinary'   => $urinary
        ]
    ]);
} catch (Throwable $e) {
    if (isset($dbh) && $dbh->inTransaction()) { $dbh->rollBack(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
