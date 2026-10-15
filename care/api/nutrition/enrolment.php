<?php
/**
 * POST care/api/nutrition/enrolment.php — open, edit or discharge a programme episode (requirements §2.2).
 * Body: action = save | discharge; id (to edit); patient_id; the §2.2 fields.
 * One open episode per patient (nut_enrolment.open_key is unique). Opening an episode links the patient's
 * pending referrals to it.
 */
require_once __DIR__ . '/_init.php';
nut_method('POST');

$b = hz_body();
$action = (string) ($b['action'] ?? 'save');
$uid = nut_user();

if ($action === 'discharge') {
    $e = nut_require_enrolment($dbh, $b['id'] ?? 0);
    if ((int) $e['status'] !== 1) hz_fail('This episode is already discharged');
    $status = nut_code($b['discharge_status'] ?? null, 'discharge_status');
    $date = nut_date($b['discharge_date'] ?? null);
    $dx = nut_str($b['discharge_diagnosis'] ?? null);
    $deg = nut_str($b['discharge_degree'] ?? null, 40);
    if (!$status || !$date || !$dx || !$deg) hz_fail('Discharge needs a status, a date, a diagnosis and a degree');
    if ($date < $e['entered_on']) hz_fail('The discharge date is before the date of entry');
    $dbh->prepare('UPDATE nut_enrolment SET status = 2, open_key = NULL, discharge_status = ?, discharge_date = ?,
                   discharge_diagnosis = ?, discharge_degree = ?, user_id = ? WHERE id = ?')
        ->execute([$status, $date, $dx, $deg, $uid, $e['id']]);
    hz_ok(['id' => (int) $e['id']]);
}

$p = nut_require_patient($dbh, $b['patient_id'] ?? 0);
$entered = nut_date($b['entered_on'] ?? null);
$from = nut_int($b['referred_from_service'] ?? null);
$arm = nut_code($b['arm'] ?? null, 'arms');
if (!$entered) hz_fail('Date of entry is required');
if ($entered > date('Y-m-d')) hz_fail('Date of entry cannot be in the future');
if (!$from) hz_fail('Referred from is required');
if (!$arm) hz_fail('Choose the programme');

$cat = nut_catalogue();
$ageM = $p['age_days'] === null ? null : $p['age_days'] / WHO_DAYS_PER_MONTH;
$disab = nut_yn($b['has_disability'] ?? null);
if ($arm === NUT_ARM_FBF_WOMEN) {
    if ($p['sex'] !== 2) hz_fail('FBF Women is for female patients');
    if ($p['age_years'] !== null && $p['age_years'] < $cat['arm_rules']['fbf_women_min_years']) {
        hz_fail('FBF Women is from ' . $cat['arm_rules']['fbf_women_min_years'] . ' years');
    }
}
if ($arm === NUT_ARM_FBF_CHILDREN && $ageM !== null) {
    $max = $disab ? $cat['arm_rules']['fbf_children_max_months_disability'] : $cat['arm_rules']['fbf_children_max_months'];
    if ($ageM > $max + 1) hz_fail("FBF Children is up to $max months" . ($disab ? '' : ' (59 with a disability)'));
}
$breast = nut_code($b['breastfed'] ?? null, 'breastfed');
$fields = [
    'entered_on' => $entered, 'referred_from_service' => $from, 'arm' => $arm,
    'has_disability' => ($ageM === null || $ageM <= $cat['arm_rules']['disability_question_max_months']) ? $disab : null,
    'father_name' => nut_str($b['father_name'] ?? null, 150), 'mother_name' => nut_str($b['mother_name'] ?? null, 150),
    'guardian_name' => nut_str($b['guardian_name'] ?? null, 150), 'guardian_id' => nut_str($b['guardian_id'] ?? null, 40),
    'guardian_phone' => nut_str($b['guardian_phone'] ?? null, 40), 'distance_hf_min' => nut_int($b['distance_hf_min'] ?? null, 0, 10000),
    'breastfed' => $breast, 'twins_count' => $breast === 2 ? nut_int($b['twins_count'] ?? null, 2, 9) : null,
    'birth_order' => nut_int($b['birth_order'] ?? null, 1, 30),
    'lmp' => nut_date($b['lmp'] ?? null), 'delivery_date' => nut_date($b['delivery_date'] ?? null),
    'user_id' => $uid,
];
if ($breast === 2 && !$fields['twins_count']) hz_fail('How many twins?');
if ($arm !== NUT_ARM_FBF_WOMEN) {
    foreach (['guardian_name', 'guardian_id', 'guardian_phone', 'breastfed', 'twins_count', 'birth_order', 'lmp', 'delivery_date'] as $k) $fields[$k] = null;
}

if (!empty($b['id'])) {
    $e = nut_require_enrolment($dbh, $b['id']);
    if ((int) $e['patient_id'] !== $p['patient_id']) hz_fail('Episode and patient do not match');
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
    $dbh->prepare("UPDATE nut_enrolment SET $set WHERE id = ?")->execute([...array_values($fields), $e['id']]);
    hz_ok(['id' => (int) $e['id']]);
}

if (nut_open_enrolment($dbh, $p['patient_id'])) hz_fail('This patient already has an open nutrition episode: discharge it first');
$fields['patient_id'] = $p['patient_id'];
$fields['open_key'] = $p['patient_id'];
$cols = implode(', ', array_keys($fields));
$ph = implode(', ', array_fill(0, count($fields), '?'));
$dbh->beginTransaction();
$dbh->prepare("INSERT INTO nut_enrolment ($cols) VALUES ($ph)")->execute(array_values($fields));
$id = (int) $dbh->lastInsertId();
$dbh->prepare('UPDATE nut_referral SET enrolment_id = ? WHERE patient_id = ? AND enrolment_id IS NULL')->execute([$id, $p['patient_id']]);
$dbh->commit();
hz_ok(['id' => $id]);
