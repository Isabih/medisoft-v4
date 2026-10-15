<?php
/**
 * care/api/lib/nut.php — the nutrition programme's shared server code (15 Oct 2026).
 *
 *   nut_catalogue()            care/config/nut-catalogue.json (arms, lists, thresholds — data, not code)
 *   nut_classify(...)          eBuzima's classification (requirements Appendix C) read from the catalogue
 *   nut_assess(...)            who_indices() + classification: everything one measurement means
 *   nut_patient($dbh, $id)     the patient banner (sex, DOB, age) from the host `patients` table
 *   nut_save_anthro(...)       one nut_anthro row (indices computed server-side, never trusted from the client)
 *   nut_migrate($dbh)          the schema runner (care/db/nutrition/*.php), ledger nut_schema_migrations
 *
 * Host tables are read, never written. No foreign keys into host tables.
 */
declare(strict_types=1);
require_once __DIR__ . '/who.php';

const NUT_CATALOGUE = __DIR__ . '/../../config/nut-catalogue.json';
const NUT_MIGRATIONS_DIR = __DIR__ . '/../../db/nutrition';

const NUT_ARM_MALNUTRITION = 1;
const NUT_ARM_FBF_CHILDREN = 2;
const NUT_ARM_FBF_WOMEN    = 3;

function nut_catalogue(): array
{
    static $c = null;
    if ($c === null) {
        $c = json_decode((string) @file_get_contents(NUT_CATALOGUE), true);
        if (!is_array($c)) throw new RuntimeException('care/config/nut-catalogue.json is missing or not valid JSON');
    }
    return $c;
}

/** A z-score against one of the catalogue's z tables (wh, ha, wa): first band whose max is not exceeded. */
function nut_band(array $bands, ?float $v): ?array
{
    if ($v === null) return null;
    foreach ($bands as $b) {
        if ($b['max'] === null) return $b;
        $strict = !empty($b['strict']);
        if ($strict ? $v < $b['max'] : $v <= $b['max']) return $b;
    }
    return null;
}

function nut_deg_rank(?string $deg): int
{
    return ['Severe' => 3, 'Moderate' => 2, 'Normal' => 1][$deg ?? ''] ?? 0;
}

/**
 * Indices + classification for one measurement. $m: sex, age_days, weight, height, recumbent, muac, head_circ, oedema.
 * Returns the who_indices() fields and dx_wh/deg_wh, dx_ha/deg_ha, dx_wa/deg_wa, dx_bmi/deg_bmi, dx_overall/deg_overall,
 * flags[] (MUAC band, oedema, implausible values, threshold sign-off notes), rule_version.
 */
function nut_assess(array $m): array
{
    $cat = nut_catalogue();
    $th  = $cat['thresholds'];
    $ix  = who_indices($m);
    $age = isset($m['age_days']) && $m['age_days'] !== null ? (int) $m['age_days'] : null;
    $months = $age === null ? null : $age / WHO_DAYS_PER_MONTH;

    $r = $ix + ['dx_wh' => null, 'deg_wh' => null, 'dx_ha' => null, 'deg_ha' => null, 'dx_wa' => null, 'deg_wa' => null,
                'dx_bmi' => null, 'deg_bmi' => null, 'dx_overall' => null, 'deg_overall' => null, 'flags' => [],
                'rule_version' => $cat['version'], 'age_days' => $age, 'sex' => (int) ($m['sex'] ?? 0)];

    foreach (['wh' => 'whz', 'ha' => 'haz', 'wa' => 'waz'] as $k => $z) {
        $b = nut_band($th[$k], $ix[$z]);
        if ($b) {
            $r["dx_$k"] = $b['dx'];
            $r["deg_$k"] = $b['deg'];
            if (!empty($b['flag'])) $r['flags'][] = ['level' => 'info', 'text' => $b['flag']];
        }
    }
    // 5-19 years: BMI-for-age; adults (or 5+ without a z): BMI bands
    if ($months !== null && $months > 60 && $ix['bmiz'] !== null) {
        $b = nut_band($th['bmi_age_5_19']['bands'], $ix['bmiz']);
        if ($b) { $r['dx_bmi'] = $b['dx']; $r['deg_bmi'] = $b['deg']; }
    } elseif (($months === null || $months > WHO_PLUS_MAX_MONTHS) && $ix['bmi'] !== null) {
        $b = nut_band($th['adult_bmi']['bands'], $ix['bmi']);
        if ($b) { $r['dx_bmi'] = $b['dx']; $r['deg_bmi'] = $b['deg']; }
    }

    // overall: the diagnoses concatenated; Severe wins, then Moderate
    $dx = [];
    $deg = null;
    foreach (['wh', 'ha', 'wa', 'bmi'] as $k) {
        if ($r["dx_$k"] === null) continue;
        $dx[] = $r["dx_$k"];
        if (nut_deg_rank($r["deg_$k"]) > nut_deg_rank($deg)) $deg = $r["deg_$k"];
    }
    $r['dx_overall'] = $dx ? implode(' / ', array_values(array_unique($dx))) : null;
    $r['deg_overall'] = $deg;

    // MUAC bands, 6-59 months (same as the IMCI rules)
    $muac = who_pos($m['muac'] ?? null);
    if ($muac !== null && $months !== null && $months >= 6 && $months < 60) {
        $mb = $th['muac_6_59m'];
        if ($muac < $mb['severe_below'])       $r['flags'][] = ['level' => 'severe', 'text' => "MUAC $muac cm: severe (< {$mb['severe_below']})"];
        elseif ($muac < $mb['moderate_below']) $r['flags'][] = ['level' => 'moderate', 'text' => "MUAC $muac cm: moderate (< {$mb['moderate_below']})"];
    }
    $oed = isset($m['oedema']) && $m['oedema'] !== '' && $m['oedema'] !== null ? (int) $m['oedema'] : null;
    if ($oed !== null && $oed > 0) {
        $r['flags'][] = ['level' => 'severe', 'text' => 'Bilateral oedema ' . ($cat['oedema'][(string) $oed] ?? $oed) . ': WHO counts this as SAM (not used by eBuzima\'s classification, D3)'];
    }
    foreach ($th['plausible'] as $z => $lim) {
        if (!is_array($lim) || !isset($r[$z]) || $r[$z] === null) continue;
        if ($r[$z] < $lim[0] || $r[$z] > $lim[1]) {
            $r['flags'][] = ['level' => 'check', 'text' => strtoupper($z) . " {$r[$z]} is outside WHO's plausible range ({$lim[0]} to {$lim[1]}): check the measurement"];
        }
    }
    return $r;
}

