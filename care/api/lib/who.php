<?php
/**
 * care/api/lib/who.php — WHO growth z-scores (15 Oct 2026, nutrition module phase 1).
 *
 * Pure functions over the LMS tables in care/data/who/*.json (each file names its source and commit):
 *   0-60 months  WHO Child Growth Standards 2006 (the `anthro` package tables, age in days)
 *   5-19 years   WHO Growth Reference 2007 (the `anthroplus` package tables, age in months)
 * The method is the WHO one, as implemented by those packages:
 *   z = ((y/M)^L - 1) / (L*S)          (ln(y/M)/S when L = 0)
 *   weight-based indices (W/A, W/L, W/H, BMI/A, MUAC/A) are "restricted": beyond +/-3 SD the distance is
 *   measured in units of the 2SD-3SD gap at that age, so the long tail does not inflate the score;
 *   length/height-for-age and head-circumference-for-age are not.
 *   Length vs height: under 731 days a child is measured lying (length); a standing height gets +0.7 cm.
 *   From 731 days a child is measured standing; a lying length gets -0.7 cm.
 * Nothing here reads the database or the session. Called by care/api/lib/nut.php; tested by
 * care/api/nutrition/selftest.php (WHO examples and the two eBuzima probes).
 */
declare(strict_types=1);

const WHO_DATA_DIR      = __DIR__ . '/../../data/who';
const WHO_DAYS_PER_MONTH = 30.4375;
const WHO_LYING_MAX_DAYS = 730;    // < 731 days: length (recumbent)
const WHO_U5_MAX_DAYS    = 1826;   // last row of the 0-60 month tables
const WHO_PLUS_MAX_MONTHS = 228;   // 19 years

/** One table, per sex: [x => [L, M, S]] plus the sorted x list, cached for the request. */
function who_table(string $key): array
{
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    $file = WHO_DATA_DIR . '/' . $key . '.json';
    $raw = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    if (!is_array($raw) || empty($raw['rows'])) {
        throw new RuntimeException("WHO table $key is missing or unreadable");
    }
    $t = ['meta' => array_diff_key($raw, ['rows' => 1]), 'sex' => []];
    foreach ($raw['rows'] as $sex => $rows) {
        $byX = [];
        foreach ($rows as $r) $byX[who_key((float) $r[0])] = [(float) $r[1], (float) $r[2], (float) $r[3]];
        $t['sex'][(int) $sex] = ['byX' => $byX, 'min' => (float) $rows[0][0], 'max' => (float) end($rows)[0]];
    }
    return $cache[$key] = $t;
}

function who_key(float $x): string
{
    return number_format($x, 1, '.', '');
}

/**
 * L, M, S at x. Exact grid rows are read as they are; between two rows (length in tenths of a cm,
 * age in whole months for the 5-19 tables) L, M and S are interpolated linearly, as anthro does.
 * Null outside the table.
 */
function who_lms(string $key, int $sex, float $x, float $step): ?array
{
    $t = who_table($key);
    if (!isset($t['sex'][$sex])) return null;
    $s = $t['sex'][$sex];
    if ($x < $s['min'] - 1e-9 || $x > $s['max'] + 1e-9) return null;
    $exact = $s['byX'][who_key(round($x / $step) * $step)] ?? null;
    if (abs($x - round($x / $step) * $step) < 1e-6) return $exact;
    $lo = floor($x / $step) * $step;
    $hi = $lo + $step;
    $a = $s['byX'][who_key($lo)] ?? null;
    $b = $s['byX'][who_key($hi)] ?? null;
    if ($a === null || $b === null) return $exact;
    $f = ($x - $lo) / $step;
    return [$a[0] + ($b[0] - $a[0]) * $f, $a[1] + ($b[1] - $a[1]) * $f, $a[2] + ($b[2] - $a[2]) * $f];
}

/** The measurement at z for a given L, M, S. */
function who_at_z(array $lms, float $z): float
{
    [$L, $M, $S] = $lms;
    return abs($L) < 1e-7 ? $M * exp($S * $z) : $M * pow(1 + $L * $S * $z, 1 / $L);
}

/** z-score of y. $restricted = the WHO adjustment beyond +/-3 SD for weight-based indices. */
function who_z(float $y, array $lms, bool $restricted): ?float
{
    [$L, $M, $S] = $lms;
    if ($y <= 0 || $M <= 0) return null;
    $z = abs($L) < 1e-7 ? log($y / $M) / $S : (pow($y / $M, $L) - 1) / ($L * $S);
    if ($restricted && $z > 3) {
        $sd3 = who_at_z($lms, 3);
        $z = 3 + ($y - $sd3) / ($sd3 - who_at_z($lms, 2));
    } elseif ($restricted && $z < -3) {
        $sd3 = who_at_z($lms, -3);
        $z = -3 + ($y - $sd3) / (who_at_z($lms, -2) - $sd3);
    }
    return $z;
}

function who_r2(?float $z): ?float
{
    return $z === null || is_nan($z) || is_infinite($z) ? null : round($z, 2);
}

