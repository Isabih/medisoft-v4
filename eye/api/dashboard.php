<?php
/* =============================================================================
   GET /api/dashboard.php?month=YYYY-MM
   -----------------------------------------------------------------------------
   Live numbers for the Eye-care dashboard: month KPIs, the distance-vision picture, the commonest complaints, what
   clients were prescribed to, six-month trends and the care priorities. READ ONLY (the appointment rollover aside).

   Everything is counted from what was RECORDED: clientts (service 3) for who was seen, eye_visit / eye_complaint /
   eye_assessment for the eye record, eye_appointment for the book. Anything the module does not record - stock,
   counselling, referrals - is not on this page, and a number that cannot be known is null (shown as a dash),
   never a zero. No result is called normal or abnormal and no referral is derived (requirements D1).
   ============================================================================= */
require __DIR__ . '/config.php';
require_once __DIR__ . '/../lib/EyeAppointmentModel.php';
require_method('GET');

$pdo   = db();
$today = date('Y-m-d');
$month = month_param();
$start = $month . '-01';
$end   = date('Y-m-t', strtotime($start));
$eyeOk = eye_tables_ready();
$apOk  = eye_appointments_ready();
if ($apOk) (new EyeAppointmentModel($pdo))->rollover($today);

$one = function (string $sql, array $args = []) use ($pdo): int {
    $st = $pdo->prepare($sql); $st->execute($args); return (int)$st->fetchColumn();
};
$live = "(deleted IS NULL OR deleted = 0)";

/* who was seen: Eye-care queue rows (one per client per day) */
$visitsIn = fn(string $a, string $b) => $one("SELECT COUNT(*) FROM (SELECT DISTINCT client_id, `date` FROM clientts WHERE service_id = ? AND $live AND `date` BETWEEN ? AND ?) x", [EYE_SERVICE_ID, $a, $b]);
$newIn    = fn(string $a, string $b) => $one("SELECT COUNT(*) FROM (SELECT client_id FROM clientts WHERE service_id = ? AND $live GROUP BY client_id HAVING MIN(`date`) BETWEEN ? AND ?) x", [EYE_SERVICE_ID, $a, $b]);

$clientsSeen = $one("SELECT COUNT(DISTINCT client_id) FROM clientts WHERE service_id = ? AND $live AND `date` BETWEEN ? AND ?", [EYE_SERVICE_ID, $start, $end]);
$visits      = $visitsIn($start, $end);
$newClients  = $newIn($start, $end);
$totalClients = $one("SELECT COUNT(DISTINCT client_id) FROM clientts WHERE service_id = ? AND $live", [EYE_SERVICE_ID]);

