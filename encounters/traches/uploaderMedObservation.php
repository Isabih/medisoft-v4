<?php
include '../link.php';
include 'hie_credential.php';

function generateUuid()
{
  return sprintf(
    '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff)
  );
}

try {
  // Create a PDO instance
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForObservation('encountermed')");
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($bundle as $row) {
    echo "UPID: " . $row['upid'] . "\n";
    $client_id = $row['client_id'];
    $upid = $row['upid'];
    $encount_id = $row['encount_id'];
  }

  $stmt = $dbh->prepare("CALL GetItemDetailsMedicationWithEncounters(:client_id)");
  $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
  $stmt->execute();

  // Fetch and display results
  $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  if ($results) {
    foreach ($results as $row) {
      $item_code = htmlspecialchars($row['item_code']);
      $item_date = htmlspecialchars($row['item_date']);
      $item_id = htmlspecialchars($row['item_id']);
      $item_time = date('Y-m-d\TH:i:s', strtotime(htmlspecialchars($row['item_time'])));
      $client_id = htmlspecialchars($row['client_id']);
      $poso = htmlspecialchars($row['item_posologie']);
      $duration = htmlspecialchars($row['item_duration']);
      $item_quantity = htmlspecialchars($row['item_quantity']);
      $item_description = htmlspecialchars($row['item_description']);
      $medication_from_db = htmlspecialchars($row['medication_encount_id']);
      $Practitioner = htmlspecialchars($row['Practitioner']);
      if(empty($medication_from_db)){
        $medication_encount_id=generateUuid();
        echo $medication_encount_id .' --compare-- '.$upid.'``'.$item_id.'  '.$client_id;
        $stmt = $dbh->prepare("UPDATE encounters SET encount_id = :encount_id WHERE client_id
        = :client_id AND item_id = :item_id AND date = :date");
        $stmt->bindParam(':encount_id', $medication_encount_id, PDO::PARAM_STR);
        $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
        $stmt->bindParam(':item_id', $item_id, PDO::PARAM_STR);
        $stmt->bindParam(':date', $item_date, PDO::PARAM_STR);
        $stmt->execute();
        $stmt->closeCursor();

      }else{
        $medication_encount_id = $medication_from_db;
      }
      // $away = $item_status == 1 ? "" :  "|| ---Not Taken";

      $encounterJson = [
        "resourceType" => "Observation",
        "id" => $medication_encount_id,
        "text" => [
          "status" => "generated",
          "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Medications Orders</div>"
        ],
        "status" => "final",
        "code" => [
          "coding" => [
            [
              "system" => "http://loinc.org",
              "code" => $item_code,
              "display" => "Medication"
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
        "effectiveDateTime" => $item_time,
        "valueCodeableConcept" => [
          "coding" => [
            [
              "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
              "display" => $item_description . " || " . $poso . " || " . $duration . "days || " . $item_quantity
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
        echo "<p> Description: $item_description Encounter: $medication_encount_id, UPID:  $upid uploaded successfully.</p>";

        echo "<p>Response=>{$response['response']}</p>";
        echo "<p>Information Code=>{$response['info_code']}</p>";

        updateRhieStatus($dbh, $medication_encount_id, $encount_id, $client_id, $item_date);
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
    'info_code' => $httpCode // Example=>HTTP code as Information Code
  ];
}

function updateRhieStatus($dbh, $encount_id, $encount_main_id, $client_id, $date)
{
  try {
    $time = date('Y-m-d H:i:s');

    // Update encounters table
    $updateEncounter = "UPDATE encounters SET rhie_status = 1,rhie_uploaded_at =:time WHERE encount_id = :encount_id AND type='medication' AND date = :date";
    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':encount_id', $encount_id, PDO::PARAM_STR);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->bindParam(':time', $time, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();

    $query = " SELECT COUNT(*) AS total FROM encounters WHERE client_id = :client_id AND type IN ('medication') AND rhie_status = 2 ";

    $stmt = $dbh->prepare($query);
    $stmt->execute([':client_id' => $client_id]);
    $result = $stmt->fetch();
    $stmt->closeCursor();

    if ($result['total'] == 0) {
      // Update encounters table 
      $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id AND type IN('encountermed')";
      $stmt = $dbh->prepare($updateEncounter);
      $stmt->execute([':encount_id' => $encount_main_id]);
    } else {
      echo "Client ID" . $client_id . "does not meet" . $result['total']  . "the specified criteria.";
    }
  } catch (PDOException $e) {
    echo "Error updating rhie_status=>" . $e->getMessage();
  }
}
