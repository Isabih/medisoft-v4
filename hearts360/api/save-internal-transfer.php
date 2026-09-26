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

    $date = date('Y-m-d');
    
    $stmt = $mPdo->prepare("INSERT INTO internal_transfers (client_id, to_service_id, transfer_date, transfer_reason) VALUES (?, ?, ?, ?)");
    $stmt->execute([$medisoftId, $toServiceId, $date, $reason]);

    json_response(['ok' => true, 'success' => true, 'message' => 'Internal transfer saved successfully']);
}, 'save-internal-transfer');
