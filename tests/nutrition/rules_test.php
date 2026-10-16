<?php
/**
 * Nutrition rules tests: WHO engine (identities, WHO printed values, the eBuzima probes), length/height
 * correction, coverage limits, missing and invalid inputs, classification boundaries (Appendix C), adult BMI
 * (D4), BMI-for-age 5-19, MUAC / oedema flags, catalogue integrity. No database.
 * Usage: php tests/nutrition/rules_test.php
 */
require __DIR__ . '/_bootstrap.php';
$G = 'NutritionGrowth';
$near = fn($a, $b, $t = 0.011) => $a !== null && abs($a - $b) <= $t;
$cat = NutritionRules::catalogue();

section('WHO reference data');
foreach (glob(NutritionGrowth::dataDir() . '/*.json') as $f) {
    $j = json_decode(file_get_contents($f), true);
    ok(isset($j['source'], $j['standard'], $j['rows']['1'], $j['rows']['2']) && preg_match('~github\.com/WorldHealthOrganization/anthro(plus)?/blob/[0-9a-f]{40}/~', $j['source']),
       basename($f) . ' cites a pinned WHO source and has both sexes');
}
ok(count(glob(NutritionGrowth::dataDir() . '/*.json')) === 10, '10 WHO tables (WFA, L/HFA, WFL, WFH, BMI/A, HC/A, MUAC/A 0-5 y; HFA, BMI/A 5-19 y; WFA 5-10 y)');

section('engine identities (every table, both sexes)');
foreach (['wfa_0_5' => 200, 'lhfa_0_5' => 900, 'hcfa_0_5' => 30, 'bfa_0_5' => 1200, 'acfa_0_5' => 500, 'hfa_5_19' => 150, 'bfa_5_19' => 100, 'wfa_5_10' => 90] as $k => $x) {
    foreach ([1, 2] as $s) {
        $l = $G::lms($k, $s, $x, 1);
        ok($l && abs($G::z($l[1], $l, true)) < 1e-9 && $near($G::z($G::atZ($l, -2), $l, false), -2, 1e-9), "$k sex $s: z(median) = 0, z(-2 SD) = -2");
        ok($near($G::z($G::atZ($l, 3) + 0.5 * ($G::atZ($l, 3) - $G::atZ($l, 2)), $l, true), 3.5, 1e-9), "$k sex $s: restricted tail beyond +3 SD");
        ok($near($G::z($G::atZ($l, -3) - ($G::atZ($l, -2) - $G::atZ($l, -3)), $l, true), -4, 1e-9), "$k sex $s: restricted tail beyond -3 SD");
    }
}
foreach (['wfl_0_2' => 75.3, 'wfh_2_5' => 95.7] as $k => $x) {
    $a = $G::lms($k, 1, floor($x * 10) / 10, 0.1); $b = $G::lms($k, 1, ceil($x * 10) / 10, 0.1); $m = $G::lms($k, 1, $x, 0.1);
    ok($m && $m[1] > min($a[1], $b[1]) - 1e-9 && $m[1] < max($a[1], $b[1]) + 1e-9, "$k: interpolates between tenths of a cm");
}

section('WHO printed SD tables (simplified field tables, to 0.1)');
$printed = [
    ['Boys W/A 12 mo median 9.6 / -2 SD 7.7 / -3 SD 6.9', 'wfa_0_5', 1, 365, [0 => 9.6, -2 => 7.7, -3 => 6.9]],
    ['Girls W/A 12 mo median 8.9 / -2 SD 7.0', 'wfa_0_5', 2, 365, [0 => 8.9, -2 => 7.0]],
    ['Boys L/A 12 mo median 75.7 / -2 SD 71.0', 'lhfa_0_5', 1, 365, [0 => 75.7, -2 => 71.0]],
    ['Girls L/A 24 mo median 86.4', 'lhfa_0_5', 2, 730, [0 => 86.4]],
    ['Boys W/A birth median 3.3', 'wfa_0_5', 1, 0, [0 => 3.3]],
];
foreach ($printed as [$label, $k, $s, $d, $want]) {
    $l = $G::lms($k, $s, $d, 1); $good = (bool) $l;
    foreach ($want as $z => $v) $good = $good && abs(round($G::atZ($l, (float) $z), 1) - $v) < 0.051;
    ok($good, $label);
}

