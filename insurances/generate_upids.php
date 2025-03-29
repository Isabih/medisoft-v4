<?php
include '../link.php';
include '../encounters/hie_credential.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

if (!$link) {
    die("Database connection failed: " . mysqli_connect_error());
} else {
    echo "Database connected successfully.\n";
}


$username = $hie_username;
$password = $hie_password;
$url = $hie_url . '/api/v1/citizens/getCitizen';
$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
$fid = $result->fetch_assoc()['fosaid'];
$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
if (!$result) {
    die("Error fetching FOSA ID: " . mysqli_error($link));
}
$row = $result->fetch_assoc();
$fid = $row['fosaid'] ?? null;

if (!$fid) {
    die("FOSA ID is null or empty. Check the database.");
}

$fosaid = formatNumber($fid);

do {
    // Fetch patients with `nida` not null and not present in `upids`
    $patientsQuery = "SELECT patient_id, nida FROM patients WHERE nida IS NOT NULL AND patient_id NOT IN (SELECT client_id FROM upids)";
    $result = mysqli_query($link, $patientsQuery);
    
    if (!$result) {
        die("Error fetching patients: " . mysqli_error($link));
    }
    
    if (mysqli_num_rows($result) === 0) {
        die("No patients found with NIDA not NULL and not in UPIDs.");
    }
    

    // Check if $result contains any rows
    $hasRows = mysqli_num_rows($result) > 0;

    if ($hasRows) {
        while ($client = mysqli_fetch_assoc($result)) {
            $nida = $client['nida'];
            $clientId = $client['patient_id'];

            // Prepare the payload for the API
            $data = json_encode([
                "documentType" => "NID",
                "documentNumber" => $nida,
                "fosaid" => $fosaid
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
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
            die("cURL Error: " . $curlError);
            }
            
            // echo "API Response: " . $response . "\n";
            // echo "HTTP Code: " . $httpCode . "\n";

            if ($httpCode == 200) {
                $apiResult = json_decode($response, true);

                if ($apiResult['status'] === 'ok') {
                    $upid = $apiResult['data']['upi'];
                    $docType = "NID";
                    $documentNumber = $nida;

                    // Insert the UPID into the `upids` table
                    $insertQuery = "INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES ('$upid', '$docType', '$documentNumber', $clientId, 1)";

                    if (!mysqli_query($link, $insertQuery)) {
                        echo "Error inserting UPID for client ID $clientId: " . mysqli_error($link) . "\n";
                    } else {
                        echo "Successfully inserted UPID for client ID $clientId: $upid\n";
                    }
                } else {
                    echo "Failed to generate UPID for client ID $clientId: Check NID $nida\n";
                }
            } else {
                echo "API request failed for client ID $clientId with NID $nida. HTTP Code: $httpCode\n";
            }
        }
    }
} while ($hasRows); // Continue until no eligible patients remain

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

echo "All UPIDs generated and inserted successfully.\n";
mysqli_close($link);
