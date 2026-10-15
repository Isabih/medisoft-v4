<?php
/**
 * POST care/api/nutrition/followup.php — one malnutrition visit (requirements §2.3): the measurement
 * (z-scores computed here) and the visit row. A second save on the same day replaces that day's visit.
 * Body: enrolment_id, visit_date, weight, height, recumbent, muac, oedema, test_hiv, screening_tb,
 *       diagnosis, degree (prefilled from the indices, editable), next_rdv, product_item, counselling, notes.
 */
require_once __DIR__ . '/_init.php';
nut_method('POST');

$b = hz_body();
$e = nut_require_enrolment($dbh, $b['enrolment_id'] ?? 0);
if ((int) $e['arm'] !== NUT_ARM_MALNUTRITION) hz_fail('Visits of this form are for the Malnutrition programme');
if ((int) $e['status'] !== 1) hz_fail('This episode is discharged');
$date = nut_date($b['visit_date'] ?? null);
if (!$date) hz_fail('Visit date is required');
if ($date < $e['entered_on']) hz_fail('The visit is before the date of entry');
if ($date > date('Y-m-d')) hz_fail('The visit date cannot be in the future');
if (who_pos($b['weight'] ?? null) === null || who_pos($b['height'] ?? null) === null) hz_fail('Weight and height are required');
foreach (['test_hiv' => 'Test HIV', 'screening_tb' => 'Screening TB'] as $k => $label) {
    if (nut_yn($b[$k] ?? null) === null) hz_fail("$label is required");
}
if (($b['oedema'] ?? '') === '') hz_fail('Oedema is required (0 when none)');
$next = nut_date($b['next_rdv'] ?? null);
if ($next && $next <= $date) hz_fail('The next appointment must be after the visit');

$p = nut_require_patient($dbh, $e['patient_id']);
$dbh->beginTransaction();
$old = $dbh->prepare('SELECT id, anthro_id FROM nut_followup WHERE enrolment_id = ? AND visit_date = ?');
$old->execute([$e['id'], $date]);
$old = $old->fetch(PDO::FETCH_ASSOC) ?: null;

[$aid, $r] = nut_save_anthro($dbh, $p, $b + ['measured_at' => $date, 'enrolment_id' => $e['id']], nut_user());
$dx = nut_str($b['diagnosis'] ?? null) ?? $r['dx_overall'];
$deg = nut_str($b['degree'] ?? null, 20) ?? $r['deg_overall'];
if (!$dx || !$deg) { $dbh->rollBack(); hz_fail('Diagnosis and malnutrition degree are required'); }
$row = [$aid, $next, nut_yn($b['test_hiv']), nut_yn($b['screening_tb']), $dx, $deg, nut_int($b['product_item'] ?? null),
        nut_str($b['counselling'] ?? null, 5000), nut_str($b['notes'] ?? null, 5000), nut_user()];
if ($old) {
    $dbh->prepare('UPDATE nut_followup SET anthro_id = ?, next_rdv = ?, test_hiv = ?, screening_tb = ?, diagnosis = ?, degree = ?,
                   product_item = ?, counselling = ?, notes = ?, user_id = ? WHERE id = ?')->execute([...$row, $old['id']]);
    if ($old['anthro_id']) $dbh->prepare('DELETE FROM nut_anthro WHERE id = ?')->execute([$old['anthro_id']]);
    $id = (int) $old['id'];
} else {
    $dbh->prepare('INSERT INTO nut_followup (anthro_id, next_rdv, test_hiv, screening_tb, diagnosis, degree, product_item, counselling,
                   notes, user_id, enrolment_id, visit_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([...$row, $e['id'], $date]);
    $id = (int) $dbh->lastInsertId();
}
$dbh->commit();
hz_ok(['id' => $id, 'anthro_id' => $aid, 'assessment' => $r, 'replaced' => (bool) $old]);
