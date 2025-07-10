<?php
header('Content-Type: application/json');
require_once  __DIR__ . '/../../link2.php'; // Make sure the path is correct

// Initialize PDO connection
$database = new Database();
$pdo = $database->connect();

function formatNumber($num)
{
  return str_pad((int)$num, 4, "0", STR_PAD_LEFT);
}

$datetimePart = date("ymdH"); // 12 characters
$stmt = $pdo->query("SELECT MAX(patient_id) AS last_id FROM patients");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$lastId = $row['last_id'] ?? 0;
$nextId = $lastId + 1;

$idPart = str_pad($nextId, 4, "0", STR_PAD_LEFT); // pad to 4 digits

$temp = "TP" . $datetimePart . $idPart; // 2 (TP) + 12 (datetime) + 2-4+ digits


// FOSA
$fosaStmt = $pdo->query("SELECT fosaid,offline FROM address WHERE address_id = 1");
$fosaRow = $fosaStmt->fetch(PDO::FETCH_ASSOC);
$fosaid = formatNumber($fosaRow['fosaid'] ?? 0);
$online = $fosaRow['offline'];

// API setup
if ($online == 1) {
  $upid = "UP-" . $datetimePart . $idPart; // 2 (UP) + 12 (datetime) + 2-4+ digits
  // Save to DB
  $insert = $pdo->prepare("INSERT INTO upid_patients (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, 0, 9)");
  $docType = "TEMPID";
  $insert->execute([$upid, $docType, $temp]);

  echo json_encode([
    "success" => true,
    "tempid" => $temp,
    "upid" => $upid
  ]);
  exit;
} else {


  $hie_url = "https://devhie.moh.gov.rw:5000";
  $username = "MRS_MEDISOFT";
  $password = "Medisoft@hie2025";

  $data = json_encode([
    "documentType" => "TEMPID",
    "documentNumber" => $temp,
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

      // Save to DB
      $insert = $pdo->prepare("INSERT INTO upid_patients (upid, document_type, document_number, client_id, status) VALUES (?, ?, ?, 0, 1)");
      $docType = "TEMPID";
      $insert->execute([$upid, $docType, $temp]);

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
