<?php
/**
 * anc_followup.php — the ANC follow-up log (6 Oct 2026). The one place the merged ANC dashboard writes.
 *
 * Tables: anc_fu_actions · anc_chw_assignments · anc_sms_queue — created by
 * anc/db/2026-10-anc-followup-log.sql (new tables only, no host table touched). Shapes mirror the
 * reference app's FollowupRepository so js/anc-dash.js (the reference app.js) folds the answers in unchanged.
 *
 *   GET  ?action=log                              { followups: {pid: [action…]}, chwAssignments: {pid: {chw, note, ts}} }
 *   POST ?action=add        {patientId, type, outcome, note}      → { action }
 *   POST ?action=chw        {patientId, chw, note}                → { assignment, action }
 *   POST ?action=chw_close  {patientId}                           → { action }
 *   POST ?action=sms        {patientId, to, phone, text}          → { smsId, action }   (queued only — no gateway yet)
 *   POST ?action=reschedule {patientId, date}                     → { patientId, nextVisit }
 *        moves anc_followup.rendezvous on the woman's latest follow-up package; refused when she has none.
 * Errors: { status:'error', message } with 4xx/5xx (lib/respond.php). Who did it: $_SESSION['user_id'] / ['name'].
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';   // guard, $dbh, hz_fail() / hz_body() (lib/respond.php)

const FU_TYPES = ['call', 'chw', 'sms', 'home', 'ref'];

function fu_pid($v): int { $n = (int) $v; if ($n <= 0) hz_fail('patientId is required.'); return $n; }
function fu_user(): array { return [isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null, isset($_SESSION['name']) ? mb_substr((string) $_SESSION['name'], 0, 120) : null]; }
function fu_shape(array $r): array {
    return ['ts' => (string) $r['ts'], 'type' => (string) $r['action_type'], 'outcome' => (string) $r['outcome'],
            'note' => (string) ($r['note'] ?? ''), 'by' => (string) ($r['performed_by_name'] ?: 'System')];
}
function fu_find(PDO $dbh, int $id): array {
    $q = $dbh->prepare("SELECT patient_id, DATE_FORMAT(performed_at, '%Y-%m-%dT%H:%i:%s') AS ts, action_type, outcome, note, performed_by_name FROM anc_fu_actions WHERE id = ?");
    $q->execute([$id]); $r = $q->fetch(PDO::FETCH_ASSOC);
    return $r ? fu_shape($r) : ['ts' => date('Y-m-d\TH:i:s'), 'type' => 'call', 'outcome' => '', 'note' => '', 'by' => 'System'];
}
function fu_add(PDO $dbh, int $pid, string $type, string $outcome, string $note): array {
    if (!in_array($type, FU_TYPES, true)) hz_fail('Unknown follow-up type "' . $type . '".');
    if (trim($outcome) === '') hz_fail('An outcome is required.');
    [$uid, $uname] = fu_user();
    $q = $dbh->prepare("INSERT INTO anc_fu_actions (patient_id, action_type, outcome, note, performed_by_user_id, performed_by_name, performed_at) VALUES (?,?,?,?,?,?,NOW())");
    $q->execute([$pid, $type, mb_substr(trim($outcome), 0, 80), trim($note) === '' ? null : mb_substr(trim($note), 0, 255), $uid, $uname]);
    return fu_find($dbh, (int) $dbh->lastInsertId());
}
function fu_patient_exists(PDO $dbh, int $pid): void {
    $q = $dbh->prepare("SELECT 1 FROM patients WHERE patient_id = ?"); $q->execute([$pid]);
    if (!$q->fetchColumn()) hz_fail('No patient #' . $pid . '.', 404);
}

$action = (string) ($_GET['action'] ?? 'log');
try {
    if ($action === 'log') {
        $out = ['followups' => new stdClass(), 'chwAssignments' => new stdClass()];
        $fu = []; $as = [];
        try {
            $q = $dbh->query("SELECT patient_id, DATE_FORMAT(performed_at, '%Y-%m-%dT%H:%i:%s') AS ts, action_type, outcome, note, performed_by_name FROM anc_fu_actions ORDER BY performed_at DESC, id DESC");
            while ($r = $q->fetch(PDO::FETCH_ASSOC)) $fu[(string) $r['patient_id']][] = fu_shape($r);
            $q = $dbh->query("SELECT patient_id, chw_name, note, DATE_FORMAT(assigned_at, '%Y-%m-%dT%H:%i:%s') AS ts FROM anc_chw_assignments WHERE closed_at IS NULL ORDER BY assigned_at ASC, id ASC");
            while ($r = $q->fetch(PDO::FETCH_ASSOC)) $as[(string) $r['patient_id']] = ['chw' => (string) $r['chw_name'], 'note' => (string) ($r['note'] ?? ''), 'ts' => (string) $r['ts']];
        } catch (Throwable $e) {
            // tables not created yet: an empty log, and say so
            echo json_encode(['status' => 'success', 'followups' => new stdClass(), 'chwAssignments' => new stdClass(), 'missing' => true,
                              'message' => 'Follow-up tables not installed — run anc/db/2026-10-anc-followup-log.sql']); exit;
        }
        echo json_encode(['status' => 'success', 'followups' => $fu ?: new stdClass(), 'chwAssignments' => $as ?: new stdClass()], JSON_UNESCAPED_UNICODE); exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') hz_fail('POST required.', 405);
    $b = hz_body(); $pid = fu_pid($b['patientId'] ?? 0);
    fu_patient_exists($dbh, $pid);

    if ($action === 'add') {
        echo json_encode(['status' => 'success', 'action' => fu_add($dbh, $pid, (string) ($b['type'] ?? ''), (string) ($b['outcome'] ?? ''), (string) ($b['note'] ?? ''))], JSON_UNESCAPED_UNICODE); exit;
    }
    if ($action === 'chw') {
        $chw = trim((string) ($b['chw'] ?? '')); $note = trim((string) ($b['note'] ?? ''));
        if ($chw === '') hz_fail('A CHW name is required.');
        [$uid] = fu_user();
        $dbh->beginTransaction();
        $dbh->prepare("UPDATE anc_chw_assignments SET closed_at = NOW() WHERE patient_id = ? AND closed_at IS NULL")->execute([$pid]);
        $dbh->prepare("INSERT INTO anc_chw_assignments (patient_id, chw_name, note, assigned_by_user_id, assigned_at) VALUES (?,?,?,?,NOW())")
            ->execute([$pid, mb_substr($chw, 0, 150), $note === '' ? null : mb_substr($note, 0, 255), $uid]);
        $act = fu_add($dbh, $pid, 'chw', 'Assigned to CHW', $chw . ($note !== '' ? ' - ' . $note : ''));
        $dbh->commit();
        echo json_encode(['status' => 'success', 'assignment' => ['chw' => $chw, 'note' => $note, 'ts' => date('Y-m-d\TH:i:s')], 'action' => $act], JSON_UNESCAPED_UNICODE); exit;
    }
    if ($action === 'chw_close') {
        $dbh->beginTransaction();
        $q = $dbh->prepare("SELECT chw_name FROM anc_chw_assignments WHERE patient_id = ? AND closed_at IS NULL ORDER BY assigned_at DESC, id DESC LIMIT 1"); $q->execute([$pid]);
        $name = (string) ($q->fetchColumn() ?: '');
        $dbh->prepare("UPDATE anc_chw_assignments SET closed_at = NOW() WHERE patient_id = ? AND closed_at IS NULL")->execute([$pid]);
        $act = fu_add($dbh, $pid, 'chw', 'Assignment closed', $name);
        $dbh->commit();
        echo json_encode(['status' => 'success', 'action' => $act], JSON_UNESCAPED_UNICODE); exit;
    }
    if ($action === 'sms') {
        $text = trim((string) ($b['text'] ?? '')); if ($text === '') hz_fail('The message body is empty.');
        $to = mb_substr(trim((string) ($b['to'] ?? 'patient')), 0, 150); $phone = mb_substr(trim((string) ($b['phone'] ?? '')), 0, 30);
        [$uid] = fu_user();
        $dbh->beginTransaction();
        $dbh->prepare("INSERT INTO anc_sms_queue (patient_id, recipient_label, recipient_phone, body, status, queued_by_user_id, queued_at) VALUES (?,?,?,?,'queued',?,NOW())")
            ->execute([$pid, $to, $phone ?: null, $text, $uid]);
        $smsId = (int) $dbh->lastInsertId();
        $act = fu_add($dbh, $pid, 'sms', 'Message queued', 'To ' . $to . ' - "' . mb_substr($text, 0, 180) . '"');
        $dbh->commit();
        echo json_encode(['status' => 'success', 'smsId' => $smsId, 'action' => $act], JSON_UNESCAPED_UNICODE); exit;
    }
    if ($action === 'reschedule') {
        $date = substr((string) ($b['date'] ?? ''), 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) hz_fail('Pick a date from today onwards.');
        $q = $dbh->prepare("SELECT anc_followup_id FROM anc_followup WHERE patient_id = ? ORDER BY anc_followup_id DESC LIMIT 1"); $q->execute([$pid]);
        $fid = (int) ($q->fetchColumn() ?: 0);
        if (!$fid) hz_fail('She has no follow-up package yet — record one in her ANC record, the next visit is set there.', 409);
        // keep the time of day the package stored (09:00 by default) — only the date moves
        $dbh->prepare("UPDATE anc_followup SET rendezvous = CONCAT(?, ' ', COALESCE(TIME(rendezvous), '09:00:00')) WHERE anc_followup_id = ?")->execute([$date, $fid]);
        echo json_encode(['status' => 'success', 'patientId' => (string) $pid, 'nextVisit' => $date]); exit;
    }
    hz_fail('Unknown action "' . $action . '".', 404);
} catch (Throwable $e) {
    if ($dbh->inTransaction()) $dbh->rollBack();
    $msg = $e->getMessage();
    if (stripos($msg, "doesn't exist") !== false) $msg = 'Follow-up tables not installed — run anc/db/2026-10-anc-followup-log.sql. (' . $msg . ')';
    hz_fail($msg, 500);
}
