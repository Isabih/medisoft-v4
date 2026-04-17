<?php
error_reporting(0);
include __DIR__ . '/../../link.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $data = json_decode(file_get_contents("php://input"), true);

  if (!isset($data['documentNumberNida']) || !preg_match("/^\d{16}$/", $data['documentNumberNida'])) {
    echo json_encode(["error" => "Invalid NID format"]);
    exit;
  }

  $documentNumberNida = $data['documentNumberNida'];
  $documentType = "NID";

  $username = "MRS_MEDISOFT";
  $password = "Medisoft@hie2025";
  $hie_url = "https://devhie.moh.gov.rw:5000";

  $url = $hie_url . '/api/v1/citizens/getCitizen';
  $payload = json_encode([
    "documentType" => $documentType,
    "documentNumberNida" => $documentNumberNida
  ]);

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
  curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
  curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
  curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

  $response = curl_exec($ch);
  curl_close($ch);

  echo $response;
}
