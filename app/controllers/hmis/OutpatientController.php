<?php
// Section II: Outpatient Consultation indicators
require_once __DIR__ . '/BaseController.php';

class OutpatientController extends BaseController
{
    /**
     * OUTPATIENT (Section II)
     *
     * NC indicator  = 2 (from pcm_old)  -> "New cases"
     * AC indicator  = 3 (from pcm_old)  -> "Old cases"
     *
     * Rules:
     *  - < 5 years:  evaluations + evaluations_yellow + evaluations_red  (pcmid = 2/3)
     *  - >= 5 years: evaluations_old (indicator_id = 2/3)
     *
     * Output fields match your table columns:
     *  - u5_m, u5_f, o5_m, o5_f
     */
    public function get($month = null)
    {
        $month = $this->normalizeMonth($month);

        $new = $this->computeNcAcBreakdown(2, $month); // NC
        $old = $this->computeNcAcBreakdown(3, $month); // AC

        return [
            'outpatient' => [
                'new_cases' => [
                    'value' => $new['value'],
                    'description' => 'New cases (NC) - PCM indicator 2',
                    'u5_m' => $new['u5_m'],
                    'u5_f' => $new['u5_f'],
                    'o5_m' => $new['o5_m'],
                    'o5_f' => $new['o5_f'],
                ],
                'old_cases' => [
                    'value' => $old['value'],
                    'description' => 'Old cases (AC) - PCM indicator 3',
                    'u5_m' => $old['u5_m'],
                    'u5_f' => $old['u5_f'],
                    'o5_m' => $old['o5_m'],
                    'o5_f' => $old['o5_f'],
                ],
            ],
            'meta' => [
                'month' => $month,
                'age_cutoff_days' => 1826, // ~5 years
            ],
        ];
    }

    private function normalizeMonth($month)
    {
        if (!is_string($month)) return null;
        $month = trim($month);
        if ($month === '') return null;

        // Allow YYYY-MM only
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) return null;

