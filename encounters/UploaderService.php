<?php
// Include database connection
include '../link.php';

try {
    // Query to fetch client_id, upid, and date where rhie_status IN (2, 3)
    $query = "SELECT encount_id, client_id, upid, date 
              FROM encounters 
              WHERE rhie_status IN (2, 3)";
    $stmt = $dbh->prepare($query);
    $stmt->execute();

    // Fetch all encounters
    $encounters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($encounters) > 0) {
        foreach ($encounters as $encounter) {
            // Extract encounter data
            $encounter_id = $encounter['encount_id'];
            $client_id = $encounter['client_id'];
            $upid = $encounter['upid'];
            $date = $encounter['date'];

            // Fetch data from stored procedures
            $labResults = callProcedure($dbh, 'GetLabResults', $client_id, $date);
            $diagnostics = callProcedure($dbh, 'GetDiagnostics', $client_id, $date);
            $orders = callProcedure($dbh, 'GetOrders', $client_id, $date);
            $evaluations = callProcedure($dbh, 'GetEvaluations', $client_id, $date);

            // Construct the Encounter JSON
            $encounterJson = [
                "resourceType" => "Encounter",
                "id" => $encounter_id,
                "meta" => [
                    "tag" => [
                        [
                            "system" => "http://fhir.openmrs.org/ext/encounter-tag",
                            "code" => "encounter",
                            "display" => "Encounter"
                        ]
                    ]
                ],
                "status" => "unknown",
                "class" => [
                    "system" => "http://terminology.hl7.org/CodeSystem/v3-ActCode",
                    "code" => "AMB"
                ],
                "type" => [
                    [
                        "coding" => [
                            [
                                "system" => "http://fhir.openmrs.org/code-system/encounter-type",
                                "code" => "LAB TEST",
                                "display" => "LAB TEST"
                            ]
                        ]
                    ]
                ],
                "subject" => [
                    "reference" => "Patient/" . $upid,
                    "type" => "Patient",
                    "identifier" => [
                        "type" => [
                            "coding" => [
                                [
                                    "code" => "UPID",
                                    "display" => "UPID"
                                ]
                            ]
                        ],
                        "value" => $upid
                    ],
                    "display" => "JOHN DOE"
                ],
                "period" => [
                    "start" => $date . "T11:05:04+02:00"
                ],
                "contained" => [
                    "labResults" => $labResults,
                    "diagnostics" => $diagnostics,
                    "orders" => $orders,
                    "evaluations" => $evaluations
                ]
            ];

            // Upload the Encounter JSON to the API
            $response = uploadToApi($encounterJson);

            // Display the payload in the console
            echo "<script>console.log('Payload for ENCOUNTER $encounter_id:', " . json_encode($encounterJson, JSON_PRETTY_PRINT) . ");</script>";
            
            // Handle API response
            if ($response['success']) {
                echo "<p>Encounter $encounter_id uploaded successfully.</p>";
                echo "<p>Response: {$response['response']}</p>";
                echo "<p>Information Code: {$response['info_code']}</p>";

                // Update rhie_status for the encounter and related tables
                updateRhieStatus($dbh, $encounter_id, $client_id, $date);
            } else {
                echo "<p>Failed to upload encounter $encounter_id.</p>";
                echo "<p>Response: {$response['response']}</p>";
            }
        }
    } else {
        echo "No encounters found with rhie_status IN (2, 3).";
    }
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage();
}

/**
 * Call a stored procedure and fetch results.
 */
function callProcedure($dbh, $procedureName, $client_id, $date)
{
    try {
        $stmt = $dbh->prepare("CALL $procedureName(:client_id, :date)");
        $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
        $stmt->bindParam(':date', $date, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return ["error" => $e->getMessage()];
    }
}

/**
 * Upload data to the API and return the response.
 */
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

/**
 * Update rhie_status for the encounter and related tables.
 */
function updateRhieStatus($dbh, $encounter_id, $client_id, $date)
{
    try {
        // Update encounters table
        $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encounter_id";
        $stmt = $dbh->prepare($updateEncounter);
        $stmt->execute([':encounter_id' => $encounter_id]);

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
