<?php
// Start output buffering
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
    $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatientForObservation('encountermed', :client_id)");
    $stmt->bindParam(':client_id', $clientID, PDO::PARAM_INT);
    $stmt->execute();
    $bundle = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor(); // ✅ Close cursor to prevent pending results

    if (!$bundle) {
        die("❌ No UPID found for Client ID: $clientID\n");
    }

    // Extract variables
    $client_id = $bundle['client_id'];
    $upid = $bundle['upid'];
    $encount_id = $bundle['encount_id'];
    $item_date = date('Y-m-d', strtotime($bundle['time']));
    $item_time = date('Y-m-d\TH:i:s', strtotime($bundle['time']));
    $date = $item_date; // ✅ Assign before usage

    // Step 2: Get Item Details Medication
    $stmt = $dbh->prepare("CALL GetItemDetailsMedicationWithEncounters(:client_id, :date)");
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC); // ✅ Fetch all results at once
    $stmt->closeCursor(); // ✅ Ensure no pending result sets

    foreach ($rows as $row) {
        // Extract and sanitize variables
        $item_code = htmlspecialchars($row['item_code'] ?? '');
        $client_id = htmlspecialchars($row['client_id'] ?? '');
        $poso = htmlspecialchars($row['item_posologie'] ?? '');
        $duration = htmlspecialchars($row['item_duration'] ?? '');
        $item_quantity = htmlspecialchars($row['item_quantity'] ?? '');
        $item_description = htmlspecialchars($row['item_description'] ?? '');
        $medication_encount_id = htmlspecialchars($row['medication_encount_id'] ?? '');
        $Practitioner = htmlspecialchars($row['Practitioner'] ?? '');

        // Step 3: Prepare the Encounter JSON Payload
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
                        "coding" => [["display" => "UPI"]],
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
                        "display" => $item_description . " || " . $poso . " || " . $duration . " days || " . $item_quantity
                    ]
                ]
            ],
            "basedOn" => [["reference" => "ServiceRequest/" . $encount_id]]
        ];

        // Step 4: Upload Encounter
        $response = uploadToApi($encounterJson);
        file_put_contents("med_log.txt", "UPID: $upid, Response: " . json_encode($response, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);

        if ($response['success']) {
            echo "✅ Encounter Uploaded: UPID: $upid, Description: $item_description\n";

            // Step 5: Update rhie_status
            updateRhieStatus($dbh, $medication_encount_id, $encount_id, $client_id, $item_date);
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
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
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
        $updateEncounter = "UPDATE encounters SET rhie_status = 1, rhie_uploaded_at = :time WHERE client_id = :client_id AND type='medication' AND date = :date";

        $stmt = $dbh->prepare($updateEncounter);
        $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
        $stmt->bindParam(':date', $date, PDO::PARAM_STR);
        $stmt->bindParam(':time', $time, PDO::PARAM_STR);
        $stmt->execute();
        echo "✅ Rows updated: " . $stmt->rowCount() . "\n";
    } catch (PDOException $e) {
        echo "❌ Error updating rhie_status: " . $e->getMessage() . "\n";
    }
}