/**
 * Every index that applies to one measurement.
 * In:  sex (1 male, 2 female), age_days (null = unknown), weight kg, height cm (length or height as measured),
 *      recumbent (true lying, false standing, null not recorded), muac cm, head_circ cm. Any measure may be null.
 * Out: whz (W/L under 731 days, W/H after; to 60 months), waz (to 10 years), haz, bmi, bmiz, hcz (to 60 months),
 *      muacz (3-60 months), height_used (after the 0.7 cm correction), table = which reference was used.
 *      A value that cannot be computed is null — never 0.
 */
function who_indices(array $in): array
{
    $sex = (int) ($in['sex'] ?? 0);
    $age = isset($in['age_days']) && $in['age_days'] !== null ? (int) $in['age_days'] : null;
    $w   = who_pos($in['weight'] ?? null);
    $h   = who_pos($in['height'] ?? null);
    $mu  = who_pos($in['muac'] ?? null);
    $hc  = who_pos($in['head_circ'] ?? null);
    $rec = $in['recumbent'] ?? null;
    $rec = $rec === null || $rec === '' ? null : (bool) $rec;

    $out = ['whz' => null, 'waz' => null, 'haz' => null, 'bmi' => null, 'bmiz' => null, 'hcz' => null, 'muacz' => null,
            'height_used' => $h, 'table' => null];
    if ($sex !== 1 && $sex !== 2) return $out;

    // length/height correction (WHO): measure lying under 2 years, standing from 2 years
    if ($h !== null && $age !== null && $rec !== null) {
        if ($age <= WHO_LYING_MAX_DAYS && $rec === false) $h += 0.7;
        if ($age >  WHO_LYING_MAX_DAYS && $rec === true)  $h -= 0.7;
    }
    $out['height_used'] = $h === null ? null : round($h, 1);
    if ($w !== null && $h !== null) $out['bmi'] = round($w / pow($h / 100, 2), 1);

    if ($age === null) {
        // no age: only weight-for-length/height can be computed; position as measured, else length below 87 cm (anthro)
        if ($w !== null && $h !== null) {
            $lying = $rec !== null ? $rec : $h < 87;
            $lms = who_lms($lying ? 'wfl_0_2' : 'wfh_2_5', $sex, $h, 0.1);
            if ($lms) $out['whz'] = who_r2(who_z($w, $lms, true));
        }
        return $out;
    }

    if ($age <= WHO_U5_MAX_DAYS) {
        $out['table'] = 'WHO 2006';
        $d = (float) $age;
        if ($w !== null && ($lms = who_lms('wfa_0_5', $sex, $d, 1)))  $out['waz'] = who_r2(who_z($w, $lms, true));
        if ($h !== null && ($lms = who_lms('lhfa_0_5', $sex, $d, 1))) $out['haz'] = who_r2(who_z($h, $lms, false));
        if ($hc !== null && ($lms = who_lms('hcfa_0_5', $sex, $d, 1))) $out['hcz'] = who_r2(who_z($hc, $lms, false));
        if ($mu !== null && ($lms = who_lms('acfa_0_5', $sex, $d, 1))) $out['muacz'] = who_r2(who_z($mu, $lms, true));
        if ($out['bmi'] !== null && ($lms = who_lms('bfa_0_5', $sex, $d, 1))) {
            $out['bmiz'] = who_r2(who_z($w / pow($h / 100, 2), $lms, true));
        }
        if ($w !== null && $h !== null) {
            $lms = who_lms($age <= WHO_LYING_MAX_DAYS ? 'wfl_0_2' : 'wfh_2_5', $sex, $h, 0.1);
            if ($lms) $out['whz'] = who_r2(who_z($w, $lms, true));
        }
        return $out;
    }

    $m = $age / WHO_DAYS_PER_MONTH;
    if ($m > WHO_PLUS_MAX_MONTHS + 1e-9) return $out;   // adult: BMI only, classified by nut.php
    $out['table'] = 'WHO 2007';
    if ($h !== null && ($lms = who_lms('hfa_5_19', $sex, $m, 1)))  $out['haz'] = who_r2(who_z($h, $lms, false));
    if ($w !== null && ($lms = who_lms('wfa_5_10', $sex, $m, 1)))  $out['waz'] = who_r2(who_z($w, $lms, true));
    if ($out['bmi'] !== null && ($lms = who_lms('bfa_5_19', $sex, $m, 1))) {
        $out['bmiz'] = who_r2(who_z($w / pow($h / 100, 2), $lms, true));
    }
    return $out;
}

/** The measurement at each z line, for drawing a chart: [x, -3, -2, 0, +2, +3] rows. */
function who_curve(string $key, int $sex, float $from, float $to, float $step): array
{
    $rows = [];
    for ($x = $from; $x <= $to + 1e-9; $x += $step) {
        $lms = who_lms($key, $sex, $x, $key === 'wfl_0_2' || $key === 'wfh_2_5' ? 0.1 : 1);
        if (!$lms) continue;
        $rows[] = [round($x, 2), round(who_at_z($lms, -3), 2), round(who_at_z($lms, -2), 2), round($lms[1], 2),
                   round(who_at_z($lms, 2), 2), round(who_at_z($lms, 3), 2)];
    }
    return $rows;
}

function who_pos($v): ?float
{
    if ($v === null || $v === '') return null;
    $v = (float) str_replace(',', '.', (string) $v);
    return $v > 0 ? $v : null;
}
