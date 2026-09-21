<?php
/**
 * ANC — deep verification of the Worklist page against the database.
 *
 *   http://localhost/ANC/db/verify_worklist.php
 *
 * Recomputes both Worklist views from raw SQL over the anc_* tables, applying
 * the clinical rules of assets/js/logic.js (ported):
 *
 *   TODAY'S QUEUE — the 10 table rows cell by cell (each woman is assessed on
 *   TODAY'S visit, which is why a woman can show "Hb —" here yet have an old
 *   Hb in the register), the flow pills, the cohort pills, the right-rail
 *   auto-flags and the topbar/notification counters.
 *
 *   NEEDS ATTENTION — the action engine: per-woman pending actions, the pill
 *   counts, the risk-card counts, and the first page in priority order.
 *
 * Compare the printout with the screen. Matching values mean the Worklist is
 * a pure function of what is in MySQL.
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

$gestAge = static function (?string $lmp, ?string $edd, string $asOf) use ($daysBetween): ?array {
    if ($lmp === null && $edd !== null) {
        $lmp = (new DateTimeImmutable($edd))->modify('-280 days')->format('Y-m-d');
    }
    if ($lmp === null) return null;
    $days = $daysBetween($lmp, $asOf);
    $eddOut = $edd ?? (new DateTimeImmutable($lmp))->modify('+280 days')->format('Y-m-d');
    return ['days' => $days, 'weeks' => intdiv(max($days, 0), 7), 'rem' => max($days, 0) % 7,
            'invalid' => $days < 0, 'edd' => $eddOut];
};
$triLabel = static fn (int $w): string => $w < 14 ? '1st' : ($w < 28 ? '2nd' : '3rd');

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

/**
 * Assess ONE visit (the worklist's unit of work), GA as of $asOf.
 * Returns levels/codes per axis plus human-readable flags.
 */
$assess = static function (array $visit, ?array $ga) use ($normHb, $normGlu): array {
    $gaW  = $ga !== null && !$ga['invalid'] ? $ga['weeks'] : null;
    $hb   = $normHb($visit['hb_value'] !== null ? (float) $visit['hb_value'] : null, $visit['hb_unit']);
    $glu  = $normGlu($visit['glucose_value'] !== null ? (float) $visit['glucose_value'] : null,
                     $visit['glucose_unit'], $visit['glucose_type']);
    $muac = $visit['muac_cm'] !== null ? (float) $visit['muac_cm'] : null;
    $sbp  = $visit['sbp'] !== null ? (int) $visit['sbp'] : null;
    $dbp  = $visit['dbp'] !== null ? (int) $visit['dbp'] : null;
    $prot = (bool) $visit['proteinuria'];
    $signs = $visit['signs'] !== '' ? explode(',', (string) $visit['signs']) : [];

    $flags = [];
    $aL = 0;
    if ($hb !== null) {
        if ($hb < 7)      { $aL = 3; $flags[] = [3, "Severe anemia (Hb $hb)"]; }
        elseif ($hb < 10) { $aL = 2; $flags[] = [2, "Moderate anemia (Hb $hb)"]; }
        elseif ($hb < 11) { $aL = 1; $flags[] = [1, "Mild anemia (Hb $hb)"]; }
    }
    $bL = 0;
    if ($sbp !== null && $dbp !== null) {
        if ($sbp >= 160 || $dbp >= 110)     { $bL = 3; $flags[] = [3, "Severe HTN ($sbp/$dbp)"]; }
        elseif ($sbp >= 140 || $dbp >= 90) {
            if ($prot && $gaW !== null && $gaW >= 20) { $bL = 3; $flags[] = [3, "Pre-eclampsia risk ($sbp/$dbp + proteinuria)"]; }
            else                                      { $bL = 2; $flags[] = [2, "Raised BP ($sbp/$dbp)"]; }
        }
    }
    $gL = 0;
    if ($glu !== null) {
        $v = $glu['value'];
        if ($glu['type'] === 'random') {
            if ($v >= 200)     { $gL = 3; $flags[] = [3, "Overt DM (RBS $v)"]; }
            elseif ($v >= 140) { $gL = 1; $flags[] = [1, "Elevated RBS ($v)"]; }
        } else {
            if ($v >= 126)    { $gL = 3; $flags[] = [3, "Overt DM (FBG $v)"]; }
            elseif ($v >= 92) { $gL = 2; $flags[] = [2, "GDM range (FBG $v)"]; }
        }
    }
    $mL = 0;
    if ($muac !== null) {
        if ($muac < 21)     { $mL = 3; $flags[] = [3, "Severe undernutrition (MUAC $muac)"]; }
        elseif ($muac < 23) { $mL = 2; $flags[] = [2, "Undernutrition (MUAC $muac)"]; }
    }
    if ($signs !== []) $flags[] = [3, 'Danger signs: ' . implode(', ', $signs)];

    usort($flags, static fn ($x, $y) => $y[0] <=> $x[0]);

    return [
        'risk'  => max($aL, $bL, $gL, $mL, $signs !== [] ? 3 : 0),
        'lv'    => ['anemia' => $aL, 'bp' => $bL, 'glu' => $gL, 'muac' => $mL, 'danger' => $signs !== [] ? 3 : 0],
        'hb'    => $hb, 'glu' => $glu, 'muac' => $muac,
        'bpTxt' => $sbp !== null ? "$sbp/$dbp" : '—',
        'flags' => array_map(static fn ($f) => $f[1], $flags),
    ];
};

