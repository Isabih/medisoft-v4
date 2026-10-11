<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

safe_endpoint(function (): void {
    require_method(['GET', 'POST', 'DELETE']);
    $insuranceLabel = static function (int $insuranceId): ?string {
        if ($insuranceId === 1) return 'CBHI/MUSA';
        if ($insuranceId === 2) return 'RSSB/RAMA';
        if ($insuranceId === 4) return 'MMI';
        if ($insuranceId === 3) return 'Private';
        if ($insuranceId > 0) return 'Other insurance';
        return null;
    };

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $pid = resolve_patient_id(['patient_id' => query_param('patient_id')]);
        if (!$pid) { json_error('patient_id is required', 400); }
        $pdo = db();
        $medisoftId = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id = " . (int)$pid)->fetchColumn();
        if (!$medisoftId) { json_response(['ok' => true, 'data' => []]); return; }
        
        $mPdo = null;
        try {
            $mPdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . MEDISOFT_DB, DB_USER, DB_PASS, array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));
            $mPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $e) { }
        if (!$mPdo instanceof PDO) { json_response(['ok' => true, 'data' => []]); return; }
        
        $date = date('Y-m-d');
        $time = date('Y-m-d H:i:s');
        // Today's nursing acts AND consultations for this patient (service = 0 = ordered from HEARTS360)
        $stmt = $mPdo->prepare("SELECT o.order_id, o.item as act_id, a.act as act_name, o.type, o.unityp as price, i.insurance as insurance_name
                              FROM orders o
                              LEFT JOIN acts a ON a.act_id = o.item
                              LEFT JOIN patients p ON p.patient_id = o.client_id
                              LEFT JOIN insurance i ON i.insurance_id = p.insurance_id
                              WHERE o.client_id = ? AND o.date = ? AND o.type IN ('soins', 'consultation') AND o.service = 0 AND (o.deleted IS NULL OR o.deleted = 0)
                              ORDER BY o.order_id");
        $stmt->execute([(int) $medisoftId, $date]);
        $acts = [];
        if ($stmt) {
            $acts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        json_response(['ok' => true, 'data' => $acts]);
    }


    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $orderId = (int) require_query_param('order_id');
        if ($orderId <= 0) { json_error('order_id is required', 422); }
        $ok = ncd_mark_medisoft_order_deleted($orderId);
        if (!$ok) { json_error('Failed to remove act order in Medisoft', 500); }
        json_response(['ok' => true, 'order_id' => $orderId, 'deleted' => 1]);
    }

    $body = request_json();
    $pid = resolve_patient_id($body);
    if (!$pid) { json_error('patient_id is required', 400); }
    $actId = $body['act_id'] ?? null;
    if (!$actId) { json_error('act_id is required', 400); }

    $pdo = db();
    $medisoftId = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id = " . (int)$pid)->fetchColumn();
    if (!$medisoftId) { json_error('Patient is not linked to Medisoft', 400); }

    $mPdo = null;
    try {




        $mPdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . MEDISOFT_DB, DB_USER, DB_PASS, array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));
        $mPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (Exception $e) {
        json_error('Could not connect to Medisoft DB', 500);
    }
    if (!$mPdo instanceof PDO) { json_error('Could not connect to Medisoft DB', 500); }

    // Determine insurance id from Medisoft patient record (used by tariff mapper)
    $clientRow = $mPdo->query("SELECT insurance_id FROM patients WHERE patient_id = " . (int)$medisoftId . " LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $insuranceId = (int)($clientRow['insurance_id'] ?? 0);
    $insuranceName = $insuranceLabel($insuranceId);

    // Get act prices and its type: 'soins' (nursing act) or 'consultation' - the
    // order is saved with that same type, like the Medisoft consultation module does.
    $actStmt = $mPdo->prepare("SELECT act, LOWER(TRIM(type)) AS type, ta, tb, tc, td, te, insured FROM acts WHERE act_id = ?");
    $actStmt->execute([(int) $actId]);
    $actRow = $actStmt->fetch(PDO::FETCH_ASSOC);
    if (!$actRow) { json_error('Act not found', 404); }
    $orderType = (string) $actRow['type'];
    if (!in_array($orderType, ['soins', 'consultation'], true)) { json_error('This act is not a nursing act or a consultation', 422); }

    $bill = ncd_act_billing($actRow, $insuranceId);
    $unitp = (float)$bill['unit'];
    $insured = (int)$bill['insured'];

    $date = date('Y-m-d');
    $time = date('Y-m-d H:i:s');
    $user = resolve_medisoft_user_id(db());
    if ($user <= 0) { json_error('No Medisoft session user resolved', 401); }
    $quantity = 1;
    $period = date('F-Y');

    // Ensure clientts (movement) exists for today to show up in billing
    $ct_chk = $mPdo->query("SELECT client_id FROM clientts WHERE client_id = " . (int)$medisoftId . " AND date = '" . $date . "' AND service_id = 10 LIMIT 1")->fetchColumn();
    if (!$ct_chk) {
        $mPdo->exec("INSERT INTO clientts (client_id, service_id, token, date, user_id) VALUES (" . (int)$medisoftId . ", 10, 1, '" . $date . "', " . (int)$user . ")");
    }

    // A consultation is billed once per visit day: the same consultation twice is refused.
    if ($orderType === 'consultation') {
        $dup = $mPdo->prepare("SELECT order_id FROM orders WHERE client_id = ? AND item = ? AND type = 'consultation' AND date = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1");
        $dup->execute([(int) $medisoftId, (int) $actId, $date]);
        if ($dup->fetchColumn()) { json_error('This consultation is already ordered for today', 409); }
    }

    $stmt = $mPdo->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, service, period, time, date, status, insured, user, discharge, done) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, '1', ?, ?, 0, 0)");
    $stmt->execute([$medisoftId, $actId, $orderType, $quantity, $unitp, $period, $time, $date, $insured, $user]);
    $orderId = (int) $mPdo->lastInsertId();

    json_response(['ok' => true, 'message' => ($orderType === 'consultation' ? 'Consultation' : 'Act') . ' ordered successfully', 'type' => $orderType, 'act' => (string) $actRow['act'], 'price' => $unitp, 'insurance_id' => $insuranceId, 'insurance' => $insuranceName, 'order_id' => $orderId]);
}, 'sync_order');
