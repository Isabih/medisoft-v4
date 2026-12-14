<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

$from = (string) ($_GET['from'] ?? '');
$to = (string) ($_GET['to'] ?? '');
foreach ([$from, $to] as $d) if ($d !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) hz_fail('Use dates in YYYY-MM-DD format.');
if ($from !== '' && $to !== '' && $from > $to) [$from, $to] = [$to, $from];
// Avoid duplicate named placeholders for PDO drivers using native prepares.
$where = '';
$params = [];
if ($from !== '') { $where .= ' AND DATE(f.followup_date) >= :from_date'; $params[':from_date'] = $from; }
if ($to !== '') { $where .= ' AND DATE(f.followup_date) <= :to_date'; $params[':to_date'] = $to; }
$definitions = [
    14 => ['label' => 'Insecticide Treated Bed nets distributed', 'table' => 'anc_prevention_education', 'detail' => 'Mosquito net: Yes'],
    15 => ['label' => 'New registrations screened for malnutrition (MUAC)', 'table' => 'anc_vitals', 'detail' => 'MUAC result recorded'],
    17 => ['label' => 'New registrations tested for anemia', 'table' => 'orders', 'detail' => 'Hemoglobin exam with result'],
    19 => ['label' => 'New registrations syphilis tested', 'table' => 'orders', 'detail' => 'VDRL/RPR exam with result'],
    21 => ['label' => 'New registrations received ultrasound scan', 'table' => 'anc_ultrasound', 'detail' => 'Ultrasound: Yes'],
    22 => ['label' => 'Pregnant women screened for HBV', 'table' => 'orders', 'detail' => 'HBsAg exam with result'],
    32 => ['label' => 'New registrations who received MMS Supplement', 'table' => 'anc_prevention_education', 'detail' => 'MMS: Yes'],
];
$indicator = (int) ($_GET['indicator'] ?? 0);
if ($indicator && $indicator !== 1 && !isset($definitions[$indicator])) hz_fail('Choose one of the supported comparison indicators.');

