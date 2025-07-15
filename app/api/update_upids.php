<?php
// update_upids.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php'; 

$database = new Database();
$pdo = $database->connect();

// HIE API credentials
$hie_url = "https://devhie.moh.gov.rw:5000";
$username = "MRS_MEDISOFT";
$password = "Medisoft@hie2025";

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
            $realUpid = htmlspecialchars($res['data']['upi']);

            // Update the upid and set status=1
            $update = $pdo->prepare("UPDATE upid_patients SET upid = ?, status = 1 WHERE upid_id = ?");
            $update->execute([$realUpid, $id]);

            $successCount++;
            $results[] = [
                "id" => $id,
                "old_upid" => $row['upid'] ?? null,
                "new_upid" => $realUpid,
                "tempid" => $tempid,
                "status" => "updated"
            ];
        } else {
            $failCount++;
            $results[] = [
                "id" => $id,
                "tempid" => $tempid,
                "error" => "Real UPID not found in API response"
            ];
        }
    } else {
        $failCount++;
        $results[] = [
            "id" => $id,
            "tempid" => $tempid,
            "error" => "API request failed (HTTP $httpCode)"
        ];
    }
}

// Output summary
// echo json_encode([
//     "success" => true,
//     "total" => count($rows),
//     "updated" => $successCount,
//     "failed" => $failCount,
//     "details" => $results
// ]);