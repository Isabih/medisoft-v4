<?php
include __DIR__ . '/../link.php';
include __DIR__ . '/hie_credential.php';

$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
$fid = $result->fetch_assoc()['fosaid'];

$fosaid = formatNumber($fid);

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

// Fetch clients who do not have UPIDs
$clientsQuery = "SELECT client_id, document_number, upid_id, document_type
FROM upids
WHERE upid = '' 
AND document_number IS NOT NULL 
AND document_number NOT LIKE 'TP%';
";
$result = mysqli_query($link, $clientsQuery);

if (!$result) {
    die("Error fetching clients: " . mysqli_error($link));
}

// Check if any rows exist
$hasRows = mysqli_num_rows($result) > 0;

if ($hasRows) {
    while ($client = mysqli_fetch_assoc($result)) {
        $nida = $client['document_number'];
        $clientId = $client['client_id'];
        $upid_id = $client['upid_id'];
        $docType = $client['document_type'];

        // Prepare the payload for the API
        $data = json_encode([
            "documentType" => $docType,
            "documentNumber" => $nida,
            "fosaid" => $fosaid
        ]);
        $url = $hie_url . '/api/v1/citizens/getCitizen';

        // Initialize cURL session
        $ch = curl_init($url);

        // Set cURL options
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, "$hie_username:$hie_password");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data)
        ]);

        // Execute the request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            $apiResult = json_decode($response, true);

            // Debug: Log API response
            error_log("API Response for Client ID $clientId: " . json_encode($apiResult));

            if (isset($apiResult['status']) && $apiResult['status'] === 'ok' && !empty($apiResult['data']['upi'])) {
                $upid = $apiResult['data']['upi'];

                // Ensure UPID is unique before inserting
                $checkQuery = "SELECT upid FROM upids WHERE upid = '$upid'";
                $checkResult = mysqli_query($link, $checkQuery);

                if (mysqli_num_rows($checkResult) == 0) {  // If UPID does not already exist
                    // Update the UPID in `upids` table
                    $updateQuery = "UPDATE upids SET upid = '$upid' WHERE upid_id = '$upid_id'";

                    if (!mysqli_query($link, $updateQuery)) {
                        echo "Error updating UPID for client ID $clientId: " . mysqli_error($link) . "\n";
                    } else {
                        echo "Successfully updated UPID for client ID $clientId: $upid\n";
                    }
                } else {
                    echo "Skipped UPID insertion: UPID already exists for client ID $clientId: $upid\n";
                }
            } else {
                echo "Failed to generate UPID for client ID $clientId: Check NID $nida - Response: " . json_encode($apiResult) . "\n";
            }
        } else {
            echo "API request failed for client ID $clientId with NID $nida. HTTP Code: $httpCode\n";
        }
    }
} else {
    echo "No clients found needing UPID generation.\n";
}



mysqli_close($link);
function formatNumber($num)
{
    $num = (int)$num;
    $numStr = (string)$num;
    if (strlen($numStr) == 1) {
        return "000" . $numStr;
    } elseif (strlen($numStr) == 2) {
        return "00" . $numStr;
    } elseif (strlen($numStr) == 3) {
        return "0" . $numStr;
    } else {
        return $numStr;
    }
}
