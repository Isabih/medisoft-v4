<?php
/**
 * GET care/api/nutrition/selftest.php — the nutrition module checks itself (requirements Phase 6). Read only.
 *   engine     WHO identities (median = 0, +/-2 SD lines, the restricted tail), WHO chart values, eBuzima probes
 *   schema     every migration present and verified; no foreign key from a nut_ table into the host
 *   data       one open episode per patient; every distribution has a live host order; z-scores within -6..+6
 *   products   the host nutrition products (gap list, D6)
 */
require_once __DIR__ . '/_init.php';

$checks = [];
$add = function (string $group, string $name, bool $ok, string $detail = '', bool $warnOnly = false) use (&$checks) {
    $checks[] = ['group' => $group, 'name' => $name, 'status' => $ok ? 'pass' : ($warnOnly ? 'warn' : 'fail'), 'detail' => $detail];
};
$near = fn($a, $b, $tol) => $a !== null && abs($a - $b) <= $tol;

/* ---- engine ---- */
foreach (['wfa_0_5' => 365, 'lhfa_0_5' => 700, 'hcfa_0_5' => 100, 'bfa_0_5' => 1500, 'acfa_0_5' => 400] as $k => $d) {
    foreach ([1, 2] as $sex) {
        $lms = who_lms($k, $sex, $d, 1);
        $ok = $lms && abs(who_z($lms[1], $lms, true)) < 1e-9 && $near(who_z(who_at_z($lms, 2), $lms, true), 2, 1e-6)
              && $near(who_z(who_at_z($lms, 3) * 2 - who_at_z($lms, 2), $lms, true), 4, 1e-6);
        $add('engine', "$k sex $sex: median = 0, +2 SD = 2, restricted tail = 4", (bool) $ok);
    }
}
// WHO printed SD tables (simplified field tables), to the 0.1 kg/cm they print
$who = [
    ['Boys W/A 12 months: median 9.6 kg, -2 SD 7.7, -3 SD 6.9', 'wfa_0_5', 1, 365, [0 => 9.6, -2 => 7.7, -3 => 6.9]],
    ['Girls W/A 12 months: median 8.9 kg, -2 SD 7.0',           'wfa_0_5', 2, 365, [0 => 8.9, -2 => 7.0]],
    ['Boys L/A 12 months: median 75.7 cm, -2 SD 71.0',          'lhfa_0_5', 1, 365, [0 => 75.7, -2 => 71.0]],
    ['Girls L/A 24 months (lying): median 86.4 cm',             'lhfa_0_5', 2, 730, [0 => 86.4]],
];
foreach ($who as [$label, $k, $sex, $d, $want]) {
    $lms = who_lms($k, $sex, $d, 1);
    $ok = (bool) $lms;
    foreach ($want as $z => $v) $ok = $ok && $near(round(who_at_z($lms, (float) $z), 1), $v, 0.1);
    $add('engine', "WHO table: $label", $ok);
}
// the two eBuzima probes (requirements §2.1 / Appendix B)
$d12 = (int) round(12 * WHO_DAYS_PER_MONTH);
$b1 = who_indices(['sex' => 1, 'age_days' => $d12, 'weight' => 7, 'height' => 70, 'recumbent' => true]);
$add('engine', 'eBuzima probe M 12 mo 70 cm 7 kg: W/L -2.33', $near($b1['whz'], -2.33, 0.03), 'computed ' . $b1['whz']);
$add('engine', 'eBuzima probe M 12 mo 70 cm 7 kg: H/A -2.42', $near($b1['haz'], -2.42, 0.03), 'computed ' . $b1['haz']);
$add('engine', 'eBuzima probe M 12 mo 70 cm 7 kg: W/A -2.60', $near($b1['waz'], -2.60, 0.03),
     'computed ' . $b1['waz'] . ' (WHO table: 7 kg is just above -3 SD 6.9 kg, so about -2.9; eBuzima\'s -2.60 does not match WHO: raise with the MoH)', true);
