<?php
error_reporting(0);
require_once __DIR__ . '/../link2.php'; // DB class file
require_once __DIR__ . '/../config/hie.php'; // Adjust as needed

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['nida'])) {
  $documentNumber = $_GET['nida'];
  $patientID = $_GET['patientID'] ?? null;
  if (!$patientID || !$documentNumber) {
    echo json_encode(["error" => "Missing patient ID or NIDA"]);
    exit;
  }
  if (!preg_match("/^\d{16}$/", $documentNumber)) {
    echo json_encode(["error" => "Invalid NID format"]);
    exit;
  }
  $db = new Database();
  $conn = $db->connect();

  // select fosiad from address 
  $stmt = $conn->prepare("SELECT fosaid FROM address WHERE address_id = :id");
  $stmt->execute(['id' => 1]);
  $fid = $stmt->fetch(PDO::FETCH_ASSOC)['fosaid'] ?? null;


  $fosaid = formatNumber($fid);
  $documentType = "NID";


  $url = $hie_url . '/api/v1/citizens/getCitizen';
  $data = [
    "documentType" => $documentType,
    "documentNumber" => $documentNumber,
    "fosaid" => $fosaid
  ];
  $data_string = json_encode($data);

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
  curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
  curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
  curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Content-Length: ' . strlen($data_string)
  ]);

  $response = curl_exec($ch);
  curl_close($ch);

  // echo $response;
  $result = json_decode($response, true);

  if (!$result || !isset($result['data']['upi'])) {
    echo json_encode(["error" => "UPID not found in response"]);
    exit;
  }

  $upid = $result['data']['upi'];
  $photo = (!empty($result['data']['photo']) && is_string($result['data']['photo']))
    ? $result['data']['photo']
    : '';

  // Check if UPID already exists in the database
  $stmt = $conn->prepare("SELECT * FROM upid_patients WHERE upid = :upid");
  $stmt->execute(['upid' => $upid]);
  $existingPatient = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($existingPatient) {
    echo json_encode([
      "error" => "UPID already exists in the database",
      "upid" => $upid,
      "photo" => $photo,
      "exists" => true
    ]);
    exit;
  }

  // Optional: insert into upid_patients table
  try {
    // Check if a matching record exists
    $checkStmt = $conn->prepare(" SELECT * FROM upid_patients 
    WHERE document_number = :docNum 
       OR patient_id = :patientID 
       OR client_id = :client_id
    LIMIT 1
  ");
    $checkStmt->execute([
      ':docNum' => $documentNumber,
      ':patientID' => $patientID,
      ':client_id' => $patientID
    ]);
    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
      // Record found — update UPID only
      $updateStmt = $conn->prepare("UPDATE upid_patients 
      SET upid = :upid 
      WHERE id = :id
    ");
      $updateStmt->execute([
        ':upid' => $upid,
        ':id' => $existing['id']
      ]);
    } else {
      // No record — insert new
      $insertStmt = $conn->prepare("INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status)
      VALUES (:upid, :docType, :docNum, :patientID, :client_id, 1)
    ");
      $insertStmt->execute([
        ':upid' => $upid,
        ':docType' => $documentType,
        ':docNum' => $documentNumber,
        ':patientID' => $patientID,
        ':client_id' => $patientID
      ]);
    }

    echo json_encode(["success" => true, "upid" => $upid, "photo" => $photo]);
  } catch (PDOException $e) {
    echo json_encode(["error" => "Failed to save UPID: " . $e->getMessage()]);
    exit;
  }


  // Insert new patient with UPID
  // echo json_encode([
  //   "upid" => $upid,
  //   "fosaid" => $fosaid,
  //   "documentType" => $documentType,
  //   "documentNumber" => $documentNumber
  // ]);
}

function formatNumber($num)
{
  return str_pad((int)$num, 4, '0', STR_PAD_LEFT);
}
