<?php
error_reporting(0);
include __DIR__ . '/../link.php';
require_once __DIR__ . '/../../../config/hie.php'; // Adjust as needed

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['documentNumber'])) {
  $documentNumber = $_GET['documentNumber'];
  // $result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
  // $fid = $result->fetch_assoc()['fosaid'];

  // Determine document type dynamically
  if (preg_match("/^\d{6}-\d{4}-\d{4}$/", $documentNumber)) {
    $documentType = "UPI";
  } elseif (preg_match("/^\d{16}$/", $documentNumber)) {
    $documentType = "NID";
  } else {
    echo json_encode(["error" => "Invalid document format"]);
    exit;
  }
  $result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
  $fid = $result->fetch_assoc()['fosaid'];

  $fosaid = formatNumber($fid);

  if ($documentType === "UPI") {
    $url = $hie_url . '/clientregistry/Patient?identifier=' . urlencode($documentNumber);
  } else {
    $url = $hie_url . '/api/v1/citizens/getCitizen';
    $data = [
      "documentType" => $documentType,
      "documentNumber" => $documentNumber,
      "fosaid" => $fosaid
    ];
    $data_string = json_encode($data);
  }

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
  curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");

  if ($documentType !== "UPI") {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/json',
      'Content-Length: ' . strlen($data_string)
    ]);
  }

  $response = curl_exec($ch);
  curl_close($ch);

  echo $response;
}

function formatNumber($num)
{
  $num = (int) $num;
  $numStr = (string) $num;
  if (strlen($numStr) == 1) {
    return "000" . $numStr;
  } elseif (strlen($numStr) == 2) {
    return "00" . $numStr;
  } elseif (strlen($numStr) == 3) {
    return "0" . $numStr;
  } else {
    return $numStr;
  }
}
