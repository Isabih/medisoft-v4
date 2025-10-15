<?php
error_reporting(0);
ob_start(); // Ensure output buffering is started
include '../link.php';
include 'hie_credential.php';

try {
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForEncouter('encountervital')");
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor();

  if (!$bundle) {
    echo "<div class='text-center'>No data found</div>";
    ob_end_flush();
    exit();
  }

  $i = 1;
  foreach ($bundle as $row) {
    echo $i . "-<b> " . $row['client_id'] . "</b> UPID:" . $row['upid'] . "<br>";
    flush(); // Flush output to prevent buffer overflow
    $client_id = $row['client_id'];
    $upid = $row['upid'];
    $encount_id = $row['encount_id'];
    $beneficiary = $row['beneficiary'];
    $i++;
  }

  // Fetch location data
  $result = $link->query("SELECT hc, fosaid FROM address WHERE address_id = 1");
  $locationData = $result->fetch_assoc();
  $hc = $locationData['hc'];
  $fosaid = formatNumber($locationData['fosaid']);

  foreach ($bundle as $row) {
    $encounter_encount_id = htmlspecialchars($row['encount_id']);
    $encounter_date = htmlspecialchars($row['date']);
    $encounter_time = date('Y-m-d\TH:i:s', strtotime(htmlspecialchars($row['time'])));

    // Skip if important fields are missing
    if (empty($encounter_encount_id) || empty($upid) || empty($encount_id) || empty($beneficiary)) {
      echo "<p>❌ Skipping: Missing required fields.</p>";
      continue;
    }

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

    // Debug: Print payload before sending
    echo "<pre>" . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "</pre>";
    flush(); // Ensure output is sent to prevent buffer overflow

    $response = uploadToApi($encounterJson);

    if ($response['success']) {
      echo "<p>✅ Encounter $upid on Date: $encounter_date uploaded successfully.</p>";
      updateRhieStatus($dbh, $upid, $client_id, $encounter_date);
    } else {
      echo "<p>❌ Failed to upload encounter $upid. Response: {$response['response']}</p>";
    }
    flush();
  }
} catch (PDOException $e) {
  echo "<div class='text-danger text-center'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
} finally {
  ob_end_flush(); // Ensure buffer is cleared at the end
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
    'info_code' => $httpCode
  ];
}

function updateRhieStatus($dbh, $encount_id, $client_id, $date)
{
  try {
    $time = date('Y-m-d H:i:s');
    $updateEncounter = "UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE client_id = :client_id AND type='encountervital' AND date = :date";
    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->bindParam(':time', $time, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();
  } catch (PDOException $e) {
    echo "<p>❌ Error updating rhie_status: " . $e->getMessage() . "</p>";
  }
}

function formatNumber($num)
{
  $num = (int)$num;
  return str_pad($num, 4, "0", STR_PAD_LEFT);
}
