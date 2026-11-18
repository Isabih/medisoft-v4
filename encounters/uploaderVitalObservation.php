<?php
// Start output buffering at the top of the script
ob_start();

include __DIR__ . '/../link.php';
include __DIR__ . '/hie_credential.php';

if ($argc < 2) {
  die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "Processing Client ID: $clientID\n";

try {
  // Step 1: Get Client ID and UPID
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForObservation('encountervital',:client_id)");
  $stmt->bindParam(':client_id', $clientID, PDO::PARAM_INT);
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  if (empty($bundle)) {
    die("No data found for Client ID: $clientID\n");
  }

  $row = $bundle[0];
  $client_id = $row['client_id'];
  $upid = $row['upid'];
  $encount_id = $row['encount_id'];
  $date = $row['date'];
  $item_time = date('Y-m-d\TH:i:s', strtotime($row['time']));

  // Step 2: Get Item Details Diagnostic
  $stmt = $dbh->prepare("CALL GetItemDetailsServiceVitalWithEncounters(:client_id,:date)");
  $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
  $stmt->bindParam(':date', $date, PDO::PARAM_STR);
  $stmt->execute();
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  foreach ($rows as $row) {
    $item_id = (int) $row['service_item_id'];
    $service_encount_id = htmlspecialchars($row['service_encount_id']);
    $item_code = htmlspecialchars($row['item_code']);
    $item_description = ($item_id === 39) ? "ZONE" : htmlspecialchars($row['item_description']);
    $service_item_value = htmlspecialchars($row['service_item_value']);
    $service_item_comment = htmlspecialchars($row['service_item_comment']);

    $res = ($item_id === 39) ? htmlspecialchars($row['item_description']) : $service_item_value;
    if ($item_id === 45) {
      $res = $service_item_comment;
    }

    $encounterJson = [
      "resourceType" => "Observation",
      "id" => $service_encount_id,
      "text" => [
        "status" => "generated",
        "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Vital Sign Observation</div>"
      ],
      "status" => "final",
      "code" => [
        "coding" => [[
          "system" => "http://loinc.org",
          "code" => $item_code,
          "display" => $item_description
        ]]
      ],
      "subject" => [
        "reference" => "Patient/$upid",
        "identifier" => [
          "type" => [
            "coding" => [["display" => "UPI"]],
            "text" => "UPID"
          ],
          "value" => $upid
        ]
      ],
      "encounter" => ["reference" => "Encounter/$encount_id"],
      "effectiveDateTime" => $item_time,
      "valueCodeableConcept" => [
        "coding" => [[
          "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
          "display" => $res
        ]]
      ],
      "basedOn" => [["reference" => "ServiceRequest/$encount_id"]]
    ];

    $response = uploadToApi($encounterJson);
    file_put_contents("vital_log.txt", "UPID: $upid, Response: " . json_encode($response, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);

    if ($response['success']) {
      echo "✅ Encounter Uploaded: UPID: $upid, Description: $item_description\n";
      updateRhieStatus($dbh, $encount_id, $client_id, $date);
    } else {
      echo "❌ Failed to upload encounter $upid. Error: " . $response['response'] . "\n";
    }
  }

  ob_end_flush(); // Flush output buffer
} catch (PDOException $e) {
  echo "❌ Database Error: " . htmlspecialchars($e->getMessage()) . "\n";
}

function uploadToApi($data)
{
  include __DIR__ . '/hie_credential.php';
  $url = "$hie_url/shr/Observation";
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_USERPWD => "$hie_username:$hie_password",
    CURLOPT_POSTFIELDS => json_encode($data)
  ]);
  $response = curl_exec($ch);
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  return ['success' => $httpCode == 201, 'response' => $response, 'info_code' => $httpCode];
}

function updateRhieStatus($dbh, $encount_id, $client_id, $date)
{
  try {
    $time = date('Y-m-d H:i:s');
    $stmt = $dbh->prepare("UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE client_id = :client_id AND type='observationvital' AND date = :date");
    $stmt->execute([':client_id' => $client_id, ':date' => $date, ':time' => $time]);
    echo "✅ Rows updated: " . $stmt->rowCount() . "\n";
  } catch (PDOException $e) {
    echo "❌ Error updating rhie_status: " . $e->getMessage() . "\n";
  }
}
