<?php
error_reporting(0);
include '../../link.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['documentNumber'])) {
  $documentNumber = $_GET['documentNumber'];

  // Determine document type dynamically
  if (preg_match("/^\d{6}-\d{4}-\d{4}$/", $documentNumber)) {
    $documentType = "UPI";
  } elseif (preg_match("/^\d{16}$/", $documentNumber)) {
    $documentType = "NID";
  } else {
    echo json_encode(["error" => "Invalid document format"]);
    exit;
  }

  $username = "MRS_MEDISOFT";
  $password = "Medisoft@hie2025";
  $hie_url = "https://devhie.moh.gov.rw:5000";

  if ($documentType === "UPI") {
    $url = $hie_url . '/clientregistry/Patient?identifier=' . urlencode($documentNumber);
  } else {
    $url = $hie_url . '/api/v1/citizens/getCitizen';
    $data = json_encode([
      "documentType" => $documentType,
      "documentNumber" => $documentNumber
    ]);
  }

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
  curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");

  if ($documentType !== "UPI") {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
  }

  $response = curl_exec($ch);
  curl_close($ch);

  echo $response;
}
