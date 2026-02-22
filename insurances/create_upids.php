<?php
error_reporting(0);
include __DIR__ . '/link.php'; // Ensure the database connection is included
// include __DIR__ . '/../encounters/hie_credential.php';
$datePart = date("ymd");
$result = $link->query("SELECT MAX(client_id) AS last_id FROM clients");
$row = $result->fetch_assoc();
$lastId = $row['last_id'] ?? 0;
$nextId = $lastId + 1;
$temp = "TP" . $datePart . formatNumberTemp($nextId);
// $url_for_testing = "http://197.243.24.138:5001";
$official_url = "https://devhie.moh.gov.rw:5000";

// $password_for_testing = "medisoft@hie2024";
$official_password = "Medisoft@hie2025";

// $username_for_testing = "medisoft";
$official_username = "MRS_MEDISOFT";

// $hie_url = $url_for_testing;
$hie_url = $official_url;

// $hie_password = $password_for_testing;
$hie_password = $official_password;

// $hie_username = $username_for_testing;
$hie_username = $official_username;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['documentType'], $_POST['documentNumber'])) {
		// Handle UPID generation
		$documentType = $_POST['documentType'];
		$documentNumber = $_POST['documentNumber'];
		$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");
		$fid = $result->fetch_assoc()['fosaid'];

		$fosaid = formatNumber($fid);

		// API credentials
		$username = $hie_username;
		$password = $hie_password;

		// **Determine which API to use based on document type**
		if ($documentType === "UPI") {
			$url = $hie_url . '/clientregistry/Patient?identifier=' . urlencode($documentNumber);
		} else {
			$url = $hie_url . '/api/v1/citizens/getCitizen';
			$data = json_encode([
				"documentType" => $documentType,
				"documentNumber" => $documentNumber,
				"fosaid" => $fosaid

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

					$dob = !empty($apiData['dateOfBirth']) ? date("Y-m-d", strtotime($apiData['dateOfBirth'])) : '';

					echo json_encode([
						'status' => 'ok',
						'nida' => $apiData['documentNumber'],
						'name' => $apiData['surName'] . ' ' . $apiData['postNames'],
						'full_name' => $apiData['surName'] . ' ' . $apiData['postNames'],
						'district' => $apiData['domicileDistrict'],
						'sector' => $apiData['domicileSector'],
						'cell' => $apiData['domicileCell'],
						'insurance' => '',
						'chef' => $apiData['fatherName'],
						'dob' => $dob,
						'upid' => $apiData['upi']
					]);
					exit;
				} else {
					$error = "Check your ID and try again.";
				}
			}

			if ($documentType == "TEMPID")
				$documentNumber = $temp;
			// Insert into the database if UPID is found
			if (isset($upid) && $upid !== 'Not Found') {
				$insertQuery = "INSERT INTO upids (upid, document_type, document_number, client_id, status) 
                                VALUES ('$upid', '$documentType', '$documentNumber', 0, 1)";
				mysqli_query($link, $insertQuery);
			}
		} else {
			$error = "Failed to generate UPID. Please check internet and try again (Error Code: $httpCode).<br>
            <form action='' method='post'>
							<input type='hidden' name='skip_to_insurance' value='Refresh'>
							<button type='submit' class='btn btn-primary' name='continueBtn'>Continue</button>
            </form>";
		}
	}
}


function formatNumber($num)
{
	$num = (int) $num;
	$numStr = (string) $num;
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

function formatNumberTemp($num)
{
	$num = (int) $num;
	$numStr = (string) $num;
	if (strlen($numStr) == 1) {
		return "0000000" . $numStr;
	} elseif (strlen($numStr) == 2) {
		return "000000" . $numStr;
	} elseif (strlen($numStr) == 3) {
		return "00000" . $numStr;
	} elseif (strlen($numStr) == 4) {
		return "0000" . $numStr;
	} elseif (strlen($numStr) == 5) {
		return "000" . $numStr;
	} elseif (strlen($numStr) == 6) {
		return "00" . $numStr;
	} elseif (strlen($numStr) == 7) {
		return "0" . $numStr;
	} else {
		return $numStr;
	}
}
