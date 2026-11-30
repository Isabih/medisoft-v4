<?php
/* =============================================================================
   /api/labs.php - FP lab requests, the lab pending list, results, POC entry
   -----------------------------------------------------------------------------
   Host mechanics (read from laboratory/ and app/models):
     * A lab request IS an invoice line: orders.type = 'laboratoire',
       item = acts.act_id. The lab's pending list is
       orders WHERE type='laboratoire' AND done=0 AND discharge=0 (per date),
       so a line written by api/billing.php lands there automatically.
     * A result is a lab_results row (client_id, exam_id, pos_neg_result,
       comment, date, exam = tech name, lab_tech = user id, service):
       pos_neg_result 1 = positive, 3 = negative, 2 = see comment
       (rapid: "Indeterminate"), blood groups as literal text.
     * Point-of-care tests carry acts.rapid = 1; the host lets the ordering
       nurse record those herself (RapidTestModel) - we do the same, and mark
       the order done so the lab does not redo it.

   GET  ?view=catalog&patient_id|upid   lab acts priced for the patient, with
                                        the FP quick-pick subset and rapid flag
   GET  ?view=orders&patient_id|upid&date=YYYY-MM-DD
                                        the patient's lab lines for that date,
                                        each with its status / result, plus
                                        earlier results (90 days)
   POST {patient_id|upid, date, act_id, result: 1|2|3, comment?}
                                        record a POC result (acts.rapid = 1 only)
   Requests themselves go through api/billing.php (kind 'act', a
   'laboratoire' act) so pricing, dedupe and the audit log stay in one place.
   ============================================================================= */
require __DIR__ . '/config.php';

/* Lab orders are PF-service orders too - see FP_SERVICE_ID in site-constants.php. */

/* same price map as billing.php - keep in step with app/models/Consult.php */
/* Price column resolution lives in api/config.php (fp_insurance_for_patient) */

/* Point-of-care (rapid) tests. The host flags them with acts.rapid = 1 but
   that column does not exist on every facility database (not on zaza_445),
   so we also recognise them by name. Edit this list to fit the facility. */
const FP_POC_NAMES = ['rapid', 'tdr', 'Pregnancy test', 'Syphilis', 'Hepatitis b virus surface', 'Hiv 1 2',
                      'Urine dipstick', 'Capillary blood sugar', 'Qualitative dipstick', 'Ag malaria'];
function lab_has_rapid_column(PDO $pdo): bool {
    static $has = null;
    if ($has === null) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'acts' AND column_name = 'rapid'");
        $st->execute();
        $has = (int)$st->fetchColumn() > 0;
    }
    return $has;
}
function lab_is_poc(array $act): bool {
    if (isset($act['rapid']) && (int)$act['rapid'] === 1) return true;
    $name = (string)($act['act'] ?? '');
    foreach (FP_POC_NAMES as $frag) if (stripos($name, $frag) !== false) return true;
    return false;
}

/* FP quick picks - matched by name fragment against acts (type laboratoire) */
const FP_LAB_QUICK = [
    'Pregnancy test', 'Hemoglobin', 'Hiv 1 2 rapid test', 'Syphilis', 'Hepatitis b virus surface',
    'Urinalysis', 'Cervical/vaginal/urethral swab', 'Glucose', 'Full blood count', 'Abo and rh',
];

function lab_resolve_patient(PDO $pdo, mixed $patientId, mixed $upid): int {
    $id = (int)$patientId;
    $upid = trim((string)$upid);
    if ($id <= 0 && $upid !== '') {
        $st = $pdo->prepare("SELECT patient_id FROM upid_patients WHERE upid = ? LIMIT 1");
        $st->execute([$upid]);
        $id = (int)$st->fetchColumn();
        if ($id <= 0 && preg_match('/^PID-(\d+)$/', $upid, $m)) $id = (int)$m[1];
    }
    if ($id <= 0) json_error('patient_id or upid required', 422);
    return $id;
}

function lab_price_column(PDO $pdo, int $patientId): string {
    return fp_insurance_for_patient($pdo, $patientId)['priceColumn'];
}