section('eBuzima probes (requirements §2.1, Appendix B)');
$d12 = (int) round(12 * $G::DAYS_PER_MONTH);
$p1 = $G::indices(['sex' => 1, 'age_days' => $d12, 'weight' => 7, 'height' => 70, 'recumbent' => true]);
ok($near($p1['whz'], -2.33, 0.03), "probe 1 W/L {$p1['whz']} ~ eBuzima -2.33");
ok($near($p1['haz'], -2.42, 0.03), "probe 1 H/A {$p1['haz']} ~ eBuzima -2.42");
ok($near($p1['waz'], -2.90, 0.05), "probe 1 W/A {$p1['waz']}: WHO value (eBuzima printed -2.60, documented as an eBuzima discrepancy)");
$p2 = $G::indices(['sex' => 2, 'age_days' => $d12, 'weight' => 9.5, 'height' => 75, 'recumbent' => true]);
ok($near($p2['haz'], 0.38, 0.03), "probe 2 H/A {$p2['haz']} ~ eBuzima +0.38");
ok($p2['whz'] !== null && $p2['waz'] !== null, "probe 2 W/L {$p2['whz']}, W/A {$p2['waz']} computed (eBuzima 0 / +0.60, documented discrepancy)");

section('length / height correction (WHO 0.7 cm)');
$a = $G::indices(['sex' => 1, 'age_days' => 400, 'weight' => 9, 'height' => 75, 'recumbent' => false]);
ok($near($a['height_used'], 75.7, 0.001), 'under 2 y measured standing: +0.7 cm');
$a = $G::indices(['sex' => 1, 'age_days' => 900, 'weight' => 12, 'height' => 88, 'recumbent' => true]);
ok($near($a['height_used'], 87.3, 0.001), 'from 2 y measured lying: -0.7 cm');
$a = $G::indices(['sex' => 1, 'age_days' => 900, 'weight' => 12, 'height' => 88, 'recumbent' => null]);
ok($near($a['height_used'], 88.0, 0.001), 'position not recorded: no correction');
ok($G::indices(['sex' => 1, 'age_days' => 400, 'weight' => 9, 'height' => 75])['whz'] !== null && $G::indices(['sex' => 1, 'age_days' => 900, 'weight' => 12, 'height' => 88])['whz'] !== null,
   'W/L under 2 y and W/H from 2 y both computed');

section('missing, invalid and out-of-range inputs: null, never 0, never invented');
$a = $G::indices(['sex' => 0, 'age_days' => 400, 'weight' => 9, 'height' => 75]);
ok($a['whz'] === null && $a['waz'] === null && $a['haz'] === null, 'no sex: no z-score');
$a = $G::indices(['sex' => 1, 'age_days' => null, 'weight' => 9, 'height' => 75]);
ok($a['whz'] !== null && $a['waz'] === null && $a['haz'] === null && $a['bmiz'] === null, 'no age: only W/L-H');
$a = $G::indices(['sex' => 1, 'age_days' => 400, 'weight' => null, 'height' => 75]);
ok($a['whz'] === null && $a['waz'] === null && $a['bmi'] === null && $a['haz'] !== null, 'no weight: no W/H, W/A, BMI; H/A still');
$a = $G::indices(['sex' => 1, 'age_days' => 400, 'weight' => '0', 'height' => '', 'muac' => 'abc']);
ok($a['waz'] === null && $a['haz'] === null && $a['muacz'] === null, 'zero, empty and non-numeric are "not measured"');
ok($G::indices(['sex' => 1, 'age_days' => 100, 'weight' => 2, 'height' => 44])['whz'] === null, 'length 44 cm is below the W/L table (45): null');
ok($G::indices(['sex' => 1, 'age_days' => 60, 'muac' => 11])['muacz'] === null, 'MUAC-for-age under 3 months (91 days): null');
$a = $G::indices(['sex' => 1, 'age_days' => 3000, 'weight' => 25, 'height' => 125, 'head_circ' => 50]);
ok($a['table'] === 'WHO 2007' && $a['whz'] === null && $a['hcz'] === null && $a['haz'] !== null && $a['bmiz'] !== null, '8 y: WHO 2007 H/A, BMI/A, W/A; no W/H, no HC/A');
ok($G::indices(['sex' => 2, 'age_days' => 4500, 'weight' => 40, 'height' => 150])['waz'] === null, 'W/A stops at 10 years');
$a = $G::indices(['sex' => 2, 'age_days' => 30 * 365, 'weight' => 60, 'height' => 165]);
ok($a['table'] === null && $a['bmi'] == 22.0 && $a['bmiz'] === null && $a['haz'] === null, 'adult: BMI only');
ok($G::pos('7,5') === 7.5 && $G::pos(' 8 ') === 8.0 && $G::pos(-1) === null && $G::pos(true) === null, 'measurement reader: comma decimal, spaces, negatives, booleans');
throws(fn() => NutritionRules::checkRanges(['weight' => 600]), 'weight 600 kg refused', 'Weight');
throws(fn() => NutritionRules::checkRanges(['muac' => 2]), 'MUAC 2 cm refused', 'MUAC');
throws(fn() => NutritionRules::checkRanges(['head_circ' => 90]), 'head circumference 90 cm refused', 'Head');
throws(fn() => NutritionRules::int('500', 0, 400), 'integer out of range refused', 'range');
ok(NutritionRules::date('2026-02-30') === null && NutritionRules::date('2026-02-28') === '2026-02-28', 'dates validated with checkdate');
throws(fn() => NutritionGrowth::table('../etc'), 'table key cannot leave the data directory');

