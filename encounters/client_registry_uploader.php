<?php
include '../link.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
include 'hie_credential.php';

if ($argc < 2) {
    die("Client ID is required!\n");
}

$clientID = $argv[1];
echo "Processing Client ID: $clientID\n";

// Define log file
$logFile = 'client_registry_log.txt';

// Function to log messages
function logMessage($message)
{
    global $logFile;
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - $message\n", FILE_APPEND);
}

try {
    $date = date('Y-m-d');

    // Fetch UPIDs with status 0, 1, or 3
    $stmt = $dbh->prepare("SELECT DISTINCT u.upid FROM upids u JOIN orders o ON u.client_id = o.client_id WHERE u.status IN (0, 1, 3) AND u.client_id = $clientID ORDER BY u.upid ASC");
    $stmt->execute();
    $upids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($upids)) {
        logMessage("No UPIDs found with status 0, 1, or 3.");
        exit();
    }

    foreach ($upids as $upid) {
        // Fetch client data for the UPID
        $dataStmt = $dbh->prepare("CALL GetClientUpidDataByUpid(:upid)");
        $dataStmt->bindParam(':upid', $upid, PDO::PARAM_STR);
        $dataStmt->execute();
        $data = $dataStmt->fetch(PDO::FETCH_ASSOC);
        $dataStmt->closeCursor();

        if (!$data) {
            logMessage("No data found for UPID: $upid. Skipping...");
            continue;
        }

        $genda = ($data['gender'] == 'm') ? 'male' : 'female';

        $provinces = [
            1 => 'Eastern Province',
            2 => 'Kigali Province',
            3 => 'Northern Province',
            4 => 'Southern Province',
            5 => 'Western Province'
        ];
        $province = $provinces[$data['state_id']] ?? '';

        $full_name = trim($data['full_names']);
        $parts = explode(' ', $full_name);
        $given_name = $parts[0];
        $family_name = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        // Prepare JSON data
        $clientData = [
            "resourceType" => "Patient",
            "age" => (int)$data['age'],
            "name" => [
                ["given" => $given_name, "family" => $family_name]
            ],
            "gender" => strtolower($genda),
            "id" => $data['UPID'],
            "telecom" => ["system" => "phone", "use" => "mobile", "value" => $data['phone']],
            "address" => [
                ["country" => $data['country'], "state" => $province, "district" => $data['district'], "line" => $data['line'] . "|postal", "type" => "physical"],
                ["country" => $data['country'], "state" => $province, "district" => $data['district'], "line" => $data['line'] . "|RESIDENTIAL", "type" => "physical"]
            ],
            "identifier" => [
                ["system" => "NID", "value" => $data['nid']],
                ["system" => "UPI", "value" => $data['UPID']]
            ],
            "birthDate" => $data['birthdate']
        ];

        // Send data to API
        $url = "$hie_url/clientregistry/Patient";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
        curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($clientData));

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Parse the response
        $responseData = json_decode($response, true);

        if ($httpCode == 201) {
            // Update the status to 2 (Uploaded)
            $updateStmt = $dbh->prepare("UPDATE upids SET status = 2 WHERE upid = :upid");
            $updateStmt->bindParam(':upid', $upid, PDO::PARAM_STR);
            $updateStmt->execute();

            $updateEncounter = $dbh->prepare("UPDATE encounters SET rhie_status = 1 WHERE type ='encounter' AND upid =:upid");
            $updateEncounter->bindParam(':upid', $upid, PDO::PARAM_STR);
            $updateEncounter->execute();

            logMessage("Client with UPID: $upid successfully registered.");
        } else {
            // Handle error messages
            $errorMessage = $responseData['message'] ?? "Unknown error";
            $errorCode = $responseData['code'] ?? $httpCode;

            logMessage("Failed to register client with UPID: $upid. HTTP Status Code: $httpCode, Error Message: $errorMessage, Error Code: $errorCode");

            // Optionally update the status to indicate an error
            $updateErrorStmt = $dbh->prepare("UPDATE upids SET status = 3 WHERE upid = :upid");
            $updateErrorStmt->bindParam(':upid', $upid, PDO::PARAM_STR);
            $updateErrorStmt->execute();
        }

        // Prevent output buffer flush errors
        if (ob_get_length()) {
            @ob_flush();
            @flush();
        }
    }
} catch (Exception $e) {
    logMessage("Error: " . $e->getMessage());
}
