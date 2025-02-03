<?php
error_reporting(0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['documentType'], $_POST['documentNumber'])) {
		// Handle UPID generation
		$documentType = $_POST['documentType'];
		$documentNumber = $_POST['documentNumber'];
		$result = $link->query("SELECT fosaid FROM address WHERE address_id = 1");  
		$fid = $result->fetch_assoc()['fosaid']; 

		$fosaid =formatNumber($fid);
		
		// API credentials and URL
		$username = 'medisoft';
		$password = 'medisoft@hie2024';
		$url = 'http://197.243.24.138:5001/api/v1/citizens/getCitizen';

		// Prepare the payload
		$data = json_encode([
			"documentType" => $documentType,
			"documentNumber" => $documentNumber,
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
		curl_close($ch);

		if ($httpCode == 200) {
			$result = json_decode($response, true);

			if ($result['status'] === 'ok') {
				$citizen = $result['data'];
				$upid = htmlspecialchars($citizen['upi']);
				$name = htmlspecialchars($citizen['postNames'] . " " . $citizen['surName']);
				$sex = htmlspecialchars($citizen['sex']);
				$dob = htmlspecialchars($citizen['dateOfBirth']);
				$place = htmlspecialchars($citizen['placeOfBirth']);
				$insertQuery = "INSERT INTO upids (upid, document_type, document_number, client_id, status) VALUES ('$upid', '$documentType', '$documentNumber', 0, 1)";
				if (mysqli_query($link, $insertQuery)) {
					// echo '<script>alert("' . $upid . '--up--' . $documentType . '--ty--' . $documentNumber . '");</script>';
				}
			} else {
				$error = "Check your ID and try again.";
			}

		} else {
			$error = 'Failed to generate UPID. Please check internet and try again: $httpCode.<br>
			<form action="" method="post">
			<button type="submit" class="btn btn-primary" name="continueBtn">Continue</button>
			</form>
			';
		}
	}
}

function formatNumber($num) {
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