<?php
/**
 * NutritionRules — what one measurement means (PLANS/09-nutrition §2.1, Appendix C, D3, D4). Pure.
 *
 * Thresholds, lists and arm rules are DATA in care/config/nut-catalogue.json, never constants here; this
 * class only reads them. assess() = NutritionGrowth::indices() + eBuzima's classification (verbatim, for
 * HIE parity, inconsistencies flagged not fixed) + flags (MUAC band, oedema, implausible values).
 * Ages are read with the shell's own DOB parser (care/api/hz_clinical.php hz_parse_dob / hz_age_days),
 * so the module and the worklist agree on a patient's age.
 */
require_once __DIR__ . '/NutritionGrowth.php';
require_once __DIR__ . '/../../../care/api/hz_clinical.php';

final class NutritionRules
{
    const ARM_MALNUTRITION = 1;
    const ARM_FBF_CHILDREN = 2;
    const ARM_FBF_WOMEN    = 3;
    const DEGREES = ['Severe', 'Moderate', 'Normal'];

    private static ?array $catalogue = null;

    public static function cataloguePath(): string
    {
        return __DIR__ . '/../../../care/config/nut-catalogue.json';
    }

    public static function catalogue(): array
    {
        if (self::$catalogue === null) {
            $c = json_decode((string) @file_get_contents(self::cataloguePath()), true);
            if (!is_array($c)) throw new RuntimeException('care/config/nut-catalogue.json is missing or not valid JSON');
            self::$catalogue = $c;
        }
        return self::$catalogue;
    }

    /** A code that must be a key of a catalogue list, else null. */
    public static function code($v, string $list): ?int
    {
        $c = self::catalogue()[$list] ?? [];
        if ($v === null || $v === '' || !is_scalar($v) || !ctype_digit((string) $v)) return null;
        return isset($c[(string) (int) $v]) ? (int) $v : null;
    }

    /** First band whose max the value does not exceed (strict: below max); max null = no upper limit. */
    public static function band(array $bands, ?float $v): ?array
    {
        if ($v === null) return null;
        foreach ($bands as $b) {
            if (!is_array($b)) continue;
            if ($b['max'] === null) return $b;
            if (!empty($b['strict']) ? $v < $b['max'] : $v <= $b['max']) return $b;
        }
        return null;
    }

    public static function degRank(?string $deg): int
    {
        return ['Severe' => 3, 'Moderate' => 2, 'Normal' => 1][$deg ?? ''] ?? 0;
    }

