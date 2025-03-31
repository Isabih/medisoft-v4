<?php
include '../link.php';
include '../encounters/hie_credential.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

if (!$link) {
    die("❌ Database connection failed: " . mysqli_connect_error());
}

// HIE Credentials
$username = $hie_username;
$password = $hie_password;
$url = $hie_url . '/api/v1/citizens/getCitizen';

// Fetch FOSA ID
$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
if (!$result) {
    die("❌ Error fetching FOSA ID: " . mysqli_error($link));
}
$fid = $result->fetch_assoc()['fosaid'] ?? null;
if (!$fid) {
    die("❌ FOSA ID is null or empty. Check the database.");
}
$fosaid = formatNumber($fid);

$generatedCount = 0;
$skippedCount = 0;
$skippedRecords = [];

do {
    // Fetch patients whose NIDA is not in `upid_patients`
    $patientsQuery = "SELECT nida, patient_id, client_id FROM patients 
                      WHERE nida IS NOT NULL AND rhie_status = 0 OR rhie_status = 3
                      AND NOT EXISTS (SELECT 1 FROM upid_patients WHERE upid_patients.client_id = patients.client_id AND upid_patients.document_number = patients.nida) 
                      LIMIT 50";

    $result = mysqli_query($link, $patientsQuery);
    if (!$result) {
        die("❌ Error fetching patients: " . mysqli_error($link));
    }

    $hasRows = mysqli_num_rows($result) > 0;
    if (!$hasRows) {
        break;
    }

    while ($client = mysqli_fetch_assoc($result)) {
        $nida = $client['nida'];
        $clientId = $client['client_id'];
        $patientId = $client['patient_id'];

        // Prepare API request
        $data = json_encode([
            "documentType" => "NID",
            "documentNumber" => $nida,
            "fosaid" => $fosaid
        ]);

        // Initialize cURL session
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data)
        ]);

        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            $apiResult = json_decode($response, true);
            if ($apiResult['status'] === 'ok') {
                $upid = $apiResult['data']['upi'];

                // Insert into `upid_patients`
                $insertQuery = "INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status) 
                                VALUES ('$upid', 'NID', '$nida', $patientId, $clientId, 1)";

                if (!mysqli_query($link, $insertQuery)) {
                    if (mysqli_errno($link) == 1062) { // Duplicate entry error
                        $skippedRecords[] = "Client ID: $clientId, UPID: $upid (Duplicate UPID)";
                        $skippedCount++;
                    } else {
                        echo "❌ Error inserting UPID for client ID $clientId: " . mysqli_error($link) . "\n";
                    }
                } else {
                    $generatedCount++;
                    // ✅ Update rhie_status to 1
                    $updateSuccessQuery = "UPDATE patients SET rhie_status = 1 WHERE patient_id = $patientId";
                    mysqli_query($link, $updateSuccessQuery);
                }
            } else {
                echo "⚠️ Failed to generate UPID for client ID $clientId: Check NID $nida\n";
                // ❌ Update rhie_status to 3
                $updateFailQuery = "UPDATE patients SET rhie_status = 3 WHERE patient_id = $patientId";
                mysqli_query($link, $updateFailQuery);
            }
        } else {
            echo "❌ API request failed for client ID $clientId with NID $nida. HTTP Code: $httpCode\n";
            // ❌ Update rhie_status to 3
            $updateFailQuery = "UPDATE patients SET rhie_status = 3 WHERE patient_id = $patientId";
            mysqli_query($link, $updateFailQuery);
        }
    }
} while ($hasRows);

echo "✅ Successfully generated upid_patients: $generatedCount\n";
echo "⚠️ Skipped (Duplicates): $skippedCount\n";

if ($skippedCount > 0) {
    echo "⚠️ Skipped Records:\n";
    foreach ($skippedRecords as $record) {
        echo "- $record\n";
    }
}

function formatNumber($num)
{
    return str_pad((int)$num, 4, "0", STR_PAD_LEFT);
}

mysqli_close($link);
