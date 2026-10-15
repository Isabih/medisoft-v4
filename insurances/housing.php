<?php
include __DIR__ . '/../encounters/hie_credential.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['documentType'], $_POST['documentNumber'])) {
		// Handle UPID generation
		$documentType = $_POST['documentType'];
		$documentNumber = $_POST['documentNumber'];

		// API credentials and URL
		$username = $hie_username;
		$password = $hie_password;
		$url = $hie_url . '/api/v1/citizens/getCitizen';

		// Prepare the payload
		$data = json_encode([
			"documentType" => $documentType,
			"documentNumber" => $documentNumber,
			"fosaid" => "0022"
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
				$dobPlace = htmlspecialchars($citizen['dateOfBirth'] . " - " . $citizen['placeOfBirth']);
			} else {
				$error = "Failed to retrieve citizen data.";
			}
		} else {
			$error = "Failed to generate UPID. HTTP Status Code: $httpCode.";
		}
	}
}

?>

<head>
	<meta charset="utf-8">
	<title>.::Home::.</title>
	<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
	<script src="../bootstrap/js/jquery.min.js"></script>
	<script src="../bootstrap/js/bootstrap.min.js"></script>
	<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
	<link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
	<link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
	<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
	<link rel="stylesheet" href="../css/home.css">

	<style>
		body {
			margin: 0;
			padding: 0;
			background-image: url('../img/31.jpg');
			background-size: cover;
			background-attachment: fixed;
			font-family: 'Arial', sans-serif;
			line-height: 1.6;
		}

		fieldset {
			border: 1px solid #c0c0c0;
			margin-bottom: 20px;
			padding: 20px;
		}

		legend {
			font-size: 1.2em;
		}

		p {
			font-size: 0.9em;
		}
	</style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
	<div class="container-fluid ">
		<div class="container">
			<!-- header section -->
			<?php
			require "../php/header.php";
			createHeaderInsurances('home', 'Home', 'Insurance & UPID generate');
			?>
			<!-- header section end -->
			<div class="card border border-white" style="height: 460px;">
				<div class="card-body">
					<div class="row">
						<div class="col-md-5">

						</div>
					</div>
					<div class="row m-3 p-3">


					</div>
				</div>
			</div>
		</div>
	</div>

	<script>
		const insuranceForm = document.getElementById('insuranceForm');
		const insuranceDropdown = document.getElementById('insuranceDropdown');

		insuranceForm.addEventListener('submit', function(e) {
			e.preventDefault();
			const selectedLink = insuranceDropdown.value;

			if (selectedLink) {
				// Redirect to the selected page with POST data
				insuranceForm.action = selectedLink;
				insuranceForm.method = "POST";
				insuranceForm.submit();
			} else {
				alert('Please select an insurance option.');
			}
		});
	</script>
	<?php include(__DIR__ . '/../foot.php'); ?>