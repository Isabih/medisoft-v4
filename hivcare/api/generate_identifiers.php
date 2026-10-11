<?php
header('Content-Type: application/json');
require_once __DIR__ . '/common.php';

try {
    $pdo = hiv_pdo();
    
    // Step 1: Get FOSA ID
    $fosaid = hiv_get_facility_code();
    
    // Step 2: Get Next Patient ID
    $stmt = $pdo->query("SELECT MAX(patient_id) AS last_id FROM patients");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $lastId = $row ? (int)$row['last_id'] : 0;
    $nextId = $lastId + 1;
    $idPart = str_pad((string)$nextId, 4, "0", STR_PAD_LEFT);
    
    $yymmdd = date("ymd");
    do {
        $random = str_pad(rand(0, 9999), 4, "0", STR_PAD_LEFT);
        $tempid = "$yymmdd-$fosaid-$random";
        $upid = $tempid;
        
        // Ensure no collision in upids table
        $check = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
        $check->execute([$upid]);
        $exists = (int)$check->fetchColumn();
    } while ($exists > 0);
    
    // Step 5: Save both UPID and TP in upids table (with status 9 for offline/local)
    $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, 0, 9)");
    $insert->execute([$upid, "TEMPID", $tempid]);
    
    echo json_encode([
        "success" => true,
        "tempid" => $tempid,
        "upid" => $upid
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
