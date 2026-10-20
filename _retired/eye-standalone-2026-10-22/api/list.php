<?php
/* =============================================================================
   GET /api/list.php  - the Eye-care List: every client seen in Eye-care (any date), with paging on the server
   -----------------------------------------------------------------------------
   Params: q (name, UPID, phone, national id), filter, sort, dir, page, size
     filter  all | month (seen this month) | new (first Eye-care visit this month) | booked (has a next appointment)
             | overdue (a missed appointment) | campaign (was seen in a campaign)
     sort    name | lastVisit | firstVisit | visits | nextAppt          dir asc|desc          size 10 | 25 | 50
   Answer: { cards: {total, month, new, booked, overdue, campaign}, total, page, size, rows: [...], installed, appointments }
   The cards describe the WHOLE list, whatever the filter or the search says. READ ONLY apart from the appointment
   rollover (scheduled bookings past their date become missed), which every appointment read performs.
   A client is "in the list" once there is a live Eye-care queue row (clientts, service 3) on any date.
   ============================================================================= */
require __DIR__ . '/config.php';
require_once __DIR__ . '/../lib/EyeAppointmentModel.php';
require_method('GET');

$pdo   = db();
$today = date('Y-m-d');
$ms    = date('Y-m-01');
$me    = date('Y-m-t');
$eyeOk = eye_tables_ready();
$apOk  = eye_appointments_ready();
if ($apOk) (new EyeAppointmentModel($pdo))->rollover($today);

$filter = (string)($_GET['filter'] ?? 'all');
if (!in_array($filter, ['all', 'month', 'new', 'booked', 'overdue', 'campaign'], true)) json_error('Unknown filter');
$sortMap = ['name' => "p.given_name, p.family_name", 'lastVisit' => 'c.last_visit', 'firstVisit' => 'c.first_visit', 'visits' => 'c.visits', 'nextAppt' => '(ap.next_appt IS NULL), ap.next_appt'];
$sort = (string)($_GET['sort'] ?? 'lastVisit');
if (!isset($sortMap[$sort])) json_error('Unknown sort');
$dir  = strtolower((string)($_GET['dir'] ?? ($sort === 'name' || $sort === 'nextAppt' ? 'asc' : 'desc'))) === 'asc' ? 'ASC' : 'DESC';
$size = (int)($_GET['size'] ?? 10);
if (!in_array($size, [10, 25, 50], true)) $size = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

/* one row per client: the Eye-care queue history, the open bookings and the eye records */
$from =
    "FROM (SELECT client_id, COUNT(DISTINCT `date`) AS visits, MIN(`date`) AS first_visit, MAX(`date`) AS last_visit,
                  SUM(`date` BETWEEN ? AND ?) AS month_visits
           FROM clientts WHERE service_id = ? AND (deleted IS NULL OR deleted = 0) GROUP BY client_id) c
     JOIN patients p ON p.patient_id = c.client_id "
  . ($apOk
      ? "LEFT JOIN (SELECT patient_id,
                           MIN(CASE WHEN status = 'scheduled' THEN appt_date END) AS next_appt,
                           MIN(CASE WHEN status = 'missed' THEN appt_date END)    AS overdue_since
                    FROM eye_appointment WHERE status IN ('scheduled','missed') GROUP BY patient_id) ap ON ap.patient_id = c.client_id "
      : "LEFT JOIN (SELECT NULL AS patient_id, NULL AS next_appt, NULL AS overdue_since) ap ON 1 = 0 ")
  . ($eyeOk
      ? "LEFT JOIN (SELECT patient_id, MAX(context = 1) AS campaign, MAX(visit_date) AS last_record_date FROM eye_visit GROUP BY patient_id) ev ON ev.patient_id = c.client_id
         LEFT JOIN eye_visit lv ON lv.patient_id = c.client_id AND lv.visit_date = ev.last_record_date "
      : "LEFT JOIN (SELECT NULL AS patient_id, NULL AS campaign, NULL AS last_record_date) ev ON 1 = 0
         LEFT JOIN (SELECT NULL AS patient_id, NULL AS visit_date, NULL AS status, NULL AS context) lv ON 1 = 0 ");
$fromArgs = [$ms, $me, EYE_SERVICE_ID];

/* the cards: the whole list */
$st = $pdo->prepare("SELECT COUNT(*) AS total,
        COALESCE(SUM(c.month_visits > 0), 0) AS month,
        COALESCE(SUM(c.first_visit BETWEEN ? AND ?), 0) AS new,
        COALESCE(SUM(ap.next_appt IS NOT NULL), 0) AS booked,
        COALESCE(SUM(ap.overdue_since IS NOT NULL), 0) AS overdue,
        COALESCE(SUM(ev.campaign = 1), 0) AS campaign
     $from");
$st->execute(array_merge([$ms, $me], $fromArgs));
$cards = array_map('intval', $st->fetch());

/* the visible rows */
$where = ['1=1']; $args = [];
switch ($filter) {
    case 'month':    $where[] = 'c.month_visits > 0'; break;
    case 'new':      $where[] = 'c.first_visit BETWEEN ? AND ?'; array_push($args, $ms, $me); break;
    case 'booked':   $where[] = 'ap.next_appt IS NOT NULL'; break;
    case 'overdue':  $where[] = 'ap.overdue_since IS NOT NULL'; break;
    case 'campaign': $where[] = 'ev.campaign = 1'; break;
}
$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') { [$m, $a] = eye_patient_match($q); $where[] = $m; $args = array_merge($args, $a); }
$whereSql = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) $from WHERE $whereSql");
$st->execute(array_merge($fromArgs, $args));
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $size));
if ($page > $pages) $page = $pages;

$sql = "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.sex AS raw_sex, p.tel,
               (SELECT u.upid FROM upid_patients u WHERE u.patient_id = p.patient_id LIMIT 1) AS upid,
               c.visits, c.first_visit, c.last_visit, ap.next_appt, ap.overdue_since,
               lv.visit_date AS rec_date, lv.status AS rec_status, lv.context AS rec_context
        $from WHERE $whereSql
        ORDER BY {$sortMap[$sort]} $dir, p.patient_id
        LIMIT " . (int)$size . " OFFSET " . (int)(($page - 1) * $size);
$st = $pdo->prepare($sql);
$st->execute(array_merge($fromArgs, $args));

$rows = [];
foreach ($st as $r) {
    $rows[] = [
        'patientId'    => (int)$r['patient_id'],
        'upid'         => $r['upid'] ?: ('PID-' . $r['patient_id']),
        'name'         => patient_name($r),
        'age'          => age_int($r['raw_age']),
        'sex'          => map_sex($r['raw_sex']),
        'phone'        => $r['tel'] ?: null,
        'visits'       => (int)$r['visits'],
        'firstVisit'   => $r['first_visit'],
        'lastVisit'    => $r['last_visit'],
        'lastContext'  => $r['rec_context'] !== null ? (int)$r['rec_context'] : null,
        'lastRecord'   => $r['rec_status'] === null ? null : ($r['rec_status'] === 'completed' ? 'completed' : 'draft'),
        'nextAppt'     => $r['next_appt'],
        'overdueSince' => $r['overdue_since'],
    ];
}

json_ok(['cards' => $cards, 'total' => $total, 'page' => $page, 'pages' => $pages, 'size' => $size, 'rows' => $rows,
         'installed' => $eyeOk, 'appointments' => $apOk]);
