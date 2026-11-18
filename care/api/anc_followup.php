<?php
/**
 * care/api/anc_followup.php — the ANC follow-up log (11 Oct 2026 — rebuilt: the 6–7 Oct original never reached
 * this machine). The writes behind the "Follow-up" tab of a woman's card (care/js/anc-dash.js via anc-api.js).
 *
 *   GET  ?action=log          → { status, followups: {pid: [action, …] newest first}, chwAssignments: {pid: {…}}, missing? }
 *   POST ?action=add          { patientId, type, outcome, note }            → { action }
 *   POST ?action=chw          { patientId, chw, note }                      → { assignment, action }
 *   POST ?action=chw_close    { patientId }                                  → { action }
 *   POST ?action=sms          { patientId, to, phone, text }                → { smsId, action }   (queued, not sent)
 *   POST ?action=reschedule   { patientId, date }                            → { nextVisit }
 *
 * Tables (anc/db/2026-10-anc-followup-log.sql — created on the first save if the script was not run):
 *   anc_fu_actions · anc_chw_assignments · anc_sms_queue.
 * `reschedule` is the only write to a host table: it moves anc_followup.rendezvous of her LATEST follow-up row
 * (the "next visit" the ANC record shows) and keeps its time of day. Clinical facts (visits, vitals, labs) are
 * never written here — they are recorded in her ANC record (cpn/cpn.php).
 * An action is { id, type, outcome, note, ts 'YYYY-MM-DDTHH:MM:SS', by } — what anc-dash.js renders.
 * Called by: care/js/anc-api.js. Any signed-in user (the guard answers 401 otherwise).
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';   // guard, $dbh, hz_ok / hz_fail / hz_body

/* Must mirror FU_TYPES / FU_OUTCOMES in care/js/anc-dash.js */
const FU_TYPES    = ['call', 'chw', 'sms', 'home', 'ref'];
const FU_OUTCOMES = ['Reached - will attend', 'Traced - will attend', 'Message sent', 'No answer', 'Phone off / wrong number',
                     'Reached - refused', 'Not found', 'Referred onward', 'Assigned to CHW', 'Assignment closed'];

