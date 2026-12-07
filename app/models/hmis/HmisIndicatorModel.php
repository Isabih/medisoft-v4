<?php
// app/models/hmis/HmisIndicatorModel.php

declare(strict_types=1);

final class HmisIndicatorModel
{
    public function __construct(private PDO $db) {}

    //HMIS indicator => linked Medisoft diagnosis IDs
     // These IDs from diags.id
     
    private array $hmisMap = [
        'Abdominal pain' => [1, 354],
        'Diarrhea diseases' => [101, 416, 506],
        'Intestinal parasites' => [218],
        'Snake bite' => [348],
        'Pneumonia' => [394],
        'Bronchitis' => [54],
        'Acute Respiratory diseases other' => [12],          // 25 Nov 2026: was [10] = Acute malnutrition
        'Malnutrition' => [10, 220, 232],                     // acute malnutrition, kwashiorkor, marasmus
        'HIV/AIDS related opportunistic Infection' => [202],
        'Gastritis and duodenitis' => [178],
        'Scabies (Crusted or classic scabies)' => [332],
        'Tungiasis/ Jigger Disease (amavunja)' => [374],
        'Skin Diseases' => [83, 154, 162, 275, 347, 380, 555, 556, 575, 577],
        'Abscesses' => [6],
        'Anemia' => [30, 336],
        'Viral hepatitis B, C Chronic' => [391, 452],
        'Diseases of Urinary tract system' => [103, 384, 551],
        'Bone and Joint Diseases, other than fractures' => [48, 401],
        'Bone and Joint Fractures' => [49],
        'Physical traumas, other than fractures' => [293, 429],
        'Sepsis' => [335, 607],
        'Goitre' => [186],
        'Gynecological problems' => [189],
        'Podoconiasis (Imidido)' => [150, 508, 275],
        'Refractive errors' => [324],
        'Allergic Conjunctivitis' => [17],
        'Infectious Conjunctivitis' => [213],
        'Eye problem other' => [142],
        'Otitis externa, unspecified' => [427],               // 25 Nov 2026: was [64, 360, 447] = suppurative otitis media
        'Suppurative otitis media, unspecified' => [64, 360, 447],
        'Disorders of external ear, unspecified' => [122, 412],
        'Hearing impairment/ deafness' => [191],
        'Other ear diseases' => [271],
        'Periodontal disease' => [290],
        'Dental caries' => [91],
        'Other Teeth and oro-buccal cavity diseases' => [276],
        'Bacterial infection or severe disease' => [41, 556],
        'Diarrhea with severe dehydration' => [101, 582],
        'Very severe Febrile disease' => [390],
        'Severe anemia' => [30, 336],
        'Skin Infections (all forms)' => [347, 556, 212, 638],
        'Urinary tract infection' => [103, 384, 551],
        'Tonsillitis(angine)' => [369],
        'Anxiety disorders' => [33],
        'Post- traumatic stress disorder' => [301],
        'Schizophrenia and other psychotic disorders' => [333],
        'Disorders due to substance use or addict bihabiours' => [125, 15],
        'Disorders due to use of alcohol' => [15],
        'Depression' => [93],
        'Suicide attempted' => [358],
        'Epilepsy' => [138],
        'Others psychological/mental problems' => [277, 333, 43],
        'Suspected Cancer' => [361],
        'Asthma' => [40],
        'Other Chronic respiratory diseases' => [267],
        'Diabetes - Type 1' => [96],
        'Diabetes - Type 2' => [97],
        'Diabetes gestational' => [98],
        'Hypertension' => [207],
        'burns' => [55],
        'Road traffic injuries' => [331],
        'Other injuries' => [359, 492, 488, 144],             // superficial injury, brain / spinal cord injury, eye trauma
        'Sexual transmitted Infections (STI)' => [340, 545, 187, 503, 552],
        'Diseases of the stomach or the duodenum' => [178, 287, 7],
        'Diseases of intestine' => [219, 50, 416],
        'Mental disorders' => [238],
        'Tuberculosis' => [598, 496],
        'Hypoxemia' => [520],
        'All fever cases received/ tous les cas de fièvre reçus' => [16],
        'Simple Malaria not in Pregnancy (exclude post-partum)' => [343],
        'Simple Malaria in Pregnancy' => [342],
        'Simple Malaria in post-partum (42 days after delivery)' => [341],
        'Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)' => [344],
        'Simple Malaria with Minor Digestive Symptoms in Pregnancy' => [346],
        'Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery)' => [345],
        'Severe Malaria Referred to Hospital/ Paludisme severe référés à l’hopital' => [425, 438, 337, 338, 339],
        'Simple malaria' => [443],
    ];

    // Return all HMIS indicators for dropdown/select
     
