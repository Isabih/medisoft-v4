<?php
include '../link.php';

try {
  // Create a PDO instance
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatient('encountervital')");
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($bundle as $row) {
    echo "UPID: " . $row['upid'] . "\n";
    $client_id = $row['client_id'];
    $upid = $row['upid'];
    $encount_id = $row['encount_id'];
  }

  $stmt = $dbh->prepare("CALL GetItemDetailsServiceVitalWithEncounters(:client_id)");
  $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
  $stmt->execute();

  // Fetch and display results
  $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if ($results) {
    foreach ($results as $row) {
      $item_code = htmlspecialchars($row['item_code']);
      $item_date = htmlspecialchars($row['item_date']);
      $item_id = htmlspecialchars($row['service_item_id']);
      $client_id = htmlspecialchars($row['client_id']);
      $item_description = htmlspecialchars($row['item_description']);
      $service_encount_id = htmlspecialchars($row['service_encount_id']);
      $sql = " SELECT indicators,value,comment FROM evaluations_old,pcm_old WHERE indicator_id=pcm_old.id AND client_id = :client_id AND indicator_id = :indicator_id AND date = :item_date";

      $stmt = $dbh->prepare($sql);
      $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
      $stmt->bindParam(':indicator_id', $item_id, PDO::PARAM_STR);
      $stmt->bindParam(':item_date', $item_date, PDO::PARAM_STR);

      // Execute the query
      $stmt->execute();

      // Fetch the result
      $result = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($result) {
        $ind = htmlspecialchars($result['indicators']);
        if($ind==45 || $ind==9)
        $res = htmlspecialchars($result['comment']);
        else
        $res = htmlspecialchars($result['value']);
      } else {
        echo "No results found.";
      }

      $stmtobser = $dbh->prepare("SELECT encount_id FROM encounters WHERE type = 'observationvital' AND  client_id = :client_id AND item_id = :item_id");
      $stmtobser->bindParam(':client_id', $client_id, PDO::PARAM_STR);
      $stmtobser->bindParam(':item_id', $item_id, PDO::PARAM_STR);

      // Execute the query
      $stmtobser->execute();

      // Fetch the result
      $observ = $stmtobser->fetch(PDO::FETCH_ASSOC);

      if ($observ) {
        $observation_encount_id = htmlspecialchars($observ['encount_id']);
      } else {
        echo "No results found.";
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
            "reference" => "ServiceRequest/1378f53b-17e9-4dac-9f74-84316af2a395"
            // "reference" => "ServiceRequest/" . $service_encount_id
          ]
        ]
      ];

      $response = uploadToApi($encounterJson);
      echo "<script>console.log('Payload for ENCOUNTER $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

      if ($response['success']) {
        echo "<p> Description: $item_description Encounter: $service_encount_id, UPID:  $upid uploaded successfully.</p>";

        echo "<p>Response=>{$response['response']}</p>";
        echo "<p>Information Code=>{$response['info_code']}</p>";

        // updateRhieStatus($dbh, $service_encount_id, $client_id, $item_date);
      } else {
        echo "<p>Failed to upload encounter $upid.</p>";
        echo "<p>Response=>{$response['response']}</p>";
      }
    }
  } else {
    echo "<div class='text-center'>No data found</div>";
  }
} catch (PDOException $e) {
  echo "<div class='text-danger text-center'>Error=>" . htmlspecialchars($e->getMessage()) . "</div>";
}


function uploadToApi($data)
{
  $url = "https://197.243.24.138:5000/shr/Observation";
  $username = "medisoft";
  $password = "medisoft@hie2024";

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
    'info_code' => $httpCode // Example=>HTTP code as Information Code
  ];
}

function updateRhieStatus($dbh, $encount_id, $client_id, $date)
{
  try {
    // Update encounters table
    $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id AND type='observationlabo' AND date = :date";
    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam([':encount_id' => $encount_id]);
    $stmt->bindParam([':date' => $date]);
  } catch (PDOException $e) {
    echo "Error updating rhie_status=>" . $e->getMessage();
  }
}
