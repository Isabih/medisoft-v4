<?php
include '../link.php';

try {
  // Create a PDO instance
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatient('encounter')");
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($bundle as $row) {
    echo "UPID: " . $row['upid'] . "\n";
    $client_id = $row['client_id'];
    $upid = $row['upid'];
    $encount_id = $row['encount_id'];
  }



  $stmt = $dbh->prepare("CALL GetItemDetailsObservationWithEncounters(:client_id)");
  $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
  $stmt->execute();

  // Fetch and display results
  $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if ($results) {
    foreach ($results as $row) {
      $item_code = htmlspecialchars($row['item_code']);
      $item_date = htmlspecialchars($row['item_date']);
      $item_id = htmlspecialchars($row['item_id']);
      $client_id = htmlspecialchars($row['client_id']);
      $item_description = htmlspecialchars($row['item_description']);
      $observation_encount_id = htmlspecialchars($row['observation_encount_id']);
      $service_encount_id = htmlspecialchars($row['service_encount_id']);
      // $patient_encount_id = htmlspecialchars($row['patient_encount_id']);
      // $encounter_encount_id = htmlspecialchars($row['encounter_encount_id']);
      // $upid = htmlspecialchars($row['upid']);
      // $sql = " SELECT CASE WHEN pos_neg_result = '2' THEN 'Negative' WHEN pos_neg_result = '3' THEN 'Positive' WHEN pos_neg_result = '1' THEN comment ELSE 'Undefined' END AS result FROM lab_results WHERE client_id = :client_id AND exam_id = :exam_id ";
      $sql = " SELECT CASE WHEN pos_neg_result = '1' THEN '1' WHEN pos_neg_result = '3' THEN '3' WHEN pos_neg_result = '1' THEN comment ELSE 'Undefined' END AS result FROM lab_results WHERE client_id = :client_id AND exam_id = :exam_id ";

      $stmt = $dbh->prepare($sql);
      $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
      $stmt->bindParam(':exam_id', $item_id, PDO::PARAM_STR);

      // Execute the query
      $stmt->execute();

      // Fetch the result
      $result = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($result) {
        $res= htmlspecialchars($result['result']);
      } else {
        echo "No results found.";
      }

      $encounterJson = [
        "resourceType" => "Observation",
        "id" => $observation_encount_id,
        "text" => [
          "status" => "generated",
          "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Observation</div>"
        ],
        "status" => "final",
        "code" => [
          "coding" => [
            [
              "system" => "http://loinc.org",
              "code" => $item_code,
              "display" => $item_description
            ]
          ],
          "text" => "Glucose level"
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
        "valueQuantity" => [
          "value" => $res,
          "unit" => "mg/dL",
          "system" => "http://unitsofmeasure.org",
          "code" => "mg/dL"
        ],
        "basedOn" => [
          [
            "reference" => "ServiceRequest/" . $service_encount_id
          ]
        ]
      ];

      $response = uploadToApi($encounterJson);
      echo "<script>console.log('Payload for ENCOUNTER $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

      if ($response['success']) {
        echo "<p>Encounter $upid uploaded successfully.</p>";
        echo "<p>Response=>{$response['response']}</p>";
        echo "<p>Information Code=>{$response['info_code']}</p>";

        updateRhieStatus($dbh, $upid, $client_id, $item_date);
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

function updateRhieStatus($dbh, $upid, $client_id, $date)
{
  try {
    // Update encounters table
    $updateEncounter = "UPDATE encounters SET rhie_status = 2 WHERE encount_id = :upid AND type='observationlabo'";
    $stmt = $dbh->prepare($updateEncounter);
    $stmt->execute([':upid' => $upid]);
  } catch (PDOException $e) {
    echo "Error updating rhie_status=>" . $e->getMessage();
  }
}