        return $month;
    }

    /**
     * indicatorId: 2 = NC, 3 = AC
     *
     * Returns: u5_m,u5_f,o5_m,o5_f,value
     */
    private function computeNcAcBreakdown(int $indicatorId, $month)
    {
        $u5 = $this->countUnder5FromCurrentTables($indicatorId, $month);
        $o5 = $this->countOver5FromOldTable($indicatorId, $month);

        $out = [
            'u5_m' => (int)$u5['male'],
            'u5_f' => (int)$u5['female'],
            'o5_m' => (int)$o5['male'],
            'o5_f' => (int)$o5['female'],
        ];
        $out['value'] = $out['u5_m'] + $out['u5_f'] + $out['o5_m'] + $out['o5_f'];

        return $out;
    }

    /**
     * <5 years comes from:
     *   evaluations, evaluations_yellow, evaluations_red
     * where pcmid = indicatorId (2/3)
     */
    private function countUnder5FromCurrentTables(int $indicatorId, $month)
    {
        $pdo = $this->resolvePdo();

        $monthLike = $month ? ($month . '%') : null;

        // Avoid MySQL warnings by only STR_TO_DATE when format matches.
        $dobExpr = $this->patientDobExpr('p');

        $monthFilterA = $monthLike ? "AND e.`date` LIKE :monthLike" : "";
        $monthFilterB = $monthLike ? "AND y.`date` LIKE :monthLike" : "";
        $monthFilterC = $monthLike ? "AND r.`date` LIKE :monthLike" : "";

        $sql = "
            SELECT
                COUNT(DISTINCT CASE WHEN p.sex = 1 THEN CONCAT(t.client_id,'|',t.`date`) END) AS male,
                COUNT(DISTINCT CASE WHEN p.sex = 2 THEN CONCAT(t.client_id,'|',t.`date`) END) AS female
            FROM (
                SELECT e.client_id, e.`date`
                FROM evaluations e
                WHERE e.pcmid = :indicatorId
                  AND e.client_id IS NOT NULL
                  AND e.`date` IS NOT NULL
                  $monthFilterA

                UNION ALL

                SELECT y.client_id, y.`date`
                FROM evaluations_yellow y
                WHERE y.pcmid = :indicatorId
                  AND y.client_id IS NOT NULL
                  AND y.`date` IS NOT NULL
                  $monthFilterB

                UNION ALL

                SELECT r.client_id, r.`date`
                FROM evaluations_red r
                WHERE r.pcmid = :indicatorId
                  AND r.client_id IS NOT NULL
                  AND r.`date` IS NOT NULL
                  $monthFilterC
            ) t
            INNER JOIN patients p ON p.patient_id = t.client_id
            WHERE
                $dobExpr IS NOT NULL
                AND DATEDIFF(t.`date`, $dobExpr) >= 0
                AND DATEDIFF(t.`date`, $dobExpr) < 1826
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':indicatorId', $indicatorId, PDO::PARAM_INT);
        if ($monthLike) $stmt->bindValue(':monthLike', $monthLike, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['male' => 0, 'female' => 0];

        return [
            'male' => (int)($row['male'] ?? 0),
            'female' => (int)($row['female'] ?? 0),
        ];
    }

    /**
     * >=5 years comes from:
     *   evaluations_old
     * where indicator_id = indicatorId (2/3)
     */
    private function countOver5FromOldTable(int $indicatorId, $month)
    {
        $pdo = $this->resolvePdo();

        $monthLike = $month ? ($month . '%') : null;

        // Avoid MySQL warnings by only STR_TO_DATE when format matches.
        $dobExpr = $this->patientDobExpr('p');

        $monthFilter = $monthLike ? "AND eo.`date` LIKE :monthLike" : "";

        $sql = "
            SELECT
                COUNT(DISTINCT CASE WHEN p.sex = 1 THEN CONCAT(eo.client_id,'|',eo.`date`) END) AS male,
                COUNT(DISTINCT CASE WHEN p.sex = 2 THEN CONCAT(eo.client_id,'|',eo.`date`) END) AS female
            FROM evaluations_old eo
            INNER JOIN patients p ON p.patient_id = eo.client_id
            WHERE
                eo.indicator_id = :indicatorId
                AND eo.client_id IS NOT NULL
                AND eo.`date` IS NOT NULL
                $monthFilter
                AND $dobExpr IS NOT NULL
                AND DATEDIFF(eo.`date`, $dobExpr) >= 1826
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':indicatorId', $indicatorId, PDO::PARAM_INT);
        if ($monthLike) $stmt->bindValue(':monthLike', $monthLike, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['male' => 0, 'female' => 0];

        return [
            'male' => (int)($row['male'] ?? 0),
            'female' => (int)($row['female'] ?? 0),
        ];
    }

    /**
     * Parse patient DOB safely from patients.age (which holds DOB in your DB),
     * without triggering "Incorrect datetime value" warnings.
     */
    private function patientDobExpr(string $patientAlias)
    {
        // patients.age contains DOB (examples you showed: "1985-01-01" and "01-01-1995")
        // We support both.
        return "(CASE
            WHEN TRIM($patientAlias.age) REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
                THEN STR_TO_DATE(TRIM($patientAlias.age), '%Y-%m-%d')
            WHEN TRIM($patientAlias.age) REGEXP '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'
                THEN STR_TO_DATE(TRIM($patientAlias.age), '%d-%m-%Y')
            WHEN TRIM($patientAlias.age) REGEXP '^[0-9]{2}/[0-9]{2}/[0-9]{4}$'
                THEN STR_TO_DATE(TRIM($patientAlias.age), '%d/%m/%Y')
            WHEN TRIM($patientAlias.age) REGEXP '^[0-9]{4}/[0-9]{2}/[0-9]{2}$'
                THEN STR_TO_DATE(TRIM($patientAlias.age), '%Y/%m/%d')
            ELSE NULL
        END)";
    }

    /**
     * Try hard to find the PDO connection from BaseController without breaking other code.
     */
    private function resolvePdo(): PDO
    {
        foreach (['db', 'pdo', 'conn', 'connection'] as $prop) {
            if (property_exists($this, $prop) && $this->$prop instanceof PDO) {
                return $this->$prop;
            }
        }

        if (property_exists($this, 'model')) {
            $m = $this->model;
            if (is_object($m) && method_exists($m, 'getPdo')) {
                $pdo = $m->getPdo();
                if ($pdo instanceof PDO) return $pdo;
            }
            if (is_object($m) && property_exists($m, 'db') && $m->db instanceof PDO) return $m->db;
            if (is_object($m) && property_exists($m, 'pdo') && $m->pdo instanceof PDO) return $m->pdo;
        }

        throw new RuntimeException('Database connection (PDO) not found in BaseController/model.');
    }
}