   public function getIndicators(): array
{
    $indicators = array_keys($this->hmisMap);
    sort($indicators, SORT_NATURAL | SORT_FLAG_CASE);

    $rows = [];
    foreach ($indicators as $indicator) {
        $rows[] = [
            'hmis_indicator_name' => trim($indicator)
        ];
    }

    return $rows;
}

    // Check whether selected indicator exists
     
    public function indicatorExists(string $indicator): bool
    {
        $indicator = trim($indicator);
        return array_key_exists($indicator, $this->hmisMap);
    }

    // Return unique diagnosis IDs linked to the selected HMIS indicator
    public function getMappedDiagnosisIds(string $indicator): array
    {
        $indicator = trim($indicator);

        if (!$this->indicatorExists($indicator)) {
            return [];
        }

        $ids = $this->hmisMap[$indicator];

        // remove duplicates and normalize to integers
        $ids = array_map('intval', $ids);
        $ids = array_values(array_unique($ids));

        return $ids;
    }

    /**
     * Return diagnoses from diags table for selected HMIS indicator
     * Displays English diagnosis names
     */
    public function getMappedDiagnoses(string $indicator): array
    {
        $diagIds = $this->getMappedDiagnosisIds($indicator);

        if ($diagIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($diagIds), '?'));

        $sql = "
            SELECT
                id,
                code,
                TRIM(english) AS english
            FROM diags
            WHERE id IN ($placeholders)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($diagIds);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // preserve the same order as in HMIS mapping
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int)$row['id']] = $row;
        }

        $ordered = [];
        foreach ($diagIds as $diagId) {
            if (isset($indexed[$diagId])) {
                $ordered[] = [
                    'id' => (int)$indexed[$diagId]['id'],
                    'code' => $indexed[$diagId]['code'],
                    'english' => $indexed[$diagId]['english'],
                ];
            }
        }

        return $ordered;
    }

    /**
     * Return one indicator with its linked diagnoses
     * Helpful for API/controller response
     */
    public function getIndicatorWithDiagnoses(string $indicator): array
    {
        $indicator = trim($indicator);

        if (!$this->indicatorExists($indicator)) {
            return [
                'indicator' => $indicator,
                'diagnoses' => []
            ];
        }

        return [
            'indicator' => $indicator,
            'diagnoses' => $this->getMappedDiagnoses($indicator)
        ];
    }

 /**
     * Summary by selected HMIS indicator:
     * - filters diag_client.date between selected dates
     * - joins patients by client_id
     * - counts by age group and sex
     *
     * Assumption:
     * - diag_client.diag_id links to diags.id
     * - diag_client.client_id links to patients.patient_id
     * - patients.age stores age in years
     * - patients.sex: 1 = M, 2 = F
     */
