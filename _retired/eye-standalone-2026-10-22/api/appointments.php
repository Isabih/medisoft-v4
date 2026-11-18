<?php
/* =============================================================================
   /api/appointments.php - the Eye-care appointment book (table eye_appointment, migration 003)
   -----------------------------------------------------------------------------
   Same page as the Family planning book (fp/api/appointments.php), keyed on the appointment type.

   GET  ?month=YYYY-MM          what the Appointments page needs: the month's open bookings, every overdue one, the next
                                7 days, and register-wide counts for the chips (counts are over the WHOLE book, not the
                                filtered view). Scheduled bookings whose date has passed are rolled to 'missed' first.
   GET  ?patient_id=N[&date=D]  one client's open bookings, and (with date) the booking made from that visit - the
                                "Next visit" block of the consultation.
   POST {action:'book', patient_id, date, type?, note?, visit_date?}   book (or change) a next visit; with visit_date the
                                booking belongs to that visit and booking again from it changes it
        {action:'clear', patient_id, visit_date}                       remove the booking made from that visit (cancelled)
        {id, date}                                                     reschedule (the booking is live again)
        {id, status}                                                   mark scheduled / attended / missed / cancelled
   Completing a client's eye record marks their due bookings attended (EyeRecord::complete).
   ============================================================================= */
require __DIR__ . '/config.php';
require_once __DIR__ . '/_record.php';       /* eye_run + the model includes */
require_once __DIR__ . '/../lib/EyeAppointmentModel.php';
eye_require_appointments();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo    = db();
$today  = date('Y-m-d');
$m      = new EyeAppointmentModel($pdo, (int)current_provider_id());

/* ---------------------------------------------------------------- WRITE -- */
if ($method === 'POST') {
    eye_require_writer();
    require_json_write();
    $b = request_body();
    $action = (string)($b['action'] ?? (isset($b['status']) ? 'status' : (isset($b['date']) && isset($b['id']) ? 'reschedule' : '')));

    $run = function (callable $fn): never {
        try { json_ok($fn()); }
        catch (InvalidArgumentException $e) { json_error($e->getMessage(), 400, 'invalid'); }
        catch (OutOfBoundsException $e)     { json_error($e->getMessage(), 404, 'not_found'); }
        catch (DomainException $e)          { json_error($e->getMessage(), 409, 'state'); }
        catch (Throwable $e) { error_log('[eye] appointments: ' . $e->getMessage()); json_error('Server error: nothing was saved', 500, 'server'); }
    };
    $pid = $b['patient_id'] ?? $b['patientId'] ?? null;
    $id  = $b['id'] ?? null;

    switch ($action) {
        case 'book':
            if (!is_scalar($pid) || !ctype_digit((string)$pid) || (int)$pid <= 0) json_error('patient_id is required');
            $vd = $b['visit_date'] ?? null;
            if ($vd !== null && !EyeAppointmentModel::validDate($vd)) json_error('visit_date must be YYYY-MM-DD');
            $run(fn() => ['appointment' => $m->book((int)$pid, $b['date'] ?? null, $b['type'] ?? null, $b['note'] ?? null, $vd, $today)]);
        case 'clear':
            if (!is_scalar($pid) || !ctype_digit((string)$pid) || (int)$pid <= 0) json_error('patient_id is required');
            if (!isset($b['visit_date']) || !EyeAppointmentModel::validDate($b['visit_date'])) json_error('visit_date must be YYYY-MM-DD');
            $run(fn() => ['appointment' => $m->clearForVisit((int)$pid, (string)$b['visit_date'])]);
        case 'reschedule':
            if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id <= 0) json_error('id required');
            $run(fn() => ['appointment' => $m->reschedule((int)$id, $b['date'] ?? null, $today)]);
        case 'status':
            if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id <= 0) json_error('id required');
            $run(fn() => ['appointment' => $m->setStatus((int)$id, $b['status'] ?? null, $today)]);
        default:
            json_error('Unknown action');
    }
}

require_method('GET');

/* ----------------------------------------------------------------- READ -- */

/* "Overdue" must mean the same on every page: roll scheduled-past bookings to missed first. Safe to repeat. */
$m->rollover($today);

/* One client (the consultation's Next visit block) */
if (isset($_GET['patient_id'])) {
    if (!ctype_digit((string)$_GET['patient_id']) || (int)$_GET['patient_id'] <= 0) json_error('patient_id is required');
    $pid = (int)$_GET['patient_id'];
    $vd  = $_GET['date'] ?? null;
    if ($vd !== null && !EyeAppointmentModel::validDate($vd)) json_error('date must be YYYY-MM-DD');
    json_ok(['patientId' => $pid, 'open' => $m->openForPatient($pid), 'forVisit' => $vd ? $m->forVisit($pid, $vd) : null,
             'types' => EyeRules::appointmentTypes(), 'defaultType' => EyeRules::defaultAppointmentType()]);
}