try {
    $q = $dbh->prepare("SELECT f.patient_id, MIN(DATE(f.followup_date)) AS followup_date,
               MAX(COALESCE(NULLIF(p.beneficiary,''), CONCAT_WS(' ', p.given_name, p.family_name))) AS full_name,
               MAX(p.tel) AS phone
        FROM anc_followup f LEFT JOIN patients p ON p.patient_id = f.patient_id
        WHERE f.visit_label = 'First Visit' $where GROUP BY f.patient_id ORDER BY full_name, f.patient_id");
    $q->execute($params);
    $cohort = $q->fetchAll(PDO::FETCH_ASSOC);
    $cohortIds = array_map(static fn($r) => (string) $r['patient_id'], $cohort);
    $cohortLookup = array_fill_keys($cohortIds, true);
    $cohortIdSql = $cohortIds ? implode(',', array_map('intval', $cohortIds)) : '0';
    $q = $dbh->prepare("SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f WHERE f.visit_label = 'First Visit' $where");
    $q->execute($params); $cohortRecords = (int) $q->fetchColumn();

    $membershipSql = [
        14 => "SELECT patient_id, 'Mosquito net: Yes' AS detail, COUNT(*) AS records FROM anc_prevention_education WHERE patient_id IN ($cohortIdSql) AND LOWER(mosquito_net)='yes' GROUP BY patient_id",
        15 => "SELECT patient_id, GROUP_CONCAT(DISTINCT CONCAT('MUAC: ', muac_cm) ORDER BY muac_cm SEPARATOR ', ') AS detail, COUNT(*) AS records FROM anc_vitals WHERE patient_id IN ($cohortIdSql) AND muac_cm IS NOT NULL AND TRIM(muac_cm)<>'' GROUP BY patient_id",
        17 => "SELECT o.client_id AS patient_id, GROUP_CONCAT(DISTINCT CONCAT('Hemoglobin: ', COALESCE(NULLIF(l.comment,''), CONCAT('result code ', l.pos_neg_result))) SEPARATOR '; ') AS detail, COUNT(*) AS records
              FROM orders o JOIN acts a ON a.act_id=o.item JOIN lab_results l ON l.exam_id=o.item AND l.client_id=o.client_id
              WHERE o.service=2 AND o.type='laboratoire' AND o.deleted=0 AND l.deleted=0 AND a.act_id=151 AND l.pos_neg_result IN ('1','2','3') AND o.client_id IN ($cohortIdSql) GROUP BY o.client_id",
        19 => "SELECT o.client_id AS patient_id, GROUP_CONCAT(DISTINCT CASE l.pos_neg_result WHEN '1' THEN 'VDRL/RPR: Positive' WHEN '2' THEN CONCAT('VDRL/RPR: Positive · ', NULLIF(l.comment,'')) WHEN '3' THEN 'VDRL/RPR: Negative' END SEPARATOR '; ') AS detail, COUNT(*) AS records
              FROM orders o JOIN acts a ON a.act_id=o.item JOIN lab_results l ON l.exam_id=o.item AND l.client_id=o.client_id
              WHERE o.service=2 AND o.type='laboratoire' AND o.deleted=0 AND l.deleted=0 AND a.act_id=158 AND l.pos_neg_result IN ('1','2','3') AND o.client_id IN ($cohortIdSql) GROUP BY o.client_id",
        21 => "SELECT patient_id, 'Ultrasound: Yes' AS detail, COUNT(*) AS records FROM anc_ultrasound WHERE patient_id IN ($cohortIdSql) AND ultrasound='Yes' GROUP BY patient_id",
        22 => "SELECT o.client_id AS patient_id, GROUP_CONCAT(DISTINCT CASE l.pos_neg_result WHEN '1' THEN 'HBsAg: Positive' WHEN '2' THEN CONCAT('HBsAg: Positive · ', NULLIF(l.comment,'')) WHEN '3' THEN 'HBsAg: Negative' END SEPARATOR '; ') AS detail, COUNT(*) AS records
              FROM orders o JOIN acts a ON a.act_id=o.item JOIN lab_results l ON l.exam_id=o.item AND l.client_id=o.client_id
              WHERE o.service=2 AND o.type='laboratoire' AND o.deleted=0 AND l.deleted=0 AND a.act_id=178 AND l.pos_neg_result IN ('1','2','3') AND o.client_id IN ($cohortIdSql) GROUP BY o.client_id",
        32 => "SELECT patient_id, 'MMS: Yes' AS detail, COUNT(*) AS records FROM anc_prevention_education WHERE patient_id IN ($cohortIdSql) AND LOWER(mms)='yes' GROUP BY patient_id",
    ];
    $summary = [];
    $selectedClients = [];
    foreach ($definitions as $n => $def) {
        $rows = $dbh->query($membershipSql[$n])->fetchAll(PDO::FETCH_ASSOC);
        $byPatient = [];
        foreach ($rows as $r) {
            $pid = (string) $r['patient_id'];
            if (isset($cohortLookup[$pid])) $byPatient[$pid] = $r;
        }
        $matched = count($byPatient);
        $rowsCount = in_array($n, [21, 32], true) ? array_sum(array_map(static fn($r) => (int) $r['records'], $byPatient)) : $matched;
        $summary[] = ['indicator' => $n, 'label' => $def['label'], 'indicator1Count' => $cohortRecords,
            'cohortClients' => count($cohort), 'indicatorCount' => $rowsCount,
            'matchedClients' => $matched, 'missingClients' => count($cohort) - $matched];
        if ($indicator === $n) {
            $pendingExam = [];
            $examIds = [17 => 151, 19 => 158, 22 => 178];
            if (isset($examIds[$n])) {
                $actId = (int) $examIds[$n];
                $pendingSql = "SELECT o.client_id,
                    MAX(CASE WHEN l.test_id IS NULL OR COALESCE(l.pos_neg_result,'') NOT IN ('1','2','3') THEN 1 ELSE 0 END) AS pending_result
                    FROM orders o JOIN acts a ON a.act_id = o.item
                    LEFT JOIN lab_results l ON l.exam_id = o.item AND l.client_id = o.client_id AND l.deleted = 0
                    WHERE o.service = 2 AND o.type = 'laboratoire' AND o.deleted = 0
                      AND a.act_id = $actId AND o.client_id IN ($cohortIdSql) GROUP BY o.client_id";
                foreach ($dbh->query($pendingSql)->fetchAll(PDO::FETCH_ASSOC) as $pendingRow) {
                    if ((int) $pendingRow['pending_result'] === 1) $pendingExam[(string) $pendingRow['client_id']] = true;
                }
            }
            foreach ($cohort as $c) {
                $pid = (string) $c['patient_id'];
                $m = $byPatient[$pid] ?? null;
                $selectedClients[] = [
                    'patientId' => $pid,
                    'name' => trim((string) ($c['full_name'] ?? '')) ?: 'Name unavailable',
                    'phone' => (string) ($c['phone'] ?? ''),
                    'followupDate' => $c['followup_date'],
                    'matched' => !!$m,
                    'detail' => $m ? (trim((string) ($m['detail'] ?? '')) ?: $def['detail'])
                        : (isset($pendingExam[$pid]) ? 'Exam ordered; result pending or not completed' : $def['detail'] . ' missing'),
                ];
            }
        }
    }
    if ($indicator === 1) {
        foreach ($cohort as $c) $selectedClients[] = [
            'patientId' => (string) $c['patient_id'], 'name' => trim((string) ($c['full_name'] ?? '')) ?: 'Name unavailable',
            'phone' => (string) ($c['phone'] ?? ''), 'followupDate' => $c['followup_date'],
            'matched' => true, 'detail' => 'First Visit recorded',
        ];
    }
    hz_ok(['from' => $from, 'to' => $to, 'indicator1Count' => $cohortRecords,
        'cohortClients' => count($cohort), 'comparisons' => $summary,
        'indicator' => $indicator ?: null, 'clients' => $selectedClients]);
} catch (Throwable $e) {
    error_log('ANC HMIS analytics failed: ' . $e->getMessage());
    hz_fail('HMIS analytics could not be loaded.', 500);
}
