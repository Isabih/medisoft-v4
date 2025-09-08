<?php
ob_start();
error_reporting(0);
header('Content-Type: application/json');


require_once __DIR__ . '/../link2.php'; // DB class file

$db = new Database();
$conn = $db->connect();

$patientID = $_GET['patientID'] ?? null;
$documentNumber = $_GET['nida'] ?? null;

if (!$patientID || !$documentNumber) {
  echo json_encode(["error" => "Missing patient ID or NIDA"]);
  exit;
}

if (!preg_match("/^\d{16}$/", $documentNumber)) {
  echo json_encode(["error" => "Invalid NIDA format"]);
  exit;
}

// Get fosaid from address table
$fosaQuery = $conn->query("SELECT fosaid FROM address WHERE address_id = 1");
$fosaidRaw = $fosaQuery->fetch(PDO::FETCH_ASSOC);
if (!$fosaidRaw || !isset($fosaidRaw['fosaid'])) {
  echo json_encode(["error" => "FOSA ID not found"]);
  exit;
}

function formatNumber($num)
{
  return str_pad((int)$num, 4, '0', STR_PAD_LEFT);
}

$fosaid = formatNumber($fosaidRaw['fosaid']);
$documentType = "NID";

// HIE API config
$username = "MRS_MEDISOFT";
$password = "Medisoft@hie2025";
$hie_url = "https://devhie.moh.gov.rw:5000";

$url = $hie_url . '/api/v1/citizens/getCitizen';

$data = [
  "documentType" => $documentType,
  "documentNumber" => $documentNumber,
  "fosaid" => $fosaid
];

$data_string = json_encode($data);

// Call HIE API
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
curl_close($ch);

// Parse response
$result = json_decode($response, true);
// echo $response; // For debugging, remove in production
// if (!$result || !isset($result['citizen']['upid'])) {
//   echo json_encode(["error" => "UPID not found in response"]);
//   exit;
// }

$upid = $result['citizen']['upid'];

// Optional: insert into upid_patients table
// try {
//   $stmt = $conn->prepare("
//     INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status)
//     VALUES (:upid, :docType, :docNum, :patientID, 0, 1)
//   ");
//   $stmt->execute([
//     ':upid' => $upid,
//     ':docType' => $documentType,
//     ':docNum' => $documentNumber,
//     ':patientID' => $patientID
//   ]);
// } catch (PDOException $e) {
//   echo json_encode(["error" => "Failed to insert UPID: " . $e->getMessage()]);
//   exit;
// }

echo json_encode(["upid" => $upid,"fosaid" => $fosaid, "documentType" => $documentType, "documentNumber" => $documentNumber]);
