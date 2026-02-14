<?php
session_start();
// $service = $_GET['service'];
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

if (!$client_id || !$date) {
	die("Missing parameters.");
}

$apiUrl = "http://localhost/hie/medisoft/app/api/forms/nurse_form_api.php?client_id={$client_id}&date={$date}";
$response = file_get_contents($apiUrl);

if ($response === false) {
	die("Failed to connect to API.");
}

$data = json_decode($response, true);

if (!$data || $data['status'] !== 'success') {
	die("Invalid API response.");
}

$order = $data['order'];
$patient = $data['patient'];

/* ----------------------------
   Transformations for display
-----------------------------*/

// Convert sex
$sex = ($patient['sex'] == 1) ? 'Male' : 'Female';

// Convert age (your API returns birthdate)
$birthDate = new DateTime($patient['age']);
$today = new DateTime();
$realAge = $today->diff($birthDate)->y;

// Format service
$service = $order['service'] ?? 'N/A';

// Format voucher
$voucher = $order['voucher_rssb'] ?? 'N/A';

$address = $data['address'];

$district = $address['district'] ?? '';
$health_center = strtoupper($address['hc'] ?? '');

// Format receiver
$receiver = $data['receiverName'] ?? 'N/A';

// Check if order has hospitalisation
$hospitalisation = $data['hasHospitalisation'] ?? false;

// Check if order has new/old case 
$hasNewOldCase = $data['hasNewOldCase'] ?? false;

$insuredCount = $data['insuredOrderCount'] ?? 0;

/* Determine font size */
if ($insuredCount >= 15 && $insuredCount <= 23) {
	$fontSize = "8.5px";
	$divHeight = 530;
} elseif ($insuredCount >= 24 && $insuredCount <= 28) {
	$fontSize = "7.5px";
	$divHeight = 610;
} elseif ($insuredCount >= 29) {
	$fontSize = "7px";
	$divHeight = 750;
} else {
	$fontSize = "9px"; // default
	$divHeight = 650;
}

// Get diagnoses
$primaryDiagnoses = $data['primaryDiagnoses'] ?? [];
$secondaryDiagnoses = $data['secondaryDiagnoses'] ?? [];

$primaryDiagnosesText = !empty($primaryDiagnoses)
	? implode(' /, ', $primaryDiagnoses)
	: '';

$secondaryDiagnosesText = !empty($secondaryDiagnoses)
	? implode(' /, ', $secondaryDiagnoses)
	: '';


// Get billing details
$billingDetails = $data['billingDetails'] ?? [];

// Get beneficiary signature
$beneficiarySignature = $data['beneficiarySignature'] ?? [];
$nurseNames = $data['nurseNames'] ?? [];
$nurseSignatureImage = $data['nurseSignatureImage'] ?? null;
?>

<!DOCTYPE html
	PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">


<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link rel="shortcut icon" href="../../../img//favicon.ico" type="image/x-icon" />
	<link href="../../../dist/css/style.min.css" rel="stylesheet">
	<script type="text/javascript" src="../../../highslide/highslide-with-html.js"></script>
	<link rel="stylesheet" type="text/css" href="../../../highslide/highslide.css" />
	<link rel="stylesheet" href="../../../css/forms.css">
	<script type="text/javascript">
		hs.graphicsDir = '../../../highslide/graphics/';
		hs.outlineType = 'rounded-white';
		hs.wrapperClassName = 'draggable-header';
	</script>
</head>

<body style="background-color:#666;">
	<div class="container" style="background-color:#FFF;">
		<?php
		include 'title_form_copy.php';
		include 'patient_informations.php';
		include 'medical_care_received.php';
		include 'medical_orders.php';
		?>
	</div>
</body>

</html>

<script type="text/javascript">
	let a = document.getElementById('sign')
	let b = document.getElementById('nosign')
	let c = document.getElementById('signature')

	window.print();
	window.addEventListener('beforeprint', (event) => {
		if (a) {
			a.style.display = 'none'
			c.style.display = 'block'
		}
	});

	window.addEventListener('afterprint', (event) => {
		if (a) {
			a.style.display = 'block'
			c.style.display = 'none'
		}
	});
</script>