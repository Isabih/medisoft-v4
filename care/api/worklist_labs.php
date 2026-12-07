<?php
/* care/api/worklist_labs.php - detail behind the worklist "Labs" chip (3 Dec 2026).
   Read only. GET ?service=&date= : the patients of this service's queue that day with laboratory
   orders (same rule as api/worklist.php: orders type laboratoire, not deleted), each with the
   examinations ordered and, for each, the result on file (lab_results, same exam, same day) or the
   lab's rejection (lab_visit_status). */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
session_start();
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'Not logged in']); exit; }
session_write_close();
define('MS_IDLE_OFF', true);
require_once __DIR__ . '/../../link.php';

$service = (int) ($_GET['service'] ?? 0);
$date = (string) ($_GET['date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Bad date']); exit; }

try {
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $q = $dbh->prepare("SELECT DISTINCT c.client_id, p.beneficiary AS name, p.sex, p.age AS dob
                          FROM clientts c JOIN patients p ON p.patient_id = c.client_id
                         WHERE c.service_id = ? AND c.`date` = ? AND (c.deleted IS NULL OR c.deleted = 0)");
    $q->execute([$service, $date]);
    $pat = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $pat[(int) $r['client_id']] = $r;
    if (!$pat) { echo json_encode(['ok' => true, 'patients' => []]); exit; }
    $ids = array_map('strval', array_keys($pat));
    $in = implode(',', array_fill(0, count($ids), '?'));

    /* examinations ordered */
    $o = $dbh->prepare("SELECT o.order_id, o.client_id, o.item, o.time, a.act, u.fullname AS orderer
                          FROM orders o LEFT JOIN acts a ON a.act_id = o.item LEFT JOIN users u ON u.id = o.user
                         WHERE o.client_id IN ($in) AND o.`date` = ? AND o.type = 'laboratoire' AND o.deleted = 0
                         ORDER BY o.order_id");
    $o->execute(array_merge($ids, [$date]));
    $exams = [];
    foreach ($o->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $k = (int) $r['client_id'] . '|' . $r['item'];
        if (isset($exams[$k])) continue;                      // one line per examination
        $exams[$k] = ['client' => (int) $r['client_id'], 'exam_id' => (int) $r['item'], 'exam' => (string) ($r['act'] ?? ('Exam ' . $r['item'])),
                      'ordered_at' => substr((string) $r['time'], 11, 5) ?: substr((string) $r['time'], 0, 5), 'orderer' => (string) ($r['orderer'] ?? ''),
                      'results' => [], 'rejected' => null];
    }

    /* results on file */
    $r = $dbh->prepare("SELECT lr.client_id, lr.exam_id, lr.pos_neg_result, lr.comment, lr.time, ut.fullname AS tech
                          FROM lab_results lr LEFT JOIN users ut ON ut.id = lr.lab_tech
                         WHERE lr.client_id IN ($in) AND DATE(lr.`date`) = ? AND (lr.deleted IS NULL OR lr.deleted = 0)
                         ORDER BY lr.test_id");
    $r->execute(array_merge($ids, [$date]));
    foreach ($r->fetchAll(PDO::FETCH_ASSOC) as $x) {
        $k = (int) $x['client_id'] . '|' . (int) $x['exam_id'];
        if (!isset($exams[$k])) continue;
        $v = (string) $x['pos_neg_result']; $c = trim((string) $x['comment']);
        if ($v === '3') $txt = 'Negative';
        elseif ($v === '1') $txt = 'Positive';
        elseif ($v === '2') $txt = $c;
        else $txt = trim($v . ($c !== '' && $c !== $v ? ' ' . $c : ''));
        if ($txt === '' && $c !== '') $txt = $c;
        if ($txt === '') continue;
        $exams[$k]['results'][] = ['text' => $txt, 'flag' => $v === '1' ? 'pos' : ($v === '3' ? 'neg' : ''),
                                   'at' => substr((string) $x['time'], 11, 5) ?: (string) $x['time'], 'tech' => (string) ($x['tech'] ?? '')];
    }

    /* rejected examinations (latest row per exam) */
    try {
        $s = $dbh->prepare("SELECT s.client_id, s.exam_id, s.status, s.reason, s.note
                              FROM lab_visit_status s
                              JOIN (SELECT client_id, exam_id, MAX(id) id FROM lab_visit_status WHERE `date` = ? AND exam_id IS NOT NULL GROUP BY client_id, exam_id) l ON l.id = s.id");
        $s->execute([$date]);
        $reasons = ['no_sample' => 'No sample or insufficient sample', 'no_reagents' => 'No reagents', 'no_payment' => 'Payment not made', 'other' => 'Other'];
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $x) {
            $k = (int) $x['client_id'] . '|' . (int) $x['exam_id'];
            if ($x['status'] === 'rejected' && isset($exams[$k]))
                $exams[$k]['rejected'] = trim(($reasons[(string) $x['reason']] ?? (string) $x['reason']) . ((string) $x['note'] !== '' ? ': ' . $x['note'] : ''));
        }
    } catch (Throwable $e) { /* no status table yet */ }

    $out = [];
    foreach ($exams as $e) {
        $c = $e['client'];
        if (!isset($out[$c])) $out[$c] = ['client_id' => $c, 'name' => (string) $pat[$c]['name'], 'sex' => (string) $pat[$c]['sex'], 'dob' => (string) $pat[$c]['dob'], 'exams' => [], 'n' => 0, 'back' => 0, 'rejected' => 0];
        unset($e['client']);
        $out[$c]['exams'][] = $e;
        $out[$c]['n']++;
        if ($e['results']) $out[$c]['back']++;
        elseif ($e['rejected'] !== null) $out[$c]['rejected']++;
    }
    echo json_encode(['ok' => true, 'patients' => array_values($out)], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[worklist labs] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'The laboratory detail could not be read']);
}
