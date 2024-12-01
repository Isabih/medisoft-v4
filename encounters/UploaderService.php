<?php
// Include database connection
include 'link.php';

try {
    // Query to fetch client_id, upid, date, and encounter_id where rhie_status IN (2, 3)
    $query = "SELECT encount_id, client_id, upid, date 
              FROM encounters 
              WHERE rhie_status IN (2, 3)";
    $stmt = $dbh->prepare($query);
    $stmt->execute();

    // Fetch the results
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

            // Combine all data into a single JSON payload
            $encounterJson = [
                "resourceType" => "Encounter",
                "encounter_id" => $encounter_id,
                "client_id" => $client_id,
                "upid" => $upid,
                "date" => $date,
                "labResults" => $labResults,
                "diagnostics" => $diagnostics,
                "orders" => $orders,
                "evaluations" => $evaluations,
            ];

            // Upload the JSON to the API
            $uploadResponse = uploadToApi($encounterJson);

            if ($uploadResponse['success']) {
                // Update rhie_status to 1 for the encounter
                $updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE encount_id = :encount_id";
                $updateStmt = $dbh->prepare($updateEncounter);
                $updateStmt->execute([':encount_id' => $encounter_id]);

                // Update rhie_status to 1 for related tables
                updateTableStatus($dbh, 'lab_results', $client_id, $date);
                updateTableStatus($dbh, 'diag_client', $client_id, $date);
                updateTableStatus($dbh, 'orders', $client_id, $date);
                updateTableStatus($dbh, 'evaluations', $client_id, $date);
                updateTableStatus($dbh, 'evaluations_red', $client_id, $date);
                updateTableStatus($dbh, 'evaluations_yellow', $client_id, $date);
                updateTableStatus($dbh, 'evaluations_old', $client_id, $date);

                echo "<p>Encounter $encounter_id uploaded and updated successfully.</p>";
            } else {
                echo "<p>Failed to upload encounter $encounter_id. Response: {$uploadResponse['response']}</p>";
            }
        }
    } else {
        echo "No encounters found with rhie_status IN (2, 3).";
    }
} catch (PDOException $e) {
    // Handle database errors
    echo "Error: " . $e->getMessage();
}

/**
 * Call a stored procedure with input parameters.
 */
function callProcedure($dbh, $procedureName, $client_id, $date) {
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
 * Upload data to the API.
 */
function uploadToApi($data) {
    $url = "http://197.243.24.138:5001/encounter/upload";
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
        'status_code' => $httpCode
    ];
}

/**
 * Update rhie_status to 1 for a specific table.
 */
function updateTableStatus($dbh, $table, $client_id, $date) {
    try {
        $query = "UPDATE $table SET rhie_status = 1 WHERE client_id = :client_id AND date = :date AND rhie_status IN (2, 3)";
        $stmt = $dbh->prepare($query);
        $stmt->execute([':client_id' => $client_id, ':date' => $date]);
    } catch (PDOException $e) {
        echo "Error updating $table: " . $e->getMessage();
    }
}
?>
