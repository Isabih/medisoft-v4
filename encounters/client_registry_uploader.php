<?php
include '../link.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
include 'hie_credential.php';
try {
    $date = date('Y-m-d');
    // Fetch UPIDs with status 0, 1, or 3
    $stmt = $dbh->prepare("SELECT up.upid FROM upids up WHERE up.client_id !=0 AND up.status IN (0, 1, 3) AND EXISTS ( SELECT 1 FROM encounters e WHERE e.upid = up.upid )");
    $stmt->execute();
    $upids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($upids)) {
        throw new Exception("No UPIDs found with status 0, 1, or 3.");
    }

    foreach ($upids as $upid) {
        // Fetch client data for the UPID
        $dataStmt = $dbh->prepare("CALL GetClientUpidDataByUpid(:upid)");
        $dataStmt->bindParam(':upid', $upid, PDO::PARAM_STR);
        $dataStmt->execute();
        $data = $dataStmt->fetch(PDO::FETCH_ASSOC);
        $dataStmt->closeCursor(); // Ensure all result sets are consumed

        if (!$data) {
            echo "No data found for UPID: $upid. Skipping...\n";
            continue;
        }
        if ($data['gender'] == 'm') {
            $genda = 'male';
        } else {
            $genda = 'female';
        }

        if ($data['state_id'] == 1) {
            $province = 'Eastern Province';
        } elseif ($data['state_id'] == 2) {
            $province = 'Kigali Province';
        } elseif ($data['state_id'] == 3) {
            $province = 'Northern Province';
        } elseif ($data['state_id'] == 4) {
            $province = 'Southern Province';
        } elseif ($data['state_id'] == 5) {
            $province = 'Western Province';
        } else {
            $province = '';
        }

        $full_name = trim($data['full_names']);
        $parts = explode(' ', $full_name);

        // Separate into given name (first part) and family name (remaining part)
        $given_name = $parts[0];
        $family_name = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';

        // Prepare JSON data
        $clientData = [
            "resourceType" => "Patient",
            "age" => (int)$data['age'],
            "name" => [
                [
                    "given" => $given_name,
                    "family" => $family_name
                ]
            ],
            "gender" => strtolower($genda),
            "sex" => strtolower($genda),
            "id" => $data['UPID'],
            "telecom" => [
                "system" => "phone",
                "use" => "mobile",
                "value" => $data['phone']
            ],
            "address" => [
                [
                    "country" => $data['country'],
                    "state" => $province,
                    "district" => $data['district'],
                    "line" => $data['line'] . "|postal",
                    "city" => $province,
                    "text" => null,
                    "postalCode" => null,
                    "type" => "physical"
                ],
                [
                    "country" => $data['country'],
                    "state" => $province,
                    "district" => $data['district'],
                    "line" => $data['line'] . "|RESIDENTIAL",
                    "city" => $province,
                    "text" => null,
                    "postalCode" => null,
                    "type" => "physical"
                ]
            ],
            "contact" => [
                [
                    "gender" => "male",
                    "name" => [
                        "family" => "FATHER NAME"
                    ]
                ],
                [
                    "gender" => "female",
                    "name" => [
                        "family" => "MOTHER NAME"
                    ]
                ],
                [
                    "gender" => "male",
                    "name" => [
                        "family" => "SPOUSE NAME"
                    ]
                ]
            ],
            "identifier" => [
                [
                    "system" => "NID",
                    "value" => $data['nid']
                ],
                [
                    "system" => "UPI",
                    "value" => $data['UPID']
                ],
                [
                    "system" => "NIN"
                ],
                [
                    "system" => "NID_APPLICATION_NUMBER"
                ],
                [
                    "system" => "PASSPORT"
                ]
            ],
            "extension" => [
                [
                    "url" => "https://hl7.org/fhir/StructureDefinition/patient-nationality",
                    "valueCodeableConcept" => [
                        "coding" => [

                            [
                                "system" => "NATIONALITY"
                            ],
                            [
                                "system" => "RELIGION"
                            ],
                            [
                                "system" => "EDUCATIONAL_LEVEL"
                            ],
                            [
                                "system" => "PROFESSION"
                            ]
                        ]
                    ]
                ]
            ],
            "birthDate" => $data['birthdate']
        ];

        // Display the payload in the console
        echo "<script>console.log('Payload for UPID $upid:', " . json_encode($clientData, JSON_PRETTY_PRINT) . ");</script>";

        // Send data to the API
        $url = "$hie_url/clientregistry/Patient";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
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
            "Client with UPID: $upid successfully registered.\n";
            $updateEncounter =  $dbh->prepare("UPDATE encounters SET rhie_status = 1 WHERE type ='encounter' AND upid =:upid");
            $updateEncounter->bindParam(':upid', $upid, PDO::PARAM_STR);
            $updateEncounter->execute();
        } else {
            // Handle server error messages
            $errorMessage = isset($responseData['message']) ? $responseData['message'] : "Unknown error";
            $errorCode = isset($responseData['code']) ? $responseData['code'] : $httpCode;

            echo "Failed to register client with UPID: $upid.\n";
            echo "HTTP Status Code: $httpCode\n";
            echo "Error Message: $errorMessage\n";
            echo "Error Code: $errorCode\n";

            // Optionally update the status to indicate an error
            $updateErrorStmt = $dbh->prepare("UPDATE upids SET status = 3 WHERE upid = :upid");
            $updateErrorStmt->bindParam(':upid', $upid, PDO::PARAM_STR);
            $updateErrorStmt->execute();
        }
    }
} catch (Exception $e) {
    // Handle exceptions
    echo "Error from here line 144: " . $e->getMessage() . "\n";
}
