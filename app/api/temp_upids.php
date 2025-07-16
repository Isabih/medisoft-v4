<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../link2.php'; 
$database = new Database();
$pdo = $database->connect();

// HIE/NIDA API setup
$hie_url = "https://devhie.moh.gov.rw:5000";
$username = "MRS_MEDISOFT";
$password = "Medisoft@hie2025";

// Get FOSA ID
$fosaStmt = $pdo->query("SELECT fosaid FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid = str_pad((int)($fosaRow['fosaid'] ?? 0), 4, "0", STR_PAD_LEFT);

$stmt = $pdo->prepare("SELECT upid_id, upid, document_number FROM upid_patients WHERE document_type = 'TEMPID' AND status = 9 ");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$count_real = 0;
$count_generated = 0;

foreach ($rows as $row) {
    $upid_id = $row['upid_id'];
    $old_upid = $row['upid'];
    $doc_number = $row['document_number'];

    // 1. Try to get real UPID from getCitizen API
    $data = json_encode([
        "documentType" => "NID",
        "documentNumber" => $doc_number
    ]);
    $url = $hie_url . '/api/v1/citizens/getCitizen';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($data)
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $real_upid = null;
    if ($httpCode === 200) {
        $res = json_decode($response, true);
        if (isset($res['status']) && $res['status'] === 'ok' && isset($res['data']['upi'])) {
            $real_upid = htmlspecialchars($res['data']['upi']);
        }
    }

    if ($real_upid) {
        // Got from API, update
        $update = $pdo->prepare("UPDATE upid_patients SET upid = ?, status = 1, updated_at = NOW() WHERE upid_id = ?");
        $update->execute([$real_upid, $upid_id]);
        $count_real++;
        echo "Set REAL UPID for upid_id $upid_id: $old_upid → $real_upid (from API)\n";
    } else {
        
        $datePart = date('ymd'); 
        $random = rand(1000, 9999);
        $generated_upid = "{$datePart}-{$fosaid}-{$random}";
        $update = $pdo->prepare("UPDATE upid_patients SET upid = ?, status = 1, updated_at = NOW() WHERE upid_id = ?");
        $update->execute([$generated_upid, $upid_id]);
        $count_generated++;
        echo "GENERATED real-format UPID for upid_id $upid_id: $old_upid → $generated_upid\n";
    }
}

echo "\nTotal with real UPID from API: $count_real\n";
echo "Total with generated real-format UPID: $count_generated\n";