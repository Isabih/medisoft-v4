<?php
// Worklist API. Read-only: queue, vitals flags, lab state and counts for one service on one date.

header('Content-Type: application/json');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
session_write_close();
require_once __DIR__ . '/../../link.php';       // supplies $dbh (PDO); never hardcode the database
require_once __DIR__ . '/hz_clinical.php';      // age bands, triage thresholds, zero-date helper

$service = isset($_GET['service']) ? (int) $_GET['service'] : 7;
$adultQ  = hz_is_adult_service($service);   // OPD Adults and the six services that share its page
$date    = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Bad date']);
    exit;
}

try {
    /* ---- the queue itself ---------------------------------------------- */
    $q = $dbh->prepare("
        SELECT c.client_id, c.token, c.time, c.token_start, c.token_end,
               TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, ''))) AS name,
               p.beneficiary, p.age AS dob, p.sex, p.tel, p.insurance_id, p.nida, p.insurance_code,
               u.upid
        FROM clientts c
        LEFT JOIN patients p      ON p.patient_id = c.client_id
        LEFT JOIN upid_patients u ON u.patient_id = c.client_id
        WHERE c.service_id = :svc
          AND c.`date` = :d
        ORDER BY c.token IS NULL, c.token ASC, c.`time` ASC
    ");
    $q->execute([':svc' => $service, ':d' => $date]);
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);

    $ids = [];
    foreach ($rows as $r) $ids[] = (int) $r['client_id'];
    $ids = array_values(array_unique($ids));

    $vitals = [];   // client_id => latest value that day, per vital
    $firstVital = [];  // client_id => earliest triage timestamp that day
    $labs   = [];   // client_id => ['n' => ordered, 'results' => back, 'awaiting' => still out]
    $insu   = [];   // insurance_id => scheme label

    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));

        $vs = $dbh->prepare("
            SELECT patient_id, vital_id, `value`, created_at
            FROM vital_sign
            WHERE patient_id IN ($in) AND `date` = ? AND vital_id IN (2, 3, 5, 11, 12, 20, 27, 28, 29, 30)
            ORDER BY created_at ASC
        ");
        $vs->execute(array_merge($ids, [$date]));
        /* ids as the host triage form writes them (vitals/triage-consult.php data-vital-id).
           30 = heart rate and 28 = pain have no row in the host's `vital` lookup table,
           which stops at 29 -- the form is the only place that names them. */
        $map = [29 => 'temp', 20 => 'spo2', 27 => 'muac', 5 => 'resp', 3 => 'weight', 2 => 'height',
                30 => 'hr', 11 => 'sbp', 12 => 'dbp', 28 => 'pain'];
        while ($r = $vs->fetch(PDO::FETCH_ASSOC)) {
            $cid = (int) $r['patient_id'];
            if (!isset($vitals[$cid])) $vitals[$cid] = ['temp' => null, 'spo2' => null, 'muac' => null,
                                                        'resp' => null, 'weight' => null, 'height' => null,
                                                        'hr' => null, 'sbp' => null, 'dbp' => null, 'pain' => null, 'n' => 0];
            $k = $map[(int) $r['vital_id']] ?? null;
            $cat = (string) $r['created_at'];
            if ($cat > '1970-01-01' && (!isset($firstVital[$cid]) || $cat < $firstVital[$cid])) $firstVital[$cid] = $cat;
            if ($k === null || !is_numeric($r['value'])) continue;
            if ($vitals[$cid][$k] === null) $vitals[$cid]['n']++;
            $vitals[$cid][$k] = (float) $r['value'];   // later rows that day win
        }

        try {
            $lq = $dbh->prepare("
                SELECT o.client_id, COUNT(*) AS n,
                       SUM(CASE WHEN o.done = 0 AND o.discharge = 0 THEN 1 ELSE 0 END) AS pending
                FROM orders o
                WHERE o.client_id IN ($in) AND o.`date` = ? AND o.type = 'laboratoire' AND o.deleted = 0
                GROUP BY o.client_id
            ");
            $lq->execute(array_merge($ids, [$date]));
            while ($r = $lq->fetch(PDO::FETCH_ASSOC)) {
                $labs[(int) $r['client_id']] = [
                    'n' => (int) $r['n'], 'results' => 0, 'awaiting' => (int) $r['n'],
                    'pending_flag' => (int) $r['pending'],
                ];
            }

            /* How many of those exams actually have a result on file. lab_results is the
               canonical results table and the host's own lab_results_count.php counts from
               it too; orders.done / orders.discharge are not written anywhere we could find. */
            $rq = $dbh->prepare("
                SELECT o.client_id, COUNT(DISTINCT o.item) AS resulted
                FROM orders o
                INNER JOIN lab_results lr
                        ON lr.client_id = o.client_id
                       AND lr.exam_id   = o.item
                       AND DATE(lr.`date`) = DATE(o.`date`)
                WHERE o.client_id IN ($in) AND o.`date` = ? AND o.type = 'laboratoire' AND o.deleted = 0
                GROUP BY o.client_id
            ");
            $rq->execute(array_merge($ids, [$date]));
            while ($r = $rq->fetch(PDO::FETCH_ASSOC)) {
                $cidr = (int) $r['client_id'];
                if (!isset($labs[$cidr])) continue;
                $labs[$cidr]['results']  = (int) $r['resulted'];
                $labs[$cidr]['awaiting'] = max(0, $labs[$cidr]['n'] - (int) $r['resulted']);
            }
        } catch (Throwable $e) { /* lab counts are optional; rows show a dash */ }
    }

    try {
        $iq = $dbh->query("
            SELECT ip.id, COALESCE(i.insurance, i2.insurance) AS scheme
            FROM insurance_patients ip
            LEFT JOIN insurances i  ON i.id = ip.insu_id
            LEFT JOIN insurances i2 ON i2.id = ip.id
        ");
        while ($r = $iq->fetch(PDO::FETCH_ASSOC)) $insu[(int) $r['id']] = $r['scheme'];
    } catch (Throwable $e) { /* scheme is cosmetic */ }

    /* ---- shape each row ------------------------------------------------- */
    $out = [];
    $counts = ['total' => 0, 'urgent' => 0, 'emergency' => 0, 'priority' => 0,
               'untriaged' => 0, 'labs_pending' => 0, 'labs_any' => 0, 'labs_results' => 0, 'completed' => 0];
    
    /* The age chips. PCIME shows the three IMCI forms; the adult queues show which
       triage limits apply instead (12 and over / 5-11), plus under-5s, who belong
       in PCIME and are shown rather than hidden. */
    $groups = (hz_is_anc_service($service) || hz_is_maternity_service($service)) ? ['Age18to35' => 0, 'Under18' => 0, 'Over35' => 0]
            : ($adultQ ? ['Adult' => 0, 'Child' => 0, 'Under5' => 0]
                      : ['White' => 0, 'Red' => 0, 'Yellow' => 0]);

    /* First in, first served. A child joins the PCIME queue either at reception
       (clientts.time) or at triage (first vital_sign row that day); the number comes
       from whichever happened first. Returning from the laboratory does not renumber
       anyone: they were already in the queue, and neither orders nor lab_results
       carries a time of day to renumber from. */
    $arrival = [];
    foreach ($rows as $i => $r) {
        $cid = (int) $r['client_id'];
        $rec = hz_real_datetime($r['time']) ?? '';   // '' when the column holds a zero date
        $tri = $firstVital[$cid] ?? '';
        $at  = ($rec !== '' && $tri !== '') ? min($rec, $tri) : ($rec !== '' ? $rec : $tri);
        $arrival[$i] = [
            'at'   => $at,
            'from' => ($at === '' ? null : ($at === $rec ? 'reception' : 'triage')),
            'tok'  => $r['token'] === null ? PHP_INT_MAX : (int) $r['token'],
            'i'    => $i,
        ];
    }
    $orderIdx = $arrival;
    usort($orderIdx, function ($a, $b) {
        if (($a['at'] === '') !== ($b['at'] === '')) return $a['at'] === '' ? 1 : -1;   // no time at all goes last
        if ($a['at'] !== $b['at']) return strcmp($a['at'], $b['at']);
        if ($a['tok'] !== $b['tok']) return $a['tok'] - $b['tok'];
        return $a['i'] - $b['i'];
    });
    $queueOf = [];
    foreach ($orderIdx as $pos => $row) $queueOf[$row['i']] = $pos + 1;

    foreach ($rows as $i => $r) {
        $queue = $queueOf[$i];
        $cid = (int) $r['client_id'];

        $days = hz_age_days($r['dob'], $date);
        $group = hz_queue_group($r['dob'], $date, $service);   // PCIME: the host's own form rule, so the chip matches the form that opens

        $v = $vitals[$cid] ?? null;
        $triaged = $v !== null && $v['n'] > 0;
        /* IMCI under 5, IITT from 5 up -- chosen by age inside hz_triage_flags() */
        list($flags, $rules) = $triaged ? hz_triage_flags($v, $r['dob'], $date, $service) : [[], null];
        $lab = $labs[$cid] ?? null;

        /* these three columns can hold MySQL's zero datetime, which is a
           truthy string in PHP -- clean them once here rather than at each use */
        $tTime  = hz_real_datetime($r['time']);
        $tStart = hz_real_datetime($r['token_start']);
        $tEnd   = hz_real_datetime($r['token_end']);
        $done   = $tEnd !== null;

        $name = trim((string) $r['beneficiary']);
        if ($name === '') $name = trim((string) $r['name']);
        if ($name === '') $name = 'Patient #' . $cid;

        $severity = null;
        foreach ($flags as $fl) {
            if ($fl[1] === 'emergency') { $severity = 'emergency'; break; }
            if ($fl[1] === 'priority')  $severity = 'priority';
        }

        if (!isset($groups[$group])) $groups[$group] = 0;
        $groups[$group]++;

        $counts['total']++;
        if ($flags) $counts['urgent']++;
        if ($severity === 'emergency') $counts['emergency']++;
        elseif ($severity === 'priority') $counts['priority']++;
        if (!$triaged) $counts['untriaged']++;
        if ($lab) {
            $counts['labs_any']++;
            if ($lab['results']  > 0) $counts['labs_results']++;
            if ($lab['awaiting'] > 0) $counts['labs_pending']++;
        }
        if ($done) $counts['completed']++;

        $out[] = [
            'client_id' => $cid,
            'queue'       => $queue,
            'queue_from'  => $arrival[$i]['from'],
            'arrived_from'=> $arrival[$i]['at'] ?: null,
            'token'     => $r['token'] === null ? null : (int) $r['token'],
            'time'      => $tTime !== null ? substr($tTime, 11, 5) : null,
            'arrived_at' => $tTime ?? $tStart,
            'done_at'    => $tEnd,
            'name'      => $name,
            'registered_name' => trim((string) $r['name']),
            'beneficiary' => trim((string) $r['beneficiary']),
            'upid'      => (preg_match('/fetching|pending|generating/i', (string) $r['upid']) ? null : ($r['upid'] ?: null)),   // 6 Oct: the host's 'Fetching...' placeholder is not a UPID
            'tel'       => $r['tel'] ?: null,
            'sex'       => ((int) $r['sex'] === 1 ? 'M' : ((int) $r['sex'] === 2 ? 'F' : null)),
            'age_days'  => $days,
            'age_years' => hz_age_years($r['dob'], $date),   // 10 Dec 2026: whole years, for the PCIME age rule (Open care)
            'group'     => $group,
            'insurance' => $insu[(int) $r['insurance_id']] ?? null,
            'insurance_nida' => trim((string) ($r['nida'] ?? '')),
            'insurance_code' => trim((string) ($r['insurance_code'] ?? '')),
            'triaged'   => $triaged,
            'vitals'    => $triaged ? ['temp' => $v['temp'], 'spo2' => $v['spo2'], 'muac' => $v['muac'],
                                       'resp' => $v['resp'], 'weight' => $v['weight'], 'height' => $v['height'],
                                       'hr' => $v['hr'], 'sbp' => $v['sbp'], 'dbp' => $v['dbp'], 'pain' => $v['pain']] : null,
            'rules'     => $rules,             // imci | iitt-child | iitt-adult | unknown-age | null (untriaged)
            'severity'  => $severity,          // emergency | priority | null
            'flags'     => array_map(function ($f) { return ['kind' => $f[0], 'level' => $f[1], 'text' => $f[2]]; }, $flags),
            'labs'      => $lab,          // null = none ordered; the page prints a dash, not a 0
            'completed' => $done,
        ];
    }

    /* days that actually have patients, so an empty date can offer a way out */
    $recent = [];
    try {
        $rq = $dbh->prepare("
            SELECT DATE(`date`) AS d, COUNT(*) AS n
            FROM clientts
            WHERE service_id = :svc AND `date` > '1970-01-01'
            GROUP BY DATE(`date`) ORDER BY d DESC LIMIT 10
        ");
        $rq->execute([':svc' => $service]);
        $recent = $rq->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { /* optional */ }

    $counts['groups'] = $groups;
    echo json_encode(['status' => 'success', 'date' => $date, 'service' => $service,
                      'rows' => $out, 'counts' => $counts, 'recent_days' => $recent]);
} catch (Throwable $e) {
    error_log('Medisoft worklist API: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Query failed']);
}
