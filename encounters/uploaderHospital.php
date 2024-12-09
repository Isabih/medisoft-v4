<?php
include '../link.php';

try {
    // Example client_id to pass to the procedure
    $client_id = 16;

    // Call the stored procedure
    $stmt = $dbh->prepare("CALL GetItemDetailshospitalisationsByClient(:client_id)");
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->execute();

    // Fetch and display results
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        foreach ($results as $row) {
            $item_code = htmlspecialchars($row['item_code']);
            $client_id = htmlspecialchars($row['client_id']);
            $item_description = htmlspecialchars($row['item_description']);
            $hospitalisations_encount_id = htmlspecialchars($row['hospitalisations_encount_id']);
            $patient_encount_id = htmlspecialchars($row['patient_encount_id']);
            $encounter_encount_id = htmlspecialchars($row['encounter_encount_id']);
            $upid = htmlspecialchars($row['upid']);

            // Prepare the JSON payload for the API
            $encounterJson = [
                "resourceType" => "Encounter",
                "id" => $hospitalisations_encount_id,
                "text" => [
                    "status" => "generated",
                    "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Hospitalisations Data</div>"
                ],
                "status" => "completed",
                "type" => [
                    [
                        "coding" => [
                            [
                                "system" => "http://example.com/hospitalisations",
                                "code" => $item_code,
                                "display" => $item_description
                            ]
                        ]
                    ]
                ],
                "subject" => [
                    "reference" => "Patient/" . $patient_encount_id,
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
                    "reference" => "Encounter/" . $encounter_encount_id
                ],
                "period" => [
                    "start" => $row['item_date']
                ]
            ];

            $response = uploadToApi($encounterJson);

            // Log results to the console
            echo "<script>console.log('Payload for Hospitalisation $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

            if ($response['success']) {
                echo "<p>Hospitalisation data for $upid uploaded successfully.</p>";
                echo "<p>Response => {$response['response']}</p>";
                echo "<p>Information Code => {$response['info_code']}</p>";

                // Update the status in the database
                updateRhieStatus($dbh, $upid, $client_id);
            } else {
                echo "<p>Failed to upload hospitalisation data for $upid.</p>";
                echo "<p>Response => {$response['response']}</p>";
            }
        }
    } else {
        echo "<div class='text-center'>No hospitalisation data found for client ID: $client_id</div>";
    }
} catch (PDOException $e) {
    echo "<div class='text-danger text-center'>Error => " . htmlspecialchars($e->getMessage()) . "</div>";
}

function uploadToApi($data)
{
    $url = "https://197.243.24.138:5000/shr/Encounter";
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
        'info_code' => $httpCode // Example: HTTP code as Information Code
    ];
}

function updateRhieStatus($dbh, $upid, $client_id)
{
    try {
        // Update `encounters` table
        $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :upid";
        $stmt = $dbh->prepare($updateEncounter);
        $stmt->execute([':upid' => $upid]);

        // Update `diag_client` table
        $updateDiagClient = "UPDATE diag_client SET rhie_status = 1 WHERE client_id = :client_id AND rhie_status = 2";
        $stmt = $dbh->prepare($updateDiagClient);
        $stmt->execute([':client_id' => $client_id]);
    } catch (PDOException $e) {
        echo "Error updating rhie_status => " . $e->getMessage();
    }
}
?>
