<?php
/**
 * GET care/api/nutrition/patient.php?patient_id=N — one patient's whole nutrition record, for the patient card:
 * banner, episodes (the open one first), measurements, malnutrition visits, FBF months, distributions,
 * referrals, the growth-monitoring record and its visits, and the latest host vitals (weight, height, MUAC)
 * to prefill a new measurement. Read only.
 */
require_once __DIR__ . '/_init.php';

$pid = (int) ($_GET['patient_id'] ?? 0);
$p = nut_require_patient($dbh, $pid);

$q = function (string $sql, array $args = []) use ($dbh) {
    $st = $dbh->prepare($sql);
    $st->execute($args);
    return $st->fetchAll(PDO::FETCH_ASSOC);
};

$enrolments = $q('SELECT * FROM nut_enrolment WHERE patient_id = ? ORDER BY status ASC, entered_on DESC, id DESC', [$pid]);
$anthro     = $q('SELECT * FROM nut_anthro WHERE patient_id = ? ORDER BY measured_at ASC, id ASC', [$pid]);
$followups  = $q('SELECT f.* FROM nut_followup f JOIN nut_enrolment e ON e.id = f.enrolment_id
                  WHERE e.patient_id = ? ORDER BY f.visit_date DESC, f.id DESC', [$pid]);
$fbf        = $q('SELECT m.* FROM nut_fbf_month m JOIN nut_enrolment e ON e.id = m.enrolment_id
                  WHERE e.patient_id = ? ORDER BY m.month_label DESC', [$pid]);
$dist       = $q('SELECT d.*, p.description AS product FROM nut_distribution d LEFT JOIN products p ON p.prod_id = d.product_id
                  WHERE d.patient_id = ? ORDER BY d.dist_date DESC, d.id DESC', [$pid]);
$referrals  = $q('SELECT r.*, s.service AS from_service FROM nut_referral r LEFT JOIN services s ON s.id = r.referred_from_service
                  WHERE r.patient_id = ? ORDER BY r.referral_date DESC, r.id DESC', [$pid]);
$growth     = $q('SELECT * FROM nut_growth WHERE patient_id = ?', [$pid])[0] ?? null;
$gvisits    = $growth ? $q('SELECT * FROM nut_growth_visit WHERE growth_id = ? ORDER BY visit_date DESC', [$growth['id']]) : [];

// latest host vitals: weight 3, height 2, MUAC 27 (HZ_VITAL), most recent value of each
$vitals = [];
$vs = $dbh->prepare('SELECT vital_id, `value`, `date` FROM vital_sign WHERE patient_id = ? AND vital_id IN (2, 3, 27)
                     AND `date` > \'1970-01-01\' ORDER BY `date` DESC, created_at DESC LIMIT 30');
$vs->execute([$pid]);
$names = [HZ_VITAL['weight'] => 'weight', HZ_VITAL['height'] => 'height', HZ_VITAL['muac'] => 'muac'];
foreach ($vs->fetchAll(PDO::FETCH_ASSOC) as $v) {
    $k = $names[(int) $v['vital_id']] ?? null;
    if ($k && !isset($vitals[$k]) && is_numeric($v['value'])) $vitals[$k] = ['value' => (float) $v['value'], 'date' => $v['date']];
}

hz_ok([
    'patient' => $p,
    'open' => nut_open_enrolment($dbh, $pid),
    'enrolments' => $enrolments,
    'anthro' => $anthro,
    'followups' => $followups,
    'fbf' => $fbf,
    'distributions' => $dist,
    'referrals' => $referrals,
    'growth' => $growth,
    'growth_visits' => $gvisits,
    'host_vitals' => $vitals,
]);
