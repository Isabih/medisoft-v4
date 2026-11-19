<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

safe_endpoint(function (): void {
    require_method(['POST']);
    $body = request_json();
    
    $pid = resolve_patient_id($body);
    if (!$pid) { json_error('patient_id is required', 400); }
    
    $toServiceId = $body['to_service_id'] ?? null;
    if (!$toServiceId) { json_error('to_service_id is required', 400); }

    $reason = $body['transfer_reason'] ?? '';
    
    $pdo = db();
    $medisoftId = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id = " . (int)$pid)->fetchColumn();
    if (!$medisoftId) { json_error('Patient is not linked to Medisoft', 400); }

    try {




        $mPdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . MEDISOFT_DB, DB_USER, DB_PASS, array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));
        $mPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (Exception $e) {
        json_error('Could not connect to Medisoft DB', 500);
    }

    $date = clinical_date();   // the selected visit date
    $lib = __DIR__ . '/../../APIs/opd/internal_transfer_lib.php';
    if (!is_file($lib)) { json_error('Internal transfer needs APIs/opd/internal_transfer_lib.php next to the hearts360 folder', 500); }
    require_once $lib;

    /* 2 Nov 2026: same routine as every other consultation page (APIs/opd/internal_transfer.php). Before, this only
       wrote the log row, so the patient never appeared in the destination service's worklist. The sending service is
       the NCD service of Medisoft (10) unless the page says otherwise. */
    $userId = $_SESSION['user_id'] ?? null;
    $role = $_SESSION['post'] ?? '';
    if ($role !== '' && !hz_xfer_role_allowed($role)) { json_error('Your role is not allowed to transfer patients.', 403); }
    $from = $body['from_service_id'] ?? 10;
    $r = hz_xfer_run($mPdo, $medisoftId, $from, $toServiceId, $date, $reason, $userId);
    if (!$r['ok']) { json_error($r['message'], 400); }

    json_response(['ok' => true, 'success' => true, 'duplicate' => $r['duplicate'], 'message' => $r['duplicate'] ? $r['message'] : 'Internal transfer saved successfully']);
}, 'save-internal-transfer');
