<?php
include '../link.php';

try {
  // Create a PDO instance
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatient('encountervital')");
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();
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
  $stmt->closeCursor();
  if ($results) {
    foreach ($results as $row) {
      $item_code = htmlspecialchars($row['item_code']);
      $item_date = htmlspecialchars($row['item_date']);
      $item_id = htmlspecialchars($row['service_item_id']);
      $client_id = htmlspecialchars($row['client_id']);
      $item_description = $item_id == 39 ? "ZONE" : htmlspecialchars($row['item_description']);
      $service_encount_id = htmlspecialchars($row['service_encount_id']);
      $service_item_value = htmlspecialchars($row['service_item_value']);
      $service_item_comment = htmlspecialchars($row['service_item_comment']);
      if($item_id == 39)
      $res=htmlspecialchars($row['item_description']);
      else
      $res=$service_item_value ;

      if($item_id == 45)
      $res=$service_item_comment ;

      // $stmtobser = $dbh->prepare("SELECT encount_id FROM encounters WHERE type = 'observationvital' AND  client_id = :client_id AND item_id = :item_id");
      // $stmtobser->bindParam(':client_id', $client_id, PDO::PARAM_STR);
      // $stmtobser->bindParam(':item_id', $item_id, PDO::PARAM_STR);
      // // Execute the query
      // $stmtobser->execute();
      // // Fetch the result
      // $observ = $stmtobser->fetch(PDO::FETCH_ASSOC);
      // $stmt->closeCursor();

      // if ($observ) {
      //   $observation_encount_id = htmlspecialchars($observ['encount_id']);
      // } else {
      //   echo "No results found.";
      // }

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

      $response = uploadToApi($encounterJson);
      echo "<script>console.log('Payload for ENCOUNTER $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

      if ($response['success']) {
        echo "<p> Description: $item_description Encounter: $service_encount_id, UPID:  $upid uploaded successfully.</p>";

        echo "<p>Response=>{$response['response']}</p>";
        echo "<p>Information Code=>{$response['info_code']}</p>";

        updateRhieStatus($dbh, $service_encount_id,$encount_id, $client_id, $item_date);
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

function updateRhieStatus($dbh, $encount_id,$encount_main_id, $client_id, $date)
{
  try {
    // Update encounters table
    $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id AND type='observationvital' AND date = :date";
    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':encount_id', $encount_id, PDO::PARAM_STR);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();
    
    $query = " SELECT COUNT(*) AS total FROM encounters WHERE client_id = :client_id AND type ='observationvital' AND rhie_status = 2 ";

    $stmt = $dbh->prepare($query);
    $stmt->execute([':client_id' => $client_id]);
    $result = $stmt->fetch();
    $stmt->closeCursor();

    if ($result['total'] == 0) {
      // Update encounters table 
      $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id AND type IN('encountervital')";
      $stmt = $dbh->prepare($updateEncounter);
      $stmt->execute([':encount_id' => $encount_main_id]);
    } else {
      echo "Client ID". $client_id ."does not meet". $result['total']  ."the specified criteria.";
    }
} catch (PDOException $e) {
    echo "Error updating rhie_status=>" . $e->getMessage();
  }
}
