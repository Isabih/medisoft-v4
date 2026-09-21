<?php
/**
 * lab_status.php - the laboratory visit workflow.
 *
 * Visit (patient + day):
 *   pending    ordered, not yet received in the lab; results cannot be entered
 *   progress   received in the lab, samples collected (explicit action); results can be entered
 *   completed  visit completed (orders.discharge = 2, the existing action)
 *   rejected   every requested examination has been rejected
 * Examination (patient + day + exam_id):
 *   rejected   the lab cannot process this test; a reason is required; no result can be saved
 *   pending    reopened after a rejection
 *
 * Every change is a row in lab_visit_status (db/001_visit_status.sql); the
 * latest row per visit, or per examination, is the current explicit status.
 * lab_status_derive() combines it with what the host tables say (discharge,
 * results) so a visit completed through the old button still reads as completed.
 */

if (!function_exists('lab_status_labels')) {
    function lab_status_labels(): array
    {
        return ['pending' => 'Pending', 'progress' => 'In progress', 'completed' => 'Completed', 'rejected' => 'Rejected'];
    }
    function lab_reject_reasons(): array
    {
        return [
            'no_sample'   => 'No sample or insufficient sample',
            'no_reagents' => 'No reagents',
            'no_payment'  => 'Payment not made',
            'other'       => 'Other',
        ];
    }

    /* ------------------------------------------------------------ schema --- */

    /** Migration files, in order. */
    function lab_migrations(): array
    {
        $files = glob(__DIR__ . '/../db/[0-9][0-9][0-9]_*.sql') ?: [];
        sort($files);
        return $files;
    }
    /** A migration is applied when its "applied-when" marker holds (table X, or column T.C exists). */
    function lab_migration_applied(mysqli $link, string $file): bool
    {
        $sql = (string) file_get_contents($file);
        if (preg_match('/--\s*applied-when:\s*column\s+(\w+)\.(\w+)/i', $sql, $m)) {
            $r = $link->query("SHOW COLUMNS FROM `" . $m[1] . "` LIKE '" . $link->real_escape_string($m[2]) . "'");
            return $r && $r->num_rows > 0;
        }
        if (preg_match('/--\s*applied-when:\s*table\s+(\w+)/i', $sql, $m) || preg_match('/CREATE TABLE IF NOT EXISTS\s+`?(\w+)`?/i', $sql, $m)) {
            $r = $link->query("SHOW TABLES LIKE '" . $link->real_escape_string($m[1]) . "'");
            return $r && $r->num_rows > 0;
        }
        return false;
    }
    /** Run one migration file; '' on success, else the error text. Only lab_* objects may be touched. */
    function lab_migration_run(mysqli $link, string $file): string
    {
        $sql = (string) file_get_contents($file);
        foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', $sql)))) as $stmt) {
            if (!preg_match('/^(CREATE TABLE IF NOT EXISTS|ALTER TABLE|CREATE INDEX|CREATE OR REPLACE VIEW)\s+`?lab_\w+`?/i', $stmt)) {
                return 'Refused (not a lab_ object): ' . substr($stmt, 0, 60);
            }
            if (!$link->query($stmt)) return $link->error;
        }
        return '';
    }
    /** Make sure the schema is current (checked once per session). Quiet on failure: the page still works. */
    function lab_status_ensure(mysqli $link): bool
    {
        if (!empty($_SESSION['lab_status_ready']) && $_SESSION['lab_status_ready'] === count(lab_migrations())) return true;
        foreach (lab_migrations() as $f) {
            if (!lab_migration_applied($link, $f) && lab_migration_run($link, $f) !== '') return false;
        }
        $_SESSION['lab_status_ready'] = count(lab_migrations());
        return true;
    }

    /* -------------------------------------------------------------- read --- */

    /** Latest visit-level row (exam_id NULL) for one visit, or null. */
    function lab_status_latest(mysqli $link, int $code, string $date)
    {
        $st = $link->prepare("SELECT s.status, s.reason, s.note, s.user_id, s.created_at, u.fullname
                              FROM lab_visit_status s LEFT JOIN users u ON u.id = s.user_id
                              WHERE s.client_id = ? AND s.date = ? AND s.exam_id IS NULL ORDER BY s.id DESC LIMIT 1");
        if (!$st) return null;
        $st->bind_param('is', $code, $date);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ?: null;
    }

    /** Latest visit-level row for every visit of one day: client_id => row. */
    function lab_status_map(mysqli $link, string $date): array
    {
        $out = [];
        $st = $link->prepare("SELECT s.client_id, s.status, s.reason, s.note, s.created_at
                              FROM lab_visit_status s
                              JOIN (SELECT client_id, MAX(id) AS id FROM lab_visit_status WHERE date = ? AND exam_id IS NULL GROUP BY client_id) l ON l.id = s.id");
        if (!$st) return $out;
        $st->bind_param('s', $date);
        $st->execute();
        $res = $st->get_result();
        while ($r = $res->fetch_assoc()) $out[(int) $r['client_id']] = $r;
        $st->close();
        return $out;
    }

    /** Currently rejected examinations of one visit: exam_id => row (reason, note, user, time). */
    function lab_status_rejected_tests(mysqli $link, int $code, string $date): array
    {
        $out = [];
        $st = $link->prepare("SELECT s.exam_id, s.status, s.reason, s.note, s.created_at, u.fullname
                              FROM lab_visit_status s
                              JOIN (SELECT exam_id, MAX(id) AS id FROM lab_visit_status WHERE client_id = ? AND date = ? AND exam_id IS NOT NULL GROUP BY exam_id) l ON l.id = s.id
                              LEFT JOIN users u ON u.id = s.user_id
                              WHERE s.status = 'rejected'");
        if (!$st) return $out;
        $st->bind_param('is', $code, $date);
        $st->execute();
        $res = $st->get_result();
        while ($r = $res->fetch_assoc()) $out[(int) $r['exam_id']] = $r;
        $st->close();
        return $out;
    }

    /** Rejected examinations per visit for one day: client_id => count. */
    function lab_status_rejected_map(mysqli $link, string $date): array
    {
        $out = [];
        $st = $link->prepare("SELECT s.client_id, COUNT(*) AS n
                              FROM lab_visit_status s
                              JOIN (SELECT client_id, exam_id, MAX(id) AS id FROM lab_visit_status WHERE date = ? AND exam_id IS NOT NULL GROUP BY client_id, exam_id) l ON l.id = s.id
                              WHERE s.status = 'rejected' GROUP BY s.client_id");
        if (!$st) return $out;
        $st->bind_param('s', $date);
        $st->execute();
        $res = $st->get_result();
        while ($r = $res->fetch_assoc()) $out[(int) $r['client_id']] = (int) $r['n'];
        $st->close();
        return $out;
    }

    /* ------------------------------------------------------------- write --- */

    /** Append a status change; $examId null = visit level. */
    function lab_status_log(mysqli $link, int $code, string $date, string $status, string $reason = '', string $note = '', int $user = 0, $examId = null): bool
    {
        if (!isset(lab_status_labels()[$status])) return false;
        $reason = $status === 'rejected' && isset(lab_reject_reasons()[$reason]) ? $reason : null;
        $note = mb_substr(trim($note), 0, 250);
        $note = $note === '' ? null : $note;
        $uid = $user ?: null;
        $exam = $examId ? (int) $examId : null;
        $st = $link->prepare("INSERT INTO lab_visit_status (client_id, date, exam_id, status, reason, note, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$st) return false;
        $st->bind_param('isisssi', $code, $date, $exam, $status, $reason, $note, $uid);
        $ok = $st->execute();
        $st->close();
        return (bool) $ok;
    }

    /* ------------------------------------------------------------ derive --- */

    /** Has the visit been received in the lab (samples collected)? */
    function lab_status_received($log): bool
    {
        $s = $log['status'] ?? '';
        return $s === 'progress' || $s === 'completed';
    }

    /**
     * Current visit status from the explicit log and the host tables.
     *   $log: latest visit-level row or null; $discharged: orders.discharge = 2;
     *   $results: saved results; $rejected / $ordered: rejected and requested examinations.
     */
    function lab_status_derive($log, bool $discharged, int $results, int $rejected = 0, int $ordered = 0): string
    {
        if ($discharged) return 'completed';
        if ($ordered > 0 && $rejected >= $ordered) return 'rejected';
        if (lab_status_received($log) || $results > 0) return 'progress';
        return 'pending';
    }

    /** Everything the workbench needs about one visit (cached per request). */
    function lab_status_of(mysqli $link, int $code, string $date): array
    {
        static $cache = [];
        $key = $code . '|' . $date;
        if (isset($cache[$key])) return $cache[$key];
        $ordered = 0; $discharged = false; $results = 0;
        $st = $link->prepare("SELECT COUNT(*), MIN(COALESCE(discharge, 0)) FROM orders WHERE client_id = ? AND date = ? AND type = 'laboratoire' AND item NOT IN (288)");
        if ($st) { $st->bind_param('is', $code, $date); $st->execute(); $st->bind_result($ordered, $minDis); $st->fetch(); $st->close(); $discharged = $ordered > 0 && (int) $minDis === 2; }
        $st = $link->prepare("SELECT COUNT(*) FROM lab_results WHERE client_id = ? AND date = ? AND (COALESCE(pos_neg_result, '') <> '' OR COALESCE(comment, '') <> '')");
        if ($st) { $st->bind_param('is', $code, $date); $st->execute(); $st->bind_result($results); $st->fetch(); $st->close(); }
        $ready = lab_status_ensure($link);
        $log = $ready ? lab_status_latest($link, $code, $date) : null;
        $rejected = $ready ? lab_status_rejected_tests($link, $code, $date) : [];
        return $cache[$key] = [
            'status'   => lab_status_derive($log, $discharged, (int) $results, count($rejected), (int) $ordered),
            'log'      => $log,
            // Results saved before this workflow existed count as received.
            'received' => lab_status_received($log) || $discharged || (int) $results > 0,
            'rejected' => $rejected,
            'results'  => (int) $results,
            'ordered'  => (int) $ordered,
        ];
    }

    /* ------------------------------------------------------------ markup --- */

    /** Badge markup for a status. $extra is already-escaped text shown after the label. */
    function lab_status_badge(string $status, string $extra = ''): string
    {
        // Grey for every state of the normal flow; red only when somebody has to act.
        $cls  = $status === 'rejected' ? 'b-danger' : 'b-neutral';
        $mark = $status === 'completed' ? '<span class="h-icon" data-icon="check"></span>' : '<span class="dot"></span>';
        return '<span class="badge ' . $cls . ' lab-status-badge" data-status="' . $status . '">' . $mark . lab_status_labels()[$status] . ($extra !== '' ? ' <span class="tnum">' . $extra . '</span>' : '') . '</span>';
    }

    /** One line describing the visit for the strip and the queue tooltip. */
    function lab_status_text(array $v): string
    {
        $log = $v['log']; $reasons = lab_reject_reasons();
        $when = $log ? date('H:i', strtotime($log['created_at'])) . (($log['fullname'] ?? '') !== '' ? ' by ' . $log['fullname'] : '') : '';
        $rej = count($v['rejected']);
        if ($v['status'] === 'completed') return 'Visit completed' . ($rej ? ', ' . $rej . ' test' . ($rej > 1 ? 's' : '') . ' rejected' : '');
        if ($v['status'] === 'rejected') return 'Every requested examination was rejected';
        if ($v['status'] === 'progress') return (lab_status_received($log) ? 'Received, samples collected' . ($when !== '' ? ' at ' . $when : '') : 'Results being recorded') . ($rej ? ', ' . $rej . ' test' . ($rej > 1 ? 's' : '') . ' rejected' : '');
        return 'Not yet received. Receive and collect samples to enter results.';
    }
}