section('classification boundaries (Appendix C, verbatim from eBuzima)');
$th = $cat['thresholds'];
$wh = fn($z) => NutritionRules::band($th['wh'], $z);
foreach ([[-4.0, 'Very Severe Acute Malnutrition', 'Severe'], [-3.99, 'Severe Acute Malnutrition', 'Severe'], [-3.0, 'Severe Acute Malnutrition', 'Severe'],
          [-2.99, 'Moderate Acute Malnutrition', 'Moderate'], [-2.0, 'Moderate Acute Malnutrition', 'Moderate'], [-1.99, 'Discharge Acute Malnutrition', 'Normal'],
          [-1.5, 'Discharge Acute Malnutrition', 'Normal'], [-1.49, 'Discharge', 'Normal'], [-1.0, 'Discharge', 'Normal'], [-0.99, 'Median', 'Normal'], [2.5, 'Median', 'Normal']] as [$z, $dx, $dg]) {
    $b = $wh($z); ok($b['dx'] === $dx && $b['deg'] === $dg, "W/H z $z: $dx / $dg");
}
$ha = fn($z) => NutritionRules::band($th['ha'], $z);
ok($ha(-3.0)['dx'] === 'Severe Stunting' && $ha(-2.0)['dx'] === 'Moderate Stunting' && $ha(-1.6)['dx'] === 'Discharge Stunting', 'H/A boundaries -3, -2, -1.6');
$wa = fn($z) => NutritionRules::band($th['wa'], $z);
ok($wa(-3.0)['deg'] === 'Severe' && $wa(-2.0)['deg'] === 'Moderate' && $wa(-1.0)['dx'] === 'Moderate Underweight' && $wa(-1.0)['deg'] === 'Normal' && $wa(-0.5)['dx'] === 'Normal',
   'W/A boundaries incl. the D3 inconsistency (-2 < z <= -1: "Moderate Underweight" but degree Normal), preserved');
ok(!empty($wa(-1.5)['flag']), 'the D3 inconsistency carries a sign-off flag');
ok($wh(null) === null, 'no z: no classification');

