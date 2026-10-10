<?php
// update_upids.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php'; 
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed


$database = new Database();
$pdo = $database->connect();

// Get all offline UPIDs (status = 9)
$stmt = $pdo->prepare("SELECT upid_id, document_number FROM upid_patients WHERE status = 9");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$successCount = 0;
$failCount = 0;
$results = [];

foreach ($rows as $row) {
    $id = $row['id'];
    $tempid = $row['document_number'];

    // Prepare API request data
    $data = json_encode([
        "documentType" => "TEMPID",
        "documentNumber" => $tempid
        // "fosaid"  . missing
    ]);

    $url = $hie_url . '/api/v1/citizens/getCitizen';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($data)
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $res = json_decode($response, true);
        if (isset($res['status']) && $res['status'] === 'ok' && isset($res['data']['upi'])) {
            $real_upid = htmlspecialchars($res['data']['upi']);
            // Only update if changed
            if ($old_upid !== $real_upid) {
                $update = $pdo->prepare("UPDATE upid_patients SET upid = ?, status = 1, updated_at = NOW() WHERE upid_id = ?");
                $update->execute([$real_upid, $upid_id]);
                $updated++;
                echo "Updated upid_id $upid_id: $old_upid → $real_upid (NID: $nid)\n";
            }
        } else {
            echo "No UPID found for upid_id $upid_id (NID: $nid)\n";
        }
    } else {
        echo "API ERROR for upid_id $upid_id (NID: $nid): HTTP $httpCode\n";
    }
}

echo "\nTotal updated: $updated\n";
