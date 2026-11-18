<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../link2.php';

$database = new Database();
$pdo = $database->connect();

// Set your facility FOSAID (use the correct value for your facility, e.g. '0023') 
// select fosaid from adrress where address_id=1 and assign to $fosaid;
$fosaid = $pdo
->prepare("SELECT fosaid FROM addresses WHERE address_id = 1");
$fosaid->execute();
$fosaid = $fosaid->fetch(PDO::FETCH_ASSOC);
$fosaid = $fosaid ? $fosaid['fosaid'] : '0023';

try {
    // Get all upid_patients rows
    $stmt = $pdo->prepare("SELECT upid_id, patient_id FROM upid_patients");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $updated = 0;
    $failed = 0;
    $details = [];

    foreach ($rows as $row) {
        $upid_id = $row['upid_id'];
        $patient_id = $row['patient_id'];

        // Get the NIDA for this patient from the patients table
        $pstmt = $pdo->prepare("SELECT nida FROM patients WHERE patient_id = ?");
        $pstmt->execute([$patient_id]);
        $pdata = $pstmt->fetch(PDO::FETCH_ASSOC);

        $nida = $pdata && isset($pdata['nida']) ? trim($pdata['nida']) : '';

        // Check if NIDA is exactly 16 digits and numeric
        if (strlen($nida) === 16 && ctype_digit($nida)) {

            // Check if this NIDA is already used by another upid_id
            $checkstmt = $pdo->prepare("SELECT upid_id FROM upid_patients WHERE document_number = ? AND upid_id != ?");
            $checkstmt->execute([$nida, $upid_id]);
            if ($checkstmt->fetch()) {
                // Already used, skip
                $failed++;
                $details[] = [
                    'upid_id' => $upid_id,
                    'patient_id' => $patient_id,
                    'new_document_number' => $nida,
                    'error' => 'Duplicate NIDA, not updated'
                ];
                continue;
            }

            // Update upid_patients with new document_number and document_type
            $ustmt = $pdo->prepare("UPDATE upid_patients SET document_number = ?, document_type = 'NID', updated_at = NOW() WHERE upid_id = ?");
            if ($ustmt->execute([$nida, $upid_id])) {
                $updated++;
                $details[] = [
                    'upid_id' => $upid_id,
                    'patient_id' => $patient_id,
                    'new_document_number' => $nida,
                    'doc_type' => 'NID',
                    'status' => 'updated'
                ];
            } else {
                $failed++;
                $details[] = [
                    'upid_id' => $upid_id,
                    'patient_id' => $patient_id,
                    'error' => 'Update failed'
                ];
            }

        } else {
            // No valid NIDA, so create TEMPID
            $datepart = date("ymd"); // e.g., 250714
            $random = rand(1000, 9999);
            $tempid = "TP" . $datepart . $fosaid . $random; // e.g., TP25071400239821

            // Double-check it's unique (should be unless many updates run at same time)
            $checkstmt = $pdo->prepare("SELECT upid_id FROM upid_patients WHERE document_number = ?");
            $checkstmt->execute([$tempid]);
            if ($checkstmt->fetch()) {
                // In the rare case it's not unique, try again with another random number
                $random = rand(1000, 9999);
                $tempid = "TP" . $datepart . $fosaid . $random;
            }

            // Update upid_patients with new TEMPID and document_type TEMPID
            $ustmt = $pdo->prepare("UPDATE upid_patients SET document_number = ?, document_type = 'TEMPID', updated_at = NOW() WHERE upid_id = ?");
            if ($ustmt->execute([$tempid, $upid_id])) {
                $updated++;
                $details[] = [
                    'upid_id' => $upid_id,
                    'patient_id' => $patient_id,
                    'new_document_number' => $tempid,
                    'doc_type' => 'TEMPID',
                    'status' => 'updated'
                ];
            } else {
                $failed++;
                $details[] = [
                    'upid_id' => $upid_id,
                    'patient_id' => $patient_id,
                    'error' => 'Update failed (TEMPID)'
                ];
            }
        }
    }

    echo json_encode([
        "success" => true,
        "updated" => $updated,
        "failed" => $failed,
        "details" => $details
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Fatal error: " . $e->getMessage()
    ]);
}
