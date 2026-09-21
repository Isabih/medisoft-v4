<?php
/**
 * lab_status_get.php - read the status of one laboratory visit (JSON).
 *   GET code, date
 * Used by the results page after a save, and available to any other module.
 */
require_once __DIR__ . '/lab_auth.php';
include __DIR__ . '/../../link.php';
require_once __DIR__ . '/lab_view_helpers.php';
require_once __DIR__ . '/lab_status.php';

header('Content-Type: application/json; charset=utf-8');
$code = (int) ($_GET['code'] ?? 0);
$date = lab_date($_GET['date'] ?? '', '');
if ($code <= 0 || $date === '') { http_response_code(400); echo json_encode(['status' => 'error', 'message' => 'Missing patient or date.']); exit; }

$v = lab_status_of($link, $code, $date);
$reasons = lab_reject_reasons();
$rejected = [];
foreach ($v['rejected'] as $examId => $r) {
    $rejected[] = ['exam_id' => (int) $examId, 'reason' => $r['reason'], 'reason_label' => $reasons[$r['reason']] ?? '', 'note' => $r['note'] ?? '', 'by' => $r['fullname'] ?? '', 'at' => $r['created_at']];
}
echo json_encode([
    'code' => $code, 'date' => $date,
    'visit' => [
        'status'   => $v['status'],
        'label'    => lab_status_labels()[$v['status']],
        'received' => $v['received'],
        'received_at' => $v['log'] && lab_status_received($v['log']) ? $v['log']['created_at'] : null,
        'received_by' => $v['log'] && lab_status_received($v['log']) ? ($v['log']['fullname'] ?? '') : '',
        'rejected' => count($v['rejected']),
        'ordered'  => $v['ordered'],
        'results'  => $v['results'],
        'text'     => lab_status_text($v),
        'badge'    => lab_status_badge($v['status'], $v['status'] === 'progress' ? $v['results'] . '/' . $v['ordered'] : ''),
    ],
    'rejected_tests' => $rejected,
], JSON_UNESCAPED_UNICODE);
