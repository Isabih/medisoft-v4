<?php
error_reporting(0);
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

$encount_code = generateUuid();

try {
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForEncouter('consultation')");
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();
  $i = 1;
  foreach ($bundle as $row) {
    echo $i . "-<b> " . $row['client_id'] . "</b> UPID:" . $row['upid'] . "\n";
    $client_id = $row['client_id'];
    $upid = $row['upid'];
    $encount_id = $row['encount_id'];
    $beneficiary = $row['beneficiary'];
    $i++;
  }
  $result = $link->query("SELECT hc FROM address WHERE address_id = 1");
  $hc = $result->fetch_assoc()['hc'];
  $fos = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
  $fid = $result->fetch_assoc()['fosaid'];

  $fosaid = formatNumber($fid);
  if ($bundle) {
    foreach ($bundle as $row) {
      $encounter_encount_id = htmlspecialchars($row['encount_id']);
      $encounter_date = htmlspecialchars($row['date']);
      $encounter_time = date('Y-m-d\TH:i:s', strtotime(htmlspecialchars($row['time'])));

      $encounterJson = [
        "resourceType" => "Encounter",
        "id" => $encount_id,
        "text" => [
          "status" => "generated",
          "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Consultation Encounter</div>"
        ],
        "status" => "finished",
        "type" => [
          [
            "coding" => [
              [
                "system" => "http://fhir.openmrs.org/code-system/encounter-type",
                "code" => $encount_code,
                "display" => "Consultation Encounter"
              ]
            ]
          ]
        ],
        "period" => [
          "start" => $encounter_time
        ],
        "subject" => [
          "reference" => $upid,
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
          ],
          "display" => $beneficiary
        ],
        "location" => [
          [
            "location" => [
              "reference" => "Location/00ec961c-e95c-469e-b9f6-386bd59f8700",
              "type" => "Location",
              "identifier" => [
                "value" => "FOSAID: " . $fosaid . " TYPE: Health Center"
              ],
              "display" => $hc
            ]
          ]
        ]
      ];

      $response = uploadToApi($encounterJson);
      echo "<script>console.log('Payload for ENCOUNTER $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

      if ($response['success']) {
        echo "<p>Encounter $upid uploaded successfully.</p>";
        echo "<p>Response=>{$response['response']}</p>";
        echo "<p>Information Code=>{$response['info_code']}</p>";
        updateRhieStatus($dbh, $encount_id, $client_id, $encounter_date);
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

  $url = "$hie_url/shr/Encounter";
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

function updateRhieStatus($dbh, $encount_id, $client_id, $date)
{
  // echo $upid.'....'.$client_id.'....'.$date;
  try {
    // Update encounters table

    $time = date('Y-m-d H:i:s');

    $updateEncounter = "UPDATE encounters SET rhie_status = 4,rhie_uploaded_at =:time WHERE client_id = :client_id AND type='consultation' AND date = :date";
    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->bindParam(':time', $time, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();

    // $query = " SELECT COUNT(*) AS total, SUM(CASE WHEN type = 'encounter' AND rhie_status = 2 THEN 1 ELSE 0 END) AS matching FROM encounters WHERE client_id = :client_id";

    // $stmt = $dbh->prepare($query);
    // $stmt->execute([':client_id' => $client_id]);
    // $result = $stmt->fetch();
    // $stmt->closeCursor();

    // if ($result['total'] == $result['matching'] && $result['total'] > 0) {
    //   // Update encounters table
    //   $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id AND type IN('encounter')";
    //   $stmt = $dbh->prepare($updateEncounter);
    //   $stmt->execute([':encount_id' => $encount_id]);
    // } else {
    //   echo "Client ID $client_id does not meet the specified criteria.";
    // }
  } catch (PDOException $e) {
    echo "Error updating rhie_status=>" . $e->getMessage();
  }
}

function formatNumber($num)
{
  $num = (int)$num;
  $numStr = (string)$num;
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