section('overall, adult BMI (D4), BMI-for-age 5-19, flags');
$r = NutritionRules::assess(['sex' => 1, 'age_days' => $d12, 'weight' => 7, 'height' => 70, 'recumbent' => true]);
ok($r['dx_wh'] === 'Moderate Acute Malnutrition' && $r['deg_overall'] === 'Moderate' && substr_count($r['dx_overall'], ' / ') === 2, 'overall = the three indices concatenated (' . $r['dx_overall'] . ')');
$r = NutritionRules::assess(['sex' => 1, 'age_days' => 425, 'weight' => 7, 'height' => 68, 'recumbent' => true]);
ok($r['deg_wh'] === 'Normal' && $r['deg_ha'] === 'Severe' && $r['deg_overall'] === 'Severe', 'Severe wins over Normal / Moderate (' . $r['dx_overall'] . ')');
$bmi = fn($w, $h) => NutritionRules::assess(['sex' => 2, 'age_days' => 30 * 365, 'weight' => $w, 'height' => $h]);
ok($bmi(40, 160)['deg_bmi'] === 'Severe', 'BMI 15.6 (160 cm / 40 kg): Underweight / Severe (client table; eBuzima server said Normal, D4)');
ok($bmi(40.96, 160)['dx_bmi'] === 'Underweight' && $bmi(40.96, 160)['deg_bmi'] === 'Severe', 'BMI exactly 16.0: Severe (<= 16)');
ok($bmi(45, 160)['deg_bmi'] === 'Moderate', 'BMI 17.6: Underweight / Moderate');
ok($bmi(60, 165)['dx_bmi'] === 'Normal' && $bmi(75, 165)['dx_bmi'] === 'Overweight' && $bmi(90, 165)['dx_bmi'] === 'Obese', 'BMI 22 / 27.5 / 33: Normal / Overweight / Obese');
$teen = NutritionRules::assess(['sex' => 1, 'age_days' => 12 * 365, 'weight' => 25, 'height' => 150]);
ok($teen['dx_bmi'] !== null && $teen['bmiz'] !== null, "12 y: BMI-for-age classified ({$teen['dx_bmi']}, z {$teen['bmiz']})");
$f = NutritionRules::assess(['sex' => 1, 'age_days' => 400, 'weight' => 8, 'height' => 72, 'muac' => 11.2, 'oedema' => 2]);
$lv = array_column($f['flags'], 'level');
ok(count(array_filter($f['flags'], fn($x) => $x['level'] === 'severe')) === 2, 'MUAC 11.2 cm and oedema ++ both flagged severe');
$f = NutritionRules::assess(['sex' => 1, 'age_days' => 400, 'weight' => 8, 'height' => 72, 'muac' => 12.0]);
ok(in_array('moderate', array_column($f['flags'], 'level'), true), 'MUAC 12.0 cm flagged moderate');
$f = NutritionRules::assess(['sex' => 1, 'age_days' => 100, 'weight' => 5, 'height' => 60, 'muac' => 10]);
ok(!array_filter($f['flags'], fn($x) => strpos($x['text'], 'MUAC') === 0), 'MUAC bands only from 6 months');
ok($f['deg_overall'] !== null && NutritionRules::assess(['sex' => 1, 'age_days' => 400, 'oedema' => 0])['deg_overall'] === null, 'no measurement: no degree');
$f = NutritionRules::assess(['sex' => 1, 'age_days' => 400, 'weight' => 25, 'height' => 75]);
ok(in_array('check', array_column($f['flags'], 'level'), true), 'implausible z-score flagged for checking');
ok(NutritionRules::assess(['sex' => null, 'age_days' => 400, 'weight' => 8, 'height' => 72])['flags'][0]['level'] === 'check', 'no sex: said so');

section('catalogue');
ok(count(array_filter(array_keys($cat['criteria']), 'is_numeric')) === 14, '14 met-criteria (national list, §2.4)');
ok(array_values($cat['funders']) === ['HIV', 'MCCH', 'TB', 'Other'], 'funders HIV / MCCH / TB / Other');
ok(array_values($cat['arms']) === ['Malnutrition', 'FBF Children', 'FBF Women'], 'three arms');
ok(array_values($cat['discharge_status']) === ['Phase out', 'Transferred', 'Lost of support', 'Dead'], 'discharge statuses');
ok(count($cat['special_conditions']) === 5 && count($cat['gmfcs']) === 5, 'special conditions and GMFCS I-V');
ok(!empty($cat['thresholds']['pending_signoff']) && !empty($cat['programme_rules']['pending_signoff']), 'thresholds and defaulter rule marked pending sign-off');
ok($cat['thresholds']['muac_6_59m']['severe_below'] == 11.5 && $cat['thresholds']['muac_6_59m']['moderate_below'] == 12.5, 'MUAC bands = the IMCI ones (11.5 / 12.5)');
ok(NutritionRules::code('2', 'arms') === 2 && NutritionRules::code('9', 'arms') === null && NutritionRules::code('1;DROP', 'arms') === null, 'codes allow-listed by the catalogue');

done();
