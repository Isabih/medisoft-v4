<?php
/**
 * POST care/api/nutrition/fbf.php — one FBF monthly monitoring row (requirements §2.5 women, §2.6 children),
 * keyed on (episode, month). Saving the same month again replaces it.
 * Body: enrolment_id, month_label (YYYY-MM), visit_date, next_rdv, weight, height, recumbent, muac, head_circ,
 *       oedema, days_last_fbf, complications, malnourished, transferred, anc1..anc4 (+ _date), fp_using, fp_method,
 *       mebendazole, vitamin_a, vaccines_complete, foods_ongera/rutf/csb/milk, rutf_qty, fbf_packets, observation.
 */
require_once __DIR__ . '/_init.php';
nut_method('POST');

$b = hz_body();
$e = nut_require_enrolment($dbh, $b['enrolment_id'] ?? 0);
$arm = (int) $e['arm'];
if (!in_array($arm, [NUT_ARM_FBF_CHILDREN, NUT_ARM_FBF_WOMEN], true)) hz_fail('Monthly monitoring is for the FBF programmes');
if ((int) $e['status'] !== 1) hz_fail('This episode is discharged');
$month = (string) ($b['month_label'] ?? '');
if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $month)) hz_fail('Month is required');
$visit = nut_date($b['visit_date'] ?? null);
if ($visit && $visit > date('Y-m-d')) hz_fail('The visit date cannot be in the future');
$next = nut_date($b['next_rdv'] ?? null);
$mal = nut_yn($b['malnourished'] ?? null);
$trans = nut_yn($b['transferred'] ?? null);
if ($mal === 1 && $trans === null) hz_fail('Transferred? is required when malnourished');

$women = $arm === NUT_ARM_FBF_WOMEN;
$f = [
    'visit_date' => $visit, 'next_rdv' => $next,
    'days_last_fbf' => nut_int($b['days_last_fbf'] ?? null, 0, 400), 'complications' => nut_str($b['complications'] ?? null),
    'malnourished' => $mal, 'transferred' => $mal === 1 ? $trans : null,
    'fp_using' => null, 'fp_method' => null, 'mebendazole' => null, 'vitamin_a' => null, 'vaccines_complete' => null,
    'foods_ongera' => null, 'foods_rutf' => null, 'foods_csb' => null, 'foods_milk' => null,
    'rutf_qty' => nut_int($b['rutf_qty'] ?? null, 0, 10000), 'fbf_packets' => nut_int($b['fbf_packets'] ?? null, 0, 10000),
    'observation' => nut_str($b['observation'] ?? null, 5000), 'user_id' => nut_user(),
];
for ($i = 1; $i <= 4; $i++) {
    $f["anc$i"] = $women ? nut_yn($b["anc$i"] ?? null) : null;
    $f["anc{$i}_date"] = $women && $f["anc$i"] === 1 ? nut_date($b["anc{$i}_date"] ?? null) : null;
    if ($women && $f["anc$i"] === 1 && !$f["anc{$i}_date"]) hz_fail("ANC $i date is required");
}
if ($women) {
    $f['fp_using'] = nut_yn($b['fp_using'] ?? null);
    $f['fp_method'] = $f['fp_using'] === 1 ? nut_str($b['fp_method'] ?? null, 60) : null;
    if ($f['fp_using'] === 1 && !$f['fp_method']) hz_fail('Family planning method is required');
} else {
    foreach (['mebendazole', 'vitamin_a', 'vaccines_complete'] as $k) $f[$k] = nut_yn($b[$k] ?? null);
    foreach (['ongera', 'rutf', 'csb', 'milk'] as $k) $f["foods_$k"] = nut_bool($b["foods_$k"] ?? null) ? 1 : 0;
}

$p = nut_require_patient($dbh, $e['patient_id']);
$dbh->beginTransaction();
$aid = null; $r = null;
$hasMeasure = who_pos($b['weight'] ?? null) !== null || who_pos($b['height'] ?? null) !== null || who_pos($b['muac'] ?? null) !== null;
if ($hasMeasure) {
    if (!$women) $b['head_circ'] = $b['head_circ'] ?? null; else $b['head_circ'] = null;
    [$aid, $r] = nut_save_anthro($dbh, $p, $b + ['measured_at' => $visit ?? ($month . '-01'), 'enrolment_id' => $e['id']], nut_user());
}
$f['anthro_id'] = $aid;

$old = $dbh->prepare('SELECT id, anthro_id FROM nut_fbf_month WHERE enrolment_id = ? AND month_label = ?');
$old->execute([$e['id'], $month]);
$old = $old->fetch(PDO::FETCH_ASSOC) ?: null;
if ($old) {
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
    $dbh->prepare("UPDATE nut_fbf_month SET $set WHERE id = ?")->execute([...array_values($f), $old['id']]);
    if ($old['anthro_id']) $dbh->prepare('DELETE FROM nut_anthro WHERE id = ?')->execute([$old['anthro_id']]);
    $id = (int) $old['id'];
} else {
    $f['enrolment_id'] = $e['id'];
    $f['month_label'] = $month;
    $dbh->prepare('INSERT INTO nut_fbf_month (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')')
        ->execute(array_values($f));
    $id = (int) $dbh->lastInsertId();
}
$dbh->commit();
hz_ok(['id' => $id, 'anthro_id' => $aid, 'assessment' => $r, 'replaced' => (bool) $old]);
