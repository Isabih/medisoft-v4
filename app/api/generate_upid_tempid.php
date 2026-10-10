<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php'; // Adjust as needed
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed
$database = new Database();
$pdo = $database->connect();

function formatNumber($num)
{
  return str_pad((int)$num, 4, "0", STR_PAD_LEFT);
}

// Step 1: Get Next Patient ID
$stmt = $pdo->query("SELECT MAX(patient_id) AS last_id FROM patients");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$lastId = $row['last_id'] ?? 0;
$nextId = $lastId + 1;
$idPart = formatNumber($nextId); // e.g., 0012

// Step 2: Generate 4-digit random number
$tpRandom = rand(1000, 9999);

// Step 3: Get FOSA
$fosaStmt = $pdo->query("SELECT fosaid, offline FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid = formatNumber($fosaRow['fosaid'] ?? 0); // e.g., 0442
$online = $fosaRow['offline'];

// Step 4: Combine into TP format (ensure it's always 16 characters)
$temp = "TP-$idPart-$fosaid-$tpRandom"; // e.g., TP-0012-4928
// (length: 3 + 1 + 4 + 1 + 4 = 13 + dashes = 15 → optionally pad, or accept 15 if strict 16 not needed)
$fosaid_raw = isset($fosaRow['fosaid']) ? $fosaRow['fosaid'] : '';
$fosaid = formatNumber($fosaid_raw);

// Check if FOSAID is missing or zero (invalid)
if (empty($fosaid_raw) || $fosaid === "0000") {
    echo json_encode([
        "success" => false,
        "message" => "FOSAID is missing or zero! Please check your address table."
    ]);
    exit;
}

$online = $fosaRow['offline'];


// Step 4: Combine into TP format (ensure it's always 16 characters)
$temp = "TP-$idPart-$fosaid-$tpRandom"; // e.g., TP-0012-4928
// (length: 3 + 1 + 4 + 1 + 4 = 13 + dashes = 15 → optionally pad, or accept 15 if strict 16 not needed)

// Step 5: Online vs Offline logic
if ($online == 1) {
  // ✅ Offline: Generate UPID locally
  $mmdd = date("md");

  do {
    $random = rand(1000, 9999);
    $upid = "UP-$mmdd-$fosaid-$random";
    $check = $pdo->prepare("SELECT COUNT(*) FROM upids WHERE upid = ?");
    $check->execute([$upid]);
    $exists = $check->fetchColumn();
  } while ($exists > 0);

  // Save both UPID and TP
  $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, 0, 9)");
  $insert->execute([$upid, "TEMPID", $temp]);

  echo json_encode([
    "success" => true,
    "tempid" => $temp,
    "upid" => $upid
  ]);
  exit;
} else {
  // ✅ Online: Get UPID from HIE API

  $data = json_encode([
    "documentType" => "TEMPID",
    "documentNumber" => $temp,
    "fosaid" => $fosaid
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
    if ($res['status'] === 'ok') {
      $upid = htmlspecialchars($res['data']['upi']);

      $insert = $pdo->prepare("INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, 0, 1)");
      $insert->execute([$upid, "TEMPID", $temp]);

      echo json_encode([
        "success" => true,
        "tempid" => $temp,
        "upid" => $upid
      ]);
      exit;
    } else {
      echo json_encode(["success" => false, "message" => "UPID not found."]);
    }
  } else {
    echo json_encode(["success" => false, "message" => "API Error $httpCode"]);
  }
}
