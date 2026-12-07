<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php'; 

$database = new Database();
$pdo = $database->connect();

function formatNumber($num) {
  return str_pad((int)$num, 4, "0", STR_PAD_LEFT);
}

// Fetch all imported clients that don't have a UPID yet
$stmt = $pdo->query("SELECT client_id, nida FROM clients WHERE client_id NOT IN (SELECT client_id FROM upids WHERE client_id > 0) AND client_id > 0");
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($clients)) {
    echo json_encode(["success" => true, "message" => "All clients already have UPIDs."]);
    exit;
}

$fosaStmt = $pdo->query("SELECT fosaid, offline FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid_raw = isset($fosaRow['fosaid']) ? $fosaRow['fosaid'] : '';
$fosaid = formatNumber($fosaid_raw);
$online = $fosaRow['offline'];

$count = 0;
foreach ($clients as $client) {
    $clientId = $client['client_id'];
    $nida = $client['nida'];
    
    // We generate a TEMPID for every client regardless, as fallback or primary
    $idPart = formatNumber($clientId);
    $tpRandom = rand(1000, 9999);
    $temp = "TP-$idPart-$fosaid-$tpRandom";
    
    if ($online == 1) {
        // Offline mode: Generate local UPID
        $mmdd = date("md");
        do {
            $random = rand(1000, 9999);
            $upid = "UP-$mmdd-$fosaid-$random";
            $check = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
            $check->execute([$upid]);
            $exists = $check->fetchColumn();
        } while ($exists > 0);
        
        $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, 9)");
        $insert->execute([$upid, "TEMPID", $temp, $clientId]);
        $count++;
    } else {
        // Online mode: Call HIE API
        $hie_url = "https://devhie.moh.gov.rw:5000";
        $username = "MRS_MEDISOFT";
        $password = "Medisoft@hie2025";
        
        $docType = (!empty($nida) && strlen($nida) == 16) ? "NID" : "TEMPID";
        $docNumber = (!empty($nida) && strlen($nida) == 16) ? $nida : $temp;
        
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
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $res = json_decode($response, true);
            if ($res['status'] === 'ok') {
                $upid = htmlspecialchars($res['data']['upi']);
                $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, ?, 1)");
                $insert->execute([$upid, $docType, $docNumber, $clientId]);
                $count++;
            } else {
                // If the NIDA lookup fails, fall back to TEMPID lookup? 
                // Medisoft instructions typically assign TEMPID if API fails for NID.
            }
        }
    }
}

echo json_encode(["success" => true, "message" => "Generated UPIDs for $count clients."]);
