<?php
/**
 * NutritionGrowth — WHO growth z-scores (PLANS/09-nutrition §2.1, D2). Pure: no database, no session.
 *
 * Reference data: care/data/who/*.json (each file names its source repository and commit):
 *   0-60 months  WHO Child Growth Standards 2006 (the WHO `anthro` package tables, age in days)
 *   5-19 years   WHO Growth Reference 2007 (the WHO `anthroplus` package tables, age in months)
 * Method (as those WHO packages implement it):
 *   z = ((y/M)^L - 1) / (L*S)            (ln(y/M)/S when L = 0)
 *   weight-based indices (W/A, W/L, W/H, BMI/A, MUAC/A) are "restricted" beyond +/-3 SD: the distance is
 *   counted in units of the 2SD-3SD gap at that age; length/height-for-age and head circumference are not.
 *   Under 731 days a child is measured lying (length): a standing height gets +0.7 cm; from 731 days a
 *   child is measured standing: a lying length gets -0.7 cm.
 * A value that cannot be computed (missing input, outside the table) is null, never 0 and never guessed.
 * Tested by tests/nutrition/rules_test.php (WHO printed values, the two eBuzima probes).
 */
final class NutritionGrowth
{
    const DAYS_PER_MONTH  = 30.4375;
    const LYING_MAX_DAYS  = 730;    // < 731 days: length (recumbent)
    const U5_MAX_DAYS     = 1826;   // last row of the 0-60 month tables
    const PLUS_MAX_MONTHS = 228;    // 19 years

    private static array $cache = [];

    public static function dataDir(): string
    {
        return realpath(__DIR__ . '/../../../care/data/who') ?: __DIR__ . '/../../../care/data/who';
    }

