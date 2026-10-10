<?php
// app/models/hmis/HmisModel.php
// Core HMIS model (PDO) that resolves indicators by ID and returns numeric values.
// Uses link2.php for DB configuration (Databasee PDO wrapper).

require_once __DIR__ . '/../../../link2.php';

class HmisModel
{
	/** @var PDO */
	private $db;

	/**
	 * Indicator map: re-uses IDs from your hmis.php.
	 * Each entry: id => [ 'section'=>'sectionKey', 'description'=>'Human text', 'type'=>'diag|diag_type|orders_case|table_field', 'table'=>'...', 'field'=>'...' ]
	 */
	private $indicatorMap = [];

	public function __construct()
	{
		$database = new Databasee();
		$this->db = $database->getConnection();

		$this->indicatorMap = [
			// --- Priority diseases (examples) ---
			"101" => ['section' => 'priority_diseases', 'description' => 'Diarrhea diseases', 'type' => 'diag'],
			"218" => ['section' => 'priority_diseases', 'description' => 'Intestinal parasites', 'type' => 'diag'],
			"348" => ['section' => 'priority_diseases', 'description' => 'Snake bite', 'type' => 'diag'],
			"394" => ['section' => 'priority_diseases', 'description' => 'Pneumonia', 'type' => 'diag'],
			"54"  => ['section' => 'priority_diseases', 'description' => 'Bronchitis', 'type' => 'diag'],
			"12"  => ['section' => 'priority_diseases', 'description' => 'Acute respiratory diseases other', 'type' => 'diag'],
			"10"  => ['section' => 'priority_diseases', 'description' => 'Acute malnutrition', 'type' => 'diag'],
			"202" => ['section' => 'priority_diseases', 'description' => 'HIV/AIDS related opportunistic infection', 'type' => 'diag'],
			"178" => ['section' => 'priority_diseases', 'description' => 'Gastritis and duodenitis', 'type' => 'diag'],
			"275" => ['section' => 'priority_diseases', 'description' => 'Skin diseases', 'type' => 'diag'],
			"332" => ['section' => 'priority_diseases', 'description' => 'Scabies', 'type' => 'diag'],
			"374" => ['section' => 'priority_diseases', 'description' => 'Tungiasis (jigger disease)', 'type' => 'diag'],
			"6"   => ['section' => 'priority_diseases', 'description' => 'Abscesses', 'type' => 'diag'],
			"30"  => ['section' => 'priority_diseases', 'description' => 'Anemia (confirmed)', 'type' => 'diag'],
			"103" => ['section' => 'priority_diseases', 'description' => 'Diseases of urinary tract', 'type' => 'diag'],
			"49"  => ['section' => 'priority_diseases', 'description' => 'Bone & Joint fractures', 'type' => 'diag'],
			"293" => ['section' => 'priority_diseases', 'description' => 'Physical traumas', 'type' => 'diag'],
			"335" => ['section' => 'priority_diseases', 'description' => 'Sepsis', 'type' => 'diag'],
			"186" => ['section' => 'priority_diseases', 'description' => 'Goitre', 'type' => 'diag'],
			"189" => ['section' => 'priority_diseases', 'description' => 'Gynecological problems', 'type' => 'diag'],

			// --- Eye/Ear/Oral ---
			"324" => ['section' => 'eye_ear_oral', 'description' => 'Refractive errors', 'type' => 'diag'],
			"17"  => ['section' => 'eye_ear_oral', 'description' => 'Allergic Conjunctivitis', 'type' => 'diag'],
			"213" => ['section' => 'eye_ear_oral', 'description' => 'Infectious Conjunctivitis', 'type' => 'diag'],
			"427" => ['section' => 'eye_ear_oral', 'description' => 'Otitis externa', 'type' => 'diag'],

			// --- Malaria ---
			"16"  => ['section' => 'malaria', 'description' => 'All fever cases received', 'type' => 'diag'],
			"343" => ['section' => 'malaria', 'description' => 'Simple Malaria not in pregnancy', 'type' => 'diag'],
			"342" => ['section' => 'malaria', 'description' => 'Simple Malaria in pregnancy', 'type' => 'diag'],
			"341" => ['section' => 'malaria', 'description' => 'Simple Malaria postpartum', 'type' => 'diag'],

			// --- Surgery (diag_type examples) ---
			"267" => ['section' => 'surgery', 'description' => 'Appendicectomy', 'type' => 'diag_type'],
			"268" => ['section' => 'surgery', 'description' => 'Hernioraphy', 'type' => 'diag_type'],
			"269" => ['section' => 'surgery', 'description' => 'Laparotomy', 'type' => 'diag_type'],
			"280" => ['section' => 'surgery', 'description' => 'Caesarean Section', 'type' => 'diag_type'],

			// --- Vaccination ---
			"387" => ['section' => 'vaccination', 'description' => 'BCG', 'type' => 'table_field', 'table' => 'vaccination', 'field' => 'bcg'],
			"388" => ['section' => 'vaccination', 'description' => 'Polio-Zero (P0)', 'type' => 'table_field', 'table' => 'vaccination', 'field' => 'p0'],
			"401" => ['section' => 'vaccination', 'description' => 'Measles&Rubella (MR)1', 'type' => 'table_field', 'table' => 'vaccination', 'field' => 'mr1'],

			// --- Family planning ---
			"405" => ['section' => 'family_planning', 'description' => 'Oral Contraceptives progestative', 'type' => 'table_field', 'table' => 'family_planning', 'field' => 'oc_progest'],
			"406" => ['section' => 'family_planning', 'description' => 'Oral Contraceptives combined', 'type' => 'table_field', 'table' => 'family_planning', 'field' => 'oc_combined'],
			"410" => ['section' => 'family_planning', 'description' => 'Implants - Implanon NXT', 'type' => 'table_field', 'table' => 'family_planning', 'field' => 'implant_nxt'],

			// --- Laboratory ---
			"420" => ['section' => 'laboratory', 'description' => 'Blood Smears Plasmodium', 'type' => 'table_field', 'table' => 'laboratory', 'field' => 'blood_smear_plasmodium'],
			"421" => ['section' => 'laboratory', 'description' => 'RDT for malaria', 'type' => 'table_field', 'table' => 'laboratory', 'field' => 'rdt_malaria'],
			"423" => ['section' => 'laboratory', 'description' => 'Ascaris positive stools', 'type' => 'table_field', 'table' => 'laboratory', 'field' => 'ascaris'],

			// --- Finance ---
			"476" => ['section' => 'finance', 'description' => 'Mutuelle RSSB', 'type' => 'table_field', 'table' => 'finance', 'field' => 'mutuelle_rssb'],
			"477" => ['section' => 'finance', 'description' => 'RAMA-RSSB', 'type' => 'table_field', 'table' => 'finance', 'field' => 'rama_rssb'],

			// --- Staffing ---
			"495" => ['section' => 'staffing', 'description' => 'Doctors (Specialist)', 'type' => 'table_field', 'table' => 'staffing', 'field' => 'doctors_specialist'],
			"498" => ['section' => 'staffing', 'description' => 'Nurses', 'type' => 'table_field', 'table' => 'staffing', 'field' => 'nurses'],
		];
	}

