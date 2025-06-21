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

			// fallback if mois is missing
			if (!$mois && $fallbackDate) {
				// Attempt to derive mois from date
				$dateObj = new DateTime($fallbackDate);
				$now = new DateTime();
				$mois = $now->diff($dateObj)->m + ($now->diff($dateObj)->y * 12);
			}

			// 1. General vitals (excluding BP)
			$vitalsStmt = $model->getVitalSignsWithNames($clientId, $fallbackDate);
			$vitals = $vitalsStmt->fetchAll(PDO::FETCH_ASSOC);

			// 2. BP and pressure vitals by mois
			$pressureStmt = $model->getVitalSignsPressureOnlyByMois($clientId, $mois);
			$pressureVitals = $pressureStmt->fetchAll(PDO::FETCH_ASSOC);

			// 3. Lab results with mois
			$labs = $model->getLabResultsForClientWithWindow($clientId, $fallbackDate);

			// 4. Monthly severity 17 vitals (optional)
			$v17Stmt = $model->getMonthlyVitalClassification($clientId);
			$v17Data = $v17Stmt->fetchAll(PDO::FETCH_ASSOC);

			$monthlyVitalsByMois = []; // dynamic range, not fixed to 12 months
			$severityMap = [1 => 'Mild', 2 => 'Moderate', 3 => 'Severe'];

			foreach ($v17Data as $row) {
				if (!isset($row['value'], $row['mois'])) continue;

				$mois = (int)$row['mois'];
				if (!isset($monthlyVitalsByMois[$mois])) {
					$monthlyVitalsByMois[$mois] = $severityMap[$row['value']] ?? $row['value'];
				}
			}


			return [
				'success' => true,
				'client_id' => $clientId,
				'mois' => $mois,
				'vitals' => array_merge($vitals, $pressureVitals),
				'lab_results' => $labs,
				'monthly_severity_17' => $monthlyVitalsByMois
			];
		} catch (Exception $e) {
			error_log("❌ Exception in getVitalSignsByMois: " . $e->getMessage());
			return [
				'success' => false,
				'message' => 'An error occurred while fetching data by mois.'
			];
		}
	}
}