$month = month_param();
$monthStart = $month . '-01';
$monthEnd   = date('Y-m-t', strtotime($monthStart));
$weekEnd    = date('Y-m-d', strtotime('+6 days'));

/* An appointment is "open" while it still needs the nurse to do something. Attended and cancelled ones stay out of the book. */
const EYE_APPT_OPEN = "a.status IN ('scheduled','missed')";

$SELECT =
    "SELECT a.id, a.patient_id AS patientId, a.appt_date AS apptDate, a.appt_type AS apptType, a.note, a.status,
            a.source_date AS sourceDate,
            p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.tel,
            (SELECT up.upid FROM upid_patients up WHERE up.patient_id = a.patient_id LIMIT 1) AS upid_code
     FROM eye_appointment a
     LEFT JOIN patients p ON p.patient_id = a.patient_id";

function appt_row(array $r, string $today): array {
    $date = (string)$r['apptDate'];
    return [
        'id'        => (int)$r['id'],
        'patientId' => (int)$r['patientId'],
        'upid'      => $r['upid_code'] ?: ('PID-' . (int)$r['patientId']),
        'name'      => patient_name($r),
        'age'       => age_int($r['raw_age']),
        'phone'     => $r['tel'] ?: null,
        'apptDate'  => $date,
        'dte'       => (int)floor((strtotime($date) - strtotime($today)) / 86400),   /* days to event: <0 overdue */
        'apptType'  => (string)($r['apptType'] ?: 'Follow-up'),
        'note'      => $r['note'] ?: null,
        'status'    => (string)$r['status'],
        'sourceDate'=> $r['sourceDate'],
    ];
}

/* Rows the page can display: the visible month, plus every overdue booking and the coming week (which may fall outside
   that month). Deduped by id. */
$rows = [];
$collect = function (string $where, array $args) use ($pdo, $SELECT, $today, &$rows) {
    $st = $pdo->prepare($SELECT . ' WHERE ' . EYE_APPT_OPEN . ' AND ' . $where . ' ORDER BY a.appt_date, a.id');
    $st->execute($args);
    foreach ($st as $r) $rows[(int)$r['id']] = appt_row($r, $today);
};
$collect('a.appt_date BETWEEN ? AND ?', [$monthStart, $monthEnd]);   /* the month   */
$collect('a.appt_date < ?',             [$today]);                   /* all overdue */
$collect('a.appt_date BETWEEN ? AND ?', [$today, $weekEnd]);         /* next 7 days */
$rows = array_values($rows);
usort($rows, fn($a, $b) => [$a['apptDate'], $a['name']] <=> [$b['apptDate'], $b['name']]);

/* ---- register-wide counts for the chips ---- */
$one = function (string $sql, array $args = []) use ($pdo): int {
    $st = $pdo->prepare($sql); $st->execute($args); return (int)$st->fetchColumn();
};
$base = "SELECT COUNT(*) FROM eye_appointment a WHERE " . EYE_APPT_OPEN;
$counts = [
    'month'   => $one("$base AND a.appt_date BETWEEN ? AND ?", [$monthStart, $monthEnd]),
    'overdue' => $one("$base AND a.appt_date < ?", [$today]),
    'week'    => $one("$base AND a.appt_date BETWEEN ? AND ?", [$today, $weekEnd]),
    'today'   => $one("$base AND a.appt_date = ?", [$today]),
    'total'   => $one($base),
];

/* Busiest day of the visible month - what a nurse plans staffing around. */
$busiest = null;
$st = $pdo->prepare(
    "SELECT a.appt_date AS d, COUNT(*) AS n FROM eye_appointment a
     WHERE " . EYE_APPT_OPEN . " AND a.appt_date BETWEEN ? AND ?
     GROUP BY a.appt_date ORDER BY n DESC, a.appt_date ASC LIMIT 1");
$st->execute([$monthStart, $monthEnd]);
if ($bz = $st->fetch()) $busiest = ['date' => $bz['d'], 'n' => (int)$bz['n']];

/* Longest wait, so the Overdue chip can say why it matters. */
$worst = 0;
$st = $pdo->prepare("SELECT MIN(a.appt_date) FROM eye_appointment a WHERE " . EYE_APPT_OPEN . " AND a.appt_date < ?");
$st->execute([$today]);
if ($d = $st->fetchColumn()) $worst = (int)floor((strtotime($today) - strtotime((string)$d)) / 86400);

json_ok(['today' => $today, 'month' => $month, 'rows' => $rows, 'counts' => $counts, 'busiest' => $busiest, 'worstOverdue' => $worst,
         'types' => EyeRules::appointmentTypes()]);