/* ===========================================================================
 * Raw SQL
 * ======================================================================== */

$pdo = Database::pdo();

$patients = $pdo->query(
    'SELECT p.id, p.name, p.dob, pr.id pregnancy_id, pr.gravida, pr.para,
            pr.lmp, pr.edd, pr.registration_date
       FROM anc_patients p
       JOIN anc_pregnancies pr ON pr.patient_id = p.id AND pr.is_active = 1
      ORDER BY p.name, p.id'
)->fetchAll(PDO::FETCH_ASSOC);

$visitRows = $pdo->query(
    "SELECT v.pregnancy_id, v.visit_date, v.contact_no, v.status, v.sbp, v.dbp, v.muac_cm,
            v.proteinuria, v.next_visit,
            v.hb_value, v.hb_unit, v.glucose_value, v.glucose_unit, v.glucose_type,
            COALESCE(GROUP_CONCAT(d.sign ORDER BY d.id SEPARATOR ','), '') signs
       FROM anc_visits v
  LEFT JOIN anc_visit_danger_signs d ON d.visit_id = v.id
   GROUP BY v.id
   ORDER BY v.pregnancy_id, v.visit_date, v.contact_no"
)->fetchAll(PDO::FETCH_ASSOC);
$visitsByPreg = [];
foreach ($visitRows as $v) $visitsByPreg[(int) $v['pregnancy_id']][] = $v;

$screenByPreg = [];
foreach ($pdo->query('SELECT pregnancy_id, test_type FROM anc_screenings')->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $screenByPreg[(int) $s['pregnancy_id']][] = $s['test_type'];
}

/* ===========================================================================
 * TODAY'S QUEUE — women with a visit dated today, assessed on that visit
 * ======================================================================== */

$fmt = static fn (?string $d): string => $d === null ? '—'
    : (new DateTimeImmutable($d))->format('j M');
$age = static fn (?string $dob): string => $dob === null ? '—'
    : (string) (int) floor(((int) (new DateTimeImmutable($dob))->diff($today)->format('%a')) / 365.25);

$queue = [];
foreach ($patients as $p) {
    $vs = $visitsByPreg[(int) $p['pregnancy_id']] ?? [];
    $todayVisit = null;
    foreach ($vs as $v) if ($v['visit_date'] === $todayIso) { $todayVisit = $v; break; }
    if ($todayVisit === null) continue;
    $ga = $gestAge($p['lmp'], $p['edd'], $todayIso);
    $queue[] = ['p' => $p, 'v' => $todayVisit, 'ga' => $ga, 'a' => $assess($todayVisit, $ga)];
}
// sort: risk desc, then name — as filteredRows() does
usort($queue, static fn ($x, $y) =>
    $y['a']['risk'] <=> $x['a']['risk'] ?: strcmp($x['p']['name'], $y['p']['name']));

$out('ANC Worklist — deep verification against MySQL (' . $todayIso . ')');
$out(str_repeat('=', 76));
$out();
$out('TODAY\'S QUEUE — ' . count($queue) . ' women with a visit dated ' . $todayIso);
$out();

