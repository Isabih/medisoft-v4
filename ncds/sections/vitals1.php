<?php

// Input parameters
$clientId = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? date('Y‑m‑d');

if (!$clientId || !$date) {
	return;
}

error_log("client_id: $clientId, date: $date");

// Build API URLs
$apiUrl        = BASE_URL . "app/api/vitals.php?client_id=$clientId&date=$date";
$pressureUrl   = BASE_URL . "app/api/pressure.php?client_id=$clientId&date=$date";
$tttUrl        = BASE_URL . "app/api/ttt.php?client_id=$clientId&date=$date";

// Fetch TTT data
$tttData = [];
if ($json = file_get_contents($tttUrl)) {
	$decoded = json_decode($json, true);
	if (json_last_error() === JSON_ERROR_NONE) {
		$tttData = $decoded['ttt'] ?? $decoded;
	} else {
		error_log("❌ TTT JSON decode error: " . json_last_error_msg());
	}
}

// Build grouped TTT by mois
$monthlyTTT = [];
foreach ($tttData as $entry) {
	if (isset($entry['mois'], $entry['ttt'], $entry['value'], $entry['ncds'])) {
		$m = (int)$entry['mois'];
		$p = (int)$entry['ttt'];
		$v = (int)$entry['value'];
		$n = is_array($entry['ncds']) ? implode(', ', $entry['ncds']) : htmlspecialchars($entry['ncds']);

		if (!isset($monthlyTTT[$m])) {
			$monthlyTTT[$m] = [
				'value_1' => ['group_66_198' => [], 'add_plus_3' => false],
				'value_2' => [],
				'value_3' => [],
				'value_4' => []
			];
		}

		if ($v === 1) {
			if ($p === 66 || $p === 198) {
				$monthlyTTT[$m]['value_1']['group_66_198'][$p][] = $n;
			} else {
				$monthlyTTT[$m]['value_1']['add_plus_3'] = true;
			}
		} elseif (in_array($v, [2, 3, 4]) && !in_array($p, [66, 198])) {
			$monthlyTTT[$m]["value_$v"][] = $n;
		}
	}
}

// Normalize into final structure
$finalMonthlyTTT = [];
foreach ($monthlyTTT as $m => $data) {
	$vals = [];
	$v1 = [];
	foreach ($data['value_1']['group_66_198'] as $arr) {
		foreach ($arr as $x) $v1[] = $x;
	}
	if ($data['value_1']['add_plus_3']) $v1[] = '+3';
	$vals['value_1'] = $v1;

	for ($i = 2; $i <= 4; $i++) {
		$key = "value_$i";
		$vals[$key] = $data[$key];
	}
	$finalMonthlyTTT[$m] = $vals;
}

// Build display for value_2
$finalValue2 = [];
foreach ($monthlyTTT as $m => $data) {
	$finalValue2[$m] = implode(', ', $data['value_2']);
}

// Fetch pressure data
$monthlyPressure = [];
if ($json = file_get_contents($pressureUrl)) {
	$decoded = json_decode($json, true)['vitals'] ?? [];
	foreach ($decoded as $row) {
		if (isset($row['mois'], $row['vitael'], $row['value'], $row['vitael_id'])) {
			$m = (int)$row['mois'];
			$label = $row['vitael'];
			$val = $row['value'];
			$id = $row['vitael_id'];
			$monthlyPressure[$m] = $monthlyPressure[$m] ?? [];
			$key = ($id === 19 ? "Special Tight $val" : $label);
			$monthlyPressure[$m][$key] = $val;
		}
	}
}

// Fetch vitals
$vitals = [];
$monthlySeverity = array_fill(0, 37, '');
if ($json = file_get_contents($apiUrl)) {
	$decoded = json_decode($json, true);
	foreach ($decoded['vitals'] ?? [] as $row) {
		$id = $row['vitael_id'];
		$k = $row['vitael'];
		$v = $row['value'] ?? null;
		if ($id === 17) {
			$map = [1 => 'Mild', 2 => 'Moderate', 3 => 'Severe'];
			$vitals[$k] = $map[$v] ?? $v;
			if (isset($row['mois'])) {
				$monthlySeverity[$row['mois']] = $vitals[$k];
			}
		} elseif (in_array($id, [4, 6, 7, 8, 9, 10])) {
			$vitals[$k] = $row['comment'] ?? null;
		} else {
			$vitals[$k] = $v;
		}
	}
}

// Build lab results
$labResults = [];
foreach ($decoded['lab_results'] ?? [] as $lab) {
	if (!empty($lab['mois']) && $lab['within_window']) {
		$m = (int)$lab['mois'];
		$eid = (int)$lab['vitael_id'];
		$status = match ((int)$lab['pos_neg_result']) {
			1 => 'Positive',
			2 => $lab['comment'],
			3 => 'Negative',
			4 => 'Not Done',
			default => 'Unknown'
		};
		$labResults[$eid][$m] = $status;
	}
}

// Now you have:
// — $vitals (latest values)
// — $monthlySeverity[mois]
// — $finalMonthlyTTT[mois]
// — $monthlyPressure[mois]
// — $labResults[exam_id][mois]
