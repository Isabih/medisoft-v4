<?php
/**
 * ANC — deep verification of the Register tab against the database.
 *
 *   http://localhost/ANC/db/verify_register.php
 *
 * Two independent sides, compared field by field for EVERY woman:
 *
 *   Side A — what the app receives: RegisterRepository::allPatients(), the
 *            exact payload /api/bootstrap sends to the browser, reduced to the
 *            17 Register-tab columns using the same rules as app.js
 *            (EDD = recorded EDD or LMP+280d, latest non-null Hb normalised to
 *            g/dL, glucose to mg/dL, last visit's BP/MUAC/next-visit, max
 *            contact number, HIV/RPR tested flags).
 *
 *   Side B — raw SQL, written from scratch against anc_* tables with PDO.
 *            No repository code is reused, so a bug in the repository cannot
 *            hide itself.
 *
 * Any difference is listed. Zero differences = the Register tab is a faithful
 * projection of what is in MySQL.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use ANC\Database;
use ANC\Repository\RegisterRepository;

header('Content-Type: text/plain; charset=utf-8');

$today = new DateTimeImmutable('today');
$out = static function (string $s = ''): void { echo $s, PHP_EOL; };

/* ---------------------------------------------------------------------------
 * Shared helpers (unit rules identical to assets/js/logic.js)
 * ------------------------------------------------------------------------- */

$normHb = static function (?float $v, ?string $unit): ?float {
    if ($v === null) return null;
    $u = strtolower((string) $unit);
    if ($u === 'g/l' || ($u === '' && $v > 25) || ($u === 'g/dl' && $v > 25)) $v /= 10;
    return round($v * 10) / 10;
};
$normGlu = static function (?float $v, ?string $unit): ?int {
    if ($v === null) return null;
    $u = strtolower((string) $unit);
    if ($u === 'mmol/l' || ($u === '' && $v < 30)) $v *= 18.016;
    return (int) round($v);
};
$gaLabel = static function (?string $lmp, ?string $edd) use ($today): string {
    if ($lmp === null && $edd !== null) {
        $lmp = (new DateTimeImmutable($edd))->modify('-280 days')->format('Y-m-d');
    }
    if ($lmp === null) return 'unknown';
    $days = (int) (new DateTimeImmutable($lmp))->diff($today)->format('%r%a');
    if ($days < 0) return 'invalid';
    return intdiv($days, 7) . 'w ' . ($days % 7) . 'd';
};

/* ---------------------------------------------------------------------------
 * Side A — the app's payload, reduced to register columns
 * ------------------------------------------------------------------------- */

$A = [];
foreach (RegisterRepository::allPatients() as $p) {
    $visits = $p['visits'];
    usort($visits, static fn ($x, $y) => strcmp((string) $x['date'], (string) $y['date']));
    $last = $visits ? $visits[count($visits) - 1] : null;

    $hb = null; $glu = null;
    foreach ($visits as $v) {                       // latest non-null wins
        if ($v['hb'])      $hb  = $normHb((float) $v['hb']['value'], $v['hb']['unit']);
        if ($v['glucose']) $glu = $normGlu((float) $v['glucose']['value'], $v['glucose']['unit']);
    }

    $preg = $p['pregnancy'];
    $A[$p['id']] = [
        'name'      => $p['name'],
        'dob'       => $p['dob'],
        'phone'     => $p['phone'],
        'nid'       => $p['nid'],
        'insurance' => $p['insurance'],
        'village'   => $p['location']['village'],
        'cell'      => $p['location']['cell'],
        'sector'    => $p['location']['sector'],
        'gp'        => 'G' . $preg['gravida'] . 'P' . $preg['para'],
        'lmp'       => $preg['lmp'],
        'edd'       => $preg['edd']
            ?? ($preg['lmp'] !== null && $gaLabel($preg['lmp'], null) !== 'invalid'
                ? (new DateTimeImmutable($preg['lmp']))->modify('+280 days')->format('Y-m-d')
                : null),
        'ga'        => $gaLabel($preg['lmp'], $preg['edd']),
        'reg'       => $preg['registrationDate'],
        'maxContact'=> $visits ? max(array_map(static fn ($v) => (int) $v['contactNo'], $visits)) : 0,
        'nVisits'   => count($visits),
        'lastVisit' => $last['date'] ?? null,
        'nextVisit' => $last['nextVisit'] ?? null,
        'bp'        => $last && $last['sbp'] !== null ? $last['sbp'] . '/' . $last['dbp'] : null,
        'hb'        => $hb,
        'glu'       => $glu,
        'muac'      => $last['muacCm'] ?? null,
        'hiv'       => in_array('hiv', $preg['screen'], true),
        'syp'       => in_array('syphilis', $preg['screen'], true),
    ];
}

/* ---------------------------------------------------------------------------
 * Side B — independent raw SQL over the anc_* tables
 * ------------------------------------------------------------------------- */

$pdo = Database::pdo();
$rows = $pdo->query(
    "SELECT p.id, p.name, p.dob, p.phone, p.national_id, p.insurance,
            p.village, p.cell, p.sector,
            pr.id pregnancy_id, pr.gravida, pr.para, pr.lmp, pr.edd, pr.registration_date
       FROM anc_patients p
       JOIN anc_pregnancies pr ON pr.patient_id = p.id AND pr.is_active = 1
       JOIN anc_facilities f  ON f.id = p.facility_id
      ORDER BY p.id"
)->fetchAll(PDO::FETCH_ASSOC);