foreach ($queue as $q) {
    $p = $q['p']; $v = $q['v']; $ga = $q['ga']; $a = $q['a'];
    $gaTxt = $ga === null ? 'GA unknown'
        : ($ga['invalid'] ? 'Invalid LMP'
            : $ga['weeks'] . 'w ' . $ga['rem'] . 'd · ' . $triLabel($ga['weeks']) . ' tri · EDD ' . $fmt($ga['edd']));
    $riskTxt = ['Low', 'Watch', 'Moderate', 'High risk'][$a['risk']];
    $out(sprintf('  %-24s %-14s %s yrs  G%dP%d', $p['name'], $p['id'], $age($p['dob']), $p['gravida'], $p['para']));
    $out(sprintf('      %s', $gaTxt));
    $out(sprintf('      BP %s · Hb %s · Glu %s · MUAC %s   [%s · %s · next %s]',
        $a['bpTxt'],
        $a['hb'] !== null ? $a['hb'] : '—',
        $a['glu'] !== null ? $a['glu']['value'] : '—',
        $a['muac'] !== null ? $a['muac'] : '—',
        $riskTxt, $v['status'], $fmt($v['next_visit'])));
    $out('      flags: ' . ($a['flags'] ? implode(' | ', $a['flags']) : 'No flags'));
}

/* --- flow + cohort pills ------------------------------------------------- */

$cq = static fn (callable $f): int => count(array_filter($queue, $f));
$out();
$out('Flow pills');
$out(sprintf('  Awaited (booked) ......... %d', $cq(static fn ($q) => $q['v']['status'] === 'booked')));
$out(sprintf('  Arrived / in flow ........ %d', $cq(static fn ($q) => in_array($q['v']['status'], ['arrived', 'in_lab', 'results'], true))));
$out(sprintf('  Visits completed ......... %d', $cq(static fn ($q) => $q['v']['status'] === 'completed')));
$out(sprintf('  ANC 1st contacts ......... %d', $cq(static fn ($q) => (int) $q['v']['contact_no'] === 1)));
$out(sprintf('  High risk ................ %d', $cq(static fn ($q) => $q['a']['risk'] >= 3)));
$out();
$out('Cohort pills');
$out(sprintf('  All %d · Anemia %d · Raised BP %d · Glycemia %d · MUAC %d · No flags %d',
    count($queue),
    $cq(static fn ($q) => $q['a']['lv']['anemia'] >= 1),
    $cq(static fn ($q) => $q['a']['lv']['bp'] >= 2),
    $cq(static fn ($q) => $q['a']['lv']['glu'] >= 2),
    $cq(static fn ($q) => $q['a']['lv']['muac'] >= 2),
    $cq(static fn ($q) => $q['a']['risk'] === 0)));

/* ===========================================================================
 * Whole-register pass — right rail, nav badges, and the action engine
 * ======================================================================== */

$women = [];
foreach ($patients as $p) {
    $pregId = (int) $p['pregnancy_id'];
    $vs   = $visitsByPreg[$pregId] ?? [];
    $last = $vs ? $vs[count($vs) - 1] : null;
    $ga   = $gestAge($p['lmp'], $p['edd'], $todayIso);
    $gaW  = $ga !== null && !$ga['invalid'] ? $ga['weeks'] : null;
    $a    = $last !== null ? $assess($last, $ga) : null;
    $scr  = $screenByPreg[$pregId] ?? [];

    $women[] = [
        'id' => (string) $p['id'], 'name' => (string) $p['name'],
        'noDates' => $p['lmp'] === null && $p['edd'] === null,
        'gaValid' => $gaW !== null,
        'dte' => $gaW !== null ? $daysBetween($todayIso, $ga['edd']) : null,
        'risk' => $a['risk'] ?? 0,
        'lv' => $a['lv'] ?? ['anemia' => 0, 'bp' => 0, 'glu' => 0, 'muac' => 0, 'danger' => 0],
        'lastDate' => $last['visit_date'] ?? null,
        'nextVisit' => $last['next_visit'] ?? null,
        'seenToday' => (bool) array_filter($vs, static fn ($v) => $v['visit_date'] === $todayIso),
        'labsMissing' => !((bool) array_filter($vs, static fn ($v) => $v['hb_value'] !== null))
            || !((bool) array_filter($vs, static fn ($v) => $v['glucose_value'] !== null))
            || !in_array('hiv', $scr, true) || !in_array('syphilis', $scr, true),
    ];
}

/* --- right rail (whole register) ----------------------------------------- */

