<?php
/**
 * Daily register for one service over a date range. Read-only.
 *
 * One row per visit, where a visit is a row of the host queue (clientts:
 * client_id + date + service_id, not deleted). That is the same key the
 * worklist and report_hmis.php use. The host's own opd_report.php and
 * OpdReportModel key the register on evaluations_old instead, which only
 * lists visits where a screening radio was clicked -- 44 % of OPD Adults
 * visits at Gisenyi (Apr-Jun 2026) never appear there. A register is a record
 * of consultations, not of clicks, so the queue is the key here.
 *
 * Every column is read from the host's own tables the way the host's pages
 * write them (ids in the comments). Nothing is written. A value that was not
 * captured is null / an empty list -- never a zero and never a placeholder.
 *
 *   GET service    queue to list (default 1, OPD Adults)
 *   GET date_from  Y-m-d
 *   GET date_to    Y-m-d (inclusive; at most 92 days)
 */

header('Content-Type: application/json; charset=utf-8');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
require_once __DIR__ . '/../../link.php';   // supplies $dbh (PDO); never hardcode the database
require_once __DIR__ . '/hz_clinical.php';

function hz_fail($msg, $code = 400)
{
    http_response_code($code);
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}

$service = isset($_GET['service']) ? (int) $_GET['service'] : 1;
$from = (string) ($_GET['date_from'] ?? '');
$to   = (string) ($_GET['date_to'] ?? '');
if ($service < 1) hz_fail('Unknown service');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) hz_fail('Dates must be Y-m-d');
if ($from > $to) hz_fail('date_from is after date_to');
$span = (int) ((strtotime($to) - strtotime($from)) / 86400);
if ($span > 92) hz_fail('Choose a period of 92 days or less');

$LIMIT = 6000;   // rows; a month of OPD Adults at a busy centre is ~2,500

/* Screening radios as the host's APIs/opd/*.php write them into evaluations_old
   (indicator_id = the radio id). One value per group per visit; the LAST row
   written wins, which is what the consultation page shows when it reloads. */
$IND = [
    'chw'       => [1 => 'Y'],
    'case'      => [2 => 'NC', 3 => 'AC'],
    'status'    => [4 => 'Nouveau', 5 => 'Ancien', 6 => 'Transfert'],      // statut d'enregistrement
    'pregnancy' => [10 => 'Enceinte', 11 => 'Non enceinte', 12 => 'N/A'],
    'sti'       => [13 => 'P', 14 => 'N', 15 => 'PF', 16 => 'PA'],
    'nutrition' => [17 => 'P', 18 => 'N', 19 => 'PF', 20 => 'PA'],
    'outcome'   => [21 => 'A', 22 => 'H', 23 => 'R', 24 => 'C', 25 => 'D'],
    'tb'        => [26 => 'Y', 27 => 'N'],
    'hiv'       => [28 => 'P', 29 => 'N', 30 => 'PF'],
    'ncd'       => [31 => 'P', 32 => 'N', 33 => 'PF', 34 => 'PA'],
    'fever'     => [35 => 'Y', 36 => 'N'],
    'eye'       => [42 => 'P', 43 => 'N', 44 => 'PF'],
    'parasito'  => [46 => 'P', 47 => 'N', 48 => 'PF'],
];
$indToGroup = [];
foreach ($IND as $g => $m) foreach ($m as $id => $lbl) $indToGroup[$id] = [$g, $lbl];

$hz_t = []; $hz_t0 = microtime(true);
$hz_lap = function ($what) use (&$hz_t, &$hz_t0) { $hz_t[$what] = round((microtime(true) - $hz_t0) * 1000); $hz_t0 = microtime(true); };

