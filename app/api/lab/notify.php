<?php
/**
 * app/api/lab/notify.php - laboratory answers for the clinician (3 Dec 2026).
 * Polled by js/lab-notify.js on the consultation pages (care sidebar).
 *   GET ?service=<page service>&since=<last lab_visit_status.id seen>
 * Returns the laboratory events after `since` for the patients of this clinician: visits the lab
 * completed (results sent back) and examinations it rejected, from lab_visit_status (written by the
 * lab's "Complete visit" button and its reject action). A patient is "mine" when I ordered one of
 * the lab examinations of that visit, or the patient is in my page's service queue that day.
 * Read only. Does not count as activity for the 15-minute sign-out.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require __DIR__ . '/../../../api_auth_guard.php';
$uid = (int) ($_SESSION['user_id'] ?? 0);
session_write_close();
require_once __DIR__ . '/../../../link2.php';

$service = (int) ($_GET['service'] ?? 0);
$since = max(0, (int) ($_GET['since'] ?? 0));

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $last = (int) $db->query("SELECT COALESCE(MAX(id), 0) FROM lab_visit_status")->fetchColumn();
    // first call from this browser: show what the lab answered in the last 3 hours, nothing older
    if ($since === 0) { $q = $db->prepare("SELECT COALESCE(MIN(id) - 1, ?) FROM lab_visit_status WHERE created_at >= NOW() - INTERVAL 3 HOUR"); $q->execute([$last]); $since = (int) $q->fetchColumn(); }
    if ($since >= $last) { echo json_encode(['ok' => true, 'last' => $last, 'items' => []]); exit; }

    $st = $db->prepare("SELECT s.id, s.client_id, s.date, s.status, s.exam_id, s.reason, s.note, s.created_at,
                               p.beneficiary AS name, u.fullname AS lab_user, a.act AS exam
                          FROM lab_visit_status s
                          JOIN patients p ON p.patient_id = s.client_id
                          LEFT JOIN users u ON u.id = s.user_id
                          LEFT JOIN acts a ON a.act_id = s.exam_id
                         WHERE s.id > ? AND s.id <= ? AND s.created_at >= NOW() - INTERVAL 12 HOUR
                           AND ((s.status = 'completed' AND s.exam_id IS NULL) OR s.status = 'rejected')
                           AND (EXISTS (SELECT 1 FROM orders o WHERE o.date = s.date AND o.client_id = s.client_id AND o.type = 'laboratoire' AND o.user = ?)
                                OR EXISTS (SELECT 1 FROM clientts c WHERE c.date = s.date AND c.client_id = s.client_id AND c.service_id = ? AND (c.deleted IS NULL OR c.deleted = 0)))
                         ORDER BY s.id LIMIT 30");
    $st->execute([$since, $last, $uid, $service]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    $count = $db->prepare("SELECT
            (SELECT COUNT(*) FROM orders WHERE client_id = ? AND date = ? AND type = 'laboratoire' AND item NOT IN (288)) AS ordered,
            (SELECT COUNT(*) FROM lab_results WHERE client_id = ? AND date = ? AND (deleted IS NULL OR deleted = 0)
                AND (COALESCE(pos_neg_result, '') <> '' OR COALESCE(comment, '') <> '')) AS results");
    /* one card per visit and kind: the Complete button pressed twice must not notify twice */
    $byKey = [];
    foreach ($rows as $r) $byKey[$r['client_id'] . '|' . $r['date'] . '|' . $r['status'] . '|' . (string) $r['exam_id']] = $r;
    $rows = array_values($byKey);
    $reasons = ['no_sample' => 'No sample or insufficient sample', 'no_reagents' => 'No reagents', 'no_payment' => 'Payment not made', 'other' => 'Other'];
    $items = [];
    foreach ($rows as $r) {
        $count->execute([(string) $r['client_id'], $r['date'], (string) $r['client_id'], $r['date']]);
        $c = $count->fetch(PDO::FETCH_ASSOC) ?: ['ordered' => 0, 'results' => 0];
        $items[] = [
            'id'      => (int) $r['id'],
            'client'  => (int) $r['client_id'],
            'name'    => (string) $r['name'],
            'date'    => (string) $r['date'],
            'kind'    => $r['status'] === 'completed' ? 'results' : 'rejected',
            'exam'    => $r['exam'] !== null ? (string) $r['exam'] : null,
            'reason'  => $r['status'] === 'rejected' ? trim(($reasons[(string) $r['reason']] ?? (string) $r['reason']) . ((string) $r['note'] !== '' ? ': ' . $r['note'] : '')) : '',
            'at'      => substr((string) $r['created_at'], 11, 5),
            'by'      => (string) ($r['lab_user'] ?? ''),
            'ordered' => (int) $c['ordered'],
            'results' => (int) $c['results'],
        ];
    }
    echo json_encode(['ok' => true, 'last' => $last, 'items' => $items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[lab notify] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not read the laboratory answers']);
}