$cw = static fn (callable $f): int => count(array_filter($women, $f));
$severeToday = $cq(static fn ($q) => $q['a']['risk'] >= 3);
$out();
$out('Right rail — auto-flagged');
$out(sprintf('  Severe flags in today\'s queue ... %d', $severeToday));
$out(sprintf('  EDD within 14 days .............. %d', $cw(static fn ($w) => $w['dte'] !== null && $w['dte'] >= 0 && $w['dte'] <= 14)));
$out(sprintf('  Overdue for next contact ........ %d', $cw(static fn ($w) =>
    $w['lastDate'] !== null && $w['lastDate'] !== $todayIso && $w['nextVisit'] !== null && $w['nextVisit'] < $todayIso)));
$out(sprintf('  GA not computable (no LMP/EDD) .. %d', $cw(static fn ($w) => $w['noDates'])));
$out();
$out(sprintf('Topbar / sidebar badges: notifications %d · Worklist %d · Dashboard %d',
    $severeToday, count($queue), $cw(static fn ($w) => $w['risk'] >= 3)));

/* ===========================================================================
 * NEEDS ATTENTION — the action engine (women NOT in today's queue)
 * ======================================================================== */

$rows = [];
foreach ($women as $w) {
    if ($w['seenToday']) continue;
    $acts = []; $maxSev = 0; $overdueDays = 0;
    $add = static function (string $code, int $sev) use (&$acts, &$maxSev): void {
        $acts[] = $code;
        $maxSev = max($maxSev, $sev);
    };
    if ($w['risk'] >= 3) $add('high_risk', 3);
    if ($w['nextVisit'] !== null && $w['nextVisit'] < $todayIso) {
        $overdueDays = $daysBetween($w['nextVisit'], $todayIso);
        $add('overdue', 2);
    }
    if ($w['dte'] !== null && $w['dte'] >= 0 && $w['dte'] <= 14) $add('edd_soon', 2);
    if ($w['dte'] !== null && $w['dte'] < 0) $add('past_edd', 3);
    if ($w['risk'] === 2) $add('monitor', 1);
    if ($w['labsMissing']) $add('labs', 1);
    if (!$w['gaValid']) $add('dating', 2);
    if ($acts === []) continue;
    $rows[] = $w + [
        'acts' => $acts,
        'overdueDays' => $overdueDays,
        'priority' => $w['risk'] * 100 + $maxSev * 10 + min($overdueDays, 9),
    ];
}

$cr = static fn (callable $f): int => count(array_filter($rows, $f));
$out();
$out('NEEDS ATTENTION — ' . count($rows) . ' women with pending actions');
$out();
$out('Action pills');
foreach ([
    ['high_risk', 'High-risk review'], ['past_edd', 'Past EDD'], ['overdue', 'Overdue contact'],
    ['edd_soon', 'EDD <= 14d'], ['monitor', 'Monitor'], ['labs', 'Missing labs'], ['dating', 'Fix dating'],
] as [$code, $label]) {
    $out(sprintf('  %-18s %d', $label, $cr(static fn ($r) => in_array($code, $r['acts'], true))));
}
$out();
$out('Risk cards (women affected, moderate and above per axis)');
$out(sprintf('  Danger signs %d · Blood pressure %d · Anemia %d · Missed appointments %d · Glycemia %d · Nutrition %d · Labs not done %d',
    $cr(static fn ($r) => $r['lv']['danger'] >= 2),
    $cr(static fn ($r) => $r['lv']['bp'] >= 2),
    $cr(static fn ($r) => $r['lv']['anemia'] >= 2),
    $cr(static fn ($r) => $r['nextVisit'] !== null && $r['nextVisit'] < $todayIso),
    $cr(static fn ($r) => $r['lv']['glu'] >= 2),
    $cr(static fn ($r) => $r['lv']['muac'] >= 2),
    $cr(static fn ($r) => $r['labsMissing'])));

/* stable sort by priority desc (input already name-ordered), as the app does */
$idx = 0;
foreach ($rows as &$r) $r['_i'] = $idx++;
unset($r);
usort($rows, static fn ($x, $y) => $y['priority'] <=> $x['priority'] ?: $x['_i'] <=> $y['_i']);

$out();
$out('First page in priority order (top 10)');
foreach (array_slice($rows, 0, 10) as $r) {
    $out(sprintf('  %-14s %-24s risk %d · priority %d · actions: %s%s',
        $r['id'], $r['name'], $r['risk'], $r['priority'], implode(', ', $r['acts']),
        $r['overdueDays'] ? ' · overdue ' . $r['overdueDays'] . 'd' : ''));
}

$out();
$out('Every figure above was recomputed from raw SQL over the anc_* tables.');
