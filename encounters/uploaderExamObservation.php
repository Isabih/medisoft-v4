<?php
// Start output buffering at the top of the script
ob_start();

include '../link.php';
include 'hie_credential.php';
if ($argc < 2) {
  die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "Processing Client ID: $clientID\n";
try {
  // Step 1: Get Client ID and UPID
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForObservation('encounterlabo',:client_id)");
  $stmt->bindParam(':client_id', $clientID, PDO::PARAM_INT);
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor(); // ✅ Close cursor to prevent pending results

  foreach ($bundle as $row) {
    $client_id = $row['client_id'];
    $upid = $row['upid'];
    $encount_id = $row['encount_id'];
    $item_date = $row['date'];
    $item_time = date('Y-m-d\TH:i:s', strtotime($row['time']));
  }

  // Step 2: Get Item Details Lab Test
  $stmt = $dbh->prepare("CALL GetItemDetailsServiceLaboWithEncounters(:client_id,:date)");
  $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
  $stmt->bindParam(':date', $date, PDO::PARAM_STR);
  $stmt->execute();
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); // ✅ Fetch all results at once
  $stmt->closeCursor(); // ✅ Ensure there are no pending result sets

  foreach ($rows as $row) {
    $item_code = htmlspecialchars($row['item_code']);
    $item_id = htmlspecialchars($row['service_item_id']);
    $client_id = htmlspecialchars($row['client_id']);
    $item_description = htmlspecialchars($row['item_description']);
    $service_encount_id = htmlspecialchars($row['service_encount_id']);
    $sql = " SELECT CASE WHEN pos_neg_result = '1' THEN 'Positif' WHEN pos_neg_result = '3' THEN 'Negatif'  ELSE comment END AS result FROM lab_results WHERE client_id = :client_id AND exam_id = :exam_id ";

    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
    $stmt->bindParam(':exam_id', $item_id, PDO::PARAM_STR);

    // Execute the query
    $stmt->execute();

    // Fetch the result
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    if ($result) {
      $res = htmlspecialchars($result['result']);
    } else {
      echo "No results found.";
    }
    // }

    // Step 3: Prepare the Encounter JSON Payload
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
              [
                "display" => "UPI"
              ]
            ],
            "text" => "UPID"
          ],
          "value" => $upid
        ]
      ],
      "encounter" => [
        "reference" => "Encounter/" . $encount_id
      ],
      "effectiveDateTime" => $item_date,
      "valueCodeableConcept" => [
        "coding" => [
          [
            "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
            "display" => $res
          ]
        ]
      ],
      "basedOn" => [
        [
          "reference" => "ServiceRequest/" . $encount_id
        ]
      ]
    ];

    // Step 4: Upload Encounter
    $response = uploadToApi($encounterJson);
    // echo "<script>console.log('Payload for ENCOUNTER $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";
    file_put_contents("labo_log.txt", "UPID: $upid, Response: " . json_encode($response, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);

    if ($response['success']) {
      echo "✅ Encounter Uploaded: UPID: $upid, Description: $item_description\n";

      // Step 5: Update rhie_status
      updateRhieStatus($dbh, $service_encount_id, $encount_id, $client_id, $item_date);
    } else {
      echo "❌ Failed to upload encounter $upid. Error: " . $response['response'] . "\n";
    }
  }
  // Flush output buffer to prevent memory overflow
  if (ob_get_level() > 0) {
    ob_flush();
    flush();
  }
} catch (PDOException $e) {
  echo "❌ Database Error: " . htmlspecialchars($e->getMessage()) . "\n";
}

// Upload function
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
    'success' => $httpCode == 201,
    'response' => $response,
    'info_code' => $httpCode
  ];
}

// Update function
function updateRhieStatus($dbh, $encount_id, $encount_main_id, $client_id, $date)
{
  try {
    $time = date('Y-m-d H:i:s');
    $updateEncounter = "UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE client_id = :client_id AND type='observationlabo' AND date = :date";

    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->bindParam(':time', $time, PDO::PARAM_STR);
    $stmt->execute();

    echo "✅ Rows updated: " . $stmt->rowCount() . "\n"; // Check if update was successful

  } catch (PDOException $e) {
    echo "❌ Error updating rhie_status: " . $e->getMessage() . "\n";
  }
}
