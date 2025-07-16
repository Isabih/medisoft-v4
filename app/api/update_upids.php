<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: text/plain');
require_once __DIR__ . '/../../link2.php'; 

$database = new Database();
$pdo = $database->connect();

// HIE/NIDA API setup
$hie_url = "https://devhie.moh.gov.rw:5000";
$username = "MRS_MEDISOFT";
$password = "Medisoft@hie2025";

// Fetch all patients with document_type = 'NID'
$stmt = $pdo->prepare("SELECT upid_id, upid, document_number FROM upid_patients WHERE document_type = 'NID' AND status = 9 ");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updated = 0;

foreach ($rows as $row) {
    $upid_id = $row['upid_id'];
    $old_upid = $row['upid'];
    $nid = $row['document_number'];

    // Query the HIE/NIDA API
    $data = json_encode([
        "documentType" => "NID",
        "documentNumber" => $nid,
        "fosaid" => $fosaid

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