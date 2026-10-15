<?php
/**
 * POST care/api/nutrition/assess.php — live z-scores and classification for a form preview. Writes nothing.
 * Body: patient_id, date, weight, height, recumbent, muac, head_circ, oedema.
 * The age and sex come from the patient record, never from the client, so a z-score is always shown with
 * the age and sex it was computed for (requirements §7).
 */
require_once __DIR__ . '/_init.php';
nut_method('POST');

$b = hz_body();
$date = nut_date($b['date'] ?? null) ?? date('Y-m-d');
$p = nut_require_patient($dbh, $b['patient_id'] ?? 0, $date);
$m = [
    'sex' => $p['sex'], 'age_days' => nut_age_on($p, $date),
    'weight' => who_pos($b['weight'] ?? null), 'height' => who_pos($b['height'] ?? null),
    'recumbent' => nut_bool($b['recumbent'] ?? null), 'muac' => who_pos($b['muac'] ?? null),
    'head_circ' => who_pos($b['head_circ'] ?? null),
    'oedema' => ($b['oedema'] ?? '') === '' ? null : (int) $b['oedema'],
];
nut_check_ranges($m);
hz_ok(['assessment' => nut_assess($m), 'patient' => ['sex' => $p['sex'], 'age_days' => $m['age_days'], 'date' => $date]]);
