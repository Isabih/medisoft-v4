<?php
/* =============================================================================
   GET /api/worklist.php[?date=YYYY-MM-DD]
   -----------------------------------------------------------------------------
   The Eye-care queue of a day: Medisoft's clientts (service 3) joined to patients, upid_patients,
   the triage readings (vital_sign) and this module's eye record (eye_visit), all read only.

   record: 'none' (no eye record yet), 'draft' (started), 'completed'.
   vision: the distance-vision answer of the worse eye ONCE assessed, with which eyes were assessed;
           null when no distance test was recorded. It is only what was recorded, never a judgement.
   installed:false when the eye_ tables are not there yet (the queue still lists, with record 'none').
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$date = date_param('date', date('Y-m-d'));
$installed = eye_tables_ready();
$pdo = db();

$st = $pdo->prepare(
    "SELECT c.client_id AS patientId, c.token, c.visits AS visitCode,
            DATE_FORMAT(c.time, '%H:%i') AS time,
            p.given_name, p.family_name, p.beneficiary, p.patient_id,
            p.age AS raw_age, p.sex AS raw_sex, p.tel AS contact,
            up.upid AS upid,
            EXISTS (SELECT 1 FROM vital_sign v WHERE v.patient_id = c.client_id AND v.date = c.date) AS triaged
     FROM clientts c
     JOIN patients p ON p.patient_id = c.client_id
     LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
     WHERE c.service_id = ? AND c.date = ? AND (c.deleted IS NULL OR c.deleted = 0)
     ORDER BY c.token, c.mouvement_id");
$st->execute([EYE_SERVICE_ID, $date]);
$queue = $st->fetchAll();

$visits = [];       // patient_id => eye_visit row
$distance = [];     // visit_id => [right, left]
if ($installed && $queue) {
    $ids = array_values(array_unique(array_map(fn($r) => (int)$r['patientId'], $queue)));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $v = $pdo->prepare("SELECT * FROM eye_visit WHERE service_id = ? AND visit_date = ? AND patient_id IN ($in)");
    $v->execute(array_merge([EYE_SERVICE_ID, $date], $ids));
    foreach ($v as $r) $visits[(int)$r['patient_id']] = $r;
    if ($visits) {
        $vids = array_map(fn($r) => (int)$r['id'], $visits);
        $in2 = implode(',', array_fill(0, count($vids), '?'));
        $a = $pdo->prepare("SELECT visit_id, right_code, left_code FROM eye_assessment WHERE item_no = ? AND visit_id IN ($in2)");
        $a->execute(array_merge([(int)EyeRules::catalogue()['distance_item']], $vids));
        foreach ($a as $r) {
            $distance[(int)$r['visit_id']] = [$r['right_code'] === null ? null : (int)$r['right_code'], $r['left_code'] === null ? null : (int)$r['left_code']];
        }
    }
}

$rows = []; $counts = ['all' => 0, 'none' => 0, 'draft' => 0, 'completed' => 0];
$seen = [];
foreach ($queue as $r) {
    $pid = (int)$r['patientId'];
    if (isset($seen[$pid])) continue;           // one row per patient per day
    $seen[$pid] = true;
    $ev = $visits[$pid] ?? null;
    $record = !$ev ? 'none' : (($ev['status'] ?? 'draft') === 'completed' ? 'completed' : 'draft');
    $vision = null;
    if ($ev && isset($distance[(int)$ev['id']])) {
        [$rc, $lc] = $distance[(int)$ev['id']];
        $worst = EyeRules::worstDistance($rc, $lc);
        if ($worst !== null) {
            $vision = ['code' => $worst, 'label' => EyeRules::distanceLabel($worst),
                       'eyes' => ($rc !== null && $lc !== null) ? 'both eyes' : ($rc !== null ? 'right eye only' : 'left eye only')];
        }
    }
    $counts['all']++; $counts[$record]++;
    $rows[] = [
        'patientId' => $pid,
        'upid'      => $r['upid'] ?: ('PID-' . $pid),
        'visitCode' => $r['visitCode'],
        'name'      => patient_name($r),
        'age'       => age_int($r['raw_age']),
        'sex'       => map_sex($r['raw_sex']),
        'token'     => (int)$r['token'],
        'time'      => $r['time'],
        'contact'   => $r['contact'],
        'triaged'   => (int)$r['triaged'] === 1,
        'record'    => $record,
        'context'   => $ev && $ev['context'] !== null ? (int)$ev['context'] : null,
        'vision'    => $vision,
    ];
}

json_ok(['date' => $date, 'installed' => $installed, 'counts' => $counts, 'rows' => $rows]);
