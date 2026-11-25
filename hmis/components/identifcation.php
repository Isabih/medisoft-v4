<?php

/**
 * Identification Component
 * Dynamically retrieves Identification data from HMIS API.
 */

// Get selected month from POST/GET depending on where included
$selectedMonth = $_POST['period'] ?? $_GET['month'] ?? null;

// Sanitize
$selectedMonth = trim((string) $selectedMonth, "\"' ");

// Build API endpoint URL
$apiUrl = BASE_URL . "app/api/hmis/identification.php";
if ($selectedMonth) {
	$apiUrl .= "?month=" . urlencode($selectedMonth);
}

// Request API
// 25 Nov 2026: read the data directly. The old HTTP call back to the server carried no login
// cookie, so it failed and this section stayed blank.
$apiResponse = false;
try {
    require_once __DIR__ . '/../../app/controllers/hmis/IdentificationController.php';
    $apiResponse = json_encode(['status' => 'success'] + (new IdentificationController())->get($selectedMonth !== '' ? $selectedMonth : null));
} catch (Throwable $e) {
    error_log('[hmis IdentificationController] ' . $e->getMessage());
}
$data = null;

if ($apiResponse !== false) {
	$json = json_decode($apiResponse, true);
	if (isset($json['status']) && $json['status'] === 'success') {
		$data = $json['identification'];
	}
}

// Default fallback if API fails
$facility = [
	'hc' => '',
	'province' => '',
	'district' => '',
	'hospital' => '',
	'titulaire' => '',
];
$reportMonth = '';
$reportYear = '';

if ($data) {
	$facility = $data['facility'];
	$reportMonth = $data['report_month'];
	$reportYear = $data['report_year'];

	// Convert month code (2025-01 → January)
	if ($reportMonth) {
		$reportMonthName = date("F", strtotime($reportMonth . "-01"));
	} else {
		$reportMonthName = '';
	}
} else {
	$reportMonthName = '';
}

?>

<!-- Section I: Identification -->
<table>
	<tr class="header-row">
		<th colspan="4">I. Identification / Identification</th>
	</tr>
	<tr class="header-row">
		<th colspan="4">A) Report Identification / Identification</th>
	</tr>

	<tr>
		<td width="280">1. Facility Name / Nom de la formation sanitaire</td>
		<td><?php echo htmlspecialchars($facility['hc']); ?></td>

		<td>4. Year / Année</td>
		<td><?php echo htmlspecialchars($reportYear); ?></td>
	</tr>

	<tr>
		<td width="330">2. Catchment Area Population</td>
		<td><!-- empty until API adds this --></td>

		<td>4. Month / Mois</td>
		<td><?php echo htmlspecialchars($reportMonthName); ?></td>
	</tr>
</table>

<table>
	<tr class="header-row">
		<th colspan="4">B) Report Approvals and Processing</th>
	</tr>

	<tr>
		<td width="280">1. Name of Health Center Manager / Nom du Titulaire</td>
		<td><?php echo htmlspecialchars($facility['titulaire']); ?></td>

		<td>3. Date of Data Entry in HMIS</td>
		<td><?php echo date('Y-m-d'); ?></td>
	</tr>

	<tr>
		<td width="330">2. Signature</td>
		<td></td>
		<td>4. Signature</td>
		<td></td>
	</tr>
</table>