try {
    /* ---- visits ---------------------------------------------------------- */
    $q = $dbh->prepare("
        SELECT c.client_id, DATE(c.`date`) AS d, c.`time`, c.token_end,
               TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, ''))) AS name,
               p.beneficiary, p.chef, p.age AS dob, p.sex, p.insurance_id, p.insurance_code, p.disability,
               p.village AS village_id, u.upid
        FROM clientts c
        LEFT JOIN patients p      ON p.patient_id = c.client_id
        LEFT JOIN upid_patients u ON u.patient_id = c.client_id
        WHERE c.service_id = :svc
          AND DATE(c.`date`) BETWEEN :f AND :t
          AND (c.deleted IS NULL OR c.deleted = 0)
        ORDER BY c.`date` ASC, c.`time` ASC, c.client_id ASC
        LIMIT " . ($LIMIT + 1) . "
    ");
    $q->execute([':svc' => $service, ':f' => $from, ':t' => $to]);
    $visits = $q->fetchAll(PDO::FETCH_ASSOC);
        $hz_lap('visits');
    $truncated = count($visits) > $LIMIT;
    if ($truncated) array_pop($visits);

    /* a patient queued twice the same day is one visit on the register */
    $seen = [];
    $visits = array_values(array_filter($visits, function ($v) use (&$seen) {
        $k = $v['client_id'] . '|' . $v['d'];
        if (isset($seen[$k])) return false;
        $seen[$k] = 1; return true;
    }));

    $ids = [];
    foreach ($visits as $v) $ids[(int) $v['client_id']] = 1;
    $ids = array_keys($ids);

    $vit = []; $plainteIds = []; $ind = []; $dx = []; $dxs = []; $labs = []; $meds = []; $who = [];
    $insu = []; $loc = []; $plainteName = [];

    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $range = [$from, $to];

        /* vitals, ids as vitals/triage-consult.php writes them; 8 zone, 9 complaint (plaintes.id) */
        $s = $dbh->prepare("
            SELECT patient_id, DATE(`date`) AS d, vital_id, `value`, created_at
            FROM vital_sign
            WHERE patient_id IN ($in) AND DATE(`date`) BETWEEN ? AND ?
              AND vital_id IN (2, 3, 5, 8, 9, 11, 12, 20, 27, 28, 29, 30)
            ORDER BY created_at ASC
        ");
        $s->execute(array_merge($ids, $range));
        $map = [29 => 'temp', 20 => 'spo2', 27 => 'muac', 5 => 'resp', 3 => 'weight', 2 => 'height',
                30 => 'hr', 11 => 'sbp', 12 => 'dbp', 28 => 'pain'];
        while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['patient_id'] . '|' . $r['d'];
            $vid = (int) $r['vital_id'];
            if ($vid === 9) { if ($r['value'] !== null && $r['value'] !== '') { $vit[$k]['complaints'][] = (string) $r['value']; $plainteIds[(string) $r['value']] = 1; } continue; }
            if ($vid === 8) { $vit[$k]['zone'] = (string) $r['value']; continue; }
            if (!is_numeric($r['value'])) continue;
            $vit[$k][$map[$vid]] = (float) $r['value'];   // later rows that day win, as on the worklist
        }
        $hz_lap('vitals');
        if ($plainteIds) {
            $pin = implode(',', array_fill(0, count($plainteIds), '?'));
            $s = $dbh->prepare("SELECT id, plainte FROM plaintes WHERE id IN ($pin)");
            $s->execute(array_keys($plainteIds));
            while ($r = $s->fetch(PDO::FETCH_ASSOC)) $plainteName[(string) $r['id']] = trim((string) $r['plainte']);
        }

        $hz_lap('plaintes');
        /* screening radios */
        $s = $dbh->prepare("
            SELECT client_id, DATE(`date`) AS d, indicator_id, `comment`, id
            FROM evaluations_old
            WHERE client_id IN ($in) AND DATE(`date`) BETWEEN ? AND ?
            ORDER BY id ASC
        ");
        $s->execute(array_merge($ids, $range));
        while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            $g = $indToGroup[(int) $r['indicator_id']] ?? null;
            if (!$g) continue;
            $k = $r['client_id'] . '|' . $r['d'];
            $ind[$k][$g[0]] = $g[1];
            $c = trim((string) $r['comment']);
            if ($c !== '') $ind[$k][$g[0] . '_note'] = $c;
        }

        $hz_lap('screening');
        /* diagnoses (deleted rows ignored). diag_id_sec is read against the same
           diags table, as the host's HmisModel does; it is empty at Gisenyi. */
        $s = $dbh->prepare("
            SELECT dc.client_id, DATE(dc.`date`) AS d, dc.diag_id, dc.diag_id_sec, dc.`user`, dc.ref,
                   TRIM(d1.english) AS en1, TRIM(d2.english) AS en2
            FROM diag_client dc
            LEFT JOIN diags d1 ON d1.id = dc.diag_id
            LEFT JOIN diags d2 ON d2.id = dc.diag_id_sec
            WHERE dc.client_id IN ($in) AND DATE(dc.`date`) BETWEEN ? AND ?
              AND (dc.deleted IS NULL OR dc.deleted = 0)
            ORDER BY dc.id ASC
        ");
        $s->execute(array_merge($ids, $range));
        while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['client_id'] . '|' . $r['d'];
            /* no ICD code: diags has no code column at this site (the Gisenyi dump has
               one, filled with the placeholder NUM-00), so none is printed */
            if ((int) $r['diag_id'] > 0) $dx[$k][] = ['id' => (int) $r['diag_id'], 'name' => $r['en1'] ?: ('Diagnosis #' . (int) $r['diag_id'])];
            if ((int) $r['diag_id_sec'] > 0) $dxs[$k][] = ['id' => (int) $r['diag_id_sec'], 'name' => $r['en2'] ?: ('Diagnosis #' . (int) $r['diag_id_sec'])];
            if ((int) $r['user'] > 0) $who[$k][(int) $r['user']] = 1;
        }

        $hz_lap('diagnoses');
        /* laboratory: orders of type laboratoire and the result on file for each */
        $s = $dbh->prepare("
            SELECT o.client_id, DATE(o.`date`) AS d, o.item, o.`user`, a.act,
                   lr.pos_neg_result, lr.`comment`
            FROM orders o
            LEFT JOIN acts a ON a.act_id = o.item
            LEFT JOIN lab_results lr ON lr.client_id = o.client_id AND lr.exam_id = o.item
                                    AND DATE(lr.`date`) = DATE(o.`date`) AND (lr.deleted IS NULL OR lr.deleted = 0)
            WHERE o.client_id IN ($in) AND DATE(o.`date`) BETWEEN ? AND ?
              AND o.type = 'laboratoire' AND (o.deleted IS NULL OR o.deleted = 0)
            ORDER BY o.order_id ASC
        ");
        $s->execute(array_merge($ids, $range));
        while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['client_id'] . '|' . $r['d'];
            $res = null;
            if ($r['pos_neg_result'] !== null) {
                $pn = (string) $r['pos_neg_result'];
                $res = $pn === '1' ? 'Positif' : ($pn === '3' ? 'Negatif' : ($pn === '2' ? (trim((string) $r['comment']) ?: 'Résultat') : $pn));
            }
            $labs[$k][] = ['exam' => $r['act'] ?: ('Exam #' . (int) $r['item']), 'result' => $res];
            if ((int) $r['user'] > 0) $who[$k][(int) $r['user']] = 1;
        }

        $hz_lap('labs');
        /* medicines: orders of type med, with the posology when one was written.
           posologies is fetched separately: a correlated subquery per order took
           6.7 s for one day of 32 visits on the live site. */
        $poso = [];
        try {
            $s = $dbh->prepare("
                SELECT client_id, DATE(`date`) AS d, item, posologie
                FROM posologies
                WHERE client_id IN ($in) AND DATE(`date`) BETWEEN ? AND ?
                  AND (deleted IS NULL OR deleted = 0)
                ORDER BY id ASC
            ");
            $s->execute(array_merge($ids, $range));
            while ($r = $s->fetch(PDO::FETCH_ASSOC)) $poso[$r['client_id'] . '|' . $r['d'] . '|' . $r['item']] = trim((string) $r['posologie']);   // last written wins
        } catch (Throwable $e) { /* posology is optional */ }
        $s = $dbh->prepare("
            SELECT o.client_id, DATE(o.`date`) AS d, o.item, o.quantity, o.`user`, p.description
            FROM orders o
            LEFT JOIN products p ON p.prod_id = o.item
            WHERE o.client_id IN ($in) AND DATE(o.`date`) BETWEEN ? AND ?
              AND o.type = 'med' AND (o.deleted IS NULL OR o.deleted = 0)
            ORDER BY o.order_id ASC
        ");
        $s->execute(array_merge($ids, $range));
        while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['client_id'] . '|' . $r['d'];
            $pk = $k . '|' . $r['item'];
            $meds[$k][] = ['description' => $r['description'] ?: ('Product #' . (int) $r['item']),
                           'quantity' => is_numeric($r['quantity']) ? (float) $r['quantity'] : null,
                           'posologie' => isset($poso[$pk]) && $poso[$pk] !== '' ? $poso[$pk] : null];
            if ((int) $r['user'] > 0) $who[$k][(int) $r['user']] = 1;
        }

        $hz_lap('medicines');
        /* who: users named on the diagnosis and orders */
        $uids = [];
        foreach ($who as $k => $m) foreach ($m as $uid => $_) $uids[$uid] = 1;
        $uname = [];
        if ($uids) {
            $uin = implode(',', array_fill(0, count($uids), '?'));
            $s = $dbh->prepare("SELECT id, fullname FROM users WHERE id IN ($uin)");
            $s->execute(array_keys($uids));
            while ($r = $s->fetch(PDO::FETCH_ASSOC)) $uname[(int) $r['id']] = trim((string) $r['fullname']);
        }

        $hz_lap('users');
        /* residence */
        $vids = [];
        foreach ($visits as $v) if ((int) $v['village_id'] > 0) $vids[(int) $v['village_id']] = 1;
        if ($vids) {
            try {
                $vin = implode(',', array_fill(0, count($vids), '?'));
                $s = $dbh->prepare("
                    SELECT v.village_id, d.district, s.sector, c.cell, v.village
                    FROM villages v
                    LEFT JOIN cells_client c     ON c.cell_id = v.cell_id
                    LEFT JOIN sectors_client s   ON s.sector_id = c.sector_id
                    LEFT JOIN districts_client d ON d.district_id = s.district_id
                    WHERE v.village_id IN ($vin)
                ");
                $s->execute(array_keys($vids));
                while ($r = $s->fetch(PDO::FETCH_ASSOC)) $loc[(int) $r['village_id']] = $r;
            } catch (Throwable $e) { /* residence is optional */ }
        }
    }

        $hz_lap('residence');
    try {
        $iq = $dbh->query("
            SELECT ip.id, COALESCE(i.insurance, i2.insurance) AS scheme
            FROM insurance_patients ip
            LEFT JOIN insurances i  ON i.id = ip.insu_id
            LEFT JOIN insurances i2 ON i2.id = ip.id
        ");
        while ($r = $iq->fetch(PDO::FETCH_ASSOC)) $insu[(int) $r['id']] = $r['scheme'];
    } catch (Throwable $e) { /* scheme is cosmetic */ }

        $hz_lap('insurance');
    /* ---- rows ------------------------------------------------------------ */
    $ZONE = ['1' => 'Zone', '2' => 'Hors zone', '3' => 'Hors district'];
    $out = [];
    $daySerial = []; $monthSerial = [];
    $counts = ['visits' => 0, 'patients' => 0, 'emergency' => 0, 'priority' => 0, 'triaged' => 0,
               'nc' => 0, 'ac' => 0, 'case_unset' => 0, 'diagnosed' => 0, 'labs' => 0, 'meds' => 0,
               'closed' => 0, 'referred' => 0, 'admitted' => 0, 'died' => 0, 'outcome_unset' => 0,
               'no_age' => 0, 'groups' => ['Adult' => 0, 'Child' => 0, 'Under5' => 0, 'Unknown' => 0]];
    $pts = [];
    foreach ($visits as $v) {
        $cid = (int) $v['client_id']; $d = $v['d']; $k = $cid . '|' . $d;
        $daySerial[$d] = ($daySerial[$d] ?? 0) + 1;
        $mo = substr($d, 0, 7); $monthSerial[$mo] = ($monthSerial[$mo] ?? 0) + 1;

        $name = trim((string) $v['name']);
        if ($name === '') $name = trim((string) $v['beneficiary']);
        if ($name === '') $name = 'Patient #' . $cid;

        $vv = $vit[$k] ?? [];
        $vitals = ['temp' => $vv['temp'] ?? null, 'spo2' => $vv['spo2'] ?? null, 'muac' => $vv['muac'] ?? null,
                   'resp' => $vv['resp'] ?? null, 'weight' => $vv['weight'] ?? null, 'height' => $vv['height'] ?? null,
                   'hr' => $vv['hr'] ?? null, 'sbp' => $vv['sbp'] ?? null, 'dbp' => $vv['dbp'] ?? null, 'pain' => $vv['pain'] ?? null];
        $triaged = false;
        foreach ($vitals as $x) if ($x !== null) { $triaged = true; break; }
        list($flags, $rules) = $triaged ? hz_triage_flags($vitals, $v['dob'], $d, $service) : [[], null];
        $severity = null;
        foreach ($flags as $fl) {
            if ($fl[1] === 'emergency') { $severity = 'emergency'; break; }
            if ($fl[1] === 'priority')  $severity = 'priority';
        }

        $complaints = [];
        foreach ($vv['complaints'] ?? [] as $pid) $complaints[] = $plainteName[$pid] ?? ('Plainte #' . $pid);
        $complaints = array_values(array_unique($complaints));

        $ii = $ind[$k] ?? [];
        $group = hz_queue_group($v['dob'], $d, $service);
        $band = hz_register_band($v['dob'], $d);
        $L = $loc[(int) $v['village_id']] ?? null;
        $tEnd = hz_real_datetime($v['token_end']);
        $tTime = hz_real_datetime($v['time']);

        $names = [];
        foreach ($who[$k] ?? [] as $uid => $_) $names[] = $uname[$uid] ?? ('User #' . $uid);

        $row = [
            'date'      => $d,
            'day_no'    => $daySerial[$d],
            'month_no'  => $monthSerial[$mo],
            'client_id' => $cid,
            'name'      => $name,
            'upid'      => $v['upid'] ?: null,
            'chef'      => trim((string) $v['chef']) ?: null,
            'sex'       => ((int) $v['sex'] === 1 ? 'M' : ((int) $v['sex'] === 2 ? 'F' : null)),
            'dob'       => hz_parse_dob($v['dob']),
            'age_days'  => hz_age_days($v['dob'], $d),
            'age_years' => hz_age_years($v['dob'], $d),
            'band'      => $band ? $band[0] : null,
            'band_label'=> $band ? $band[1] : null,
            'group'     => $group,
            'disability'=> (int) $v['disability'] === 1,
            'insurance' => $insu[(int) $v['insurance_id']] ?? null,
            'insurance_code' => trim((string) $v['insurance_code']) ?: null,
            'residence' => $L ? ['district' => $L['district'], 'sector' => $L['sector'], 'cell' => $L['cell'], 'village' => $L['village']] : null,
            'arrived'   => $tTime ? substr($tTime, 11, 5) : null,
            'zone'      => isset($vv['zone']) ? ($ZONE[$vv['zone']] ?? $vv['zone']) : null,
            'chw'       => isset($ii['chw']),
            'case'      => $ii['case'] ?? null,
            'status'    => $ii['status'] ?? null,
            'pregnancy' => $ii['pregnancy'] ?? null,
            'screening' => ['fever' => $ii['fever'] ?? null, 'tb' => $ii['tb'] ?? null, 'hiv' => $ii['hiv'] ?? null,
                            'eye' => $ii['eye'] ?? null, 'sti' => $ii['sti'] ?? null, 'nutrition' => $ii['nutrition'] ?? null,
                            'ncd' => $ii['ncd'] ?? null, 'parasito' => $ii['parasito'] ?? null,
                            'notes' => array_filter(['sti' => $ii['sti_note'] ?? null, 'ncd' => $ii['ncd_note'] ?? null, 'parasito' => $ii['parasito_note'] ?? null])],
            'triaged'   => $triaged,
            'vitals'    => $vitals,
            'rules'     => $rules,
            'severity'  => $severity,
            'flags'     => array_map(function ($f) { return ['kind' => $f[0], 'level' => $f[1], 'text' => $f[2]]; }, $flags),
            'complaints'=> $complaints,
            'diagnosis' => $dx[$k] ?? [],
            'diagnosis_sec' => $dxs[$k] ?? [],
            'labs'      => $labs[$k] ?? [],
            'medicines' => $meds[$k] ?? [],
            'outcome'   => $ii['outcome'] ?? null,
            'closed'    => $tEnd !== null,
            'closed_at' => $tEnd,
            'seen_by'   => $names,
        ];
        $out[] = $row;

        $counts['visits']++; $pts[$cid] = 1;
        if ($severity === 'emergency') $counts['emergency']++; elseif ($severity === 'priority') $counts['priority']++;
        if ($triaged) $counts['triaged']++;
        if ($row['case'] === 'NC') $counts['nc']++; elseif ($row['case'] === 'AC') $counts['ac']++; else $counts['case_unset']++;
        if ($row['diagnosis']) $counts['diagnosed']++;
        if ($row['labs']) $counts['labs']++;
        if ($row['medicines']) $counts['meds']++;
        if ($row['closed']) $counts['closed']++;
        if ($row['outcome'] === 'R') $counts['referred']++; elseif ($row['outcome'] === 'H') $counts['admitted']++; elseif ($row['outcome'] === 'D') $counts['died']++;
        if ($row['outcome'] === null) $counts['outcome_unset']++;
        if ($row['age_days'] === null) $counts['no_age']++;
        $g = isset($counts['groups'][$group]) ? $group : 'Unknown';
        $counts['groups'][$g]++;
    }
    $counts['patients'] = count($pts);

    echo json_encode(['status' => 'success', 'service' => $service, 'date_from' => $from, 'date_to' => $to,
                      'rows' => $out, 'counts' => $counts, 'truncated' => $truncated,
                      'timing_ms' => (($_GET['debug'] ?? '') === '1') ? $hz_t : null], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    /* the detail is only shown to a logged-in user who asks for it (?debug=1) */
    echo json_encode(['status' => 'error', 'message' => 'Register failed',
                      'detail' => (($_GET['debug'] ?? '') === '1') ? $e->getMessage() : null]);
}
