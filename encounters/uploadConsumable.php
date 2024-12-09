<?php
include '../link.php';

try {
    $order_date = date('Y-m-d'); // Example date
    // Call the stored procedure to fetch consumable details
    $stmt = $dbh->prepare("CALL GetItemDetailsConsumablesWithEncounters(:order_date)");
    $stmt->bindParam(':order_date', $order_date, PDO::PARAM_STR);
    $stmt->execute();

    // Fetch and display results
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        foreach ($results as $row) {
            $item_code = htmlspecialchars($row['item_code']);
            $client_id = htmlspecialchars($row['client_id']);
            $item_description = htmlspecialchars($row['item_description']);
            $consumable_encount_id = htmlspecialchars($row['consumable_encount_id']);
            $patient_encount_id = htmlspecialchars($row['patient_encount_id']);
            $encounter_encount_id = htmlspecialchars($row['encounter_encount_id']);
            $upid = htmlspecialchars($row['upid']);

            $consumableJson = [
                "resourceType" => "SupplyRequest",
                "id" => $consumable_encount_id,
                "text" => [
                    "status" => "generated",
                    "div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Consumables Request</div>"
                ],
                "status" => "active",
                "category" => [
                    "coding" => [
                        [
                            "system" => "http://terminology.hl7.org/CodeSystem/supply-item-type",
                            "code" => "device",
                            "display" => "Consumable"
                        ]
                    ]
                ],
                "itemCodeableConcept" => [
                    "coding" => [
                        [
                            "system" => "http://www.whocc.no/atc",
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
                "authoredOn" => $order_date
            ];

            // Send the data to the API
            $response = uploadToApi($consumableJson);

            echo "<script>console.log('Payload for CONSUMABLE $upid:', " . json_encode($consumableJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

            if ($response['success']) {
                echo "<p>Consumable for UPID $upid uploaded successfully.</p>";
                echo "<p>Response: {$response['response']}</p>";
                echo "<p>Information Code: {$response['info_code']}</p>";

                updateRhieStatus($dbh, $upid, $client_id, $order_date);
            } else {
                echo "<p>Failed to upload consumable for UPID $upid.</p>";
                echo "<p>Response: {$response['response']}</p>";
                echo "<p>HTTP Status Code: {$response['info_code']}</p>";
            }
        }
    } else {
        echo "<div class='text-center'>No data found for consumables on $order_date.</div>";
    }
} catch (PDOException $e) {
    echo "<div class='text-danger text-center'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}

function uploadToApi($data)
{
    $url = "https://197.243.24.138:5000/shr/SupplyRequest";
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
        'info_code' => $httpCode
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
        echo "Error updating rhie_status: " . $e->getMessage();
    }
}
?>
