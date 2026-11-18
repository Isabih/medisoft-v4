<?php
error_reporting(0);
include __DIR__ . '/../../link.php';
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed


if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['documentNumberUipd'])) {
  $documentNumberUipd = $_GET['documentNumberUipd'];

  // Validate UPI format
  if (!preg_match("/^\d{6}-\d{4}-\d{4}$/", $documentNumberUipd)) {
    echo json_encode(["error" => "Invalid UPI format"]);
    exit;
  }

  $url = $hie_url . '/clientregistry/Patient?identifier=' . urlencode($documentNumberUipd);

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
  curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");

  $response = curl_exec($ch);
  curl_close($ch);

  echo $response;
}
