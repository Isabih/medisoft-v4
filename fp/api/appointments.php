<?php
/* =============================================================================
   /api/appointments.php - the FP appointment book
   -----------------------------------------------------------------------------
   GET  ?month=YYYY-MM   everything the Appointments page needs for that month:
                         the month's bookings, every overdue appointment, the
                         next 7 days, and register-wide counts for the chips.
   POST {id, date}       reschedule one appointment.
   POST {id, status}     mark it attended / cancelled.

   Mirrors the ANC module's Appointments page (localhost/anc). Where ANC keys
   its rows on risk level, FP keys on the contraceptive method - that is what
   decides why the woman is coming back and how urgent a missed date is.

   Counts are computed over the WHOLE register, not the filtered view, so a
   supervisor reading "Overdue 191" gets the same number whatever the nurse has
   typed into the search box.

   Read side is read-only apart from one thing: scheduled appointments whose
   date has passed are rolled to 'missed' first, the same rollover
   worklist.php?view=missed performs, so the two pages can never disagree about
   what is overdue.
   ============================================================================= */
require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo    = db();
$today  = date('Y-m-d');

/* ---------------------------------------------------------------- WRITE -- */
if ($method === 'POST') {
    $b  = request_body();
    $id = (int)($b['id'] ?? 0);
    if ($id <= 0) json_error('id required');

    $st = $pdo->prepare("SELECT * FROM fp_appointments WHERE id = ? LIMIT 1");
    $st->execute([$id]);
    $appt = $st->fetch();
    if (!$appt) json_error('Appointment not found', 404);

    /* --- reschedule --- */
    if (!empty($b['date'])) {
        $date = trim((string)$b['date']);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) json_error('date must be YYYY-MM-DD');
        if ($date < $today) json_error('Cannot move an appointment into the past');

        /* Moving it forward makes it a live booking again - a woman who missed
           her date and has been given a new one is no longer overdue. */
        $pdo->prepare("UPDATE fp_appointments
                       SET appt_date = ?, status = 'scheduled', missed_marked_at = NULL
                       WHERE id = ?")->execute([$date, $id]);

        /* The register's next_visit is what the FP List and the drawer show -
           keep it in step, but only when this is the client's soonest booking. */
        $pdo->prepare(
            "UPDATE fp_enrollments e
             SET e.next_visit = (SELECT MIN(a.appt_date) FROM fp_appointments a
                                 WHERE a.patient_id = e.patient_id AND a.status = 'scheduled')
             WHERE e.patient_id = ?")->execute([(int)$appt['patient_id']]);

        json_ok(['id' => $id, 'apptDate' => $date, 'status' => 'scheduled']);
    }

    /* --- status change --- */
    $status = trim((string)($b['status'] ?? ''));
    if (!in_array($status, ['scheduled', 'attended', 'missed', 'cancelled'], true)) {
        json_error('status must be scheduled, attended, missed or cancelled');
    }
    $pdo->prepare("UPDATE fp_appointments SET status = ? WHERE id = ?")->execute([$status, $id]);
    json_ok(['id' => $id, 'status' => $status]);
}

require_method('GET');

/* ----------------------------------------------------------------- READ -- */

/* Same rollover worklist.php performs, so "overdue" means the same thing on
   both pages. Safe to repeat: it only touches rows already past their date. */
$pdo->exec("UPDATE fp_appointments SET status = 'missed', missed_marked_at = NOW()
            WHERE status = 'scheduled' AND appt_date < CURDATE()");

$month = month_param();
$monthStart = $month . '-01';
$monthEnd   = date('Y-m-t', strtotime($monthStart));
$weekEnd    = date('Y-m-d', strtotime('+6 days'));

/* An appointment is "open" while it still needs the nurse to do something.
   Attended and cancelled ones stay out of the book. */
const FP_APPT_OPEN = "a.status IN ('scheduled','missed')";

$SELECT =
    "SELECT a.id, a.patient_id AS patientId, a.upid, a.appt_date AS apptDate,
            a.appt_type AS apptType, a.method_key AS methodKey, a.status,
            a.consultation_id AS consultationId,
            p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.tel,
            up.upid AS upid_code,
            e.current_method AS enrMethod, e.current_method_label AS methodLabel,
            m.name AS methodName
     FROM fp_appointments a
     LEFT JOIN patients p        ON p.patient_id = a.patient_id
     LEFT JOIN upid_patients up  ON up.patient_id = a.patient_id
     LEFT JOIN fp_enrollments e  ON e.patient_id = a.patient_id
     LEFT JOIN fp_methods m      ON m.method_key = a.method_key";

function appt_row(array $r, string $today): array {
    $date = (string)$r['apptDate'];
    $dte  = (int)floor((strtotime($date) - strtotime($today)) / 86400);
    return [
        'id'          => (int)$r['id'],
        'patientId'   => (int)$r['patientId'],
        'upid'        => $r['upid_code'] ?: ($r['upid'] ?: ('PID-' . (int)$r['patientId'])),
        'name'        => patient_name($r),
        'age'         => age_int($r['raw_age']),
        'phone'       => $r['tel'] ?: null,
        'apptDate'    => $date,
        'dte'         => $dte,                    /* days to event: <0 overdue */
        'apptType'    => (string)($r['apptType'] ?: 'Follow-up'),
        'methodKey'   => $r['methodKey'] ?: ($r['enrMethod'] ?: null),
        /* the precise label the nurse chose ("Implant (Jadelle)") when we have
           it, else the method family name, else nothing to show */
        'methodLabel' => $r['methodLabel'] ?: ($r['methodName'] ?: null),
        'status'      => (string)$r['status'],
        'consultationId' => $r['consultationId'] ? (int)$r['consultationId'] : null,
    ];
}

/* Rows the page can display: the visible month, plus every overdue booking and
   the coming week (which may fall outside that month). Deduped by id. */
$rows = [];
$collect = function (string $where, array $args) use ($pdo, $SELECT, $today, &$rows) {
    $st = $pdo->prepare($SELECT . ' WHERE ' . FP_APPT_OPEN . ' AND ' . $where . ' ORDER BY a.appt_date, a.id');
    $st->execute($args);
    foreach ($st as $r) $rows[(int)$r['id']] = appt_row($r, $today);
};
$collect('a.appt_date BETWEEN ? AND ?', [$monthStart, $monthEnd]);   /* the month  */
$collect('a.appt_date < ?',             [$today]);                   /* all overdue */
$collect('a.appt_date BETWEEN ? AND ?', [$today, $weekEnd]);         /* next 7 days */
$rows = array_values($rows);
usort($rows, fn($a, $b) => [$a['apptDate'], $a['name']] <=> [$b['apptDate'], $b['name']]);

/* ---- register-wide counts for the chips ---- */
$one = function (string $sql, array $args = []) use ($pdo): int {
    $st = $pdo->prepare($sql); $st->execute($args); return (int)$st->fetchColumn();
};
$base = "SELECT COUNT(*) FROM fp_appointments a WHERE " . FP_APPT_OPEN;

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
    "SELECT a.appt_date AS d, COUNT(*) AS n FROM fp_appointments a
     WHERE " . FP_APPT_OPEN . " AND a.appt_date BETWEEN ? AND ?
     GROUP BY a.appt_date ORDER BY n DESC, a.appt_date ASC LIMIT 1");
$st->execute([$monthStart, $monthEnd]);
if ($b = $st->fetch()) $busiest = ['date' => $b['d'], 'n' => (int)$b['n']];

/* Longest wait, so the Overdue chip can say why it matters. */
$worst = 0;
$st = $pdo->prepare("SELECT MIN(a.appt_date) FROM fp_appointments a
                     WHERE " . FP_APPT_OPEN . " AND a.appt_date < ?");
$st->execute([$today]);
if ($d = $st->fetchColumn()) $worst = (int)floor((strtotime($today) - strtotime((string)$d)) / 86400);

json_ok([
    'today'       => $today,
    'month'       => $month,
    'rows'        => $rows,
    'counts'      => $counts,
    'busiest'     => $busiest,
    'worstOverdue'=> $worst,
]);
