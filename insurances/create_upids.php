<?php
error_reporting(0);
include 'link.php'; // Ensure the database connection is included

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['documentType'], $_POST['documentNumber'])) {
        // Handle UPID generation
        $documentType = $_POST['documentType'];
        $documentNumber = $_POST['documentNumber'];

        // API credentials
        $username = 'medisoft';
        $password = 'medisoft@hie2024';

        // **Determine which API to use based on document type**
        if ($documentType === "UPI") {
            $url = 'http://197.243.24.138:5001/clientregistry/Patient?identifier=' . urlencode($documentNumber);
        } else {
            $url = 'http://197.243.24.138:5001/api/v1/citizens/getCitizen';
            $data = json_encode([
                "documentType" => $documentType,
                "documentNumber" => $documentNumber,
                "fosaid" => "0513"
            ]);
        }

        // Initialize cURL session
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, "$username:$password");
        
        if ($documentType !== "UPI") {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($data)
            ]);
        }

        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            $result = json_decode($response, true);

            if ($documentType === "UPI") {
// Handling response from UPI API
if (!empty($result['entry'][0]['resource'])) {
    $resource = $result['entry'][0]['resource'];

    // Extract UPID
    $upid = htmlspecialchars($resource['id'] ?? 'Not Found');

    // Extract all identifiers into an associative array
    $identifiers = array_column($resource['identifier'], 'value', 'system');

    // Get UPI and NID directly (if exists)
    $documentNumber = $identifiers["NID"] ?? "Not Found";
    $upi = $identifiers["UPI"] ?? "Not Found";
	$documentType = "NID";

    // Extract patient details
    $name = htmlspecialchars(($resource['name'][0]['family'] ?? '') . " " . ($resource['name'][0]['given'][0] ?? 'Unknown'));
    $sex = htmlspecialchars($resource['gender'] ?? 'Unknown');
    $dob = htmlspecialchars($resource['birthDate'] ?? 'Unknown');

    // Extract the place of birth from address
    $place = htmlspecialchars($resource['address'][0]['city'] ?? 'Unknown');
} else {
    $error = "No patient found for the provided UPID.";
}


            } else {
                // Handling response from Citizen API
                if ($result['status'] === 'ok') {
                    $citizen = $result['data'];
                    $upid = htmlspecialchars($citizen['upi']);
                    $name = htmlspecialchars($citizen['postNames'] . " " . $citizen['surName']);
                    $sex = htmlspecialchars($citizen['sex']);
                    $dob = htmlspecialchars($citizen['dateOfBirth']);
                    $place = htmlspecialchars($citizen['placeOfBirth']);
                } else {
                    $error = "Check your ID and try again.";
                }
            }

            // Insert into the database if UPID is found
            if (isset($upid) && $upid !== 'Not Found') {
                $insertQuery = "INSERT INTO upids (upid, document_type, document_number, client_id, status) 
                                VALUES ('$upid', '$documentType', '$documentNumber', 0, 1)";
                mysqli_query($link, $insertQuery);
            }
        } else {
            $error = "Failed to generate UPID. Please check internet and try again (Error Code: $httpCode).<br>
            <form action='' method='post'>
                <button type='submit' class='btn btn-primary' name='continueBtn'>Continue</button>
            </form>";
        }
    }
}
?>


