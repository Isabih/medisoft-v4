<?php
/**
 * POST care/api/nutrition/growth.php — child growth monitoring (requirements §2.8), well children.
 *   action = register   patient_id, mother, father, birth_weight, birth_height, ubudehe, special_condition, gmfcs, ga_weeks
 *   action = visit      growth_id, visit_date, weight, height, recumbent, muac, head_circ, oedema, complications,
 *                       breastfeeding, exclusive_bf, vita_deworm_6m, mnp_monthly, milk_substitute, meals,
 *                       foods_ongera/rutf/csb/milk, vitamin_a, mebendazole, mnp, observation
 * Special-condition percentiles (Fenton, Down, Turner, Brooks CP) are out of scope until the centre says it
 * follows such children (D8); a premature child's corrected age is recorded (to 24 months).
 */
require_once __DIR__ . '/_init.php';
nut_method('POST');

$b = hz_body();
$uid = nut_user();

if (($b['action'] ?? '') === 'register') {
    $p = nut_require_patient($dbh, $b['patient_id'] ?? 0);
    if ($p['age_days'] !== null && $p['age_days'] > WHO_U5_MAX_DAYS) hz_fail('Growth monitoring is for children under 5');
    $f = [
        'mother' => nut_str($b['mother'] ?? null, 150), 'father' => nut_str($b['father'] ?? null, 150),
        'birth_weight' => who_pos($b['birth_weight'] ?? null), 'birth_height' => who_pos($b['birth_height'] ?? null),
        'ubudehe' => nut_str($b['ubudehe'] ?? null, 20),
        'special_condition' => nut_code($b['special_condition'] ?? 5, 'special_conditions') ?? 5,
        'gmfcs' => null, 'ga_weeks' => null, 'user_id' => $uid,
    ];
    if (!$f['mother'] || !$f['father']) hz_fail('Mother and father are required');
    if (!$f['birth_weight'] || $f['birth_weight'] > 7) hz_fail('Birth weight (kg) is required, up to 7 kg');
    if (!$f['birth_height'] || $f['birth_height'] < 25 || $f['birth_height'] > 65) hz_fail('Birth length (cm) is required, 25 to 65 cm');
    if ($f['special_condition'] === 1) {
        $f['gmfcs'] = nut_int($b['gmfcs'] ?? null, 1, 5);
        if (!$f['gmfcs']) hz_fail('GMFCS level is required for cerebral palsy');
    }
    if ($f['special_condition'] === 4) {
        $f['ga_weeks'] = nut_int($b['ga_weeks'] ?? null, 20, 36);
        if (!$f['ga_weeks']) hz_fail('Gestational age at birth (20 to 36 weeks) is required for a premature child');
    }
    $ex = $dbh->prepare('SELECT id FROM nut_growth WHERE patient_id = ?');
    $ex->execute([$p['patient_id']]);
    if ($id = $ex->fetchColumn()) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
        $dbh->prepare("UPDATE nut_growth SET $set WHERE id = ?")->execute([...array_values($f), $id]);
        hz_ok(['id' => (int) $id]);
    }
    $f['patient_id'] = $p['patient_id'];
    $dbh->prepare('INSERT INTO nut_growth (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')')
        ->execute(array_values($f));
    hz_ok(['id' => (int) $dbh->lastInsertId()]);
}

// a visit
$g = $dbh->prepare('SELECT * FROM nut_growth WHERE id = ?');
$g->execute([(int) ($b['growth_id'] ?? 0)]);
$g = $g->fetch(PDO::FETCH_ASSOC);
if (!$g) hz_fail('Register the child for growth monitoring first', 404);
$date = nut_date($b['visit_date'] ?? null);
if (!$date) hz_fail('Visit date is required');
if ($date > date('Y-m-d')) hz_fail('The visit date cannot be in the future');
foreach (['weight' => 'Weight', 'height' => 'Height', 'head_circ' => 'Head circumference'] as $k => $label) {
    if (who_pos($b[$k] ?? null) === null) hz_fail("$label is required");
}
if (($b['oedema'] ?? '') === '') hz_fail('Oedema is required (0 when none)');
$req = ['breastfeeding' => 'Currently breastfeeding', 'exclusive_bf' => 'Exclusively', 'vita_deworm_6m' => 'Vitamin A and deworming in the past 6 months',
        'mnp_monthly' => 'MNP/Ongera every month', 'milk_substitute' => 'Milk substitute', 'vitamin_a' => 'Vitamin A given',
        'mebendazole' => 'Mebendazole given', 'mnp' => 'MNP/Ongera given'];
foreach ($req as $k => $label) if (nut_yn($b[$k] ?? null) === null) hz_fail("$label is required");

$p = nut_require_patient($dbh, $g['patient_id']);
$age = nut_age_on($p, $date);
$corr = null;
if ((int) $g['special_condition'] === 4 && $g['ga_weeks'] && $age !== null && $age <= 730) {
    $corr = max(0, $age - (40 - (int) $g['ga_weeks']) * 7);   // corrected age, used to 24 months
}

$dbh->beginTransaction();
[$aid, $r] = nut_save_anthro($dbh, $p, $b + ['measured_at' => $date, 'growth_id' => $g['id']], $uid);
$f = ['month_label' => substr($date, 0, 7), 'anthro_id' => $aid, 'corrected_age_days' => $corr,
      'complications' => nut_str($b['complications'] ?? null), 'meals' => nut_str($b['meals'] ?? null, 120),
      'observation' => nut_str($b['observation'] ?? null, 5000), 'user_id' => $uid];
foreach (array_keys($req) as $k) $f[$k] = nut_yn($b[$k]);
foreach (['ongera', 'rutf', 'csb', 'milk'] as $k) $f["foods_$k"] = nut_bool($b["foods_$k"] ?? null) ? 1 : 0;

$old = $dbh->prepare('SELECT id, anthro_id FROM nut_growth_visit WHERE growth_id = ? AND visit_date = ?');
$old->execute([$g['id'], $date]);
$old = $old->fetch(PDO::FETCH_ASSOC) ?: null;
if ($old) {
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
    $dbh->prepare("UPDATE nut_growth_visit SET $set WHERE id = ?")->execute([...array_values($f), $old['id']]);
    if ($old['anthro_id']) $dbh->prepare('DELETE FROM nut_anthro WHERE id = ?')->execute([$old['anthro_id']]);
    $id = (int) $old['id'];
} else {
    $f['growth_id'] = $g['id'];
    $f['visit_date'] = $date;
    $dbh->prepare('INSERT INTO nut_growth_visit (' . implode(', ', array_keys($f)) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')')
        ->execute(array_values($f));
    $id = (int) $dbh->lastInsertId();
}
$dbh->commit();
hz_ok(['id' => $id, 'anthro_id' => $aid, 'assessment' => $r, 'replaced' => (bool) $old]);
