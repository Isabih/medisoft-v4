<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../medisoft/link2.php';

ini_set('memory_limit', '-1');
set_time_limit(0);

$database = new Database();
$pdo = $database->connect();

function formatNumber($num) {
  return str_pad((int)$num, 4, "0", STR_PAD_LEFT);
}

$fosaStmt = $pdo->query("SELECT fosaid, offline FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid_raw = isset($fosaRow['fosaid']) ? $fosaRow['fosaid'] : '';
$fosaid = formatNumber($fosaid_raw);
$online = $fosaRow['offline'];

$jsonFile = __DIR__ . '/../data/hiv_store.json';
if (!file_exists($jsonFile)) {
    echo json_encode(["success" => false, "message" => "hiv_store.json not found."]);
    exit;
}

$db = json_decode(file_get_contents($jsonFile), true);
if (empty($db['clients'])) {
    echo json_encode(["success" => true, "message" => "No clients to process."]);
    exit;
}

$count = 0;
foreach ($db['clients'] as &$client) {
    // If client already has a UPID (starts with UP- or UPI?), skip
    // Wait, the client's nationalId might be TRACnet (0025-XXXXXX). TRACnet is considered UPI in the frontend.
    // Let's assume if it doesn't have UP-, we assign one. Or wait! Does the frontend consider TRACnet as UPI?
    // "the client number starting with ....-...... (ex: 0025-137113, 0270-494256) is TRACnet, means take it as TRACnet Number."
    // If they have TRACnet, should we generate UPID for them?
    // The user says "generate UPID (Follow medisoft instructions) for all imported clients."
    // Let's check if they already have a UPID (UP- or UPI?). Usually UPID from HIE is something else (like 119...).
    // For now, let's just generate a UPID and add a 'upid' field to the client object!
    if (!empty($client['upid'])) {
        continue; // Already generated
    }

    $nida = $client['nationalId'] ?? '';
    $clientId = preg_replace('/[^0-9]/', '', $client['id']); // e.g. HIV000001 -> 000001
    
    $idPart = formatNumber((int)$clientId);
    $tpRandom = rand(1000, 9999);
    $temp = "TP-$idPart-$fosaid-$tpRandom";
    
    $upid = "";
    if ($online == 1) {
        $mmdd = date("md");
        do {
            $random = rand(1000, 9999);
            $upid = "UP-$mmdd-$fosaid-$random";
            $check = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
            $check->execute([$upid]);
            $exists = $check->fetchColumn();
        } while ($exists > 0);
        
        $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, 9)");
        $insert->execute([$upid, "TEMPID", $temp, 0]);
        $client['upid'] = $upid;
        $count++;
    } else {
        $hie_url = "https://devhie.moh.gov.rw:5000";
        $username = "MRS_MEDISOFT";
        $password = "Medisoft@hie2025";
        
        $docType = (strlen($nida) == 16 && is_numeric($nida)) ? "NID" : ((strpos($nida, '-') !== false) ? "UPI" : "TEMPID");
        $docNumber = (!empty($nida) && $docType !== "TEMPID") ? $nida : $temp;
        
        $data = json_encode([
            "documentType" => $docType,
            "documentNumber" => $docNumber,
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
        // SSL ignore for dev
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $res = json_decode($response, true);
            if ($res['status'] === 'ok' && !empty($res['data']['upi'])) {
                $upid = htmlspecialchars($res['data']['upi']);
                $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, 1)");
                $insert->execute([$upid, $docType, $docNumber, 0]);
                $client['upid'] = $upid;
                $count++;
            } else {
                 // Fallback to local UPID if API fails
                 $mmdd = date("md");
                 do {
                     $random = rand(1000, 9999);
                     $upid = "UP-$mmdd-$fosaid-$random";
                     $check = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
                     $check->execute([$upid]);
                     $exists = $check->fetchColumn();
                 } while ($exists > 0);
                 
                 $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, 9)");
                 $insert->execute([$upid, "TEMPID", $temp, 0]);
                 $client['upid'] = $upid;
                 $count++;
            }
        } else {
             // Fallback to local UPID if API fails
             $mmdd = date("md");
             do {
                 $random = rand(1000, 9999);
                 $upid = "UP-$mmdd-$fosaid-$random";
                 $check = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
                 $check->execute([$upid]);
                 $exists = $check->fetchColumn();
             } while ($exists > 0);
             
             $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, 9)");
             $insert->execute([$upid, "TEMPID", $temp, 0]);
             $client['upid'] = $upid;
             $count++;
        }
    }
}

file_put_contents($jsonFile, json_encode($db, JSON_PRETTY_PRINT));
echo json_encode(["success" => true, "message" => "Generated UPIDs for $count clients."]);
