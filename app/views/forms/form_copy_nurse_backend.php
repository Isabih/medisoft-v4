<?php
session_start();
// $service = $_GET['service'];
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');
$service = $_GET['service'] ?? '';

if (!$client_id || !$date || !$service) {
	die("Missing parameters.");
}

// Host + app root derived from the request instead of hardcoded, so this
// still resolves after the app is moved to a different vhost/directory.
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$appRoot = rtrim(dirname(dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])))), '/');
$apiUrl = "{$isHttps}://{$host}{$appRoot}/app/api/forms/nurse_form_api.php?client_id={$client_id}&date={$date}&service={$service}";
$response = file_get_contents($apiUrl);

if ($response === false) {
	die("Failed to connect to API.");
}

$data = json_decode($response, true);

if (!$data || $data['status'] !== 'success') {
	echo "<script>alert('You didn't give him any order or diagnostic.');</script>";
}
// if no order found 
if (!$data['order']) {
	echo "<script>alert('You didn't give him any order or diagnostic.');</script>";
}else{
	$order = $data['order'];
}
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
	$divHeight = 696;
} elseif ($insuredCount >= 24 && $insuredCount <= 28) {
	$fontSize = "7.5px";
	$divHeight = 780;
} elseif ($insuredCount >= 29) {
	$fontSize = "7px";
	$divHeight = 850;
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

// Calculate the exact total of the displayed sections (excluding TM)
$tot_frw = 0;
$sectionsToSum = ['consultation', 'laboratory', 'hospitalisation', 'consumables', 'medicines', 'ambulance', 'other'];
foreach ($sectionsToSum as $sec) {
	if (!empty($billingDetails[$sec])) {
		foreach ($billingDetails[$sec] as $item) {
			$tot_frw += $item['total'];
		}
	}
}

$tm_frw = 0;
if (!empty($billingDetails['tm'])) {
    foreach ($billingDetails['tm'] as $tmItem) {
        $tm_frw += $tmItem['total'];
    }
}

$balance = 0;
if ($patient['categorie'] != 1) {
	$balance = $tot_frw - $tm_frw;
} else {
	$tm_frw = 0;
	$balance = $tot_frw;
}
