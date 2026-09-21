<?php
/**
 * lab_status_set.php - change the status of a laboratory visit or of one examination.
 *   POST code, date, status, [exam_id], [reason], [note]
 *     visit level (no exam_id):  progress (received, samples collected) | pending (reopen)
 *     per examination (exam_id): rejected (reason required) | pending (reopen)
 * Completion still goes through the Complete visit button (orders.discharge), which logs itself.
 * Answers JSON with the examination result (if any) and the visit summary for the strip and the queue.
 */
require_once __DIR__ . '/lab_auth.php';
include __DIR__ . '/../../link.php';
require_once __DIR__ . '/lab_view_helpers.php';
require_once __DIR__ . '/lab_status.php';

header('Content-Type: application/json; charset=utf-8');
function lab_fail(int $http, string $msg) { http_response_code($http); echo json_encode(['status' => 'error', 'message' => $msg]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') lab_fail(405, 'POST only');

$code   = (int) ($_POST['code'] ?? 0);
$date   = lab_date($_POST['date'] ?? '', '');
$status = (string) ($_POST['status'] ?? '');
$exam   = (int) ($_POST['exam_id'] ?? 0);
$reason = (string) ($_POST['reason'] ?? '');
$note   = (string) ($_POST['note'] ?? '');
$user   = (int) ($_SESSION['user_id'] ?? 0);

if ($code <= 0 || $date === '') lab_fail(400, 'Missing patient or date.');
if ($exam > 0) {
    if (!in_array($status, ['rejected', 'pending'], true)) lab_fail(400, 'A test can only be rejected or reopened.');
    if ($status === 'rejected' && !isset(lab_reject_reasons()[$reason])) lab_fail(400, 'A rejection reason is required.');
    if ($status === 'rejected' && $reason === 'other' && trim($note) === '') lab_fail(400, 'Say why the test is rejected.');
    $st = $link->prepare("SELECT COUNT(*) FROM orders WHERE client_id = ? AND date = ? AND type = 'laboratoire' AND item = ?");
    $st->bind_param('isi', $code, $date, $exam); $st->execute(); $st->bind_result($n); $st->fetch(); $st->close();
    if (!$n) lab_fail(404, 'This examination is not on the patient\'s order for that day.');
} elseif ($status === 'receive') {
    /* Receive the visit: reject the listed tests (each with a reason), then mark the visit received. */
    $rejects = json_decode((string) ($_POST['rejects'] ?? '[]'), true);
    if (!is_array($rejects)) lab_fail(400, 'Bad rejection list.');
    $st = $link->prepare("SELECT item FROM orders WHERE client_id = ? AND date = ? AND type = 'laboratoire' AND COALESCE(deleted, 0) = 0");
    $st->bind_param('is', $code, $date); $st->execute();
    $ordered = []; $res = $st->get_result(); while ($r = $res->fetch_assoc()) $ordered[(int) $r['item']] = true; $st->close();
    if (!$ordered) lab_fail(404, 'No laboratory order for this patient on that day.');
    $clean = [];
    foreach ($rejects as $rj) {
        $eid = (int) ($rj['exam_id'] ?? 0); $rs = (string) ($rj['reason'] ?? ''); $nt = trim((string) ($rj['note'] ?? ''));
        if (!isset($ordered[$eid])) lab_fail(400, 'A rejected test is not on the order.');
        if (!isset(lab_reject_reasons()[$rs])) lab_fail(400, 'Every rejected test needs a reason.');
        if ($rs === 'other' && $nt === '') lab_fail(400, 'Say why the test is rejected (reason Other).');
        $clean[$eid] = [$rs, $nt];
    }
    if (!lab_status_ensure($link)) lab_fail(500, 'The status table is not available.');
    foreach ($clean as $eid => $x) {
        if (!lab_status_log($link, $code, $date, 'rejected', $x[0], $x[1], $user, $eid)) lab_fail(500, 'A rejection could not be saved: ' . $link->error);
    }
    if (!lab_status_log($link, $code, $date, 'progress', '', count($clean) ? count($clean) . ' rejected at reception' : '', $user)) lab_fail(500, 'The status could not be saved: ' . $link->error);
    $v = lab_status_of($link, $code, $date);
    echo json_encode(['status' => 'receive', 'rejected' => count($clean), 'visit' => ['status' => $v['status'], 'received' => $v['received'], 'rejected' => count($v['rejected']), 'ordered' => $v['ordered']]], JSON_UNESCAPED_UNICODE);
    exit;
} else {
    if (!in_array($status, ['progress', 'pending'], true)) lab_fail(400, 'Rejection is done test by test.');
    $st = $link->prepare("SELECT COUNT(*) FROM orders WHERE client_id = ? AND date = ? AND type = 'laboratoire'");
    $st->bind_param('is', $code, $date); $st->execute(); $st->bind_result($n); $st->fetch(); $st->close();
    if (!$n) lab_fail(404, 'No laboratory order for this patient on that day.');
}

if (!lab_status_ensure($link) || !lab_status_log($link, $code, $date, $status, $reason, $note, $user, $exam ?: null)) {
    lab_fail(500, 'The status could not be saved: ' . $link->error);
}

$v = lab_status_of($link, $code, $date);
$rej = $exam > 0 ? ($v['rejected'][$exam] ?? null) : null;
echo json_encode([
    'status'  => $status,
    'exam_id' => $exam ?: null,
    'test'    => $exam > 0 ? [
        'rejected'     => $rej !== null,
        'reason'       => $rej['reason'] ?? '',
        'reason_label' => $rej ? (lab_reject_reasons()[$rej['reason']] ?? '') : '',
        'note'         => $rej['note'] ?? '',
        'by'           => $rej['fullname'] ?? '',
        'at'           => $rej ? date('H:i', strtotime($rej['created_at'])) : '',
    ] : null,
    'visit'   => [
        'status'   => $v['status'],
        'label'    => lab_status_labels()[$v['status']],
        'received' => $v['received'],
        'rejected' => count($v['rejected']),
        'ordered'  => $v['ordered'],
        'results'  => $v['results'],
        'text'     => lab_status_text($v),
        'badge'    => lab_status_badge($v['status'], $v['status'] === 'progress' ? $v['results'] . '/' . $v['ordered'] : ''),
    ],
], JSON_UNESCAPED_UNICODE);
