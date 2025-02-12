<?php
include '../link.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

if (!$link) {
    die("Database connection failed: " . mysqli_connect_error());
}

// API credentials and URL
$username = 'medisoft';
$password = 'medisoft@hie2024';
$url = 'http://197.243.24.138:5001/api/v1/citizens/getCitizen';

do {
    // Fetch clients with `nida` not null and not present in `upids`
    $clientsQuery = "
    SELECT client_id, nida 
    FROM clients 
    WHERE nida IS NOT NULL 
    AND client_id NOT IN (SELECT client_id FROM upids)
    AND nida NOT IN (SELECT document_number FROM upids)
";
    $result = mysqli_query($link, $clientsQuery);

    if (!$result) {
        die("Error fetching clients: " . mysqli_error($link));
    }

    // Check if $result contains any rows
    $hasRows = mysqli_num_rows($result) > 0;

    if ($hasRows) {
        while ($client = mysqli_fetch_assoc($result)) {
            $nida = $client['nida'];
            $clientId = $client['client_id'];

            // Prepare the payload for the API
            $data = json_encode([
                "documentType" => "NID",
                "documentNumber" => $nida,
                "fosaid" => "0513"
            ]);

            // Initialize cURL session
            $ch = curl_init($url);

            // Set cURL options
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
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

                if ($apiResult['status'] === 'ok') {
                    $upid = $apiResult['data']['upi'];
                    $docType = "NID";
                    $documentNumber = $nida;

                    // **Check if UPID already exists in the database**
                    $checkQuery = "SELECT COUNT(*) AS count FROM upids WHERE upid = '$upid'";
                    $checkResult = mysqli_query($link, $checkQuery);
                    $row = mysqli_fetch_assoc($checkResult);

                    if ($row['count'] == 0) {
                        // **Insert only if the UPID does not exist**
                        $insertQuery = "INSERT INTO upids (upid, document_type, document_number, client_id, status) 
                                        VALUES ('$upid', '$docType', '$documentNumber', $clientId, 1)";

                        if (!mysqli_query($link, $insertQuery)) {
                            echo "❌ Error inserting UPID for client ID $clientId: " . mysqli_error($link) . "\n";
                        } else {
                            echo "✅ Successfully inserted UPID for client ID $clientId: $upid\n";
                        }
                    } else {
                        echo "⚠️ Skipping UPID for client ID $clientId: $upid already exists.\n";
                    }
                } else {
                    echo "❌ Failed to generate UPID for client ID $clientId: Check NID $nida\n";
                }
            } else {
                echo "❌ API request failed for client ID $clientId with NID $nida. HTTP Code: $httpCode\n";
            }
        }
    }
} while ($hasRows); // Continue until no eligible clients remain

echo "✅ All UPIDs generated and inserted successfully.\n";
mysqli_close($link);
?>