/* Turn a lab_results row into something a nurse can read */
function lab_interpret(?array $r): ?array {
    if (!$r) return null;
    $v = trim((string)$r['pos_neg_result']);
    $c = trim((string)($r['comment'] ?? ''));
    if ($v === '1') { $label = 'Positive'; $tone = 'bad'; }
    elseif ($v === '3') { $label = 'Negative'; $tone = 'ok'; }
    elseif ($v === '2') { $label = $c !== '' && strcasecmp($c, '2') !== 0 ? $c : 'Indeterminate'; $tone = 'warn'; }
    elseif ($v === '' || $v === '0') { $label = $c !== '' ? $c : 'Recorded'; $tone = 'info'; }
    /* The host's RapidTestModel::insertLabResult() labels anything that is not
       1/2/3 as "Not Done" - 172 such rows here, all code 4. Printing the digit
       raw put a bare "4" on screen where a result belongs. */
    elseif (ctype_digit($v)) { $label = 'Not done'; $tone = 'info'; }
    else { $label = $v; $tone = 'info'; }   /* blood groups and other text results */
    /* our own POC rows store "Label - note"; show only the note */
    if ($c !== '' && stripos($c, $label . ' - ') === 0) $c = trim(substr($c, strlen($label) + 3));
    return [
        'code' => $v, 'label' => $label, 'tone' => $tone,
        'comment' => ($c !== '' && strcasecmp($c, $label) !== 0 && $c !== $v) ? $c : '',
        'by' => urldecode(str_replace('+', ' ', (string)($r['exam'] ?? ''))),   /* the host stores it urlencoded */
        'at' => (string)($r['time'] ?? '') !== '' && (string)($r['time'] ?? '') !== '0000-00-00 00:00:00' ? substr((string)$r['time'], 0, 16) : (string)($r['date'] ?? ''),
    ];
}

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* ============================== GET ======================================= */
if ($method === 'GET') {
    $view = $_GET['view'] ?? 'orders';
    $patientId = lab_resolve_patient($pdo, $_GET['patient_id'] ?? 0, $_GET['upid'] ?? '');
    $col = lab_price_column($pdo, $patientId);

    if ($view === 'catalog') {
        $q = trim((string)($_GET['q'] ?? ''));
        $rapidCol = lab_has_rapid_column($pdo) ? 'rapid' : '0 AS rapid';
        $sql = "SELECT act_id, act, insured, $rapidCol, $col AS price FROM acts WHERE type = 'laboratoire'";
        $args = [];
        if ($q !== '') { $sql .= " AND act LIKE ?"; $args[] = '%' . $q . '%'; }
        $sql .= " ORDER BY act ASC" . ($q !== '' ? " LIMIT 20" : "");
        $st = $pdo->prepare($sql);
        $st->execute($args);
        $all = array_map(fn ($a) => [
            'actId' => (int)$a['act_id'], 'label' => (string)$a['act'], 'insured' => (int)$a['insured'],
            'rapid' => lab_is_poc($a), 'price' => (float)$a['price'],
        ], $st->fetchAll());
        $quick = [];
        if ($q === '') {
            foreach (FP_LAB_QUICK as $frag) {
                foreach ($all as $a) {
                    if (stripos($a['label'], $frag) !== false) { $quick[$a['actId']] = $a; break; }
                }
            }
        }
        json_ok(['acts' => $all, 'quick' => array_values($quick), 'priceColumn' => $col]);
    }

    if ($view !== 'orders') json_error('Unknown view');
    $date = date_param('date', date('Y-m-d'));

    $rapidCol = lab_has_rapid_column($pdo) ? 'a.rapid' : '0 AS rapid';
    $st = $pdo->prepare(
        "SELECT o.order_id, o.item AS act_id, o.quantity, o.unityp, o.done, o.time, a.act, $rapidCol, a.insured,
                r.pos_neg_result, r.comment, r.exam, r.date AS r_date, r.time AS r_time
         FROM orders o
         JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
         LEFT JOIN lab_results r ON r.client_id = o.client_id AND r.exam_id = o.item AND r.date = o.date
         WHERE o.client_id = ? AND o.date = ? AND o.type = 'laboratoire' AND o.deleted = 0
         ORDER BY o.time ASC");
    $st->execute([$patientId, $date]);
    $today = [];
    foreach ($st->fetchAll() as $r) {
        $res = $r['pos_neg_result'] !== null ? lab_interpret([
            'pos_neg_result' => $r['pos_neg_result'], 'comment' => $r['comment'], 'exam' => $r['exam'],
            'date' => $r['r_date'], 'time' => $r['r_time']]) : null;
        $today[] = [
            'orderId' => (int)$r['order_id'], 'actId' => (int)$r['act_id'], 'label' => (string)$r['act'],
            'rapid' => lab_is_poc($r), 'price' => (float)$r['unityp'], 'quantity' => (int)$r['quantity'],
            'done' => (int)($r['done'] ?? 0) === 1, 'requestedAt' => (string)$r['time'],
            'status' => $res ? 'resulted' : 'pending', 'result' => $res,
        ];
    }

    /* Earlier results for context (last 90 days, other dates) - ONLY for exams
       selected in Family Planning, since 2026-09-13. The join to `orders` with
       service = FP_SERVICE_ID is what enforces that. Without it this read the
       client's entire laboratory history from every department, and the drawer
       filled with tests ordered in OPD and antenatal care that nobody had
       requested here. Same change as the LABORATORY card in api/overview.php. */
    $st = $pdo->prepare(
        "SELECT r.exam_id, r.pos_neg_result, r.comment, r.exam, r.date, r.time, a.act
         FROM lab_results r
         JOIN acts a ON a.act_id = r.exam_id
         JOIN orders o ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
                      AND o.type = 'laboratoire' AND o.deleted = 0 AND o.service = ?
         WHERE r.client_id = ? AND r.date <> ? AND r.date >= DATE_SUB(?, INTERVAL 90 DAY)
         ORDER BY r.date DESC, r.time DESC LIMIT 20");
    $st->execute([FP_SERVICE_ID, $patientId, $date, $date]);
    $earlier = [];
    foreach ($st->fetchAll() as $r) {
        $earlier[] = ['actId' => (int)$r['exam_id'], 'label' => (string)$r['act'], 'date' => (string)$r['date'], 'result' => lab_interpret($r)];
    }

    json_ok(['patientId' => $patientId, 'date' => $date, 'today' => $today, 'earlier' => $earlier,
             'pendingCount' => count(array_filter($today, fn ($t) => $t['status'] === 'pending'))]);
}

/* ============================== POST (POC result) ========================= */
if ($method !== 'POST') json_error('Method not allowed', 405);

$b = request_body();
$patientId = lab_resolve_patient($pdo, $b['patient_id'] ?? 0, $b['upid'] ?? '');
$date = (string)($b['date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) json_error('Bad date format, expected YYYY-MM-DD');
$actId = (int)($b['act_id'] ?? 0);
$result = (string)($b['result'] ?? '');
$comment = trim((string)($b['comment'] ?? ''));
if ($actId <= 0) json_error('act_id required');
if (!in_array($result, ['1', '2', '3'], true)) json_error('result must be 1 (positive), 3 (negative) or 2 (indeterminate)');

$rapidCol = lab_has_rapid_column($pdo) ? 'rapid' : '0 AS rapid';
$st = $pdo->prepare("SELECT act_id, act, $rapidCol FROM acts WHERE act_id = ? AND type = 'laboratoire' LIMIT 1");
$st->execute([$actId]);
$act = $st->fetch();
if (!$act) json_error('Not a lab test', 404);
if (!lab_is_poc($act)) json_error('"' . $act['act'] . '" is not a point-of-care test - the laboratory records its result', 403);

$st = $pdo->prepare("SELECT order_id FROM orders WHERE client_id = ? AND item = ? AND type = 'laboratoire' AND date = ? AND deleted = 0 LIMIT 1");
$st->execute([$patientId, $actId, $date]);
$orderId = (int)$st->fetchColumn();
if ($orderId <= 0) json_error('Request the test first (Confirm & bill) - no order line for it today', 409);

$label = $result === '1' ? 'Positive' : ($result === '3' ? 'Negative' : 'Indeterminate');
$storedComment = $comment !== '' ? $label . ' - ' . $comment : $label;
$userId = current_provider_id();
$userName = current_provider_name() ?: 'FP nurse';

$pdo->beginTransaction();
try {
    $st = $pdo->prepare("SELECT test_id FROM lab_results WHERE client_id = ? AND exam_id = ? AND date = ? LIMIT 1");
    $st->execute([$patientId, $actId, $date]);
    if ($st->fetchColumn()) {
        $pdo->prepare("UPDATE lab_results SET pos_neg_result = ?, comment = ?, exam = ?, lab_tech = ?, time = ? WHERE client_id = ? AND exam_id = ? AND date = ?")
            ->execute([$result, $storedComment, $userName, $userId, date('Y-m-d H:i:s'), $patientId, $actId, $date]);
        $outcome = 'updated';
    } else {
        $pdo->prepare("INSERT INTO lab_results (client_id, exam_id, pos_neg_result, service, exam, comment, date, time, lab_tech) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$patientId, $actId, $result, FP_SERVICE_ID, $userName, $storedComment, $date, date('Y-m-d H:i:s'), $userId]);
        $outcome = 'created';
    }
    /* the POC test is resolved at the point of care: take it off the lab's pending list */
    try { $pdo->prepare("UPDATE orders SET done = 1 WHERE order_id = ?")->execute([$orderId]); } catch (PDOException $e) { /* column optional */ }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('Could not save the result: ' . $e->getMessage(), 500);
}

json_ok(['orderId' => $orderId, 'actId' => $actId, 'label' => $act['act'], 'outcome' => $outcome,
         'result' => lab_interpret(['pos_neg_result' => $result, 'comment' => $storedComment, 'exam' => $userName, 'date' => $date, 'time' => date('H:i:s')])]);
