<?php
/**
 * GET care/api/nutrition/chart.php?patient_id=N&index=wfa|lhfa|wfh|hcfa|bfa — growth chart data (requirements D8):
 * the WHO reference lines (-3, -2, median, +2, +3) for the patient's sex over the span of the measurements, and the
 * patient's own points from nut_anthro. The page draws it as inline SVG. Read only.
 * x is age in months for the age-based indices and length/height in cm for wfh.
 */
require_once __DIR__ . '/_init.php';

$p = nut_require_patient($dbh, $_GET['patient_id'] ?? 0);
if (!$p['sex']) hz_fail('The patient has no sex recorded: no growth chart');
$index = (string) ($_GET['index'] ?? 'wfa');
$labels = ['wfa' => 'Weight-for-age', 'lhfa' => 'Length/height-for-age', 'wfh' => 'Weight-for-length/height',
           'hcfa' => 'Head circumference-for-age', 'bfa' => 'BMI-for-age'];
if (!isset($labels[$index])) hz_fail('Unknown index');

$st = $dbh->prepare('SELECT measured_at, age_days, weight, height, head_circ, bmi, recumbent, whz, waz, haz, hcz, bmiz
                     FROM nut_anthro WHERE patient_id = ? ORDER BY measured_at, id');
$st->execute([$p['patient_id']]);
$pts = [];
$maxAge = 0;
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $a) {
    $ageM = $a['age_days'] === null ? null : (int) $a['age_days'] / WHO_DAYS_PER_MONTH;
    if ($ageM !== null) $maxAge = max($maxAge, $ageM);
    $h = $a['height'] === null ? null : (float) $a['height'];
    if ($h !== null && $a['age_days'] !== null && $a['recumbent'] !== null) {        // plot the corrected length/height
        if ((int) $a['age_days'] <= WHO_LYING_MAX_DAYS && !(int) $a['recumbent']) $h += 0.7;
        if ((int) $a['age_days'] > WHO_LYING_MAX_DAYS && (int) $a['recumbent']) $h -= 0.7;
    }
    $pt = match ($index) {
        'wfa'  => [$ageM, $a['weight'], $a['waz']],
        'lhfa' => [$ageM, $h, $a['haz']],
        'wfh'  => [$h, $a['weight'], $a['whz']],
        'hcfa' => [$ageM, $a['head_circ'], $a['hcz']],
        'bfa'  => [$ageM, $a['bmi'], $a['bmiz']],
    };
    if ($pt[0] === null || $pt[1] === null) continue;
    $seen = $a['measured_at'] . '|' . $pt[1];          // the same day measured in two registers is one point
    if (isset($pts[$seen])) continue;
    $pts[$seen] =['x' => round((float) $pt[0], 2), 'y' => (float) $pt[1], 'z' => $pt[2] === null ? null : (float) $pt[2], 'date' => $a['measured_at']];
}

$sex = $p['sex'];
$span = max($maxAge, $p['age_months'] ?? 0);
$curves = [];
if ($index === 'wfh') {
    $under2 = ($p['age_days'] ?? 0) <= WHO_LYING_MAX_DAYS;
    $xs = array_column($pts, 'x');
    $lo = $xs ? max($under2 ? 45 : 65, floor(min($xs)) - 5) : ($under2 ? 45 : 65);
    $hi = $xs ? min($under2 ? 110 : 120, ceil(max($xs)) + 5) : ($under2 ? 110 : 120);
    $curves = who_curve($under2 ? 'wfl_0_2' : 'wfh_2_5', $sex, $lo, $hi, 0.5);
    $xLabel = $under2 ? 'Length (cm)' : 'Height (cm)';
} else {
    $hiM = $span <= 24 ? 24 : ($span <= 60 ? 60 : min(228, ceil($span / 12) * 12 + 12));
    $u5 = ['wfa' => 'wfa_0_5', 'lhfa' => 'lhfa_0_5', 'hcfa' => 'hcfa_0_5', 'bfa' => 'bfa_0_5'][$index];
    foreach (who_curve($u5, $sex, 0, min($hiM, 60) * WHO_DAYS_PER_MONTH, WHO_DAYS_PER_MONTH) as $row) {
        $row[0] = round($row[0] / WHO_DAYS_PER_MONTH, 2);
        $curves[] = $row;
    }
    $o = ['wfa' => ['wfa_5_10', 120], 'lhfa' => ['hfa_5_19', 228], 'bfa' => ['bfa_5_19', 228]][$index] ?? null;
    if ($hiM > 60 && $o) $curves = array_merge($curves, who_curve($o[0], $sex, 61, min($hiM, $o[1]), 1));
    $xLabel = 'Age (months)';
}

hz_ok([
    'index' => $index, 'label' => $labels[$index], 'sex' => $sex, 'x_label' => $xLabel,
    'y_label' => ['wfa' => 'Weight (kg)', 'lhfa' => 'Length/height (cm)', 'wfh' => 'Weight (kg)', 'hcfa' => 'Head circumference (cm)', 'bfa' => 'BMI (kg/m²)'][$index],
    'curves' => $curves, 'columns' => ['x', '-3', '-2', 'median', '+2', '+3'], 'points' => array_values($pts),
    'source' => 'WHO Child Growth Standards 2006 (0-60 months); WHO Growth Reference 2007 (5-19 years)',
]);
