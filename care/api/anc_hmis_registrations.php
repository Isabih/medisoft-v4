<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

$from = (string) ($_GET['from'] ?? '');
$to = (string) ($_GET['to'] ?? '');
foreach ([$from, $to] as $d) {
    if ($d !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) hz_fail('Use dates in YYYY-MM-DD format.');
}
if ($from !== '' && $to !== '' && $from > $to) [$from, $to] = [$to, $from];
$dateWhere = '';
$takenDateWhere = '';
$params = [];
if ($from !== '') { $dateWhere .= ' AND DATE(f.followup_date) >= :from_date'; $takenDateWhere .= ' AND DATE(v.taken_on) >= :from_date'; $params[':from_date'] = $from; }
if ($to !== '') { $dateWhere .= ' AND DATE(f.followup_date) <= :to_date'; $takenDateWhere .= ' AND DATE(v.taken_on) <= :to_date'; $params[':to_date'] = $to; }
try {
    // Indicator 1 follows the requested query exactly and does not depend on a patients join.
    $q = $dbh->prepare("SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
      WHERE f.visit_label = 'First Visit' $dateWhere");
    $q->execute($params);
    $total = (int) $q->fetchColumn();

    $sql = "SELECT
      SUM(CASE WHEN TIMESTAMPDIFF(YEAR, pt.age, f.followup_date) < 14 THEN 1 ELSE 0 END) AS under_14,
      SUM(CASE WHEN TIMESTAMPDIFF(YEAR, pt.age, f.followup_date) BETWEEN 14 AND 17 THEN 1 ELSE 0 END) AS age_14_17,
      SUM(CASE WHEN TIMESTAMPDIFF(YEAR, pt.age, f.followup_date) BETWEEN 18 AND 19 THEN 1 ELSE 0 END) AS age_18_19
      FROM anc_followup f INNER JOIN patients pt ON f.patient_id = pt.patient_id
      WHERE f.visit_label = 'First Visit' $dateWhere";
    $q = $dbh->prepare($sql);
    $q->execute($params);
    $age = $q->fetch(PDO::FETCH_ASSOC) ?: [];

    $sql = "SELECT COUNT(*) FROM anc_followup f
      INNER JOIN anc_patient_details p ON f.patient_id = p.patient_id
      WHERE f.visit_label = 'First Visit' AND p.pregnancy_weeks <= 12 $dateWhere";
    $q = $dbh->prepare($sql);
    $q->execute($params);
    $within12 = (int) $q->fetchColumn();

    $sql = "SELECT
      COUNT(DISTINCT CASE WHEN f.visit_label = 'Fourth Visit' THEN f.patient_id END) AS fourth_visit,
      COUNT(DISTINCT CASE WHEN f.visit_label = 'Eighth Visit' THEN f.patient_id END) AS eighth_visit,
      COUNT(DISTINCT CASE WHEN f.is_risky = 'Yes' THEN f.patient_id END) AS risky
      FROM anc_followup f WHERE 1 = 1 $dateWhere";
    $q = $dbh->prepare($sql);
    $q->execute($params);
    $additional = $q->fetch(PDO::FETCH_ASSOC) ?: [];

    $doseCounts = [];
    foreach ([10 => "v.dosage = 'TD1'", 11 => "v.dosage IN ('TD2','TD3','TD4','TD5')"] as $n => $condition) {
        $q = $dbh->prepare("SELECT COUNT(*) FROM anc_vaccinations v WHERE $condition $takenDateWhere");
        $q->execute($params);
        $doseCounts[$n] = (int) $q->fetchColumn();
    }

    $q = $dbh->prepare("SELECT COUNT(*) FROM anc_followup f
      INNER JOIN anc_vaccinations v ON f.patient_id = v.patient_id
      WHERE f.visit_label = 'First Visit' AND v.dosage = 'Full completed' $dateWhere");
    $q->execute($params); $doseCounts[12] = (int) $q->fetchColumn();

    foreach ([13 => 'iron_folic', 14 => 'mosquito_net'] as $n => $column) {
        $countExpr = $n === 14 ? 'COUNT(DISTINCT f.patient_id)' : 'COUNT(*)';
        $q = $dbh->prepare("SELECT $countExpr FROM anc_followup f
          INNER JOIN anc_prevention_education v ON f.patient_id = v.patient_id
          WHERE f.visit_label = 'First Visit' AND v.`$column` = 'yes' $dateWhere");
        $q->execute($params); $doseCounts[$n] = (int) $q->fetchColumn();
    }

    $muacCounts = [];
    foreach ([15 => "v.muac_cm IS NOT NULL AND v.muac_cm != ''", 16 => 'v.muac_cm < 21'] as $n => $condition) {
        $q = $dbh->prepare("SELECT COUNT(DISTINCT f.patient_id) AS unique_patients
          FROM anc_followup f INNER JOIN anc_vitals v ON f.patient_id = v.patient_id
          WHERE f.visit_label = 'First Visit' AND $condition $dateWhere");
        $q->execute($params); $muacCounts[$n] = (int) $q->fetchColumn();
    }

    // The Woman's lab tests register stores these results in orders + lab_results.
    // Act 151 is Hemoglobin; act 158 is Syphilis (VDRL/RPR). Act 140 is albumin/protein dipstick,
    // which is a separate test and does not carry hemoglobin values for the anemia thresholds.
    $sql = "SELECT
      COUNT(DISTINCT CASE WHEN hem.lab_result_id IS NOT NULL
        THEN f.patient_id END) AS anemia_tested,
      COUNT(DISTINCT CASE WHEN CAST(REPLACE(TRIM(hem.comment), ',', '.') AS DECIMAL(7,2)) > 0
        AND CAST(REPLACE(TRIM(hem.comment), ',', '.') AS DECIMAL(7,2)) < 10
        THEN f.patient_id END) AS anemia,
      COUNT(DISTINCT CASE WHEN syph.lab_result_id IS NOT NULL
        THEN f.patient_id END) AS syphilis_tested,
      COUNT(DISTINCT CASE WHEN syph.pos_neg_result IN ('1','2')
        THEN f.patient_id END) AS syphilis_positive
      FROM anc_followup f
      LEFT JOIN (
        SELECT DISTINCT o.client_id, l.test_id AS lab_result_id, l.comment, l.pos_neg_result
        FROM orders o INNER JOIN acts a ON a.act_id = o.item
        INNER JOIN lab_results l ON l.exam_id = o.item AND l.client_id = o.client_id
        WHERE o.service = 2 AND o.type = 'laboratoire' AND o.deleted = 0 AND l.deleted = 0
          AND a.act_id = 151 AND l.pos_neg_result IN ('1','2','3')
      ) hem ON hem.client_id = CAST(f.patient_id AS CHAR)
      LEFT JOIN (
        SELECT DISTINCT o.client_id, l.test_id AS lab_result_id, l.pos_neg_result
        FROM orders o INNER JOIN acts a ON a.act_id = o.item
        INNER JOIN lab_results l ON l.exam_id = o.item AND l.client_id = o.client_id
        WHERE o.service = 2 AND o.type = 'laboratoire' AND o.deleted = 0 AND l.deleted = 0
          AND a.act_id = 158 AND l.pos_neg_result IN ('1','2','3')
      ) syph ON syph.client_id = CAST(f.patient_id AS CHAR)
      WHERE f.visit_label = 'First Visit' $dateWhere";
    $q = $dbh->prepare($sql);
    $q->execute($params);
    $labIndicators = $q->fetch(PDO::FETCH_ASSOC) ?: [];

    $q = $dbh->prepare("SELECT COUNT(*) FROM anc_followup f
      INNER JOIN anc_ultrasound u ON u.patient_id = f.patient_id AND u.ultrasound = 'Yes'
      WHERE f.visit_label = 'First Visit' $dateWhere");
    $q->execute($params);
    $ultrasoundCount = (int) $q->fetchColumn();

    $sql = "SELECT
      COUNT(DISTINCT CASE WHEN hbs.lab_result_id IS NOT NULL THEN f.patient_id END) AS hbsag_tested,
      COUNT(DISTINCT CASE WHEN hbs.pos_neg_result IN ('1','2') THEN f.patient_id END) AS hbsag_positive
      FROM anc_followup f
      LEFT JOIN (
        SELECT DISTINCT o.client_id, l.test_id AS lab_result_id, l.pos_neg_result
        FROM orders o INNER JOIN acts a ON a.act_id = o.item
        INNER JOIN lab_results l ON l.exam_id = o.item AND l.client_id = o.client_id
        WHERE o.service = 2 AND o.type = 'laboratoire' AND o.deleted = 0 AND l.deleted = 0
          AND a.act_id = 178 AND l.pos_neg_result IN ('1','2','3')
      ) hbs ON hbs.client_id = CAST(f.patient_id AS CHAR)
      WHERE f.visit_label = 'First Visit' $dateWhere";
    $q = $dbh->prepare($sql);
    $q->execute($params);
    $hbvIndicators = $q->fetch(PDO::FETCH_ASSOC) ?: [];

    $partnerCounts = [];
    foreach ([30 => 'Fourth Visit', 31 => 'First Visit'] as $n => $visitLabel) {
        $q = $dbh->prepare("SELECT COUNT(*) FROM anc_followup f
          INNER JOIN anc_patient_details p ON p.patient_id = f.patient_id
          WHERE f.visit_label = :visit_label AND p.accompanied_by_partner = 1 $dateWhere");
        $q->execute(array_merge([':visit_label' => $visitLabel], $params));
        $partnerCounts[$n] = (int) $q->fetchColumn();
    }

    $q = $dbh->prepare("SELECT COUNT(*) FROM anc_followup f
      INNER JOIN anc_prevention_education v ON v.patient_id = f.patient_id
      WHERE f.visit_label = 'First Visit' AND v.mms = 'yes' $dateWhere");
    $q->execute($params);
    $mmsCount = (int) $q->fetchColumn();
    hz_ok(['indicators' => [
      1 => $total,
      2 => (int) ($age['under_14'] ?? 0),
      3 => (int) ($age['age_14_17'] ?? 0),
      4 => (int) ($age['age_18_19'] ?? 0),
      5 => $within12,
      6 => (int) ($additional['fourth_visit'] ?? 0),
      7 => (int) ($additional['eighth_visit'] ?? 0),
      8 => (int) ($additional['risky'] ?? 0),
      10 => $doseCounts[10],
      11 => $doseCounts[11],
      12 => $doseCounts[12],
      13 => $doseCounts[13],
      14 => $doseCounts[14],
      15 => $muacCounts[15],
      16 => $muacCounts[16],
      17 => (int) ($labIndicators['anemia_tested'] ?? 0),
      18 => (int) ($labIndicators['anemia'] ?? 0),
      19 => (int) ($labIndicators['syphilis_tested'] ?? 0),
      20 => (int) ($labIndicators['syphilis_positive'] ?? 0),
      21 => $ultrasoundCount,
      22 => (int) ($hbvIndicators['hbsag_tested'] ?? 0),
      23 => (int) ($hbvIndicators['hbsag_positive'] ?? 0),
      30 => $partnerCounts[30],
      31 => $partnerCounts[31],
      32 => $mmsCount,
    ], 'from' => $from, 'to' => $to]);
} catch (Throwable $e) {
    error_log('ANC HMIS registration indicators failed: ' . $e->getMessage());
    hz_fail('ANC registration indicators could not be calculated.', 500);
}
