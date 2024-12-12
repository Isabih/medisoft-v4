<?php
include '../link.php';

try {
    // Set the order date (use current date as an example)
    $stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatient()");
    $stmt->execute();
    $bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($bundle as $row) {
        echo "UPID: " . $row['upid'] . "\n";
        $client_id = $row['client_id'];
    }
    // Call the stored procedure
    $stmt = $dbh->prepare("CALL GetItemDetailsSoinsByClient(:client_id)");
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
    $stmt->execute();

    // Fetch and display results
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        foreach ($results as $row) {
            $item_code = htmlspecialchars($row['item_code']);
            $item_date = htmlspecialchars($row['item_date']);
            $client_id = htmlspecialchars($row['client_id']);
            $item_description = htmlspecialchars($row['item_description']);
            $soins_encount_id = htmlspecialchars($row['soins_encount_id']);
            $patient_encount_id = htmlspecialchars($row['patient_encount_id']);
            $encounter_encount_id = htmlspecialchars($row['encounter_encount_id']);
            $upid = htmlspecialchars($row['upid']);

            $encounterJson = [
                "resourceType" => "MedicationRequest",
                "id" => $soins_encount_id,
                "text" => [
                    "status" => "generated",
                    "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Procedure Orders</div>"
                ],
                "status" => "completed",
                "code" => [
                    "coding" => [
                        [
                            "system" => "http://terminology.hl7.org/CodeSystem/procedure-code",
                            "code" => $item_code,
                            "display" => $item_description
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
                "performedDateTime" => $item_date
            ];

            $response = uploadToApi($encounterJson);
            echo "<script>console.log('Payload for Procedure $upid:', " . json_encode($encounterJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

            if ($response['success']) {
                echo "<p>Procedure $upid uploaded successfully.</p>";
                echo "<p>Response => {$response['response']}</p>";
                echo "<p>Information Code => {$response['info_code']}</p>";

                updateRhieStatus($dbh, $upid, $client_id, $item_date);
            } else {
                echo "<p>Failed to upload Procedure $upid.</p>";
                echo "<p>Response => {$response['response']}</p>";
            }
        }
    } else {
        echo "<div class='text-center'>No data found</div>";
    }
} catch (PDOException $e) {
    echo "<div class='text-danger text-center'>Error => " . htmlspecialchars($e->getMessage()) . "</div>";
}

function uploadToApi($data)
{
    $url = "https://197.243.24.138:5000/shr/Procedure";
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

function updateRhieStatus($dbh, $upid, $client_id, $date)
{
    try {
        // Update encounters table
        $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :upid";
        $stmt = $dbh->prepare($updateEncounter);
        $stmt->execute([':upid' => $upid]);

        // Update related tables
        $tables = ['lab_results', 'diag_client', 'orders', 'evaluations', 'evaluations_red', 'evaluations_yellow', 'evaluations_old'];
        foreach ($tables as $table) {
            $query = "UPDATE $table SET rhie_status = 1 WHERE client_id = :client_id AND date = :date AND rhie_status IN (2, 3)";
            $stmt = $dbh->prepare($query);
            $stmt->execute([':client_id' => $client_id, ':date' => $date]);
        }
    } catch (PDOException $e) {
        echo "Error updating rhie_status => " . $e->getMessage();
    }
}
