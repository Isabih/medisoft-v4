
<?php
require_once __DIR__ . '/../models/ClientData.php';

class VitalSignsController
{
	private $db;

	public function __construct($db)
	{
		$this->db = $db;
	}

	public function getVitalSignsByMois($clientId, $mois, $fallbackDate = null)
	{
		try {
			$model = new ClientData($this->db);

			// fallback: derive mois if missing
			if (!$mois && $fallbackDate) {
				$dateObj = new DateTime($fallbackDate);
				$now = new DateTime();
				$mois = $now->diff($dateObj)->m + ($now->diff($dateObj)->y * 12);
			}

			// 1. Pressure, BMI, height (flat values)
			$pressureBmiHeightStmt = $model->getVitalSignsPressureBmiHeight($clientId, $fallbackDate);
			$pressureBmiHeightRaw = $pressureBmiHeightStmt->fetchAll(PDO::FETCH_ASSOC);

			$pressureBmiHeight = [];
			foreach ($pressureBmiHeightRaw as $row) {
				if (isset($row['name'], $row['value'])) {
					$pressureBmiHeight[$row['name']] = $row['value'];
				}
			}

			// 2. General vitals (not pressure)
			$vitalsStmt = $model->getVitalSignsWithNames($clientId, $fallbackDate);
			$vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);

			// ✅ 3. Pressure vitals for ALL mois (corrected)
			$pressureStmt = $model->getVitalSignsPressureOnlyAllMois($clientId);  // <-- Corrected here
			$pressureVitals = $pressureStmt->fetchAll(PDO::FETCH_ASSOC);


			// Inside getVitalSignsByMois()
			$monthlyPressure = array_fill(0, 37, []);

			foreach ($pressureVitals as $row) {
				if (!isset($row['mois'], $row['vitael_id'], $row['value'])) continue;

				$moisIndex = (int)$row['mois'];
				$vitaelId = (int)$row['vitael_id'];
				$value = $row['value'];

				if (!isset($monthlyPressure[$moisIndex])) {
					$monthlyPressure[$moisIndex] = [];
				}

				if ($vitaelId === 19) {
					$monthlyPressure[$moisIndex]['diagnosis_value'] = (int)$value;
				} elseif ($vitaelId === 11) {
					$monthlyPressure[$moisIndex]['systolic'] = (int)$value;
				} elseif ($vitaelId === 12) {
					$monthlyPressure[$moisIndex]['diastolic'] = (int)$value;
				}
			}


			// 4. Lab results
			$labs = $model->getLabResultsForClientWithWindow($clientId, $fallbackDate);

			// 5. Monthly severity (vital ID 17)
			$v17Stmt = $model->getMonthlyVitalClassification($clientId);
			$v17Data = $v17Stmt->fetchAll(PDO::FETCH_ASSOC);

			$severityMap = [1 => 'Mild', 2 => 'Moderate', 3 => 'Severe'];
			$monthlyVitalsByMois = array_fill(0, 37, '');

			foreach ($v17Data as $row) {
				if (!isset($row['value'], $row['mois'])) continue;

				$moisIndex = (int)$row['mois'];
				$monthlyVitalsByMois[$moisIndex] = $severityMap[$row['value']] ?? $row['value'];
			}

			// Combine vitals and pressure (raw arrays, no deduplication)
			$mergedVitals = array_merge($vitals, $pressureVitals);

			return [
				'success' => true,
				'client_id' => $clientId,
				'mois' => $mois,
				'pressure_bmi_height' => $pressureBmiHeight,
				'vitals' => $mergedVitals,
				'lab_results' => $labs,
				'monthly_severity_17' => $monthlyVitalsByMois,
				'monthly_pressure' => $monthlyPressure  // ✅ Now correctly filled
			];
		} catch (Exception $e) {
			error_log("❌ Exception in getVitalSignsByMois: " . $e->getMessage());
			return [
				'success' => false,
				'message' => 'An error occurred while fetching data by mois.'
			];
		}
	}




	public function getTTTByMois($clientId, $mois = null, $fallbackDate = null)
	{
		try {
			$model = new ClientData($this->db);

			// Derive mois from date if not explicitly provided
			if ($mois === null && $fallbackDate) {
				$dateObj = new DateTime($fallbackDate);
				$enrollment = new DateTime('2020-01-01'); // Replace if dynamic
				$mois = $dateObj->diff($enrollment)->m + ($dateObj->diff($enrollment)->y * 12);
			}

			// Initialize structure with 37 empty strings for each disease
			$finalMonthlyTTT = [
				'asthma' => array_fill(0, 37, ''),
				'diabete' => array_fill(0, 37, ''),
				'heart_failure' => array_fill(0, 37, ''),
				'hypertension' => array_fill(0, 37, '')
			];

			// Fetch data from model
			$data = $model->getTTTWithProductsByMois($clientId);

			foreach ($data as $row) {
				if (!isset($row['mois'], $row['value'])) {
					continue;
				}

				$moisIndex = (int)$row['mois'];
				$value = trim($row['value']);

				switch ((int)$value) {
					case 1:
						$finalMonthlyTTT['asthma'][$moisIndex] = $value;
						break;
					case 2:
						$finalMonthlyTTT['diabete'][$moisIndex] = $value;
						break;
					case 3:
						$finalMonthlyTTT['heart_failure'][$moisIndex] = $value;
						break;
					case 4:
						$finalMonthlyTTT['hypertension'][$moisIndex] = $value;
						break;
					default:
						// If value is text like "1A", "1B", handle appropriately
						if (str_starts_with($value, '1')) {
							$finalMonthlyTTT['asthma'][$moisIndex] = $value;
						} elseif (str_starts_with($value, '2')) {
							$finalMonthlyTTT['diabete'][$moisIndex] = $value;
						} elseif (str_starts_with($value, '3')) {
							$finalMonthlyTTT['heart_failure'][$moisIndex] = $value;
						} elseif (str_starts_with($value, '4')) {
							$finalMonthlyTTT['hypertension'][$moisIndex] = $value;
						}
				}
			}

			return [
				'success' => true,
				'client_id' => $clientId,
				'mois' => $mois,
				'monthly_ttt' => $finalMonthlyTTT
			];
		} catch (Exception $e) {
			error_log("❌ getTTTByMois Error: " . $e->getMessage());
			return [
				'success' => false,
				'message' => 'Failed to fetch TTT by mois'
			];
		}
	}


}
