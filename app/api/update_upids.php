<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php';

$database = new Database();
$pdo = $database->connect();

try {
    // Get all real UPIDs (status = 1)
    $stmt = $pdo->prepare("SELECT * FROM upids WHERE status = 1");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $updateCount = 0;
    $failCount = 0;
    $details = [];

    foreach ($rows as $row) {
        $real_upid = $row['upid'];
        $tempid = $row['document_number'];

        // --- CASE 1: document_number is TEMPID (document_type = TEMPID) ---
        $fetch_tempid = $pdo->prepare("SELECT upid_id, upid FROM upid_patients WHERE document_number = ? AND document_type = 'TEMPID'");
        $fetch_tempid->execute([$tempid]);
        $patients_tempid = $fetch_tempid->fetchAll(PDO::FETCH_ASSOC);

        foreach ($patients_tempid as $pat) {
            $old_upid = $pat['upid'];
            $upid_id = $pat['upid_id'];
            $update = $pdo->prepare("UPDATE upid_patients SET upid = ?, updated_at = NOW() WHERE upid_id = ?");
            if ($update->execute([$real_upid, $upid_id])) {
                $updateCount += $update->rowCount();
                $details[] = [
                    "upid_id" => $upid_id,
                    "old_upid" => $old_upid,
                    "new_upid" => $real_upid,
                    "match" => "TEMPID",
                    "status" => "updated"
                ];
            } else {
                $failCount++;
            }
        }

        // --- CASE 2: document_number is NIDA (document_type = NID) ---
        // Check if this tempid (the one in upids) is actually a NIDA for any patient
        $fetch_nid = $pdo->prepare("SELECT upid_id, upid FROM upid_patients WHERE document_number = ? AND document_type = 'NID'");
        $fetch_nid->execute([$tempid]);
        $patients_nid = $fetch_nid->fetchAll(PDO::FETCH_ASSOC);

        foreach ($patients_nid as $pat) {
            $old_upid = $pat['upid'];
            $upid_id = $pat['upid_id'];
            $update = $pdo->prepare("UPDATE upid_patients SET upid = ?, updated_at = NOW() WHERE upid_id = ?");
            if ($update->execute([$real_upid, $upid_id])) {
                $updateCount += $update->rowCount();
                $details[] = [
                    "upid_id" => $upid_id,
                    "old_upid" => $old_upid,
                    "new_upid" => $real_upid,
                    "match" => "NID",
                    "status" => "updated"
                ];
            } else {
                $failCount++;
            }
        }
    }

    echo json_encode([
        "success" => true,
        "updated" => $updateCount,
        "failed" => $failCount,
        "details" => $details
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Fatal error: " . $e->getMessage()
    ]);
}
