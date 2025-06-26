<?php
error_reporting(0);
header("Content-Type: application/json");
include __DIR__ . '/../link2.php'; // for $link and DB connection

if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['patientID'])) {
  echo json_encode(["error" => "Missing patientID"]);
  exit;
}

$patientID = (int) $_GET['patientID'];

// 1. Get the patient's NIDA from the DB
$db = new Database();
$conn = $db->connect();

$stmt = $conn->prepare("SELECT nida FROM patients WHERE patient_id = :pid");
$stmt->execute([':pid' => $patientID]);
$nida = $stmt->fetchColumn();

if (!$nida || !preg_match("/^\d{16}$/", $nida)) {
  echo json_encode(["error" => "Invalid or missing NIDA"]);
  exit;
}

// 2. Get FOSAID
$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
$fosaid = $result ? str_pad((int) $result->fetch_assoc()['fosaid'], 4, '0', STR_PAD_LEFT) : '0000';

// 3. Prepare API call
$username = "MRS_MEDISOFT";
$password = "Medisoft@hie2025";
$hie_url = "https://devhie.moh.gov.rw:5000";
$url = $hie_url . '/api/v1/citizens/getCitizen';

$data = [
  "documentType" => "NID",
  "documentNumber" => $nida,
  "fosaid" => $fosaid
];
$data_string = json_encode($data);

// 4. Make POST request
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
  'Content-Type: application/json',
  'Content-Length: ' . strlen($data_string)
]);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (!$response || $http_code !== 200) {
  echo json_encode(["error" => "Failed to generate UPID from HIE (HTTP $http_code)"]);
  exit;
}

$json = json_decode($response, true);
if (!isset($json['upid'])) {
  echo json_encode(["error" => "UPID not found in response"]);
  exit;
}

$upid = $json['upid'];

// 5. Insert into upid_patients
try {
  $stmt = $conn->prepare("INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status)
      VALUES (:upid, 'NID', :document_number, :patient_id, 0, 1) ON DUPLICATE KEY UPDATE upid = VALUES(upid)
    ");
  $stmt->execute([
    ':upid' => $upid,
    ':document_number' => $nida,
    ':patient_id' => $patientID
  ]);

  echo json_encode([
    "success" => true,
    "upid" => $upid,
    "document_number" => $nida
  ]);
} catch (PDOException $e) {
  echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}
