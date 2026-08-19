<?php
/**
 * ANC — deep verification of the Dashboard page against the database.
 *
 *   http://localhost/ANC/db/verify_dashboard.php
 *
 * Recomputes EVERY number the dashboard shows, starting from raw SQL over the
 * anc_* tables (no repository code reused) and applying the same clinical
 * rules as assets/js/logic.js, ported line for line:
 *
 *   - the 8 KPI cards
 *   - the expected-deliveries month tabs and 90-day totals
 *   - the risk donut and every severity-group row
 *   - the five lab tiles
 *   - the registrations & compliance trends (6 months)
 *   - the WHO 8-contact buckets
 *   - the follow-up status card
 *
 * Compare the printed values with the screen. If they match, every dashboard
 * figure is a pure function of what is in MySQL.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use ANC\Database;

header('Content-Type: text/plain; charset=utf-8');

$today    = new DateTimeImmutable('today');
$todayIso = $today->format('Y-m-d');
$out = static function (string $s = ''): void { echo $s, PHP_EOL; };

/* ===========================================================================
 * Clinical rules — ported from assets/js/logic.js
 * ======================================================================== */

$daysBetween = static fn (string $a, string $b): int =>
    (int) (new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->format('%r%a');

/** @return array{days:int,weeks:int,invalid:bool,edd:string}|null */
$gestAge = static function (?string $lmp, ?string $edd, string $asOf) use ($daysBetween): ?array {
    if ($lmp === null && $edd !== null) {
        $lmp = (new DateTimeImmutable($edd))->modify('-280 days')->format('Y-m-d');
    }
    if ($lmp === null) return null;
    $days = $daysBetween($lmp, $asOf);
    $eddOut = $edd ?? (new DateTimeImmutable($lmp))->modify('+280 days')->format('Y-m-d');
    return ['days' => $days, 'weeks' => intdiv(max($days, 0), 7), 'invalid' => $days < 0, 'edd' => $eddOut];
};

$normHb = static function (?float $v, ?string $unit): ?float {
    if ($v === null) return null;
    $u = strtolower((string) $unit);
    if ($u === 'g/l' || ($u === '' && $v > 25) || ($u === 'g/dl' && $v > 25)) $v /= 10;
    return round($v * 10) / 10;
};
$normGlu = static function (?float $v, ?string $unit, ?string $type): ?array {
    if ($v === null) return null;
    $u = strtolower((string) $unit);
    if ($u === 'mmol/l' || ($u === '' && $v < 30)) $v *= 18.016;
    return ['value' => (int) round($v), 'type' => $type ?: 'fasting'];
};

$anemiaLvl = static fn (?float $hb): array =>
    $hb === null ? [0, 'no_data'] : ($hb < 7 ? [3, 'severe'] : ($hb < 10 ? [2, 'moderate'] : ($hb < 11 ? [1, 'mild'] : [0, 'none'])));
$bpLvl = static function (?int $sbp, ?int $dbp, ?int $gaW, bool $prot): array {
    if ($sbp === null || $dbp === null) return [0, 'no_data'];
    if ($sbp >= 160 || $dbp >= 110) return [3, 'severe'];
    if ($sbp >= 140 || $dbp >= 90) {
        return ($prot && $gaW !== null && $gaW >= 20) ? [3, 'preeclampsia'] : [2, 'htn'];
    }
    return [0, 'none'];
};
$gluLvl = static function (?array $g): array {
    if ($g === null) return [0, 'no_data'];
    if ($g['type'] === 'random') {
        return $g['value'] >= 200 ? [3, 'overt_dm'] : ($g['value'] >= 140 ? [1, 'elevated'] : [0, 'none']);
    }
    return $g['value'] >= 126 ? [3, 'overt_dm'] : ($g['value'] >= 92 ? [2, 'gdm'] : [0, 'none']);
};
$muacLvl = static fn (?float $m): array =>
    $m === null ? [0, 'no_data'] : ($m < 21 ? [3, 'severe'] : ($m < 23 ? [2, 'moderate'] : [0, 'none']));

/** WHO 8-contact schedule — window-start weeks, as in app.js ANC_SCHEDULE. */
$WINDOWS = [1 => 0, 2 => 13, 3 => 24, 4 => 28, 5 => 32, 6 => 36, 7 => 38, 8 => 40];

/* ===========================================================================
 * Raw SQL — everything loaded straight from the anc_* tables
 * ======================================================================== */

$pdo = Database::pdo();

$patients = $pdo->query(
    'SELECT p.id, pr.id pregnancy_id, pr.lmp, pr.edd, pr.registration_date
       FROM anc_patients p
       JOIN anc_pregnancies pr ON pr.patient_id = p.id AND pr.is_active = 1
      ORDER BY p.id'
)->fetchAll(PDO::FETCH_ASSOC);

$visitRows = $pdo->query(
    "SELECT v.pregnancy_id, v.visit_date, v.contact_no, v.sbp, v.dbp, v.muac_cm,
            v.proteinuria, v.next_visit,
            v.hb_value, v.hb_unit, v.glucose_value, v.glucose_unit, v.glucose_type,
            COALESCE(GROUP_CONCAT(d.sign), '') signs
       FROM anc_visits v
  LEFT JOIN anc_visit_danger_signs d ON d.visit_id = v.id
   GROUP BY v.id
   ORDER BY v.pregnancy_id, v.visit_date, v.contact_no"
)->fetchAll(PDO::FETCH_ASSOC);
$visitsByPreg = [];
foreach ($visitRows as $v) $visitsByPreg[(int) $v['pregnancy_id']][] = $v;

$screenRows = $pdo->query('SELECT pregnancy_id, test_type FROM anc_screenings')->fetchAll(PDO::FETCH_ASSOC);
$screenByPreg = [];
foreach ($screenRows as $s) $screenByPreg[(int) $s['pregnancy_id']][] = $s['test_type'];

$fuLogged = array_column($pdo->query('SELECT DISTINCT patient_id FROM anc_followup_actions')->fetchAll(PDO::FETCH_ASSOC), 'patient_id');
$chwOpen  = array_column($pdo->query('SELECT DISTINCT patient_id FROM anc_chw_assignments WHERE closed_at IS NULL')->fetchAll(PDO::FETCH_ASSOC), 'patient_id');
$hasAction = array_flip(array_unique(array_merge($fuLogged, $chwOpen)));

/* ===========================================================================
 * Per-woman assessment (her LAST visit, GA as of today) — mirrors registerRows()
 * ======================================================================== */

$women = [];
foreach ($patients as $p) {
    $pregId = (int) $p['pregnancy_id'];
    $vs   = $visitsByPreg[$pregId] ?? [];
    $last = $vs ? $vs[count($vs) - 1] : null;
    $ga   = $gestAge($p['lmp'], $p['edd'], $todayIso);
    $gaW  = $ga !== null && !$ga['invalid'] ? $ga['weeks'] : null;

    $hb   = $last !== null ? $normHb($last['hb_value'] !== null ? (float) $last['hb_value'] : null, $last['hb_unit']) : null;
    $glu  = $last !== null ? $normGlu($last['glucose_value'] !== null ? (float) $last['glucose_value'] : null, $last['glucose_unit'], $last['glucose_type']) : null;
    $muac = $last !== null && $last['muac_cm'] !== null ? (float) $last['muac_cm'] : null;
    $sbp  = $last !== null && $last['sbp'] !== null ? (int) $last['sbp'] : null;
    $dbp  = $last !== null && $last['dbp'] !== null ? (int) $last['dbp'] : null;
    $prot = $last !== null && (bool) $last['proteinuria'];
    $danger = $last !== null && $last['signs'] !== '';

    [$aL, $aC] = $anemiaLvl($hb);
    [$bL, $bC] = $bpLvl($sbp, $dbp, $gaW, $prot);
    [$gL, $gC] = $gluLvl($glu);
    [$mL, $mC] = $muacLvl($muac);
    $risk = max($aL, $bL, $gL, $mL, $danger ? 3 : 0);

    $contacts = array_map(static fn ($v) => (int) $v['contact_no'], $vs);
    $scr = $screenByPreg[$pregId] ?? [];

    $women[] = [
        'id' => (string) $p['id'], 'pregId' => $pregId,
        'lmp' => $p['lmp'], 'eddRec' => $p['edd'], 'reg' => $p['registration_date'],
        'gaW' => $gaW, 'gaValid' => $gaW !== null,
        'edd' => $ga['edd'] ?? null,
        'dte' => $gaW !== null ? $daysBetween($todayIso, $ga['edd']) : null,
        'risk' => $risk,
        'codes' => ['anemia' => $aC, 'bp' => $bC, 'glu' => $gC, 'muac' => $mC, 'danger' => $danger],
        'lastDate' => $last['visit_date'] ?? null,
        'nextVisit' => $last['next_visit'] ?? null,
        'seenToday' => (bool) array_filter($vs, static fn ($v) => $v['visit_date'] === $todayIso),
        'anc1ThisMonth' => (bool) array_filter($vs, static fn ($v) =>
            (int) $v['contact_no'] === 1 && substr((string) $v['visit_date'], 0, 7) === substr($todayIso, 0, 7)),
        'maxContact' => $contacts ? max($contacts) : 0,
        'contactSet' => array_flip($contacts),
        'labs' => [
            'hb'  => (bool) array_filter($vs, static fn ($v) => $v['hb_value'] !== null),
            'glu' => (bool) array_filter($vs, static fn ($v) => $v['glucose_value'] !== null),
            'hiv' => in_array('hiv', $scr, true),
            'syp' => in_array('syphilis', $scr, true),
        ],
    ];
}

$active  = array_values(array_filter($women, static fn ($w) => $w['gaW'] !== null && $w['gaW'] <= 42));
$stale   = array_values(array_filter($women, static fn ($w) => $w['gaW'] !== null && $w['gaW'] > 42));
$unknown = array_values(array_filter($women, static fn ($w) => $w['gaW'] === null));
$N = count($active);
$cnt = static fn (array $set, callable $f): int => count(array_filter($set, $f));

/* ===========================================================================
 * 1. KPI cards
 * ======================================================================== */

$byLevel = [];
foreach ([0, 1, 2, 3] as $lvl) $byLevel[$lvl] = $cnt($active, static fn ($w) => $w['risk'] === $lvl);

$dueSum = 0; $attSum = 0;                       // KPI: sum-of-due aggregation
foreach ($active as $w) {
    foreach ($WINDOWS as $no => $startW) {
        if ($w['gaW'] >= $startW) {
            $dueSum++;
            if (isset($w['contactSet'][$no])) $attSum++;
        }
    }
}

$seenToday = $cnt($women, static fn ($w) => $w['seenToday']);
$overdue   = $cnt($women, static fn ($w) =>
    $w['lastDate'] !== null && $w['lastDate'] !== $todayIso
    && $w['nextVisit'] !== null && $w['nextVisit'] < $todayIso);
$in30 = $cnt($active, static fn ($w) => $w['dte'] !== null && $w['dte'] >= 0 && $w['dte'] <= 30);
$in90 = $cnt($active, static fn ($w) => $w['dte'] !== null && $w['dte'] >= 0 && $w['dte'] <= 90);
$past = $cnt($active, static fn ($w) => $w['dte'] !== null && $w['dte'] < 0);
$fullPanel = $cnt($active, static fn ($w) => !in_array(false, $w['labs'], true));
$anc1Month = $cnt($women, static fn ($w) => $w['anc1ThisMonth']);

$out('ANC Dashboard — deep verification against MySQL (' . $todayIso . ')');
$out(str_repeat('=', 72));
$out();
$out('KPI cards');
$out(sprintf('  Active pregnancies ......... %d   (%d GA unknown · %d stale)', $N, count($unknown), count($stale)));
$out(sprintf('  High-risk women ............ %d   (%d moderate · %d watch · %d low)', $byLevel[3], $byLevel[2], $byLevel[1], $byLevel[0]));
$out(sprintf('  Compliance rate ............ %s%%  (%d/%d due contacts attended)',
    $dueSum ? (string) round($attSum / $dueSum * 100) : '—', $attSum, $dueSum));
$out(sprintf('  Seen today ................. %d', $seenToday));
$out(sprintf('  Overdue for contact ........ %d', $overdue));
$out(sprintf('  Deliveries <= 30 days ...... %d   (%d within 90 days · %d past EDD)', $in30, $in90, $past));
$out(sprintf('  Full lab panel ............. %d%% (%d/%d · %d missing >= 1 test)',
    (int) round($fullPanel / max(1, $N) * 100), $fullPanel, $N, $N - $fullPanel));
$out(sprintf('  ANC1 this month ............ %d', $anc1Month));

/* ===========================================================================
 * 2. Expected deliveries — month tabs + 90-day mix
 * ======================================================================== */

$out();
$out('Expected deliveries');
$mix = static fn (array $set): string => sprintf('%d normal · %d at risk · %d high',
    count(array_filter($set, static fn ($w) => $w['risk'] <= 1)),
    count(array_filter($set, static fn ($w) => $w['risk'] === 2)),
    count(array_filter($set, static fn ($w) => $w['risk'] >= 3)));

$in90Set = array_filter($active, static fn ($w) => $w['dte'] !== null && $w['dte'] >= 0 && $w['dte'] <= 90);
$out(sprintf('  Within 90 days ............. %d   (%s)', count($in90Set), $mix($in90Set)));

$horizon = $today->modify('+90 days');
for ($m = new DateTimeImmutable($today->format('Y-m-01')); $m <= $horizon; $m = $m->modify('first day of next month')) {
    $mk = $m->format('Y-m');
    $mdel = array_filter($active, static fn ($w) => $w['edd'] !== null && str_starts_with($w['edd'], $mk));
    $out(sprintf('  %-9s EDDs .............. %-3d (%s)', $m->format('M Y'), count($mdel), $mix($mdel)));
}

/* ===========================================================================
 * 3. Risk stratification — donut + severity rows
 * ======================================================================== */

$out();
$out(sprintf('Risk stratification (donut):   High %d · Moderate %d · Watch %d · Low %d · total %d',
    $byLevel[3], $byLevel[2], $byLevel[1], $byLevel[0], $N));
$out('  Severe - act today');
$out(sprintf('    Severe anemia (Hb < 7) ......... %d', $cnt($active, static fn ($w) => $w['codes']['anemia'] === 'severe')));
$out(sprintf('    Severe HTN (>=160/110) ......... %d', $cnt($active, static fn ($w) => $w['codes']['bp'] === 'severe')));
$out(sprintf('    Pre-eclampsia risk ............. %d', $cnt($active, static fn ($w) => $w['codes']['bp'] === 'preeclampsia')));
$out(sprintf('    Overt diabetes ................. %d', $cnt($active, static fn ($w) => $w['codes']['glu'] === 'overt_dm')));
$out(sprintf('    Severe undernutrition .......... %d', $cnt($active, static fn ($w) => $w['codes']['muac'] === 'severe')));
$out(sprintf('    Danger signs reported .......... %d', $cnt($active, static fn ($w) => $w['codes']['danger'])));
$out('  Moderate - review this week');
$out(sprintf('    Moderate anemia (Hb 7-9.9) ..... %d', $cnt($active, static fn ($w) => $w['codes']['anemia'] === 'moderate')));
$out(sprintf('    Raised BP (140-159/90-109) ..... %d', $cnt($active, static fn ($w) => $w['codes']['bp'] === 'htn')));
$out(sprintf('    GDM range (FBG 92-125) ......... %d', $cnt($active, static fn ($w) => $w['codes']['glu'] === 'gdm')));
$out(sprintf('    Undernutrition (MUAC 21-22.9) .. %d', $cnt($active, static fn ($w) => $w['codes']['muac'] === 'moderate')));
$out('  Watch');
$out(sprintf('    Mild anemia (Hb 10-10.9) ....... %d', $cnt($active, static fn ($w) => $w['codes']['anemia'] === 'mild')));
$out(sprintf('    Elevated RBS ................... %d', $cnt($active, static fn ($w) => $w['codes']['glu'] === 'elevated')));

/* ===========================================================================
 * 4. Lab tiles
 * ======================================================================== */

$out();
$out('Required lab tests (of ' . $N . ' active women)');
foreach ([['hb', 'Hb'], ['glu', 'Glycemia'], ['hiv', 'HIV'], ['syp', 'Syphilis']] as [$k, $label]) {
    $done = $cnt($active, static fn ($w) => $w['labs'][$k]);
    $out(sprintf('  %-10s %3d%%  %d/%d', $label, (int) round($done / max(1, $N) * 100), $done, $N));
}
$out(sprintf('  %-10s %3d%%  %d/%d', 'Full panel', (int) round($fullPanel / max(1, $N) * 100), $fullPanel, $N));

/* ===========================================================================
 * 5. Trends — registrations and average compliance, last 6 months
 *    (the trend uses the AVERAGE of per-woman ratios at each month end,
 *     which is why its last point can differ from the KPI's pooled rate)
 * ======================================================================== */

$out();
$out('Trends (last 6 months)');
$regParts = []; $compParts = [];
for ($i = 5; $i >= 0; $i--) {
    $m  = $today->modify("first day of -{$i} months");
    $mk = $m->format('Y-m');

    $regParts[] = $m->format('M') . '=' . $cnt($women, static fn ($w) =>
        $w['reg'] !== null && str_starts_with((string) $w['reg'], $mk));

    $asOf = min($m->modify('last day of this month')->format('Y-m-d'), $todayIso);
    $ratios = [];
    foreach ($women as $w) {
        if ($w['reg'] === null || $w['reg'] > $asOf) continue;
        $ga = $gestAge($w['lmp'], $w['eddRec'], $asOf);
        if ($ga === null || $ga['invalid']) continue;
        $gaW = $ga['weeks'];

        $due = 0; $att = 0;
        $attSet = [];
        foreach ($visitsByPreg[$w['pregId']] ?? [] as $v) {
            if ($v['visit_date'] <= $asOf) $attSet[(int) $v['contact_no']] = true;
        }
        foreach ($WINDOWS as $no => $startW) {
            if ($gaW >= $startW) {
                $due++;
                if (isset($attSet[$no])) $att++;
            }
        }
        if ($due > 0) $ratios[] = $att / $due;
    }
    $compParts[] = $m->format('M') . '=' .
        ($ratios ? (string) round(array_sum($ratios) / count($ratios) * 100) . '%' : '—');
}
$out('  Registrations: ' . implode('  ', $regParts));
$out('  Avg compliance: ' . implode('  ', $compParts));

/* ===========================================================================
 * 6. WHO 8-contact buckets (latest contact per active woman)
 * ======================================================================== */

$out();
$out('WHO 8-contact buckets (of ' . $N . ' active women)');
$parts = [];
for ($c = 1; $c <= 8; $c++) {
    $parts[] = 'C' . $c . '=' . $cnt($active, static fn ($w) => $w['maxContact'] === $c);
}
$out('  ' . implode('  ', $parts));

/* ===========================================================================
 * 7. Follow-up status (mirrors computeActions(): women NOT in today's queue
 *    with at least one pending action; "done" = any logged follow-up/CHW)
 * ======================================================================== */

$out();
$out('Follow-up status');
$LABS_ALL = ['hb', 'glu', 'hiv', 'syp'];
$needs = [];
foreach ($women as $w) {
    if ($w['seenToday']) continue;                       // today's queue owns her
    $acts = [];
    if ($w['risk'] >= 3) $acts[] = 'high_risk';
    if ($w['nextVisit'] !== null && $w['nextVisit'] < $todayIso) $acts[] = 'overdue';
    if ($w['dte'] !== null && $w['dte'] >= 0 && $w['dte'] <= 14) $acts[] = 'edd_soon';
    if ($w['dte'] !== null && $w['dte'] < 0) $acts[] = 'past_edd';
    if ($w['risk'] === 2) $acts[] = 'monitor';
    foreach ($LABS_ALL as $k) { if (!$w['labs'][$k]) { $acts[] = 'labs'; break; } }
    if (!$w['gaValid']) $acts[] = 'dating';
    if ($acts !== []) $needs[$w['id']] = $acts;
}
$doneW = count(array_filter(array_keys($needs), static fn ($id) => isset($hasAction[$id])));
$out(sprintf('  Women needing attention .... %d   (todo %d · done %d)',
    count($needs), count($needs) - $doneW, $doneW));
foreach ([
    ['past_edd', 'Verify past-EDD outcome'], ['high_risk', 'High-risk review'],
    ['overdue', 'Trace overdue contact'],    ['edd_soon', 'Birth plan (EDD <= 14d)'],
    ['dating', 'Fix pregnancy dating'],      ['labs', 'Order missing labs'],
] as [$code, $label]) {
    $ids = array_keys(array_filter($needs, static fn ($acts) => in_array($code, $acts, true)));
    if ($ids === []) continue;
    $done = count(array_filter($ids, static fn ($id) => isset($hasAction[$id])));
    $out(sprintf('  %-28s %d/%d', $label, $done, count($ids)));
}

$out();
$out('Every figure above was recomputed from raw SQL over the anc_* tables.');