public function getIndicatorAgeSexSummary(string $indicator, string $dateFrom, string $dateTo): array
{
    $diagIds = $this->getMappedDiagnosisIds($indicator);

    if ($diagIds === []) {
        return [];
    }

    $dateFrom = trim($dateFrom);
    $dateTo   = trim($dateTo);

    if ($dateFrom === '' || $dateTo === '') {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($diagIds), '?'));

    $sql = "
        SELECT
            d.id AS diag_id,
            d.code,
            TRIM(d.english) AS english_diagnosis_name,

            /* 25 Nov 2026: exact age in whole years at the visit. The old day cut-offs (1769 / 6939 / 14244 days)
               put a child of 4.9 years in 5-19, a 19.5-year-old in 20-39 and a 39.5-year-old in 40+. */
            SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 0 AND 4   THEN 1 ELSE 0 END) AS m_0_4,
            SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 5 AND 19  THEN 1 ELSE 0 END) AS m_5_19,
            SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 20 AND 39 THEN 1 ELSE 0 END) AS m_20_39,
            SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) >= 40             THEN 1 ELSE 0 END) AS m_40,

            SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 0 AND 4   THEN 1 ELSE 0 END) AS f_0_4,
            SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 5 AND 19  THEN 1 ELSE 0 END) AS f_5_19,
            SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 20 AND 39 THEN 1 ELSE 0 END) AS f_20_39,
            SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) >= 40             THEN 1 ELSE 0 END) AS f_40

        FROM diags d

        LEFT JOIN diag_client dc
            ON dc.diag_id = d.id
           AND dc.date >= ? AND dc.date < DATE_ADD(?, INTERVAL 1 DAY)   -- index-friendly (was DATE(dc.date) BETWEEN)
           {$this->notDeleted('dc')}

        LEFT JOIN patients p
            ON p.patient_id = dc.client_id

        WHERE d.id IN ($placeholders)

        GROUP BY d.id, d.code, d.english
        ORDER BY d.id ASC
    ";

    $params = array_merge([$dateFrom, $dateTo], $diagIds);

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

    /* ------------------------------------------------------------------------------------------------
       25 Nov 2026 - the HMIS monthly form (manager/hmis.php) is filled with the same rule as this page:
       an HMIS row = the diagnoses mapped to its indicator above; every recorded diagnosis (diag_client
       row, not deleted) in the period counts once; age = whole years on the day of the diagnosis;
       sex 1 = M, 2 = F. One query for the whole month, then each indicator adds up its diagnoses.
       ------------------------------------------------------------------------------------------------ */

    private ?bool $hasDeleted = null;

    /** " AND (dc.deleted IS NULL OR dc.deleted = 0)" when diag_client has the soft-delete column */
    private function notDeleted(string $alias): string
    {
        if ($this->hasDeleted === null) {
            try {
                $this->hasDeleted = (bool) $this->db->query("SHOW COLUMNS FROM diag_client LIKE 'deleted'")->fetch();
            } catch (Throwable $e) {
                $this->hasDeleted = false;
            }
        }
        return $this->hasDeleted ? " AND ({$alias}.deleted IS NULL OR {$alias}.deleted = 0)" : '';
    }

    /** Cases per diagnosis id in the period: [diag_id => [m_0_4, m_5_19, m_20_39, m_40, f_0_4, ...]] */
    public function getCasesByDiagnosis(string $dateFrom, string $dateTo): array
    {
        $ids = [];
        foreach ($this->hmisMap as $list) foreach ($list as $id) $ids[(int) $id] = true;
        if (!$ids) return [];
        $in = implode(',', array_keys($ids));   // integers from the map above

        $sql = "
            SELECT dc.diag_id,
                SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 0 AND 4   THEN 1 ELSE 0 END) AS m_0_4,
                SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 5 AND 19  THEN 1 ELSE 0 END) AS m_5_19,
                SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 20 AND 39 THEN 1 ELSE 0 END) AS m_20_39,
                SUM(CASE WHEN p.sex=1 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) >= 40             THEN 1 ELSE 0 END) AS m_40,
                SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 0 AND 4   THEN 1 ELSE 0 END) AS f_0_4,
                SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 5 AND 19  THEN 1 ELSE 0 END) AS f_5_19,
                SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) BETWEEN 20 AND 39 THEN 1 ELSE 0 END) AS f_20_39,
                SUM(CASE WHEN p.sex=2 AND TIMESTAMPDIFF(YEAR, p.age, dc.date) >= 40             THEN 1 ELSE 0 END) AS f_40
              FROM diag_client dc
              JOIN patients p ON p.patient_id = dc.client_id
             WHERE dc.diag_id IN ($in)
               AND dc.date >= ? AND dc.date < DATE_ADD(?, INTERVAL 1 DAY)
               {$this->notDeleted('dc')}
             GROUP BY dc.diag_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$dateFrom, $dateTo]);

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $id = (int) $r['diag_id'];
            unset($r['diag_id']);
            $out[$id] = array_map('intval', $r);
        }
        return $out;
    }

    /**
     * Every indicator of the map with its cases in the period, ready for the HMIS form:
     * the 8 bands above plus u5_m/u5_f/o5_m/o5_f (under 5 / 5 and over), u5/o5, a0_19_m/a0_19_f,
     * a20_39_m/f, a40_m/f, m, f and total.
     */
    public function getFormCounts(string $dateFrom, string $dateTo): array
    {
        $byDiag = $this->getCasesByDiagnosis($dateFrom, $dateTo);
        $keys = ['m_0_4', 'm_5_19', 'm_20_39', 'm_40', 'f_0_4', 'f_5_19', 'f_20_39', 'f_40'];
        $out = [];
        foreach ($this->hmisMap as $name => $ids) {
            $c = array_fill_keys($keys, 0);
            foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
                foreach ($keys as $k) $c[$k] += $byDiag[$id][$k] ?? 0;
            }
            $c['u5_m'] = $c['m_0_4'];
            $c['u5_f'] = $c['f_0_4'];
            $c['o5_m'] = $c['m_5_19'] + $c['m_20_39'] + $c['m_40'];
            $c['o5_f'] = $c['f_5_19'] + $c['f_20_39'] + $c['f_40'];
            $c['u5'] = $c['u5_m'] + $c['u5_f'];
            $c['o5'] = $c['o5_m'] + $c['o5_f'];
            $c['a0_19_m'] = $c['m_0_4'] + $c['m_5_19'];
            $c['a0_19_f'] = $c['f_0_4'] + $c['f_5_19'];
            $c['a20_39_m'] = $c['m_20_39'];
            $c['a20_39_f'] = $c['f_20_39'];
            $c['a40_m'] = $c['m_40'];
            $c['a40_f'] = $c['f_40'];
            $c['m'] = $c['u5_m'] + $c['o5_m'];
            $c['f'] = $c['u5_f'] + $c['o5_f'];
            $c['total'] = $c['m'] + $c['f'];
            $out[trim($name)] = $c;
        }
        return $out;
    }
}