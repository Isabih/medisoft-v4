<?php
error_reporting(0);
include __DIR__ . '/../../link.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['documentNumberUipd'])) {
  $documentNumberUipd = $_GET['documentNumberUipd'];

  // Validate UPI format
  if (!preg_match("/^\d{6}-\d{4}-\d{4}$/", $documentNumberUipd)) {
    echo json_encode(["error" => "Invalid UPI format"]);
    exit;
  }

  $username = "MRS_MEDISOFT";
  $password = "Medisoft@hie2025";
  $hie_url = "https://devhie.moh.gov.rw:5000";

  $url = $hie_url . '/clientregistry/Patient?identifier=' . urlencode($documentNumberUipd);

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
  curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");

  $response = curl_exec($ch);
  curl_close($ch);

  echo $response;
}
