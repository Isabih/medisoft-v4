<?php
error_reporting(0);
ob_start(); // Ensure output buffering is started
include __DIR__ . '/../link.php';
include __DIR__ . '/hie_credential.php';
if ($argc < 2) {
  die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "Processing Client ID: $clientID\n";
try {
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForEncouter('encountervital',:client_id)");
  $stmt->bindParam(':client_id', $clientID, PDO::PARAM_INT);
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  $logFile = 'encounter_log.txt';
  file_put_contents($logFile, "Processing encounters...\n", FILE_APPEND);

  if ($bundle) {
    foreach ($bundle as $row) {
      $client_id = $row['client_id'];
      $upid = $row['upid'];
      $encount_id = $row['encount_id'];
      $beneficiary = $row['beneficiary'];
      $encounter_time = date('Y-m-d\TH:i:s', strtotime(htmlspecialchars($row['time'])));

      // Fetch location data
      $result = $link->query("SELECT hc, fosaid FROM address WHERE address_id = 1");
      $locationData = $result->fetch_assoc();
      $hc = $locationData['hc'];
      $fosaid = formatNumber($locationData['fosaid']);

      // Prepare Encounter JSON
      $encounterJson = [
        "resourceType" => "Encounter",
        "id" => $encount_id,
        "text" => [
          "status" => "generated",
          "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Vital Sign Encounter</div>"
        ],
        "status" => "finished",
        "type" => [
          [
            "coding" => [
              [
                "system" => "http://fhir.openmrs.org/code-system/encounter-type",
                "code" => "a4b7b206-da96-4c54-83bf-6fb31551a993",
                "display" => "Vital Sign Encounter"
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
              "coding" => [["display" => "UPI"]],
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
              "identifier" => ["value" => "FOSAID: $fosaid TYPE: Health Center"],
              "display" => $hc
            ]
          ]
        ]
      ];

      // Upload to API
      $response = uploadToApi($encounterJson);

      // Log API response instead of echoing
      file_put_contents($logFile, "UPID: $upid - API Response: " . json_encode($response) . "\n", FILE_APPEND);

      if ($response['success']) {
        updateRhieStatus($dbh, $encount_id, $client_id);
      }
    }
  } else {
    file_put_contents($logFile, "No data found\n", FILE_APPEND);
  }
} catch (PDOException $e) {
  file_put_contents('error_log.txt', "Database Error: " . $e->getMessage() . "\n", FILE_APPEND);
}

// End buffering and clean output
ob_end_clean();

function uploadToApi($data)
{
  include __DIR__ . '/hie_credential.php';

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
    'info_code' => $httpCode
  ];
}

function updateRhieStatus($dbh, $encount_id, $client_id)
{
  try {
    $time = date('Y-m-d H:i:s');
    $updateEncounter = "UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE client_id = :client_id AND type = 'encountervital' AND encount_id = :encount_id";
    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
    $stmt->bindParam(':time', $time, PDO::PARAM_STR);
    $stmt->bindParam(':encount_id', $encount_id, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();
  } catch (PDOException $e) {
    file_put_contents('error_log.txt', "Error updating rhie_status: " . $e->getMessage() . "\n", FILE_APPEND);
  }
}

function formatNumber($num)
{
  return str_pad($num, 4, "0", STR_PAD_LEFT);
}