const FU_DDL = [
    "CREATE TABLE IF NOT EXISTS `anc_fu_actions` (
       `id` int UNSIGNED NOT NULL AUTO_INCREMENT, `patient_id` int NOT NULL, `type` varchar(20) NOT NULL, `outcome` varchar(60) NOT NULL,
       `note` varchar(255) DEFAULT NULL, `created_by` varchar(150) NOT NULL DEFAULT '', `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
       PRIMARY KEY (`id`), KEY `idx_patient` (`patient_id`, `created_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS `anc_chw_assignments` (
       `id` int UNSIGNED NOT NULL AUTO_INCREMENT, `patient_id` int NOT NULL, `chw` varchar(150) NOT NULL, `note` varchar(255) DEFAULT NULL,
       `created_by` varchar(150) NOT NULL DEFAULT '', `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP, `closed_at` datetime DEFAULT NULL,
       PRIMARY KEY (`id`), KEY `idx_patient_open` (`patient_id`, `closed_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS `anc_sms_queue` (
       `id` int UNSIGNED NOT NULL AUTO_INCREMENT, `patient_id` int NOT NULL, `recipient` varchar(160) NOT NULL, `phone` varchar(40) NOT NULL DEFAULT '',
       `body` varchar(1000) NOT NULL, `status` varchar(12) NOT NULL DEFAULT 'queued', `created_by` varchar(150) NOT NULL DEFAULT '',
       `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
       PRIMARY KEY (`id`), KEY `idx_status` (`status`, `created_at`), KEY `idx_patient` (`patient_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

/** Shorten without cutting a multibyte character. */
function fu_cut($s, int $max): string
{
    $s = trim((string) $s);
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
}

/** The action as the page wants it. */
function fu_action(array $r): array
{
    return ['id' => (int) $r['id'], 'type' => (string) $r['type'], 'outcome' => (string) $r['outcome'],
            'note' => (string) ($r['note'] ?? ''), 'ts' => str_replace(' ', 'T', (string) $r['created_at']), 'by' => (string) $r['created_by']];
}

/** Insert an action row and return it in page shape. */
function fu_log(PDO $dbh, int $pid, string $type, string $outcome, string $note, string $by): array
{
    $dbh->prepare("INSERT INTO anc_fu_actions (patient_id, type, outcome, note, created_by) VALUES (?, ?, ?, ?, ?)")
        ->execute([$pid, $type, $outcome, fu_cut($note, 255), $by]);
    $id = (int) $dbh->lastInsertId();
    $q = $dbh->prepare("SELECT id, type, outcome, note, created_by, created_at FROM anc_fu_actions WHERE id = ?");
    $q->execute([$id]);
    return fu_action($q->fetch(PDO::FETCH_ASSOC));
}

/** The signed-in user's name, for "by …" on every action. */
function fu_user(): string
{
    $n = trim((string) ($_SESSION['name'] ?? ''));
    return fu_cut($n !== '' ? $n : (string) ($_SESSION['valid_user'] ?? 'user'), 150);
}

/** 1146 = "table doesn't exist": the follow-up tables have not been installed yet. */
function fu_missing(Throwable $e): bool
{
    return $e instanceof PDOException && isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1146;
}

try {
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $action = (string) ($_GET['action'] ?? 'log');

    /* ---------------------------------------------------------------- read */
    if ($action === 'log') {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') hz_fail('Use GET for the log.', 405);
        try {
            $fu = []; $chw = [];
            $q = $dbh->query("SELECT id, patient_id, type, outcome, note, created_by, created_at FROM anc_fu_actions ORDER BY id DESC LIMIT 5000");
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $fu[(string) (int) $r['patient_id']][] = fu_action($r);
            $q = $dbh->query("SELECT id, patient_id, chw, note, created_at FROM anc_chw_assignments WHERE closed_at IS NULL ORDER BY id ASC");
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r)
                $chw[(string) (int) $r['patient_id']] = ['id' => (int) $r['id'], 'chw' => (string) $r['chw'], 'note' => (string) ($r['note'] ?? ''), 'ts' => str_replace(' ', 'T', (string) $r['created_at'])];
            hz_ok(['followups' => (object) $fu, 'chwAssignments' => (object) $chw]);
        } catch (Throwable $e) {
            if (fu_missing($e)) hz_ok(['followups' => new stdClass(), 'chwAssignments' => new stdClass(), 'missing' => true]);
            throw $e;
        }
    }

    /* --------------------------------------------------------------- writes */
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') hz_fail('Use POST for ' . $action . '.', 405);
    $b = hz_body();
    $pid = (int) ($b['patientId'] ?? 0);
    if ($pid <= 0) hz_fail('Missing patient.');
    $by = fu_user();

    $q = $dbh->prepare("SELECT 1 FROM patients WHERE patient_id = ?");
    $q->execute([$pid]);
    if (!$q->fetchColumn()) hz_fail('Unknown patient.', 404);

    foreach (FU_DDL as $ddl) $dbh->exec($ddl);   // first save on a machine that never ran the SQL script

    switch ($action) {
        case 'add': {
            $type = (string) ($b['type'] ?? ''); $outcome = (string) ($b['outcome'] ?? '');
            if (!in_array($type, FU_TYPES, true)) hz_fail('Unknown action type.');
            if (!in_array($outcome, FU_OUTCOMES, true)) hz_fail('Unknown outcome.');
            hz_ok(['action' => fu_log($dbh, $pid, $type, $outcome, (string) ($b['note'] ?? ''), $by)]);
        }
        case 'chw': {
            $name = fu_cut($b['chw'] ?? '', 150); $note = fu_cut($b['note'] ?? '', 255);
            if ($name === '') hz_fail('Enter the CHW\'s name.');
            $q = $dbh->prepare("SELECT chw FROM anc_chw_assignments WHERE patient_id = ? AND closed_at IS NULL LIMIT 1");
            $q->execute([$pid]);
            if ($open = $q->fetchColumn()) hz_fail('She is already assigned to ' . $open . ' — close that assignment first.', 409);
            $dbh->prepare("INSERT INTO anc_chw_assignments (patient_id, chw, note, created_by) VALUES (?, ?, ?, ?)")->execute([$pid, $name, $note, $by]);
            $id = (int) $dbh->lastInsertId();
            $q = $dbh->prepare("SELECT created_at FROM anc_chw_assignments WHERE id = ?");
            $q->execute([$id]);
            $ts = str_replace(' ', 'T', (string) $q->fetchColumn());
            $act = fu_log($dbh, $pid, 'chw', 'Assigned to CHW', $name . ($note !== '' ? ' · ' . $note : ''), $by);
            hz_ok(['assignment' => ['id' => $id, 'chw' => $name, 'note' => $note, 'ts' => $ts], 'action' => $act]);
        }
        case 'chw_close': {
            $q = $dbh->prepare("SELECT id, chw FROM anc_chw_assignments WHERE patient_id = ? AND closed_at IS NULL ORDER BY id DESC LIMIT 1");
            $q->execute([$pid]);
            $a = $q->fetch(PDO::FETCH_ASSOC);
            if (!$a) hz_fail('She has no open CHW assignment.', 404);
            $dbh->prepare("UPDATE anc_chw_assignments SET closed_at = NOW() WHERE patient_id = ? AND closed_at IS NULL")->execute([$pid]);
            hz_ok(['action' => fu_log($dbh, $pid, 'chw', 'Assignment closed', (string) $a['chw'], $by)]);
        }
        case 'sms': {
            $text = fu_cut($b['text'] ?? '', 1000); $to = fu_cut($b['to'] ?? '', 160); $phone = fu_cut($b['phone'] ?? '', 40);
            if ($text === '') hz_fail('Write the message first.');
            $dbh->prepare("INSERT INTO anc_sms_queue (patient_id, recipient, phone, body, created_by) VALUES (?, ?, ?, ?, ?)")->execute([$pid, $to, $phone, $text, $by]);
            $smsId = (int) $dbh->lastInsertId();
            hz_ok(['smsId' => $smsId, 'action' => fu_log($dbh, $pid, 'sms', 'Message sent', $text, $by)]);
        }
        case 'reschedule': {
            $date = (string) ($b['date'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) hz_fail('Choose a valid date.');
            if ($date < date('Y-m-d')) hz_fail('The new appointment cannot be in the past.');
            if ($date > date('Y-m-d', strtotime('+1 year'))) hz_fail('That date is more than a year away.');
            $q = $dbh->prepare("SELECT anc_followup_id, rendezvous FROM anc_followup WHERE patient_id = ? ORDER BY anc_followup_id DESC LIMIT 1");
            $q->execute([$pid]);
            $f = $q->fetch(PDO::FETCH_ASSOC);
            if (!$f) hz_fail('She has no follow-up on file — set her next visit in her ANC record.', 404);
            $time = (rd_datetime($f['rendezvous']) !== null) ? substr((string) $f['rendezvous'], 11, 8) : '00:00:00';
            $dbh->prepare("UPDATE anc_followup SET rendezvous = ? WHERE anc_followup_id = ?")->execute([$date . ' ' . ($time !== '' ? $time : '00:00:00'), (int) $f['anc_followup_id']]);
            hz_ok(['nextVisit' => $date]);
        }
        default:
            hz_fail('Unknown action.');
    }
} catch (Throwable $e) {
    hz_fail('ANC follow-up failed: ' . $e->getMessage(), 500);
}