	/**
	 * Build a DOB expression that avoids MySQL "Incorrect datetime value" warnings
	 * by only parsing strings that match expected formats.
	 */
	private function dobExpr($col = 'patients.age')
	{
		$col = trim((string)$col);
		return "(CASE
			WHEN NULLIF(TRIM($col), '') IS NULL THEN NULL
			WHEN $col REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' THEN STR_TO_DATE($col, '%Y-%m-%d')
			WHEN $col REGEXP '^[0-9]{2}-[0-9]{2}-[0-9]{4}$' THEN STR_TO_DATE($col, '%d-%m-%Y')
			ELSE NULL
		END)";
	}

	public function getIndicator($id, $month = null)
	{
		$id_str = (string)$id;
		$map = $this->indicatorMap[$id_str] ?? null;

		$month_like = ($month === null || $month === '') ? '%' : "%$month%";

		if ($map && !empty($map['type'])) {
			switch ($map['type']) {
				case 'diag':
					return $this->countDiagId($id_str, $month_like);
				case 'diag_type':
					return $this->countDiagType($id_str, $month_like);
				case 'orders_case':
					return $this->countOrdersCase($id_str, $month_like);
				case 'table_field':
					return $this->countTableField($map['table'], $map['field'], $month_like);
			}
		}

		$try = $this->countDiagId($id_str, $month_like);
		if ($try > 0) return $try;

		$try = $this->countDiagType($id_str, $month_like);
		if ($try > 0) return $try;

		$try = $this->countOrdersCase($id_str, $month_like);
		if ($try > 0) return $try;

		if ($map && !empty($map['table']) && !empty($map['field'])) {
			$try = $this->countTableField($map['table'], $map['field'], $month_like);
			if ($try > 0) return $try;
		}

		return 0;
	}

	private function countDiagId($diagId, $month_like)
	{
		$sql = "SELECT COUNT(*) FROM diag_client
                JOIN patients ON patients.patient_id = diag_client.client_id
                WHERE diag_id = :diagid AND diag_client.date LIKE :mon";
		$stmt = $this->db->prepare($sql);
		$stmt->bindValue(':diagid', $diagId);
		$stmt->bindValue(':mon', $month_like);
		$stmt->execute();
		return (int)$stmt->fetchColumn();
	}

	private function countDiagType($diagType, $month_like)
	{
		$sql = "SELECT COUNT(*) FROM diag_client
				JOIN patients ON patients.patient_id = diag_client.client_id
				WHERE (diag_client.diag_id = :diag1 OR diag_client.diag_id_sec = :diag2)
				AND diag_client.date LIKE :mon";

		$stmt = $this->db->prepare($sql);
		$stmt->bindValue(':diag1', $diagType);
		$stmt->bindValue(':diag2', $diagType);
		$stmt->bindValue(':mon', $month_like);
		$stmt->execute();

		return (int)$stmt->fetchColumn();
	}

	public function getDiagAgeSexBreakdown($diagId, $month = null)
	{
		$diagId = (string)$diagId;
		$month_like = ($month === null || $month === '') ? '%' : "%$month%";

		$dobExpr = $this->dobExpr('patients.age');

		$sql = "SELECT
			SUM(CASE WHEN $dobExpr IS NOT NULL AND DATEDIFF(diag_client.date, $dobExpr) < 1826 AND patients.sex = 1 THEN 1 ELSE 0 END) AS u5_m,
			SUM(CASE WHEN $dobExpr IS NOT NULL AND DATEDIFF(diag_client.date, $dobExpr) < 1826 AND patients.sex = 2 THEN 1 ELSE 0 END) AS u5_f,
			SUM(CASE WHEN $dobExpr IS NOT NULL AND DATEDIFF(diag_client.date, $dobExpr) >= 1826 AND patients.sex = 1 THEN 1 ELSE 0 END) AS o5_m,
			SUM(CASE WHEN $dobExpr IS NOT NULL AND DATEDIFF(diag_client.date, $dobExpr) >= 1826 AND patients.sex = 2 THEN 1 ELSE 0 END) AS o5_f
		FROM diag_client
		JOIN patients ON patients.patient_id = diag_client.client_id
		WHERE diag_client.diag_id = :diagid
		AND diag_client.date LIKE :mon";

		$stmt = $this->db->prepare($sql);
		$stmt->bindValue(':diagid', $diagId);
		$stmt->bindValue(':mon', $month_like);
		$stmt->execute();

		$row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

		return [
			'u5_m' => isset($row['u5_m']) ? (int)$row['u5_m'] : 0,
			'u5_f' => isset($row['u5_f']) ? (int)$row['u5_f'] : 0,
			'o5_m' => isset($row['o5_m']) ? (int)$row['o5_m'] : 0,
			'o5_f' => isset($row['o5_f']) ? (int)$row['o5_f'] : 0,
		];
	}

	/**
	 * OUTPATIENT (NC/AC):
	 * - NC = 2 and AC = 3 from pcm_old (NC/AC). :contentReference[oaicite:0]{index=0}
	 * - <5 years: evaluations + evaluations_yellow + evaluations_red use `pcmid` + `date`. :contentReference[oaicite:1]{index=1} :contentReference[oaicite:2]{index=2} :contentReference[oaicite:3]{index=3}
	 * - >=5 years: evaluations_old uses `indicator_id` + `date`. :contentReference[oaicite:4]{index=4}
	 */
	public function getOutpatientNcAgeSexBreakdown($month = null)
	{
		return $this->getOutpatientCaseAgeSexBreakdown(2, $month);
	}

	public function getOutpatientAcAgeSexBreakdown($month = null)
	{
		return $this->getOutpatientCaseAgeSexBreakdown(3, $month);
	}

	/**
	 * Returns:
	 *  - u5_m, u5_f from (evaluations + evaluations_yellow + evaluations_red) where pcmid=$indicatorId
	 *  - o5_m, o5_f from evaluations_old where indicator_id=$indicatorId
	 * Dedup: counts distinct visits by (client_id|date) to avoid double-counting.
	 */
	private function getOutpatientCaseAgeSexBreakdown($indicatorId, $month = null)
	{
		$indicatorId = (int)$indicatorId;
		$month_like = ($month === null || $month === '') ? '%' : "%$month%";

		$dobExpr = $this->dobExpr('patients.age');

		// -------- Under 5: evaluations + yellow + red (pcmid) --------
		$sqlU5 = "SELECT
			COUNT(DISTINCT CASE
				WHEN $dobExpr IS NOT NULL
					AND DATEDIFF(e.date, $dobExpr) < 1826
					AND patients.sex = 1
				THEN CONCAT(e.client_id,'|',e.date) END
			) AS u5_m,
			COUNT(DISTINCT CASE
				WHEN $dobExpr IS NOT NULL
					AND DATEDIFF(e.date, $dobExpr) < 1826
					AND patients.sex = 2
				THEN CONCAT(e.client_id,'|',e.date) END
			) AS u5_f
		FROM (
			SELECT client_id, date FROM evaluations WHERE pcmid = ? AND date LIKE ?
			UNION ALL
			SELECT client_id, date FROM evaluations_yellow WHERE pcmid = ? AND date LIKE ?
			UNION ALL
			SELECT client_id, date FROM evaluations_red WHERE pcmid = ? AND date LIKE ?
		) e
		JOIN patients ON patients.patient_id = e.client_id";

		$stmt = $this->db->prepare($sqlU5);
		$stmt->execute([
			$indicatorId, $month_like,
			$indicatorId, $month_like,
			$indicatorId, $month_like,
		]);

		$u5 = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
		$u5_m = isset($u5['u5_m']) ? (int)$u5['u5_m'] : 0;
		$u5_f = isset($u5['u5_f']) ? (int)$u5['u5_f'] : 0;

		// -------- 5+ : evaluations_old (indicator_id) --------
		$sqlO5 = "SELECT
			COUNT(DISTINCT CASE
				WHEN $dobExpr IS NOT NULL
					AND DATEDIFF(e.date, $dobExpr) >= 1826
					AND patients.sex = 1
				THEN CONCAT(e.client_id,'|',e.date) END
			) AS o5_m,
			COUNT(DISTINCT CASE
				WHEN $dobExpr IS NOT NULL
					AND DATEDIFF(e.date, $dobExpr) >= 1826
					AND patients.sex = 2
				THEN CONCAT(e.client_id,'|',e.date) END
			) AS o5_f
		FROM evaluations_old e
		JOIN patients ON patients.patient_id = e.client_id
		WHERE e.indicator_id = ?
		AND e.date LIKE ?";

		$stmt = $this->db->prepare($sqlO5);
		$stmt->execute([$indicatorId, $month_like]);

		$o5 = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
		$o5_m = isset($o5['o5_m']) ? (int)$o5['o5_m'] : 0;
		$o5_f = isset($o5['o5_f']) ? (int)$o5['o5_f'] : 0;

		return [
			'u5_m' => $u5_m,
			'u5_f' => $u5_f,
			'o5_m' => $o5_m,
			'o5_f' => $o5_f,
			'total' => ($u5_m + $u5_f + $o5_m + $o5_f),
		];
	}

	private function countOrdersCase($caseId, $month_like)
	{
		$sql = "SELECT COUNT(DISTINCT orders.client_id) FROM orders
                JOIN patients ON patients.patient_id = orders.client_id
                WHERE orders.cases = :case AND orders.date LIKE :mon";
		$stmt = $this->db->prepare($sql);
		$stmt->bindValue(':case', $caseId);
		$stmt->bindValue(':mon', $month_like);
		$stmt->execute();
		return (int)$stmt->fetchColumn();
	}

	private function countTableField($table, $field, $month_like)
	{
		$table_safe = preg_replace('/[^a-z0-9_]/i', '', $table);
		$field_safe = preg_replace('/[^a-z0-9_]/i', '', $field);

		try {
			$sql = "SELECT SUM({$field_safe}) as val FROM {$table_safe} WHERE date LIKE :mon";
			$stmt = $this->db->prepare($sql);
			$stmt->bindValue(':mon', $month_like);
			$stmt->execute();
			$res = $stmt->fetch(PDO::FETCH_ASSOC);
			if ($res && $res['val'] !== null) {
				return (int)$res['val'];
			}
		} catch (Exception $e) {
		}

		try {
			$sql = "SELECT COUNT(*) FROM {$table_safe} WHERE {$field_safe} IS NOT NULL AND date LIKE :mon";
			$stmt = $this->db->prepare($sql);
			$stmt->bindValue(':mon', $month_like);
			$stmt->execute();
			return (int)$stmt->fetchColumn();
		} catch (Exception $e) {
			return 0;
		}
	}

	public function getFacilityInfo()
	{
		$stmt = $this->db->prepare("SELECT * FROM address LIMIT 1");
		$stmt->execute();
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		if (!$row) {
			return [
				'address_id' => 0,
				'province' => '',
				'district' => '',
				'hospital' => '',
				'hc' => '',
				'titulaire' => '',
				'comptable' => '',
				'fosaid' => 0,
				'percentage' => 0,
				'offline' => 0
			];
		}
		return $row;
	}

	public function getIndicators(array $ids, $month = null)
	{
		$results = [];
		foreach ($ids as $id) {
			$val = $this->getIndicator($id, $month);
			$results[(string)$id] = $val;
		}
		return $results;
	}

	public function getDescription($id)
	{
		$id_str = (string)$id;
		return $this->indicatorMap[$id_str]['description'] ?? '';
	}

	public function getSection($id)
	{
		$id_str = (string)$id;
		return $this->indicatorMap[$id_str]['section'] ?? 'unknown';
	}
}