/* the eye record of the month */
$records = null; $distance = null; $complaints = null; $prescribed = null;
if ($eyeOk) {
    $r = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'completed'), 0) AS completed,
                               COALESCE(SUM(context = 1), 0) AS campaign, COALESCE(SUM(context = 2), 0) AS regular
                        FROM eye_visit WHERE service_id = ? AND visit_date BETWEEN ? AND ?");
    $r->execute([EYE_SERVICE_ID, $start, $end]);
    $row = array_map('intval', $r->fetch());
    $records = ['total' => $row['total'], 'completed' => $row['completed'], 'inProgress' => $row['total'] - $row['completed'],
                'campaign' => $row['campaign'], 'regular' => $row['regular']];

    /* distance vision of the worse eye, per record that has the item answered */
    $cat = EyeRules::catalogue();
    $item = EyeRules::item((int)$cat['distance_item']);
    $byCode = [];
    foreach ($item['options'] as $o) $byCode[(int)$o['code']] = ['code' => (int)$o['code'], 'label' => $o['short'], 'full' => $o['label'], 'count' => 0];
    $st = $pdo->prepare("SELECT a.right_code, a.left_code FROM eye_assessment a JOIN eye_visit v ON v.id = a.visit_id
                         WHERE a.item_no = ? AND v.service_id = ? AND v.visit_date BETWEEN ? AND ?");
    $st->execute([(int)$cat['distance_item'], EYE_SERVICE_ID, $start, $end]);
    $assessed = 0;
    foreach ($st as $a) {
        $w = EyeRules::worstDistance($a['right_code'] === null ? null : (int)$a['right_code'], $a['left_code'] === null ? null : (int)$a['left_code']);
        if ($w !== null && isset($byCode[$w])) { $byCode[$w]['count']++; $assessed++; }
    }
    $distance = ['items' => array_values($byCode), 'assessed' => $assessed, 'records' => $records['total']];

    /* commonest presenting complaints (records that ticked it) */
    $labels = [];
    foreach ($cat['symptom_groups'] as $g) foreach ($g['symptoms'] as $s) $labels[(int)$s['code']] = $s['label'];
    $st = $pdo->prepare("SELECT c.symptom_code AS code, COUNT(DISTINCT c.visit_id) AS n FROM eye_complaint c JOIN eye_visit v ON v.id = c.visit_id
                         WHERE v.service_id = ? AND v.visit_date BETWEEN ? AND ? GROUP BY c.symptom_code ORDER BY n DESC, c.symptom_code LIMIT 6");
    $st->execute([EYE_SERVICE_ID, $start, $end]);
    $top = [];
    foreach ($st as $c) $top[] = ['code' => (int)$c['code'], 'label' => $labels[(int)$c['code']] ?? ('Code ' . $c['code']), 'count' => (int)$c['n']];
    $withComplaint = $one("SELECT COUNT(DISTINCT c.visit_id) FROM eye_complaint c JOIN eye_visit v ON v.id = c.visit_id WHERE v.service_id = ? AND v.visit_date BETWEEN ? AND ?", [EYE_SERVICE_ID, $start, $end]);
    $complaints = ['top' => $top, 'recordsWithComplaint' => $withComplaint, 'records' => $records['total']];

    /* patient prescribed to (eyewear / pharmacotherapy / both) */
    $mix = [];
    foreach ($cat['treatment_types'] as $t) $mix[(int)$t['code']] = ['code' => (int)$t['code'], 'label' => $t['label'], 'count' => 0];
    $st = $pdo->prepare("SELECT treatment_type AS t, COUNT(*) AS n FROM eye_visit WHERE service_id = ? AND visit_date BETWEEN ? AND ? AND treatment_type IS NOT NULL GROUP BY treatment_type");
    $st->execute([EYE_SERVICE_ID, $start, $end]);
    $chosen = 0;
    foreach ($st as $t) if (isset($mix[(int)$t['t']])) { $mix[(int)$t['t']]['count'] = (int)$t['n']; $chosen += (int)$t['n']; }
    $prescribed = ['items' => array_values($mix), 'chosen' => $chosen, 'records' => $records['total']];
}

/* six-month trends, oldest first, ending on the requested month */
$labels6 = []; $trendNew = []; $trendVisits = [];
for ($i = 5; $i >= 0; $i--) {
    $a = date('Y-m-01', strtotime("$start -$i months"));
    $b = date('Y-m-t', strtotime($a));
    $labels6[]     = date('M', strtotime($a));
    $trendNew[]    = $newIn($a, $b);
    $trendVisits[] = $visitsIn($a, $b);
}

/* the appointment book of the month (by appointment date) */
$appointments = null;
if ($apOk) {
    $st = $pdo->prepare("SELECT status, COUNT(*) AS n FROM eye_appointment WHERE appt_date BETWEEN ? AND ? GROUP BY status");
    $st->execute([$start, $end]);
    $by = ['scheduled' => 0, 'attended' => 0, 'missed' => 0, 'cancelled' => 0];
    foreach ($st as $r) $by[$r['status']] = (int)$r['n'];
    $appointments = $by + ['dueBy' => min($end, $today)];
}

/* care priorities: real counts, each says what to open */
$in7 = date('Y-m-d', strtotime('+6 days'));
$priorities = [];
if ($apOk) {
    $priorities[] = ['key' => 'appt_week', 'count' => $one("SELECT COUNT(*) FROM eye_appointment WHERE status = 'scheduled' AND appt_date BETWEEN ? AND ?", [$today, $in7]),
                     'label' => 'clients have an Eye-care appointment in the next 7 days', 'goto' => 'appointments'];
    $priorities[] = ['key' => 'appt_overdue', 'count' => $one("SELECT COUNT(*) FROM eye_appointment WHERE status = 'missed'"),
                     'label' => 'appointments were missed and are still open', 'goto' => 'list:overdue'];
}
if ($eyeOk) {
    $priorities[] = ['key' => 'drafts', 'count' => $one("SELECT COUNT(*) FROM eye_visit WHERE service_id = ? AND status <> 'completed' AND visit_date < ?", [EYE_SERVICE_ID, $today]),
                     'label' => 'eye records from earlier days were started and never completed', 'goto' => 'register'];
    $priorities[] = ['key' => 'queue_open', 'count' => $one(
        "SELECT COUNT(*) FROM (SELECT DISTINCT c.client_id FROM clientts c WHERE c.service_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)
            AND NOT EXISTS (SELECT 1 FROM eye_visit v WHERE v.patient_id = c.client_id AND v.visit_date = c.`date` AND v.service_id = c.service_id AND v.status = 'completed')) x",
        [EYE_SERVICE_ID, $today]),
        'label' => 'clients in today\'s Eye-care queue have no completed eye record yet', 'goto' => 'worklist'];
}

json_ok([
    'month'         => $month,
    'installed'     => $eyeOk,
    'appointmentsInstalled' => $apOk,
    'clientsSeen'   => $clientsSeen,
    'visits'        => $visits,
    'newClients'    => $newClients,
    'totalClients'  => $totalClients,
    'records'       => $records,
    'distance'      => $distance,
    'complaints'    => $complaints,
    'prescribed'    => $prescribed,
    'appointments'  => $appointments,
    'priorities'    => $priorities,
    'monthLabels'   => $labels6,
    'trendNew'      => $trendNew,
    'trendVisits'   => $trendVisits,
]);