/** The patient banner. Null when the patient does not exist. */
function nut_patient(PDO $dbh, int $pid, ?string $asOf = null): ?array
{
    $st = $dbh->prepare('SELECT patient_id, given_name, family_name, sex, age, father_name, mother_name, tel, spouse_name, disability
                         FROM patients WHERE patient_id = ?');
    $st->execute([$pid]);
    $p = $st->fetch(PDO::FETCH_ASSOC);
    if (!$p) return null;
    $asOf = $asOf ?: date('Y-m-d');
    $dob = hz_parse_dob($p['age']);
    $days = hz_age_days($p['age'], $asOf);
    return [
        'patient_id' => (int) $p['patient_id'],
        'name' => trim(($p['given_name'] ?? '') . ' ' . ($p['family_name'] ?? '')),
        'sex' => in_array((int) $p['sex'], [1, 2], true) ? (int) $p['sex'] : null,
        'dob' => $dob,
        'age_days' => $days,
        'age_months' => $days === null ? null : (int) floor($days / WHO_DAYS_PER_MONTH),
        'age_years' => $days === null ? null : hz_age_years($p['age'], $asOf),
        'father_name' => $p['father_name'], 'mother_name' => $p['mother_name'],
        'tel' => $p['tel'], 'spouse_name' => $p['spouse_name'], 'disability' => $p['disability'],
    ];
}

/** Age in days on a given date (null when the DOB is unknown or after that date). */
function nut_age_on(?array $patient, string $date): ?int
{
    if (!$patient || !$patient['dob']) return null;
    return hz_age_days($patient['dob'], $date);
}

/**
 * Save one measurement. $a: measured_at (Y-m-d), weight, height, recumbent, muac, head_circ, oedema,
 * plus enrolment_id / growth_id. Returns [id, assessment].
 */
function nut_save_anthro(PDO $dbh, array $patient, array $a, int $userId): array
{
    $date = nut_date($a['measured_at'] ?? null) ?? date('Y-m-d');
    $age  = nut_age_on($patient, $date);
    $m = [
        'sex' => $patient['sex'], 'age_days' => $age,
        'weight' => who_pos($a['weight'] ?? null), 'height' => who_pos($a['height'] ?? null),
        'recumbent' => nut_bool($a['recumbent'] ?? null), 'muac' => who_pos($a['muac'] ?? null),
        'head_circ' => who_pos($a['head_circ'] ?? null),
        'oedema' => ($a['oedema'] ?? '') === '' ? null : max(0, min(3, (int) $a['oedema'])),
    ];
    nut_check_ranges($m);
    $r = nut_assess($m);
    $st = $dbh->prepare('INSERT INTO nut_anthro (patient_id, enrolment_id, growth_id, measured_at, age_days, sex, weight, height,
            recumbent, muac, head_circ, oedema, whz, waz, haz, bmi, bmiz, hcz, muacz, dx_wh, deg_wh, dx_ha, deg_ha, dx_wa, deg_wa,
            dx_bmi, deg_bmi, dx_overall, deg_overall, rule_version, user_id)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([
        $patient['patient_id'], $a['enrolment_id'] ?? null, $a['growth_id'] ?? null, $date, $age, $patient['sex'],
        $m['weight'], $m['height'], $m['recumbent'] === null ? null : (int) $m['recumbent'], $m['muac'], $m['head_circ'], $m['oedema'],
        $r['whz'], $r['waz'], $r['haz'], $r['bmi'], $r['bmiz'], $r['hcz'], $r['muacz'],
        $r['dx_wh'], $r['deg_wh'], $r['dx_ha'], $r['deg_ha'], $r['dx_wa'], $r['deg_wa'], $r['dx_bmi'], $r['deg_bmi'],
        $r['dx_overall'], $r['deg_overall'], $r['rule_version'], $userId,
    ]);
    return [(int) $dbh->lastInsertId(), $r];
}

/** Same limits as the host's own vitals validation (app/api/opd/save_input_vitals.php), plus head circumference. */
function nut_check_ranges(array $m): void
{
    $lim = ['weight' => [0.3, 500, 'Weight (kg)'], 'height' => [30, 300, 'Height (cm)'], 'muac' => [5, 60, 'MUAC (cm)'],
            'head_circ' => [20, 70, 'Head circumference (cm)']];
    foreach ($lim as $k => [$lo, $hi, $label]) {
        if ($m[$k] !== null && ($m[$k] < $lo || $m[$k] > $hi)) {
            throw new InvalidArgumentException("$label must be between $lo and $hi");
        }
    }
}

/* ---- small readers ---------------------------------------------------------------------------- */
function nut_date($v): ?string
{
    $v = trim((string) $v);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return null;
    return $v;
}
function nut_bool($v): ?bool
{
    if ($v === null || $v === '') return null;
    if (is_bool($v)) return $v;
    $s = strtolower((string) $v);
    return in_array($s, ['1', 'yes', 'true', 'on', 'y'], true) ? true : (in_array($s, ['0', 'no', 'false', 'off', 'n'], true) ? false : null);
}
function nut_yn($v): ?int
{
    $b = nut_bool($v);
    return $b === null ? null : (int) $b;
}
function nut_int($v, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): ?int
{
    if ($v === null || $v === '' || !is_numeric($v)) return null;
    return max($min, min($max, (int) $v));
}
function nut_str($v, int $len = 255): ?string
{
    $v = trim((string) ($v ?? ''));
    return $v === '' ? null : mb_substr($v, 0, $len);
}
/** A key that must exist in a catalogue list, else null. */
function nut_code($v, string $list): ?int
{
    $c = nut_catalogue()[$list] ?? [];
    return ($v !== null && $v !== '' && isset($c[(string) (int) $v])) ? (int) $v : null;
}
function nut_user(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/* ---- schema --------------------------------------------------------------------------------------- */
/**
 * Applies every care/db/nutrition/NNN_*.php not yet in nut_schema_migrations. Each file returns
 * ['up' => [sql, ...], 'verify' => sql that returns a row when the migration is in place].
 * Returns [['id' => ..., 'status' => applied|present|failed, 'message' => ...]].
 */
function nut_migrate(PDO $dbh, bool $apply = true): array
{
    $dbh->exec('CREATE TABLE IF NOT EXISTS nut_schema_migrations (
        id varchar(80) NOT NULL PRIMARY KEY, applied_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP, applied_by int NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $done = $dbh->query('SELECT id FROM nut_schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    $out = [];
    $files = glob(NUT_MIGRATIONS_DIR . '/[0-9][0-9][0-9]_*.php') ?: [];
    sort($files);
    foreach ($files as $f) {
        $id = basename($f, '.php');
        $mig = require $f;
        if (in_array($id, $done, true)) {
            $ok = (bool) $dbh->query($mig['verify'])->fetchColumn();
            $out[] = ['id' => $id, 'status' => $ok ? 'present' : 'failed', 'message' => $ok ? '' : 'recorded but verify fails'];
            continue;
        }
        if (!$apply) { $out[] = ['id' => $id, 'status' => 'pending', 'message' => '']; continue; }
        try {
            foreach ($mig['up'] as $sql) $dbh->exec($sql);
            if (!$dbh->query($mig['verify'])->fetchColumn()) throw new RuntimeException('verify failed');
            $dbh->prepare('INSERT INTO nut_schema_migrations (id, applied_by) VALUES (?, ?)')->execute([$id, nut_user() ?: null]);
            $out[] = ['id' => $id, 'status' => 'applied', 'message' => ''];
        } catch (Throwable $e) {
            $out[] = ['id' => $id, 'status' => 'failed', 'message' => $e->getMessage()];
            break;
        }
    }
    return $out;
}

/** Tables are created on first use, so a centre that never ran migrate.php still works. */
function nut_ensure_schema(PDO $dbh): void
{
    static $done = false;
    if ($done) return;
    $res = nut_migrate($dbh);
    foreach ($res as $r) {
        if ($r['status'] === 'failed') throw new RuntimeException("Nutrition schema {$r['id']}: {$r['message']}");
    }
    $done = true;
}