$visitStmt = $pdo->prepare(
    'SELECT visit_date, contact_no, sbp, dbp, muac_cm, next_visit,
            hb_value, hb_unit, glucose_value, glucose_unit
       FROM anc_visits WHERE pregnancy_id = ? ORDER BY visit_date, contact_no'
);
$scrStmt = $pdo->prepare('SELECT test_type FROM anc_screenings WHERE pregnancy_id = ?');

$B = [];
foreach ($rows as $r) {
    $visitStmt->execute([(int) $r['pregnancy_id']]);
    $vs = $visitStmt->fetchAll(PDO::FETCH_ASSOC);
    $last = $vs ? $vs[count($vs) - 1] : null;

    $hb = null; $glu = null;
    foreach ($vs as $v) {
        if ($v['hb_value'] !== null)      $hb  = $normHb((float) $v['hb_value'], $v['hb_unit']);
        if ($v['glucose_value'] !== null) $glu = $normGlu((float) $v['glucose_value'], $v['glucose_unit']);
    }

    $scrStmt->execute([(int) $r['pregnancy_id']]);
    $screens = array_column($scrStmt->fetchAll(PDO::FETCH_ASSOC), 'test_type');

    $B[(string) $r['id']] = [
        'name'      => $r['name'],
        'dob'       => $r['dob'],
        'phone'     => $r['phone'],
        'nid'       => $r['national_id'],
        'insurance' => $r['insurance'],
        'village'   => $r['village'],
        'cell'      => $r['cell'],
        'sector'    => $r['sector'],
        'gp'        => 'G' . $r['gravida'] . 'P' . $r['para'],
        'lmp'       => $r['lmp'],
        'edd'       => $r['edd']
            ?? ($r['lmp'] !== null && $gaLabel($r['lmp'], null) !== 'invalid'
                ? (new DateTimeImmutable($r['lmp']))->modify('+280 days')->format('Y-m-d')
                : null),
        'ga'        => $gaLabel($r['lmp'], $r['edd']),
        'reg'       => $r['registration_date'],
        'maxContact'=> $vs ? max(array_map(static fn ($v) => (int) $v['contact_no'], $vs)) : 0,
        'nVisits'   => count($vs),
        'lastVisit' => $last['visit_date'] ?? null,
        'nextVisit' => $last['next_visit'] ?? null,
        'bp'        => $last && $last['sbp'] !== null ? (int) $last['sbp'] . '/' . (int) $last['dbp'] : null,
        'hb'        => $hb,
        'glu'       => $glu,
        'muac'      => $last !== null && $last['muac_cm'] !== null ? (float) $last['muac_cm'] : null,
        'hiv'       => in_array('hiv', $screens, true),
        'syp'       => in_array('syphilis', $screens, true),
    ];
}

/* ---------------------------------------------------------------------------
 * Compare
 * ------------------------------------------------------------------------- */

$out('ANC Register — deep verification against MySQL (' . $today->format('Y-m-d') . ')');
$out(str_repeat('=', 72));
$out();
$out(sprintf('%-38s %s', 'Women in API payload (Side A):', count($A)));
$out(sprintf('%-38s %s', 'Women via raw SQL   (Side B):', count($B)));

$total = (int) $pdo->query('SELECT COUNT(*) FROM anc_patients')->fetchColumn();
$out(sprintf('%-38s %s', 'COUNT(*) FROM anc_patients:', $total));
$out();

$onlyA = array_diff_key($A, $B);
$onlyB = array_diff_key($B, $A);
foreach (array_keys($onlyA) as $id) $out("ONLY IN APP PAYLOAD: $id");
foreach (array_keys($onlyB) as $id) $out("ONLY IN SQL:         $id");

$mismatches = 0;
$fieldsCompared = 0;
$norm = static function ($v) {
    if (is_bool($v)) return $v ? '1' : '0';
    if (is_float($v)) return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    return $v === null ? '∅' : (string) $v;
};

foreach ($A as $id => $a) {
    if (!isset($B[$id])) continue;
    foreach ($a as $field => $valA) {
        $fieldsCompared++;
        $valB = $B[$id][$field];
        if ($norm($valA) !== $norm($valB)) {
            $mismatches++;
            if ($mismatches <= 40) {
                $out(sprintf('MISMATCH %-15s %-11s app=%-14s sql=%s',
                    $id, $field, $norm($valA), $norm($valB)));
            }
        }
    }
}

$out();
$out(sprintf('%-38s %s', 'Fields compared:', $fieldsCompared));
$out(sprintf('%-38s %s', 'Mismatches:', $mismatches));
$out();
$out($mismatches === 0 && $onlyA === [] && $onlyB === [] && count($A) === $total
    ? 'RESULT: PASS — every Register column matches the database exactly.'
    : 'RESULT: FAIL — see differences above.');

/* ---------------------------------------------------------------------------
 * Sample rows so the numbers can be eyeballed against the screen
 * ------------------------------------------------------------------------- */

$out();
$out('Sample (first 5 by name, as the Register sorts):');
$byName = $A;
uasort($byName, static fn ($x, $y) => strcmp($x['name'], $y['name']));
$n = 0;
foreach ($byName as $id => $a) {
    if (++$n > 5) break;
    $out(sprintf('  %-14s %-24s %s · EDD %s · GA %s · contacts %d (%d visits) · BP %s · Hb %s · Glu %s · MUAC %s · %s%s',
        $id, $a['name'], $a['gp'], $a['edd'] ?? '—', $a['ga'],
        $a['maxContact'], $a['nVisits'],
        $a['bp'] ?? '—', $norm($a['hb']), $norm($a['glu']), $norm($a['muac']),
        $a['hiv'] ? 'HIV✓' : 'HIV✗', $a['syp'] ? ' RPR✓' : ' RPR✗'));
}