    /**
     * Indices + classification. $m: sex, age_days, weight, height, recumbent, muac, head_circ, oedema.
     * Returns NutritionGrowth::indices() fields + dx_/deg_ for wh, ha, wa, bmi, overall, flags[], rule_version.
     */
    public static function assess(array $m): array
    {
        $cat = self::catalogue();
        $th = $cat['thresholds'];
        $ix = NutritionGrowth::indices($m);
        $age = isset($m['age_days']) && $m['age_days'] !== null ? (int) $m['age_days'] : null;
        $months = $age === null ? null : $age / NutritionGrowth::DAYS_PER_MONTH;

        $r = $ix + ['dx_wh' => null, 'deg_wh' => null, 'dx_ha' => null, 'deg_ha' => null, 'dx_wa' => null, 'deg_wa' => null,
                    'dx_bmi' => null, 'deg_bmi' => null, 'dx_overall' => null, 'deg_overall' => null, 'flags' => [],
                    'rule_version' => $cat['version'], 'age_days' => $age, 'sex' => (int) ($m['sex'] ?? 0) ?: null];

        foreach (['wh' => 'whz', 'ha' => 'haz', 'wa' => 'waz'] as $k => $z) {
            $b = self::band($th[$k], $ix[$z]);
            if (!$b) continue;
            $r["dx_$k"] = $b['dx'];
            $r["deg_$k"] = $b['deg'];
            if (!empty($b['flag'])) $r['flags'][] = ['level' => 'info', 'text' => $b['flag']];
        }
        if ($months !== null && $months > 60 && $ix['bmiz'] !== null) {
            $b = self::band($th['bmi_age_5_19']['bands'], $ix['bmiz']);
        } elseif (($months === null || $months > NutritionGrowth::PLUS_MAX_MONTHS) && $ix['bmi'] !== null) {
            $b = self::band($th['adult_bmi']['bands'], $ix['bmi']);
        } else {
            $b = null;
        }
        if ($b) { $r['dx_bmi'] = $b['dx']; $r['deg_bmi'] = $b['deg']; }

        $dx = []; $deg = null;
        foreach (['wh', 'ha', 'wa', 'bmi'] as $k) {
            if ($r["dx_$k"] === null) continue;
            $dx[] = $r["dx_$k"];
            if (self::degRank($r["deg_$k"]) > self::degRank($deg)) $deg = $r["deg_$k"];
        }
        $r['dx_overall'] = $dx ? implode(' / ', array_values(array_unique($dx))) : null;
        $r['deg_overall'] = $deg;

        $muac = NutritionGrowth::pos($m['muac'] ?? null);
        if ($muac !== null && $months !== null && $months >= 6 && $months < 60) {
            $mb = $th['muac_6_59m'];
            if ($muac < $mb['severe_below'])       $r['flags'][] = ['level' => 'severe', 'text' => "MUAC $muac cm: severe (< {$mb['severe_below']})"];
            elseif ($muac < $mb['moderate_below']) $r['flags'][] = ['level' => 'moderate', 'text' => "MUAC $muac cm: moderate (< {$mb['moderate_below']})"];
        }
        $oed = isset($m['oedema']) && $m['oedema'] !== '' && $m['oedema'] !== null ? (int) $m['oedema'] : null;
        if ($oed !== null && $oed > 0) {
            $r['flags'][] = ['level' => 'severe', 'text' => 'Bilateral oedema ' . ($cat['oedema'][(string) $oed] ?? $oed)
                . ': WHO counts this as SAM (not used by eBuzima\'s classification, D3)'];
        }
        foreach ($th['plausible'] as $z => $lim) {
            if (!is_array($lim) || !array_key_exists($z, $r) || $r[$z] === null) continue;
            if ($r[$z] < $lim[0] || $r[$z] > $lim[1]) {
                $r['flags'][] = ['level' => 'check', 'text' => strtoupper($z) . " {$r[$z]} is outside WHO's plausible range ({$lim[0]} to {$lim[1]}): check the measurement"];
            }
        }
        if ($r['sex'] === null) $r['flags'][] = ['level' => 'check', 'text' => 'No sex on the patient record: no z-score can be computed'];
        elseif ($age === null) $r['flags'][] = ['level' => 'check', 'text' => 'No readable date of birth: only weight-for-length/height can be computed'];
        return $r;
    }

    /** Ranges a measurement must fall in (the host's own vitals limits, app/api/opd/save_input_vitals.php, + HC). */
    public static function checkRanges(array $m): void
    {
        $lim = ['weight' => [0.3, 500, 'Weight (kg)'], 'height' => [30, 300, 'Height (cm)'], 'muac' => [5, 60, 'MUAC (cm)'],
                'head_circ' => [20, 70, 'Head circumference (cm)']];
        foreach ($lim as $k => [$lo, $hi, $label]) {
            if (isset($m[$k]) && $m[$k] !== null && ($m[$k] < $lo || $m[$k] > $hi)) throw new InvalidArgumentException("$label must be between $lo and $hi");
        }
    }

    /* ---- age ---- */
    public static function dob(?string $raw): ?string { return hz_parse_dob((string) $raw); }
    public static function ageDays(?string $dob, string $on): ?int { return $dob ? hz_age_days($dob, $on) : null; }
    public static function ageYears(?string $dob, string $on): ?int { return $dob ? hz_age_years($dob, $on) : null; }

    /* ---- input readers ---- */
    public static function date($v): ?string
    {
        $v = is_scalar($v) ? trim((string) $v) : '';
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $x) || !checkdate((int) $x[2], (int) $x[3], (int) $x[1])) return null;
        return $v;
    }
    public static function bool($v): ?bool
    {
        if ($v === null || $v === '' || !is_scalar($v)) return null;
        if (is_bool($v)) return $v;
        $s = strtolower((string) $v);
        return in_array($s, ['1', 'yes', 'true', 'on'], true) ? true : (in_array($s, ['0', 'no', 'false', 'off'], true) ? false : null);
    }
    public static function yn($v): ?int { $b = self::bool($v); return $b === null ? null : (int) $b; }
    public static function int($v, int $min, int $max): ?int
    {
        if ($v === null || $v === '' || !is_scalar($v) || !preg_match('/^-?\d+$/', trim((string) $v))) return null;
        $i = (int) $v;
        if ($i < $min || $i > $max) throw new InvalidArgumentException("A value is out of range ($min to $max): $i");
        return $i;
    }
    public static function str($v, int $len = 255): ?string
    {
        $v = is_scalar($v) ? trim((string) $v) : '';
        return $v === '' ? null : mb_substr($v, 0, $len);
    }
}
