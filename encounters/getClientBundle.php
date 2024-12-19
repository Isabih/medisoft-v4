<?php
include '../link.php';

$apiUrl = "http://197.243.24.138:5001/clientregistry/Patient";
$stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatient('encounter')");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($results as $row) {
    echo "UPID: " . $row['upid'] . "\n";
    $identifier = $row['upid'];
}
// $identifier = "241127-0022-8799";
$username = "medisoft";
$password = "medisoft@hie2024";

$urlWithQuery = $apiUrl . "?identifier=" . urlencode($identifier);

$ch = curl_init($urlWithQuery);

curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPGET => true,
  CURLOPT_HTTPHEADER => [
    'Content-Type: application/json',
    'Accept: application/json'
  ],
  CURLOPT_USERPWD => "$username:$password",
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

header('Content-Type: application/json');

if ($httpCode == 200) {
  // echo $response;
  $data = json_decode($response, true);
  $bundleId = $data['id'];
  $patientId = $data['entry'][0]['resource']['id'];
  $date = date('Y-m-d');
  $type = "patient";
  $query = "SELECT client_id FROM upids WHERE upid ='$patientId' ";
  $client = mysqli_query($link, $query);
  $client_id = mysqli_fetch_array($client);
  $clie=$client_id['client_id'];
  $status = 2;
  try {
    $result = mysqli_query($link, "SELECT COUNT(upid) AS count FROM encounters WHERE upid = '$patientId' AND date='$date' AND type='$type'");
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] == 0) {
      $sql = "INSERT INTO encounters (encount_id, type, upid, client_id, date, rhie_status) VALUES (:bundle_id, :type_nm, :id, :cid, :last_updated, :status)";
      $stmt = $dbh->prepare($sql);

      $stmt->bindParam(':id', $patientId);
      $stmt->bindParam(':bundle_id', $bundleId);
      $stmt->bindParam(':last_updated', $date);
      $stmt->bindParam(':type_nm', $type);
      $stmt->bindParam(':cid', $clie);
      $stmt->bindParam(':status', $status);
      $stmt->execute();

      echo json_encode([
        'success' => true,
        'message' => 'Patient ID inserted successfully!',
        'inserted_id' => $patientId
      ]);
    }
  } catch (PDOException $e) {
    echo json_encode([
      'success' => false,
      'message' => 'Database error: ' . $e->getMessage()
    ]);
  }
} else {
  // If there was an error, return an error message in JSON format
  echo json_encode([
    'error' => true,
    'http_code' => $httpCode,
    'message' => 'Failed to retrieve the data.',
    'response' => $response
  ]);
}