    /** One table: meta + per sex [x => [L, M, S]], cached for the request. */
    public static function table(string $key): array
    {
        if (isset(self::$cache[$key])) return self::$cache[$key];
        if (!preg_match('/^[a-z0-9_]+$/', $key)) throw new InvalidArgumentException("Bad WHO table key $key");
        $file = self::dataDir() . '/' . $key . '.json';
        $raw = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($raw) || empty($raw['rows'])) throw new RuntimeException("WHO table $key is missing or unreadable");
        $t = ['meta' => array_diff_key($raw, ['rows' => 1]), 'sex' => []];
        foreach ($raw['rows'] as $sex => $rows) {
            $byX = [];
            foreach ($rows as $r) $byX[self::key((float) $r[0])] = [(float) $r[1], (float) $r[2], (float) $r[3]];
            $t['sex'][(int) $sex] = ['byX' => $byX, 'min' => (float) $rows[0][0], 'max' => (float) end($rows)[0]];
        }
        return self::$cache[$key] = $t;
    }

    private static function key(float $x): string { return number_format($x, 1, '.', ''); }

    /** L, M, S at x: exact rows as they are, linear interpolation between two rows, null outside the table. */
    public static function lms(string $key, int $sex, float $x, float $step): ?array
    {
        $t = self::table($key);
        if (!isset($t['sex'][$sex])) return null;
        $s = $t['sex'][$sex];
        if ($x < $s['min'] - 1e-9 || $x > $s['max'] + 1e-9) return null;
        $snap = round($x / $step) * $step;
        if (abs($x - $snap) < 1e-6) return $s['byX'][self::key($snap)] ?? null;
        $lo = floor($x / $step) * $step;
        $a = $s['byX'][self::key($lo)] ?? null;
        $b = $s['byX'][self::key($lo + $step)] ?? null;
        if ($a === null || $b === null) return null;
        $f = ($x - $lo) / $step;
        return [$a[0] + ($b[0] - $a[0]) * $f, $a[1] + ($b[1] - $a[1]) * $f, $a[2] + ($b[2] - $a[2]) * $f];
    }

    /** The measurement at z for given L, M, S. */
    public static function atZ(array $lms, float $z): float
    {
        [$L, $M, $S] = $lms;
        return abs($L) < 1e-7 ? $M * exp($S * $z) : $M * pow(1 + $L * $S * $z, 1 / $L);
    }

    /** z-score of y; $restricted = the WHO adjustment beyond +/-3 SD for weight-based indices. */
    public static function z(float $y, array $lms, bool $restricted): ?float
    {
        [$L, $M, $S] = $lms;
        if ($y <= 0 || $M <= 0) return null;
        $z = abs($L) < 1e-7 ? log($y / $M) / $S : (pow($y / $M, $L) - 1) / ($L * $S);
        if ($restricted && $z > 3) {
            $sd3 = self::atZ($lms, 3);
            $z = 3 + ($y - $sd3) / ($sd3 - self::atZ($lms, 2));
        } elseif ($restricted && $z < -3) {
            $sd3 = self::atZ($lms, -3);
            $z = -3 + ($y - $sd3) / (self::atZ($lms, -2) - $sd3);
        }
        return $z;
    }

    private static function r2(?float $z): ?float
    {
        return $z === null || is_nan($z) || is_infinite($z) ? null : round($z, 2);
    }

    public static function pos($v): ?float
    {
        if ($v === null || $v === '' || is_bool($v)) return null;
        $s = str_replace(',', '.', trim((string) $v));
        if (!is_numeric($s)) return null;
        $v = (float) $s;
        return $v > 0 ? $v : null;
    }

    /**
     * Every index that applies to one measurement.
     * In:  sex (1 male, 2 female), age_days (null = unknown), weight kg, height cm (as measured), recumbent
     *      (true lying, false standing, null not recorded), muac cm, head_circ cm. Any measure may be null.
     * Out: whz (W/L < 731 days, W/H to 60 months), waz (to 10 years), haz, bmi, bmiz, hcz (to 60 months),
     *      muacz (3-60 months), height_used (after the 0.7 cm correction), table (which reference).
     */
    public static function indices(array $in): array
    {
        $sex = (int) ($in['sex'] ?? 0);
        $age = isset($in['age_days']) && $in['age_days'] !== null ? (int) $in['age_days'] : null;
        $w   = self::pos($in['weight'] ?? null);
        $h   = self::pos($in['height'] ?? null);
        $mu  = self::pos($in['muac'] ?? null);
        $hc  = self::pos($in['head_circ'] ?? null);
        $rec = $in['recumbent'] ?? null;
        $rec = $rec === null || $rec === '' ? null : (bool) $rec;

        $out = ['whz' => null, 'waz' => null, 'haz' => null, 'bmi' => null, 'bmiz' => null, 'hcz' => null, 'muacz' => null,
                'height_used' => $h, 'table' => null];
        if ($sex !== 1 && $sex !== 2) return $out;

        if ($h !== null && $age !== null && $rec !== null) {
            if ($age <= self::LYING_MAX_DAYS && $rec === false) $h += 0.7;
            if ($age >  self::LYING_MAX_DAYS && $rec === true)  $h -= 0.7;
        }
        $out['height_used'] = $h === null ? null : round($h, 1);
        $bmi = ($w !== null && $h !== null) ? $w / pow($h / 100, 2) : null;
        if ($bmi !== null) $out['bmi'] = round($bmi, 1);

        if ($age === null) {   // no age: only W/L or W/H, by the recorded position, else length below 87 cm (anthro)
            if ($w !== null && $h !== null) {
                $lying = $rec !== null ? $rec : $h < 87;
                $lms = self::lms($lying ? 'wfl_0_2' : 'wfh_2_5', $sex, $h, 0.1);
                if ($lms) $out['whz'] = self::r2(self::z($w, $lms, true));
            }
            return $out;
        }
        if ($age <= self::U5_MAX_DAYS) {
            $out['table'] = 'WHO 2006';
            $d = (float) $age;
            if ($w !== null && ($lms = self::lms('wfa_0_5', $sex, $d, 1)))   $out['waz'] = self::r2(self::z($w, $lms, true));
            if ($h !== null && ($lms = self::lms('lhfa_0_5', $sex, $d, 1)))  $out['haz'] = self::r2(self::z($h, $lms, false));
            if ($hc !== null && ($lms = self::lms('hcfa_0_5', $sex, $d, 1))) $out['hcz'] = self::r2(self::z($hc, $lms, false));
            if ($mu !== null && ($lms = self::lms('acfa_0_5', $sex, $d, 1))) $out['muacz'] = self::r2(self::z($mu, $lms, true));
            if ($bmi !== null && ($lms = self::lms('bfa_0_5', $sex, $d, 1))) $out['bmiz'] = self::r2(self::z($bmi, $lms, true));
            if ($w !== null && $h !== null) {
                $lms = self::lms($age <= self::LYING_MAX_DAYS ? 'wfl_0_2' : 'wfh_2_5', $sex, $h, 0.1);
                if ($lms) $out['whz'] = self::r2(self::z($w, $lms, true));
            }
            return $out;
        }
        $m = $age / self::DAYS_PER_MONTH;
        if ($m > self::PLUS_MAX_MONTHS + 1e-9) return $out;   // adult: BMI only (classified by NutritionRules)
        $out['table'] = 'WHO 2007';
        if ($h !== null && ($lms = self::lms('hfa_5_19', $sex, $m, 1)))  $out['haz'] = self::r2(self::z($h, $lms, false));
        if ($w !== null && ($lms = self::lms('wfa_5_10', $sex, $m, 1)))  $out['waz'] = self::r2(self::z($w, $lms, true));
        if ($bmi !== null && ($lms = self::lms('bfa_5_19', $sex, $m, 1))) $out['bmiz'] = self::r2(self::z($bmi, $lms, true));
        return $out;
    }

    /** Reference lines for a chart: rows [x, -3, -2, median, +2, +3]. */
    public static function curve(string $key, int $sex, float $from, float $to, float $step): array
    {
        $grid = in_array($key, ['wfl_0_2', 'wfh_2_5'], true) ? 0.1 : 1;
        $rows = [];
        for ($x = $from; $x <= $to + 1e-9; $x += $step) {
            $lms = self::lms($key, $sex, $x, $grid);
            if (!$lms) continue;
            $rows[] = [round($x, 2), round(self::atZ($lms, -3), 2), round(self::atZ($lms, -2), 2), round($lms[1], 2),
                       round(self::atZ($lms, 2), 2), round(self::atZ($lms, 3), 2)];
        }
        return $rows;
    }
}
