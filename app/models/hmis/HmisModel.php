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
     *
     * NOTE: type is used to determine where to look for the value.
     * If type is not definitive for an ID, getIndicator() will try multiple strategies (diag_id, diag_type, orders.cases, generic table_field)
     */
    private $indicatorMap = [];

    public function __construct()
    {
        // create PDO connection via Databasee class in link2.php
        $database = new Databasee();
        $this->db = $database->getConnection();

        // Build the indicator map (IDs used in your hmis.php template).
        // For readability: array keys are strings (IDs). You can expand this array later.
        // I populated it with IDs present in your hmis.php sample (not exhaustive).
        $this->indicatorMap = [

            // --- Identification (no numeric indicators required here as they are metadata) ---
            // --- Outpatient / Priority diseases (examples) ---
            "101" => ['section' => 'priority_diseases', 'description' => 'Diarrheal diseases', 'type' => 'diag'],
            "218" => ['section' => 'priority_diseases', 'description' => 'Intestinal parasites', 'type' => 'diag'],
            "348" => ['section' => 'priority_diseases', 'description' => 'Snake bite', 'type' => 'diag'],
            "394" => ['section' => 'priority_diseases', 'description' => 'Pneumonia', 'type' => 'diag'],
            "54"  => ['section' => 'priority_diseases', 'description' => 'Bronchitis', 'type' => 'diag'],
            "12"  => ['section' => 'priority_diseases', 'description' => 'Acute respiratory diseases other', 'type' => 'diag'],
            "10"  => ['section' => 'priority_diseases', 'description' => 'Malnutrition', 'type' => 'diag'],
            "202" => ['section' => 'priority_diseases', 'description' => 'HIV/AIDS related opportunistic infection', 'type' => 'diag'],
            "178" => ['section' => 'priority_diseases', 'description' => 'Gastritis and duodenitis', 'type' => 'diag'],
            "275" => ['section' => 'priority_diseases', 'description' => 'Skin diseases', 'type' => 'diag'],
            "332" => ['section' => 'priority_diseases', 'description' => 'Scabies', 'type' => 'diag'],
            "374" => ['section' => 'priority_diseases', 'description' => 'Tungiasis (jigger disease)', 'type' => 'diag'],
            "6"   => ['section' => 'priority_diseases', 'description' => 'Abscesses', 'type' => 'diag'],
            "30"  => ['section' => 'priority_diseases', 'description' => 'Anemia (confirmed)', 'type' => 'diag'],
            "391" => ['section' => 'priority_diseases', 'description' => 'Viral hepatitis (B,C)', 'type' => 'diag'],
            "103" => ['section' => 'priority_diseases', 'description' => 'Diseases of urinary tract', 'type' => 'diag'],
            "401" => ['section' => 'priority_diseases', 'description' => 'Bone & Joint diseases', 'type' => 'diag'],
            "49"  => ['section' => 'priority_diseases', 'description' => 'Bone & Joint fractures', 'type' => 'diag'],
            "293" => ['section' => 'priority_diseases', 'description' => 'Physical traumas', 'type' => 'diag'],
            "335" => ['section' => 'priority_diseases', 'description' => 'Sepsis', 'type' => 'diag'],
            "186" => ['section' => 'priority_diseases', 'description' => 'Goitre', 'type' => 'diag'],
            "189" => ['section' => 'priority_diseases', 'description' => 'Gynecological problems', 'type' => 'diag'],

            // --- Eye/Ear/Oral (IDs from your template) ---
            "324" => ['section' => 'eye_ear_oral', 'description' => 'Refractive errors', 'type' => 'diag'],
            "17"  => ['section' => 'eye_ear_oral', 'description' => 'Allergic Conjunctivitis', 'type' => 'diag'],
            "213" => ['section' => 'eye_ear_oral', 'description' => 'Infectious Conjunctivitis', 'type' => 'diag'],
            "427" => ['section' => 'eye_ear_oral', 'description' => 'Otitis externa', 'type' => 'diag'],

            // --- Malaria (example IDs and diag IDs) ---
            "16"  => ['section' => 'malaria', 'description' => 'All fever cases received', 'type' => 'diag'],
            "343" => ['section' => 'malaria', 'description' => 'Simple Malaria not in pregnancy', 'type' => 'diag'],
            "342" => ['section' => 'malaria', 'description' => 'Simple Malaria in pregnancy', 'type' => 'diag'],
            "341" => ['section' => 'malaria', 'description' => 'Simple Malaria postpartum', 'type' => 'diag'],

            // --- Surgery (IDs from your template - 267..321, 280..321 etc) ---
            "267" => ['section' => 'surgery', 'description' => 'Appendicectomy', 'type' => 'diag_type'],
            "268" => ['section' => 'surgery', 'description' => 'Hernioraphy', 'type' => 'diag_type'],
            "269" => ['section' => 'surgery', 'description' => 'Laparotomy', 'type' => 'diag_type'],
            // ... add more surgery IDs here as needed ...
            "280" => ['section' => 'surgery', 'description' => 'Caesarean Section', 'type' => 'diag_type'],

            // --- Vaccination (IDs shown) ---
            "387" => ['section' => 'vaccination', 'description' => 'BCG', 'type' => 'table_field', 'table' => 'vaccination', 'field' => 'bcg'],
            "388" => ['section' => 'vaccination', 'description' => 'Polio-Zero (P0)', 'type' => 'table_field', 'table' => 'vaccination', 'field' => 'p0'],
            "391" => ['section' => 'vaccination', 'description' => 'Polio-3 (OPV3)', 'type' => 'table_field', 'table' => 'vaccination', 'field' => 'opv3'],
            "401" => ['section' => 'vaccination', 'description' => 'Measles&Rubella (MR)1', 'type' => 'table_field', 'table' => 'vaccination', 'field' => 'mr1'],

            // --- Family planning (IDs) ---
            "405" => ['section' => 'family_planning', 'description' => 'Oral Contraceptives progestative', 'type' => 'table_field', 'table' => 'family_planning', 'field' => 'oc_progest'],
            "406" => ['section' => 'family_planning', 'description' => 'Oral Contraceptives combined', 'type' => 'table_field', 'table' => 'family_planning', 'field' => 'oc_combined'],
            "410" => ['section' => 'family_planning', 'description' => 'Implants - Implanon NXT', 'type' => 'table_field', 'table' => 'family_planning', 'field' => 'implant_nxt'],

            // --- Laboratory (sample IDs) ---
            "420" => ['section' => 'laboratory', 'description' => 'Blood Smears Plasmodium', 'type' => 'table_field', 'table' => 'laboratory', 'field' => 'blood_smear_plasmodium'],
            "421" => ['section' => 'laboratory', 'description' => 'RDT for malaria', 'type' => 'table_field', 'table' => 'laboratory', 'field' => 'rdt_malaria'],
            "423" => ['section' => 'laboratory', 'description' => 'Ascaris positive stools', 'type' => 'table_field', 'table' => 'laboratory', 'field' => 'ascaris'],

            // --- Finance (IDs) ---
            "476" => ['section' => 'finance', 'description' => 'Mutuelle RSSB', 'type' => 'table_field', 'table' => 'finance', 'field' => 'mutuelle_rssb'],
            "477" => ['section' => 'finance', 'description' => 'RAMA-RSSB', 'type' => 'table_field', 'table' => 'finance', 'field' => 'rama_rssb'],

            // --- Staffing (IDs sample) ---
            "495" => ['section' => 'staffing', 'description' => 'Doctors (Specialist)', 'type' => 'table_field', 'table' => 'staffing', 'field' => 'doctors_specialist'],
            "498" => ['section' => 'staffing', 'description' => 'Nurses', 'type' => 'table_field', 'table' => 'staffing', 'field' => 'nurses'],

            // fallback example (if unknown, we'll try queries heuristically)
        ];
    }

    /**
     * Generic function to get the indicator by ID.
     * Strategy:
     * 1) If indicatorMap has a 'type', use it (diag, diag_type, orders_case, table_field)
     * 2) Otherwise, try in order: diag_id, diag_type, orders.cases, table_field (if mapping exists)
     * 3) Return integer count (0 if none)
     *
     * @param string|int $id
     * @param string $month in format "YYYY-MM" or any string used for LIKE
     * @return int
     */
    public function getIndicator($id, $month = null)
    {
        $id_str = (string)$id;
        $map = $this->indicatorMap[$id_str] ?? null;

        // Normalize month for LIKE queries
        $month_like = ($month === null || $month === '') ? '%' : "%$month%";

        // 1) If map exists and type specified -> attempt type-specific retrieval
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

        // 2) Fallback heuristics — try multiple places and return first non-zero
        $try = $this->countDiagId($id_str, $month_like);
        if ($try > 0) return $try;

        $try = $this->countDiagType($id_str, $month_like);
        if ($try > 0) return $try;

        $try = $this->countOrdersCase($id_str, $month_like);
        if ($try > 0) return $try;

        // if mapping exists for table_field, try it
        if ($map && !empty($map['table']) && !empty($map['field'])) {
            $try = $this->countTableField($map['table'], $map['field'], $month_like);
            if ($try > 0) return $try;
        }

        // As last resort, return 0
        return 0;
    }

    /**
     * Count where diag_client.diag_id = $diagId
     * Returns integer 0..N
     */
    private function countDiagId($diagId, $month_like)
    {
        // Use patients join to respect the patients.patient_id mapping
        $sql = "SELECT COUNT(*) FROM diag_client
                JOIN patients ON patients.patient_id = diag_client.client_id
                WHERE diag_id = :diagid AND diag_client.date LIKE :mon";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':diagid', $diagId);
        $stmt->bindValue(':mon', $month_like);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    /**
     * Count where diag_client.diag_id = $diagType OR diag_client.diag_id_sec = $diagType
     * Uses distinct named parameters to be compatible with PDO when emulate prepares = false.
     *
     * @param string $diagType
     * @param string $month_like (e.g. "%2025-01%")
     * @return int
     */
    private function countDiagType($diagType, $month_like)
    {
        // Use distinct parameter names for each occurrence of the same value
        $sql = "SELECT COUNT(*) 
                FROM diag_client
                JOIN patients ON patients.patient_id = diag_client.client_id
                WHERE (diag_client.diag_id = :diag1 
                    OR diag_client.diag_id_sec = :diag2)
                AND diag_client.date LIKE :mon";

        $stmt = $this->db->prepare($sql);
        // bind each parameter separately
        $stmt->bindValue(':diag1', $diagType);
        $stmt->bindValue(':diag2', $diagType);
        $stmt->bindValue(':mon', $month_like);
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

        /**
     * Get age/sex breakdown for a given diagnosis ID:
     * - u5_m: Under 5 years, Male
     * - u5_f: Under 5 years, Female
     * - o5_m: 5 years and above, Male
     * - o5_f: 5 years and above, Female
     *
     * Age is computed as DATEDIFF(visit_date, date_of_birth) in days,
     * with 1826 days (~5 years) as the cutoff.
     *
     * NOTE:
     * We use patients.age as the date-of-birth column
     * to stay consistent with the legacy clients.age logic.
     *
     * @param string|int $diagId
     * @param string|null $month "YYYY-MM" or null
     * @return array{u5_m:int,u5_f:int,o5_m:int,o5_f:int}
     */
    public function getDiagAgeSexBreakdown($diagId, $month = null)
    {
        $diagId = (string)$diagId;
        $month_like = ($month === null || $month === '') ? '%' : "%$month%";

        $sql = "
            SELECT
                SUM(
                    CASE
                        WHEN DATEDIFF(diag_client.date, patients.age) < 1826
                             AND patients.sex = 'M'
                        THEN 1 ELSE 0
                    END
                ) AS u5_m,
                SUM(
                    CASE
                        WHEN DATEDIFF(diag_client.date, patients.age) < 1826
                             AND patients.sex = 'F'
                        THEN 1 ELSE 0
                    END
                ) AS u5_f,
                SUM(
                    CASE
                        WHEN DATEDIFF(diag_client.date, patients.age) >= 1826
                             AND patients.sex = 'M'
                        THEN 1 ELSE 0
                    END
                ) AS o5_m,
                SUM(
                    CASE
                        WHEN DATEDIFF(diag_client.date, patients.age) >= 1826
                             AND patients.sex = 'F'
                        THEN 1 ELSE 0
                    END
                ) AS o5_f
            FROM diag_client
            JOIN patients ON patients.patient_id = diag_client.client_id
            WHERE diag_client.diag_id = :diagid
              AND diag_client.date LIKE :mon
        ";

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
     * Count distinct client_id from orders where orders.cases = $case
     */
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

    /**
     * Generic table_field counter: returns SUM(field) or COUNT rows depending on type of field.
     * For numeric fields (INT) we'll SUM them; otherwise COUNT rows where field is not NULL.
     */
    private function countTableField($table, $field, $month_like)
    {
        // Whitelist table and field chars to avoid SQL injection via mapping (mapping is static)
        $table_safe = preg_replace('/[^a-z0-9_]/i', '', $table);
        $field_safe = preg_replace('/[^a-z0-9_]/i', '', $field);

        // Try SUM first (if field stores numeric counts)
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
            // If SUM fails (e.g., no date column) fallback to count rows
        }

        // Fallback: count rows where field is non-null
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

    /**
     * Retrieve the facility information (address table) — returns associative array or default values
     */
    public function getFacilityInfo()
    {
        $stmt = $this->db->prepare("SELECT * FROM address LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            // return default object to keep API stable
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

    /**
     * Get multiple indicators at once (helper)
     * $ids: array of id strings or ints
     * returns: [ id => value, ... ]
     */
    public function getIndicators(array $ids, $month = null)
    {
        $results = [];
        foreach ($ids as $id) {
            $val = $this->getIndicator($id, $month);
            $results[(string)$id] = $val;
        }
        return $results;
    }

    /**
     * Get description for an indicator id (if exists)
     */
    public function getDescription($id)
    {
        $id_str = (string)$id;
        return $this->indicatorMap[$id_str]['description'] ?? '';
    }

    /**
     * Get section key for an ID (if exists)
     */
    public function getSection($id)
    {
        $id_str = (string)$id;
        return $this->indicatorMap[$id_str]['section'] ?? 'unknown';
    }
}
