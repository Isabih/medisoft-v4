<?php
/**
 * app/api/physio/reports.php - read-only data for the Physiotherapy pages (care/physio.php), 18 Dec 2026.
 *   ?view=dashboard&from&to     counts, pain, function, treatments, diagnoses, visits per day, appointments
 *   ?view=calendar&month=YYYY-MM  appointments (Next RDV of the Physio exam) of the month, with their status
 *   ?view=followup              missed appointments (latest RDV of each patient) + those due in the next 7 days
 *   ?view=appointments&from&to  every appointment in the period with its status
 *   ?view=daily&date            the patients seen that day and what was recorded
 * A visit = a patient with a non-deleted order of the physiotherapy service on a date (as every Medisoft report).
 * An appointment counts as attended when the patient has a physiotherapy visit after the visit that set it.
 * Writes nothing.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/_settings.php';

function phr_out(array $r, int $http = 200): void { http_response_code($http); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
function phr_date($v, string $def): string { $v = (string) $v; return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : $def; }

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $svc = (int) ($_GET['service'] ?? 15); if ($svc <= 0) $svc = 15;
    $view = (string) ($_GET['view'] ?? 'dashboard');
    $today = date('Y-m-d');
    $set = phy_settings($db);

    /* the orders date index, as the other reports (one query on a large table) */
    $ix = '';
    try {
        foreach ($db->query("SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")->fetchAll(PDO::FETCH_ASSOC) as $r)
            if ($ix === '' || $r['Key_name'] === 'idx_order_date') $ix = $r['Key_name'];
    } catch (Throwable $e) { $ix = ''; }
    $ixs = $ix !== '' ? ' FORCE INDEX (`' . str_replace('`', '', $ix) . '`)' : '';
    /* per-patient lookups: see $inq below */
    $cix = '';
    try {
        $byKey = [];
        foreach ($db->query("SHOW INDEX FROM orders")->fetchAll(PDO::FETCH_ASSOC) as $r) $byKey[$r['Key_name']][(int) $r['Seq_in_index']] = $r['Column_name'];
        foreach ($byKey as $k => $cols) if (($cols[1] ?? '') === 'client_id' && ($cols[2] ?? '') === 'date') { $cix = $k; break; }
        if ($cix === '') foreach ($byKey as $k => $cols) if (($cols[1] ?? '') === 'client_id') { $cix = $k; break; }
    } catch (Throwable $e) { $cix = ''; }
    $cixs = '';   // not used: quoting the ids (below) lets MySQL use the client index by itself
    /* orders.client_id is VARCHAR: a list of numbers there stops MySQL from using its index (full scan, 86 s);
       the same ids as quoted strings use it (0.5 s) */
    $inq = function (array $ids): string { return "'" . implode("','", array_map('intval', $ids)) . "'"; };
    $q = function (string $sql, array $p = []) use ($db) { $st = $db->prepare($sql); $st->execute($p); return $st->fetchAll(PDO::FETCH_ASSOC); };
    $hasExam = (bool) $db->query("SHOW TABLES LIKE 'phy_exam'")->fetchColumn();

    /* patient details for a set of ids */
    $people = function (array $ids) use ($q): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $in = implode(',', $chunk);
            foreach ($q("SELECT p.patient_id AS id, p.beneficiary AS name, p.sex, p.age AS birth, p.tel, i.insurance
                         FROM patients p LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id LEFT JOIN insurances i ON ip.insu_id = i.id
                         WHERE p.patient_id IN ($in)") as $r) $out[(int) $r['id']] = $r;
        }
        return $out;
    };
    /* physiotherapy visit dates per patient in [from, to] */
    $visitDates = function (array $ids, string $from, string $to) use ($q, $inq, $svc): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($q("SELECT DISTINCT client_id, `date` FROM orders WHERE `date` BETWEEN ? AND ? AND service = ? AND deleted = 0 AND client_id IN (" . $inq($chunk) . ")", [$from, $to, $svc]) as $r)
                $out[(int) $r['client_id']][] = $r['date'];
        }
        return $out;
    };
    /* status of one appointment: attended / upcoming / late / missed */
    $status = function (array $a, array $dates) use ($today, $set): array {
        $after = array_values(array_filter($dates, fn($d) => $d > $a['visit_date'] && $d <= $today));
        sort($after);
        if ($after) return ['attended', $after[0]];
        if ($a['next_rdv'] >= $today) return ['upcoming', null];
        $late = (int) ((strtotime($today) - strtotime($a['next_rdv'])) / 86400);
        return [$late > (int) $set['missed_days'] ? 'missed' : 'late', null, $late];
    };
    $appointments = function (string $from, string $to, bool $latestOnly = false) use ($q, $hasExam, $svc, $people, $visitDates, $status, $today): array {
        if (!$hasExam) return [];
        $rows = $q("SELECT patient_id, visit_date, next_rdv, physio_diagnosis FROM phy_exam WHERE service = ? AND next_rdv BETWEEN ? AND ? ORDER BY next_rdv, patient_id", [$svc, $from, $to]);
        if ($latestOnly && $rows) {   // keep an appointment only when no later physio exam exists for the patient
            $ids = implode(',', array_unique(array_map(fn($r) => (int) $r['patient_id'], $rows)));
            $last = [];
            foreach ($q("SELECT patient_id, MAX(visit_date) AS d FROM phy_exam WHERE service = ? AND patient_id IN ($ids) GROUP BY patient_id", [$svc]) as $r) $last[(int) $r['patient_id']] = $r['d'];
            $rows = array_values(array_filter($rows, fn($r) => ($last[(int) $r['patient_id']] ?? '') === $r['visit_date']));
        }
        if (!$rows) return [];
        $ids = array_map(fn($r) => (int) $r['patient_id'], $rows);
        $minSet = min(array_map(fn($r) => $r['visit_date'], $rows));
        $vd = $visitDates($ids, $minSet, $today);
        $pp = $people($ids);
        $out = [];
        foreach ($rows as $r) {
            $pid = (int) $r['patient_id'];
            $st = $status($r, $vd[$pid] ?? []);
            $p = $pp[$pid] ?? [];
            $out[] = ['patient_id' => $pid, 'name' => $p['name'] ?? ('Patient ' . $pid), 'sex' => isset($p['sex']) ? ((int) $p['sex'] === 1 ? 'M' : 'F') : '',
                      'tel' => $p['tel'] ?? '', 'insurance' => $p['insurance'] ?? '', 'set_on' => $r['visit_date'], 'rdv' => $r['next_rdv'],
                      'status' => $st[0], 'came_on' => $st[1], 'days_late' => $st[2] ?? null, 'diagnosis' => $r['physio_diagnosis']];
        }
        return $out;
    };

    if ($view === 'calendar') {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');
        $from = $month . '-01'; $to = date('Y-m-t', strtotime($from));
        phr_out(['ok' => true, 'month' => $month, 'today' => $today, 'working_days' => $set['working_days'], 'appointments' => $appointments($from, $to)]);
    }
    if ($view === 'followup') {
        $missed = array_values(array_filter($appointments(date('Y-m-d', strtotime('-365 days')), date('Y-m-d', strtotime('-1 day')), true), fn($a) => $a['status'] === 'missed' || $a['status'] === 'late'));
        usort($missed, fn($a, $b) => strcmp($a['rdv'], $b['rdv']));
        $due = $appointments($today, date('Y-m-d', strtotime('+7 days')), true);
        phr_out(['ok' => true, 'today' => $today, 'missed_days' => $set['missed_days'], 'missed' => $missed, 'due' => $due]);
    }
    if ($view === 'appointments') {
        $from = phr_date($_GET['from'] ?? '', date('Y-m-01')); $to = phr_date($_GET['to'] ?? '', date('Y-m-t'));
        if ($from > $to) [$from, $to] = [$to, $from];
        phr_out(['ok' => true, 'from' => $from, 'to' => $to, 'appointments' => $appointments($from, $to)]);
    }

    /* visits (patient + day) of the physiotherapy service */
    $visits = function (string $from, string $to) use ($q, $ixs, $svc): array {
        return $q("SELECT client_id, `date`, MIN(`time`) AS t FROM orders$ixs WHERE `date` BETWEEN ? AND ? AND service = ? AND deleted = 0 GROUP BY client_id, `date` ORDER BY `date`, t", [$from, $to, $svc]);
    };
    $exams = function (string $from, string $to) use ($q, $hasExam, $svc): array {
        if (!$hasExam) return [];
        $out = [];
        foreach ($q("SELECT * FROM phy_exam WHERE service = ? AND visit_date BETWEEN ? AND ?", [$svc, $from, $to]) as $r) $out[(int) $r['patient_id'] . '|' . $r['visit_date']] = $r;
        return $out;
    };
    $modName = [];
    foreach ($set['modalities'] as $m) $modName[(int) $m['code']] = $m['label'];

    if ($view === 'daily') {
        $date = phr_date($_GET['date'] ?? '', $today);
        $v = $visits($date, $date);
        $ex = $exams($date, $date);
        $pp = $people(array_map(fn($r) => (int) $r['client_id'], $v));
        /* first physiotherapy visit ever? (new patient) */
        $first = [];
        if ($v) foreach ($q("SELECT client_id, MIN(`date`) AS d FROM orders WHERE service = ? AND deleted = 0 AND client_id IN (" . $inq(array_map(fn($r) => (int) $r['client_id'], $v)) . ") GROUP BY client_id", [$svc]) as $r) $first[(int) $r['client_id']] = $r['d'];
        $rows = [];
        foreach ($v as $r) {
            $pid = (int) $r['client_id']; $p = $pp[$pid] ?? []; $e = $ex[$pid . '|' . $date] ?? null;
            $mods = $e && $e['plan_modalities'] ? array_map(fn($c) => $modName[(int) $c] ?? ('#' . $c), explode(',', $e['plan_modalities'])) : [];
            $rows[] = ['patient_id' => $pid, 'name' => $p['name'] ?? ('Patient ' . $pid), 'sex' => isset($p['sex']) ? ((int) $p['sex'] === 1 ? 'M' : 'F') : '',
                       'birth' => $p['birth'] ?? null, 'tel' => $p['tel'] ?? '', 'insurance' => $p['insurance'] ?? '', 'time' => $r['t'],
                       'new' => ($first[$pid] ?? $date) === $date, 'exam' => (bool) $e,
                       'pain' => $e ? $e['pain_score'] : null, 'pain_site' => $e ? $e['pain_site'] : null,
                       'diagnosis' => $e ? $e['physio_diagnosis'] : null, 'treatments' => $mods,
                       'sessions' => $e ? $e['sessions_planned'] : null, 'next_rdv' => $e ? $e['next_rdv'] : null];
        }
        phr_out(['ok' => true, 'date' => $date, 'rows' => $rows]);
    }

    /* dashboard */
    $from = phr_date($_GET['from'] ?? '', date('Y-m-01')); $to = phr_date($_GET['to'] ?? '', $today);
    if ($from > $to) [$from, $to] = [$to, $from];
    $v = $visits($from, $to);
    $ids = array_values(array_unique(array_map(fn($r) => (int) $r['client_id'], $v)));
    $pp = $people($ids);
    $first = [];
    if ($ids) foreach (array_chunk($ids, 500) as $chunk)
        foreach ($q("SELECT client_id, MIN(`date`) AS d FROM orders WHERE service = ? AND deleted = 0 AND client_id IN (" . $inq($chunk) . ") GROUP BY client_id", [$svc]) as $r) $first[(int) $r['client_id']] = $r['d'];
    $male = 0; $female = 0; $new = 0;
    foreach ($ids as $pid) { if ((int) ($pp[$pid]['sex'] ?? 0) === 1) $male++; else $female++; if (($first[$pid] ?? '') >= $from) $new++; }
    $perDay = [];
    for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) $perDay[$d] = 0;
    foreach ($v as $r) $perDay[$r['date']] = ($perDay[$r['date']] ?? 0) + 1;
    $ex = $exams($from, $to);
    $pain = ['none' => 0, 'mild' => 0, 'moderate' => 0, 'severe' => 0]; $painSum = 0; $painN = 0;
    $func = [1 => 0, 2 => 0, 3 => 0]; $mods = []; $dx = [];
    foreach ($ex as $e) {
        if ($e['pain_score'] !== null) {
            $s = (int) $e['pain_score']; $painSum += $s; $painN++;
            $pain[$s === 0 ? 'none' : ($s <= 3 ? 'mild' : ($s <= 6 ? 'moderate' : 'severe'))]++;
        }
        if ($e['function_level'] !== null && isset($func[(int) $e['function_level']])) $func[(int) $e['function_level']]++;
        if ($e['plan_modalities']) foreach (explode(',', $e['plan_modalities']) as $c) { $n = $modName[(int) $c] ?? ('#' . $c); $mods[$n] = ($mods[$n] ?? 0) + 1; }
        $t = trim(preg_replace('/\s+/', ' ', (string) $e['physio_diagnosis']));
        if ($t !== '') { $k = mb_strtolower($t); if (!isset($dx[$k])) $dx[$k] = ['name' => $t, 'n' => 0]; $dx[$k]['n']++; }
    }
    arsort($mods);
    usort($dx, fn($a, $b) => $b['n'] <=> $a['n']);
    $fu = array_values(array_filter($appointments(date('Y-m-d', strtotime('-365 days')), date('Y-m-d', strtotime('-1 day')), true), fn($a) => $a['status'] === 'missed'));
    $due = $appointments($today, date('Y-m-d', strtotime('+7 days')), true);
    phr_out(['ok' => true, 'from' => $from, 'to' => $to,
        'visits' => count($v), 'patients' => count($ids), 'male' => $male, 'female' => $female, 'new' => $new, 'returning' => count($ids) - $new,
        'exams' => count($ex), 'pain_avg' => $painN ? round($painSum / $painN, 1) : null, 'pain' => $pain,
        'function' => ['Independent' => $func[1], 'Needs some help' => $func[2], 'Dependent' => $func[3]],
        'treatments' => $mods, 'diagnoses' => array_slice($dx, 0, 8), 'per_day' => $perDay,
        'missed' => count($fu), 'due_7' => count($due), 'due_today' => count(array_filter($due, fn($a) => $a['rdv'] === $today))]);
} catch (Throwable $e) {
    error_log('[physio reports] ' . $e->getMessage());
    phr_out(['ok' => false, 'error' => 'The physiotherapy data could not be read'], 500);
}