$b2 = who_indices(['sex' => 2, 'age_days' => $d12, 'weight' => 9.5, 'height' => 75, 'recumbent' => true]);
$add('engine', 'eBuzima probe F 12 mo 75 cm 9.5 kg: 0 / +0.60 / +0.38', $near($b2['haz'], 0.38, 0.03) && $near($b2['waz'], 0.60, 0.05) && $near($b2['whz'], 0.0, 0.05),
     "computed W/L {$b2['whz']}, W/A {$b2['waz']}, H/A {$b2['haz']} (H/A agrees; eBuzima's W/L and W/A are off WHO)", true);
$cls = nut_assess(['sex' => 1, 'age_days' => $d12, 'weight' => 7, 'height' => 70, 'recumbent' => true]);
$add('engine', 'classification of probe 1: W/H Moderate Acute, H/A Moderate Stunting, overall Moderate',
     $cls['dx_wh'] === 'Moderate Acute Malnutrition' && $cls['dx_ha'] === 'Moderate Stunting' && $cls['deg_overall'] === 'Moderate',
     (string) $cls['dx_overall']);
$adult = nut_assess(['sex' => 2, 'age_days' => 30 * 365, 'weight' => 40, 'height' => 160]);
$add('engine', 'adult BMI 15.6: Underweight / Severe (client table, D4)', $adult['dx_bmi'] === 'Underweight' && $adult['deg_bmi'] === 'Severe', $adult['bmi'] . ' ' . $adult['deg_bmi']);
$add('engine', 'thresholds signed off by the nutritionist (D3)', empty(nut_catalogue()['thresholds']['pending_signoff']),
     'care/config/nut-catalogue.json: thresholds.pending_signoff is still true', true);

/* ---- schema ---- */
foreach (nut_migrate($dbh, false) as $m) $add('schema', "migration {$m['id']}", $m['status'] === 'present', $m['status'] . ' ' . $m['message']);
$fk = (int) $dbh->query("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema = DATABASE()
                         AND table_name LIKE 'nut\\_%' AND referenced_table_name IS NOT NULL")->fetchColumn();
$add('schema', 'no foreign key from nut_ tables', $fk === 0, "$fk found");

/* ---- data ---- */
$dup = (int) $dbh->query('SELECT COUNT(*) FROM (SELECT patient_id FROM nut_enrolment WHERE status = 1 GROUP BY patient_id HAVING COUNT(*) > 1) t')->fetchColumn();
$add('data', 'one open episode per patient', $dup === 0, "$dup patients with more than one");
$orph = (int) $dbh->query('SELECT COUNT(*) FROM nut_distribution d LEFT JOIN orders o ON o.order_id = d.order_id
                           WHERE o.order_id IS NULL OR o.deleted = 1')->fetchColumn();
$add('data', 'every distribution has a live host order', $orph === 0, "$orph without");
$bad = (int) $dbh->query('SELECT COUNT(*) FROM nut_anthro WHERE ABS(whz) > 6 OR ABS(waz) > 6 OR ABS(haz) > 6 OR ABS(bmiz) > 6 OR ABS(hcz) > 6')->fetchColumn();
$add('data', 'stored z-scores within -6..+6', $bad === 0, "$bad measurements outside", true);

/* ---- products ---- */
$words = nut_catalogue()['product_keywords']['words'];
$st = $dbh->prepare('SELECT COUNT(*) FROM products WHERE ' . implode(' OR ', array_fill(0, count($words), 'UPPER(description) LIKE ?')));
$st->execute(array_map(fn($w) => "%$w%", $words));
$n = (int) $st->fetchColumn();
$add('products', 'nutrition products exist in the host (RUTF, FBF/CSB+, Ongera, milk)', $n > 0,
     $n ? "$n found" : 'none: add them to products before the distribution ledger can be used (D6)', true);

$sum = ['pass' => 0, 'warn' => 0, 'fail' => 0];
foreach ($checks as $c) $sum[$c['status']]++;
hz_ok(['summary' => $sum, 'checks' => $checks]);
