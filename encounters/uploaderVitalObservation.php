<?php
ini_set('output_buffering', 0);
ini_set('zlib.output_compression', 0);
ini_set('implicit_flush', 1);
ob_implicit_flush(1);

include '../link.php';
if ($argc < 2) {
  die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "Processing Client ID: $clientID\n";
try {
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForObservation('encountervital',:client_id)");
  $stmt->bindParam(':client_id', $clientID, PDO::PARAM_INT);
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  foreach ($bundle as $row) {
    echo "UPID: " . $row['upid'] . "<br>";
    flush();
    $item_date = htmlspecialchars($row['date']);
    $client_id = $row['client_id'];
    $upid = $row['upid'];
    $encount_id = $row['encount_id'];
  }

  $stmt = $dbh->prepare("CALL GetItemDetailsServiceVitalWithEncounters(:client_id,:date)");
  $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
  $stmt->bindParam(':date', $date, PDO::PARAM_STR);
  $stmt->execute();

  $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  if ($results) {
    foreach ($results as $row) {
      $item_code = htmlspecialchars($row['item_code']);
      $item_time = date('Y-m-d\TH:i:s', strtotime(htmlspecialchars($row['item_time'])));
      $item_id = htmlspecialchars($row['service_item_id']);
      $client_id = htmlspecialchars($row['client_id']);
      $item_description = ($item_id == 39) ? "ZONE" : htmlspecialchars($row['item_description']);
      $service_encount_id = htmlspecialchars($row['service_encount_id']);
      $service_item_value = htmlspecialchars($row['service_item_value']);
      $service_item_comment = htmlspecialchars($row['service_item_comment']);

      $res = ($item_id == 39) ? htmlspecialchars($row['item_description']) : $service_item_value;
      if ($item_id == 45) {
        $res = $service_item_comment;
      }

      $encounterJson = [
        "resourceType" => "Observation",
        "id" => $service_encount_id,
        "text" => [
          "status" => "generated",
          "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Lab Test</div>"
        ],
        "status" => "final",
        "code" => [
          "coding" => [
            [
              "system" => "http://loinc.org",
              "code" => $item_code,
              "display" => $item_description
            ]
          ]
        ],
        "subject" => [
          "reference" => "Patient/" . $upid,
          "identifier" => [
            "type" => [
              "coding" => [
                ["display" => "UPI"]
              ],
              "text" => "UPID"
            ],
            "value" => $upid
          ]
        ],
        "encounter" => [
          "reference" => "Encounter/" . $encount_id
        ],
        "effectiveDateTime" => $item_time,
        "valueCodeableConcept" => [
          "coding" => [
            [
              "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
              "display" => $res
            ]
          ]
        ],
        "basedOn" => [
          ["reference" => "ServiceRequest/" . $encount_id]
        ]
      ];

      $response = uploadToApi($encounterJson);

      echo "<p>Description: $item_description, Encounter: $service_encount_id, UPID: $upid uploaded successfully.</p>";
      flush();

      if ($response['success']) {
        echo "<p>Response: {$response['response']}</p>";
        echo "<p>Information Code: {$response['info_code']}</p>";
        flush();

        updateRhieStatus($dbh, $service_encount_id, $encount_id, $client_id, $item_date);
      } else {
        echo "<p>Failed to upload encounter $upid.</p>";
        echo "<p>Response: {$response['response']}</p>";
        flush();
      }
    }
  } else {
    echo "<div class='text-center'>No data found</div>";
    flush();
  }
} catch (PDOException $e) {
  echo "<div class='text-danger text-center'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
  flush();
}

function uploadToApi($data)
{
  include 'hie_credential.php';

  $url = "$hie_url/shr/Observation";
  $username = $hie_username;
  $password = $hie_password;

  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json'
  ]);
  curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
  curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

  $response = curl_exec($ch);
  $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  return [
    'success' => ($httpCode == 201),
    'response' => $response,
    'info_code' => $httpCode
  ];
}

function updateRhieStatus($dbh, $encount_id, $encount_main_id, $client_id, $date)
{
  try {
    $time = date('Y-m-d H:i:s');
    $updateEncounter = "UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE client_id = :client_id AND type='observationvital' AND date = :date";

    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->bindParam(':time', $time, PDO::PARAM_STR);
    $stmt->execute();

  } catch (PDOException $e) {
    echo "Error updating rhie_status: " . $e->getMessage();
    flush();
  }
}
