<?php
include '../link.php';

try {
	$stmt = $dbh->prepare("CALL GetClientIDAndUPIDForPatient('consumable')");
	$stmt->execute();
	$bundle = $stmt->fetchAll(PDO::FETCH_ASSOC);
	foreach ($bundle as $row) {
		echo "UPID: " . $row['upid'] . "\n";
		$client_id = $row['client_id'];
	}
    	// Call the stored procedure
	$stmt = $dbh->prepare("CALL GetEncounterDetailsID(:client_id)");
	$stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
	$stmt->execute();

	// Fetch and display results
	$encounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
	foreach ($encounts as $encount) {
		echo "Encounter: " . $encount['encounter_encount_id'] . "\n";
		$encounter_encount_id = $encount['encounter_encount_id'];
	}
    // Call the stored procedure to fetch consumable details
    $stmt = $dbh->prepare("CALL GetItemDetailsConsumablesWithEncounters(:client_id)");
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_STR);
    $stmt->execute();

    // Fetch and display results
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        foreach ($results as $row) {
            $item_code = htmlspecialchars($row['item_code']);
            $item_date = htmlspecialchars($row['item_date']);
            $client_id = htmlspecialchars($row['client_id']);
            $item_description = htmlspecialchars($row['item_description']);
            $consumable_encount_id = htmlspecialchars($row['consumable_encount_id']);
            $patient_encount_id = htmlspecialchars($row['patient_encount_id']);
            // $encounter_encount_id = htmlspecialchars($row['encounter_encount_id']);
            $upid = htmlspecialchars($row['upid']);

			$consumableJson = [
				"resourceType" => "ServiceRequest",
				"id" => $consumable_encount_id,
				"text" => [
					"status" => "generated",
					"div" => "<div xmlns='http://www.w3.org/1999/xhtml'>Consumable Orders</div>"
				],
				"status" => "completed",
				"intent" => "order",
				"medicationCodeableConcept" => [
					"coding" => [
						[
							"system" => "http://www.whocc.no/atc",
							"code" => $item_code,
							"display" => $item_description
						]
					]
				],
				"subject" => [
					"reference" => "Patient/" . $upid,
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
				"encounter" => [
					"reference" => "Encounter/" . $encounter_encount_id
				],
				"authoredOn" => $item_date
			];

            // Send the data to the API
            $response = uploadToApi($consumableJson);

            echo "<script>console.log('Payload for CONSUMABLE $upid:', " . json_encode($consumableJson, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . ");</script>";

            if ($response['success']) {
                echo "<p>Consumable for UPID $upid uploaded successfully.</p>";
                echo "<p>Response: {$response['response']}</p>";
                echo "<p>Information Code: {$response['info_code']}</p>";

                updateRhieStatus($dbh, $upid, $client_id, $item_date);
            } else {
                echo "<p>Failed to upload consumable for UPID $upid.</p>";
                echo "<p>Response: {$response['response']}</p>";
                echo "<p>HTTP Status Code: {$response['info_code']}</p>";
            }
        }
    } else {
        
        echo "<div class='text-center'>No data found for consumables.</div>";
    }
} catch (PDOException $e) {
    echo "<div class='text-danger text-center'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}

function uploadToApi($data)
{
    $url = "https://197.243.24.138:5000/shr/ServiceRequest";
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
		$updateEncounter = "UPDATE encounters SET rhie_status = 1 WHERE upid = :upid AND type='consumable'";
        $stmt = $dbh->prepare($updateEncounter);
        $stmt->execute([':upid' => $upid]);

        // Update related tables
       
    } catch (PDOException $e) {
        echo "Error updating rhie_status: " . $e->getMessage();
    }
}
?>
