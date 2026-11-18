
<?php
class ClientData
{
	private $conn;
	private $table = "ncds";

	public function __construct($db)
	{
		$this->conn = $db;
	}

	public function getVitalSignsWithNames($clientId, $date)
	{
		$query = "SELECT 
			cd.client_id, 
			cd.value, 
			cd.comment, 
			cd.vitael_id, 
			v.vitael, 
			cd.date_admission, 
			cd.date
		FROM ncds cd 
		LEFT JOIN vitael_sign v ON cd.vitael_id = v.id 
		WHERE 
			cd.client_id = :client_id 
			AND DATE(cd.date) = :date 
			AND cd.vitael_id NOT IN (11, 12, 1, 2)
		";

		error_log("Fetching non-pressure vitals for client_id=$clientId on $date");

		$stmt = $this->conn->prepare($query);
		$stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
		$stmt->bindParam(':date', $date);
		$stmt->execute();

		return $stmt;
	}
	// systolic, diastolic, BMI and height
	public function getVitalSignsPressureBmiHeight($clientId, $date)
	{
		try {
			$query = "SELECT 
                    ncds.value,
                    ncds.vitael_id,
                    v.vitael AS name
                FROM ncds
                JOIN vitael_sign v ON ncds.vitael_id = v.id
                WHERE ncds.client_id = :client_id
                  AND DATE(ncds.date) = :date
                  AND ncds.vitael_id IN (1, 2, 11, 12)
        ";

			error_log("🧪 Running vitals query for client_id=$clientId and date=$date");

			$stmt = $this->conn->prepare($query);
			$stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
			$stmt->bindParam(':date', $date);
			$stmt->execute();

			return $stmt;
		} catch (PDOException $e) {
			error_log("❌ SQL error in getVitalSignsPressureBmiHeight: " . $e->getMessage());
			return null;
		}
	}

	public function getMonthlyVitalClassification($clientId)
	{
		$sql = "SELECT 
			cd21.client_id,
			cd21.mois,
			cd17.value ,
			v17.vitael 		
		FROM ncds cd21
		LEFT JOIN ncds cd17 
			ON cd21.client_id = cd17.client_id
			AND cd21.mois = cd17.mois
			AND cd17.vitael_id = 17
		LEFT JOIN vitael_sign v17 ON cd17.vitael_id = v17.id
		WHERE cd21.client_id = :client_id
			AND cd21.vitael_id = 21
			AND cd21.mois != 99
		ORDER BY cd21.mois;
		";

		$stmt = $this->conn->prepare($sql);
		$stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
		$stmt->execute();

		return $stmt;
	}

	public function getVitalSignsPressureOnlyAllMois($clientId)
	{
		$query = "SELECT 
			cd.client_id,
			cd.value,
			cd.comment,
			cd.vitael_id,
			v.vitael,
			cd.date_admission,
			cd.date,
			(
				SELECT n.mois 
				FROM ncds n
				WHERE n.client_id = cd.client_id
				AND n.vitael_id = 21
				AND n.date <= cd.date
				ORDER BY n.date DESC
				LIMIT 1
			) AS mois,
			CASE 
				WHEN cd.vitael_id = 19 AND cd.value = 1 THEN 'tight_1'
				WHEN cd.vitael_id = 19 AND cd.value = 2 THEN 'tight_2'
				WHEN cd.vitael_id = 19 AND cd.value = 3 THEN 'tight_3'
				WHEN cd.vitael_id = 19 AND cd.value = 4 THEN 'tight_4'
				ELSE 'normal'
			END AS display_type
		FROM ncds cd
		LEFT JOIN vitael_sign v ON cd.vitael_id = v.id
		WHERE cd.client_id = :client_id
		AND cd.vitael_id IN (11, 12, 19)
		ORDER BY mois ASC, cd.date ASC
			";

		$stmt = $this->conn->prepare($query);
		$stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
		$stmt->execute();

		return $stmt;
	}

	public function getTTTWithProductsByMois($clientId)
	{
		$query = "SELECT 
			cd21.client_id,
			cd21.mois,
			cd26.value,
			cd26.ttt,
			p.ncds
		FROM ncds cd21
		LEFT JOIN ncds cd26 
			ON cd21.client_id = cd26.client_id
			AND cd21.mois = cd26.mois
			AND cd26.vitael_id = 26
		LEFT JOIN products p 
			ON CAST(cd26.ttt AS UNSIGNED) = p.prod_id
		WHERE cd21.client_id = :client_id
			AND cd21.vitael_id = 21
			AND cd21.mois BETWEEN 0 AND 36
		ORDER BY cd21.mois ASC;";

		$stmt = $this->conn->prepare($query);
		$stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
		$stmt->execute();

		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	}

	public function getLabResultsForClientWithWindow($clientId, $referenceDate)
	{
		$query = "SELECT lr.pos_neg_result,
			lr.comment,
			lr.exam_id,
			a.act AS exam_name,
			lr.client_id,
			lr.date,
			COALESCE(n21.mois, n.mois) AS mois,     -- use mois from vitael_id = 21 if exists
			CASE
				WHEN cd.vitael_id = 19 AND cd.value = 2 THEN 'diabetes'
				WHEN cd.vitael_id = 19 AND cd.value = 4 THEN 'hypertension'
				ELSE NULL
			END AS diagnosis_type
			FROM lab_results lr
			-- default mois join
			LEFT JOIN ncds n 
			ON n.client_id = lr.client_id
			AND n.exam_id = lr.exam_id
			AND DATE(n.date) = DATE(lr.date)
			-- override mois if we have vitael_id = 21
			LEFT JOIN ncds n21 
			ON n21.client_id = lr.client_id
			AND n21.vitael_id = 21
			AND DATE(n21.date) = DATE(lr.date)
			-- fetch diagnosis type from ncds (vitael_id 19)
			LEFT JOIN ncds cd
			ON cd.client_id = lr.client_id
			AND cd.vitael_id = 19
			AND DATE(cd.date) = DATE(lr.date)
			LEFT JOIN acts a 
			ON a.act_id = lr.exam_id
			WHERE lr.client_id = :client_id
			";

		error_log("Fetching lab results with mois for client_id=$clientId before reference_date=$referenceDate");

		$stmt = $this->conn->prepare($query);
		$stmt->bindParam(':client_id', $clientId, PDO::PARAM_INT);
		$stmt->execute();

		$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
		$validResults = [];

		$reference = new DateTime($referenceDate);

		foreach ($results as $result) {
			$examId = (int)$result['vitael_id'];
			$resultDate = new DateTime($result['date']);

			// Determine required period in months
			$monthsWindow = in_array($examId, [22, 23, 24]) ? 6 : 3;

			// Calculate cutoff date
			$cutoff = (clone $reference)->modify("-{$monthsWindow} months");

			// Flag if within valid time window
			$result['within_window'] = ($resultDate >= $cutoff && $resultDate <= $reference);

			// Cast mois to int, default to 0 if missing or invalid
			$result['mois'] = isset($result['mois']) ? (int)$result['mois'] : 0;

			$validResults[] = $result;
		}

		return $validResults;
	}
}
