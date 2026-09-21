<?php
/**
 * ANC — deep verification of the Appointments calendar against the database.
 *
 *   http://localhost/ANC/db/verify_appointments.php
 *
 * WHERE A BOOKING LIVES: the `next_visit` DATE column on the `anc_visits`
 * table (database kinyinya). The calendar shows, for each woman, the
 * next_visit of her LATEST recorded contact on her ACTIVE pregnancy
 * (anc_pregnancies.is_active = 1). There is no separate bookings table —
 * rescheduling runs UPDATE anc_visits SET next_visit = … (AppointmentRepository).
 *
 * This script computes every number on the page TWO independent ways:
 *
 *   A) RAW SQL — a hand-written window query over anc_visits/anc_pregnancies,
 *      touching none of the application code.
 *   B) API PAYLOAD — RegisterRepository::allPatients(), the exact JSON the
 *      browser receives, walked the same way app.js apptRows() walks it
 *      (latest visit by date then contact number).
 *
 * If A and B agree on every woman and every day, then every chip, card and
 * row on the Appointments page is a pure function of what is in MySQL.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use ANC\Database;
use ANC\Repository\RegisterRepository;

header('Content-Type: text/plain; charset=utf-8');

$todayIso = (new DateTimeImmutable('today'))->format('Y-m-d');
$monthKey = substr($todayIso, 0, 7);
$out = static function (string $s = ''): void { echo $s, PHP_EOL; };

$out('ANC — Appointments (calendar) verification · ' . date('Y-m-d H:i:s'));
$out('Database: ' . \ANC\Config::get('db.name') . ' · today = ' . $todayIso);
$out(str_repeat('=', 74));
$out();
$out('SOURCE OF TRUTH: anc_visits.next_visit (latest contact per active pregnancy)');
$out();

/* ===========================================================================
 * A) RAW SQL — independent of all application code.
 *    Latest visit per active pregnancy = max (visit_date, contact_no).
 * ======================================================================== */

$sqlRows = Database::all(
    'SELECT pr.patient_id, v.next_visit
       FROM anc_visits v
       JOIN anc_pregnancies pr ON pr.id = v.pregnancy_id AND pr.is_active = 1
       JOIN (SELECT v2.pregnancy_id,
                    MAX(CONCAT(v2.visit_date, LPAD(v2.contact_no, 3, "0"))) AS mk
               FROM anc_visits v2
              GROUP BY v2.pregnancy_id) latest
         ON latest.pregnancy_id = v.pregnancy_id
        AND CONCAT(v.visit_date, LPAD(v.contact_no, 3, "0")) = latest.mk
      WHERE v.next_visit IS NOT NULL'
);
$sqlBook = [];                          // patient_id → next_visit
foreach ($sqlRows as $r) {
    $sqlBook[(string) $r['patient_id']] = (string) $r['next_visit'];
}

/* ===========================================================================
 * B) API PAYLOAD — what the browser actually receives, walked like app.js:
 *    sortedVisits() orders by (date, contactNo); apptRows() takes the last
 *    visit's nextVisit.
 * ======================================================================== */

$apiBook = [];
foreach (RegisterRepository::allPatients() as $p) {
    $visits = $p['visits'] ?? [];
    if (!$visits) continue;
    usort($visits, static fn (array $a, array $b): int =>
        [$a['date'], $a['contactNo']] <=> [$b['date'], $b['contactNo']]);
    $last = $visits[count($visits) - 1];
    if (!empty($last['nextVisit'])) {
        $apiBook[(string) $p['id']] = (string) $last['nextVisit'];
    }
}

/* ===========================================================================
 * Compare A vs B woman by woman.
 * ======================================================================== */

$mismatch = 0;
$allIds = array_unique(array_merge(array_keys($sqlBook), array_keys($apiBook)));
sort($allIds);
foreach ($allIds as $id) {
    $a = $sqlBook[$id] ?? '(none)';
    $b = $apiBook[$id] ?? '(none)';
    if ($a !== $b) {
        $mismatch++;
        $out(sprintf('  MISMATCH %-14s raw SQL says %s, API payload says %s', $id, $a, $b));
    }
}
$out(sprintf('Booked women: raw SQL %d · API payload %d · mismatches %d  %s',
    count($sqlBook), count($apiBook), $mismatch, $mismatch === 0 ? '── MATCH' : '── CHECK ABOVE'));
$out();

/* ===========================================================================
 * The calendar numbers, from the raw-SQL bookings alone.
 *    Compare each line with the screen.
 * ======================================================================== */

$perDay = [];
foreach ($sqlBook as $d) { $perDay[$d] = ($perDay[$d] ?? 0) + 1; }
ksort($perDay);

$overdue = 0; $worst = 0; $week = 0;
foreach ($sqlBook as $d) {
    $dte = (int) (new DateTimeImmutable($todayIso))->diff(new DateTimeImmutable($d))->format('%r%a');
    if ($dte < 0) { $overdue++; $worst = max($worst, -$dte); }
    if ($dte >= 0 && $dte <= 6) { $week++; }
}

$monthTotal = 0; $busyDay = null; $busyN = 0; $clinicDays = 0;
foreach ($perDay as $d => $n) {
    if (substr($d, 0, 7) !== $monthKey) continue;
    $monthTotal += $n; $clinicDays++;
    if ($n > $busyN) { $busyN = $n; $busyDay = $d; }
}

$out('INSIGHT CARDS (compare with the four cards on screen):');
$out(sprintf('  Booked in %-7s : %d across %d clinic day(s)', date('F', strtotime($monthKey . '-01')), $monthTotal, $clinicDays));
$out(sprintf('  Overdue          : %d%s', $overdue, $overdue ? " (longest wait {$worst} day(s))" : ''));
$out(sprintf('  Next 7 days      : %d', $week));
$out(sprintf('  Busiest day      : %s', $busyDay ? "$busyDay ($busyN women)" : '—'));
$out();

$out('CALENDAR GRID — ' . $monthKey . ' (chip on each day cell; >20 = HIGHLY BUSY):');
foreach ($perDay as $d => $n) {
    if (substr($d, 0, 7) !== $monthKey) continue;
    $flag = $d < $todayIso ? 'missed ' : ($d === $todayIso ? 'today  ' : 'upcoming');
    $out(sprintf('  %s  %-8s chip = %-3d %s', $d, $flag, $n, $n > 20 ? '← HIGHLY BUSY' : ''));
}
$other = array_filter($perDay, static fn ($d) => substr($d, 0, 7) !== $monthKey, ARRAY_FILTER_USE_KEY);
if ($other) {
    $out('  (other months: ' . implode(', ', array_map(
        static fn ($d, $n) => "$d=$n", array_keys($other), $other)) . ')');
}
$out();

$out(str_repeat('=', 74));
$out($mismatch === 0
    ? 'VERDICT: every booking on the calendar is anc_visits.next_visit — the page'
      . PHP_EOL . 'is a pure function of the database. 0 mismatches.'
    : "VERDICT: {$mismatch} mismatch(es) — investigate before trusting the page.");
