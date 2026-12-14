<?php
session_start();
// $service = $_GET['service'];
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');
$service = $_GET['service'] ?? '';

/* 2 Nov 2026: these three go into a URL and into SQL further down - accept only what they should be */
if (!is_string($client_id) || !ctype_digit($client_id) || !is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !is_string($service) || !ctype_digit($service)) {
	die("Missing parameters.");
}

// Call the controller in-process. HTTP loopback via app_local_url("http://localhost/...")
// 404s on vhost installs (v2.medisoft.rw) where localhost is a different site.
require_once __DIR__ . '/../../controllers/forms/NurseFormController.php';
$data = (new NurseFormController())->getNurseFormData($client_id, $date, $service);

if (!$data || ($data['status'] ?? '') !== 'success') {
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
// MUSA Percentage mode (Settings > Insurance Billing): the patient pays the configured
// share of the insured total (0% for category 1), the insurer the rest.
$musaBilling = $data['musaBilling'] ?? ['percentage_mode' => false, 'patient_share' => 0];
if (!empty($musaBilling['percentage_mode'])) {
	$tm_frw = round($tot_frw * ($musaBilling['patient_share'] / 100), 2);
	$balance = $tot_frw - $tm_frw;
} elseif ($patient['categorie'] != 1) {
	$balance = $tot_frw - $tm_frw;
} else {
	$tm_frw = 0;
	$balance = $tot_frw;
}
