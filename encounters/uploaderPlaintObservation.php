<?php
// Start output buffering with a smaller size
ob_start(null, 4096); // 4KB buffer to prevent overflow

include '../link.php'; // Database connection
if ($argc < 2) {
  die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "Processing Client ID: $clientID\n";

try {
  // Step 1: Fetch Client ID and UPID
  $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForObservation('consultation',:client_id)");
  $stmt->bindParam(':client_id', $clientID, PDO::PARAM_INT);
  $stmt->execute();
  $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $stmt->closeCursor(); // ✅ Ensures the first stored procedure is fully processed

  foreach ($bundle as $row) {
    $client_id = (int) $row['client_id'];
    $upid = htmlspecialchars($row['upid']);
    $encount_id = htmlspecialchars($row['encount_id']);
    $item_time = date('Y-m-d\TH:i:s', strtotime($row['time']));
    $item_date = htmlspecialchars($row['date']);

    // Step 2: Fetch Item Details (Using Stored Procedure)
    $stmt = $dbh->prepare("CALL GetItemDetailsServicePlaintWithEncounters(:client_id,:date)"); // ✅ Limit rows to prevent memory issues
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $item_code = htmlspecialchars($row['item_code']);
      $item_id = htmlspecialchars($row['service_item_id']);
      $item_description = htmlspecialchars($row['item_description']);
      $service_encount_id = htmlspecialchars($row['service_encount_id']);

      // Prepare Encounter JSON
      $encounterJson = [
        "resourceType" => "Observation",
        "id" => $service_encount_id,
        "status" => "final",
        "code" => [
          "coding" => [
            [
              "system" => "http://loinc.org",
              "code" => $item_code,
              "display" => "Chief Complaint"
            ]
          ]
        ],
        "subject" => [
          "reference" => "Patient/" . $upid
        ],
        "encounter" => [
          "reference" => "Encounter/" . $encount_id
        ],
        "effectiveDateTime" => $item_time,
        "valueCodeableConcept" => [
          "coding" => [
            [
              "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
              "display" => $item_description
            ]
          ]
        ]
      ];

      // Upload Encounter
      $response = uploadToApi($encounterJson);

      // ✅ Log response to a file instead of outputting directly
      // echo "<script>console.log('Payload for ENCOUNTER $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";
      file_put_contents("plaint_log.txt", "UPID: $upid, Response: " . json_encode($response, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);

      if ($response['success']) {
        updateRhieStatus($dbh, $service_encount_id, $encount_id, $client_id, $item_date);
      }

      // ✅ Flush output buffer to free memory
      if (ob_get_level() > 0) {
        ob_flush();
        flush();
      }
    }

    $stmt->closeCursor(); // ✅ Close after loop
  }
} catch (PDOException $e) {
  file_put_contents("plaint_log.txt", "❌ DB Error: " . $e->getMessage() . "\n", FILE_APPEND);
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
    $updateEncounter = "UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE client_id = :client_id AND type='observationpaint' AND date = :date";

    $stmt = $dbh->prepare($updateEncounter);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->bindParam(':time', $time, PDO::PARAM_STR);
    $stmt->execute();

    file_put_contents("plaint_log.txt", "✅ Rows updated: " . $stmt->rowCount() . "\n", FILE_APPEND);
  } catch (PDOException $e) {
    file_put_contents("plaint_log.txt", "❌ Error updating rhie_status: " . $e->getMessage() . "\n", FILE_APPEND);
  }
}
