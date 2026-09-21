<?php
// Growth/history API. Read-only vitals history and past visits for the care modal.

header('Content-Type: application/json');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
require_once __DIR__ . '/../../link.php';   // supplies $dbh (PDO)
require_once __DIR__ . '/hz_clinical.php';  // hz_real_datetime()

$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
if ($patient_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing patient_id']);
    exit;
}

try {
    $stmt = $dbh->prepare("
        SELECT DATE(`date`) AS d, vital_id, `value`, created_at
        FROM vital_sign
        WHERE patient_id = :pid
          AND vital_id IN (1, 2, 3, 5, 11, 12, 20, 27, 28, 29, 30)
          AND `date` > '1970-01-01'
        ORDER BY `date` ASC, created_at ASC
    ");
    $stmt->execute([':pid' => $patient_id]);

    $keys = [3 => 'weight', 2 => 'height', 1 => 'bmi', 27 => 'muac', 29 => 'temp', 11 => 'systolic', 12 => 'diastolic',
             5 => 'resp', 20 => 'spo2', 28 => 'pain', 30 => 'hr'];
    $blank = ['date' => null];
    foreach ($keys as $k) $blank[$k] = null;

    $byDate = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $d = $r['d'];
        if (!isset($byDate[$d])) { $byDate[$d] = $blank; $byDate[$d]['date'] = $d; }
        $v = is_numeric($r['value']) ? (float)$r['value'] : null;
        if ($v === null) continue;
        $k = $keys[(int)$r['vital_id']] ?? null;
        if ($k) $byDate[$d][$k] = $v;   // later rows on the same day win
    }
    $q = $dbh->prepare("SELECT DISTINCT DATE(`date`) AS d FROM clientts WHERE client_id = :pid AND `date` > '1970-01-01' AND (deleted IS NULL OR deleted = 0)");
    try {
        $q->execute([':pid' => $patient_id]);
        while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
            if (!isset($byDate[$r['d']])) { $byDate[$r['d']] = $blank; $byDate[$r['d']]['date'] = $r['d']; }
        }
    } catch (Throwable $e) { /* clientts.deleted may not exist on this site: visits list is optional */ }
    ksort($byDate);

    /* ---- past records: one entry per previous visit date ---- */
    $history = [];
    if (isset($_GET['history'])) {
        /* today's own visit is shown elsewhere in the modal, so it is dropped from
           "past records". Validate the format: an unparseable value would silently
           fail to match a key and today's visit would appear twice. */
        $today = (isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']))
               ? $_GET['date'] : null;

        /* One row per previous visit date. The deleted filter is applied in a
           separate clause so a site whose clientts has no `deleted` column still
           gets its history rather than a 500 -- the same degrade the vitals query
           above does. A cancelled queue row is not a visit. */
        $visitSql = "
            SELECT DATE(c.`date`) AS d, MAX(s.service) AS service, MAX(c.token_end) AS token_end
            FROM clientts c
            LEFT JOIN services s ON c.service_id = s.id
            WHERE c.client_id = :pid AND c.`date` > '1970-01-01' %s
            GROUP BY DATE(c.`date`)
            ORDER BY d DESC
            LIMIT 40
        ";
        try {
            $vs = $dbh->prepare(sprintf($visitSql, 'AND (c.deleted IS NULL OR c.deleted = 0)'));
            $vs->execute([':pid' => $patient_id]);
        } catch (Throwable $e) {
            $vs = $dbh->prepare(sprintf($visitSql, ''));
            $vs->execute([':pid' => $patient_id]);
        }
        while ($r = $vs->fetch(PDO::FETCH_ASSOC)) {
            $history[$r['d']] = [
                'date' => $r['d'], 'service' => $r['service'], 'completed' => hz_real_datetime($r['token_end']) !== null,
                'diagnoses' => [], 'medicines' => [], 'labs' => [], 'billed' => null,
            ];
        }

        // principal diagnoses
        try {
            $dq = $dbh->prepare("
                SELECT DATE(dc.`date`) AS d, dg.english AS name
                FROM diag_client dc
                LEFT JOIN diags dg ON dg.id = dc.diag_id
                WHERE dc.client_id = :pid AND dc.deleted = 0 AND dc.`date` > '1970-01-01'
                ORDER BY dc.`date` DESC LIMIT 400
            ");
            $dq->execute([':pid' => $patient_id]);
            while ($r = $dq->fetch(PDO::FETCH_ASSOC)) {
                if (!isset($history[$r['d']])) continue;
                if ($r['name'] !== null && !in_array($r['name'], $history[$r['d']]['diagnoses'], true)) {
                    $history[$r['d']]['diagnoses'][] = $r['name'];
                }
            }
        } catch (Throwable $e) { /* diagnosis history is optional */ }

        // medicines dispensed, and what the visit cost
        try {
            $mq = $dbh->prepare("
                SELECT DATE(o.`date`) AS d, o.type, o.quantity, o.unityp, p.description AS name
                FROM orders o
                LEFT JOIN products p ON p.prod_id = o.item AND o.type = 'med'
                WHERE o.client_id = :pid AND o.deleted = 0 AND o.`date` > '1970-01-01'
                  AND o.type <> 'TM'
                ORDER BY o.`date` DESC LIMIT 1200
            ");
            $mq->execute([':pid' => $patient_id]);
            while ($r = $mq->fetch(PDO::FETCH_ASSOC)) {
                if (!isset($history[$r['d']])) continue;
                $history[$r['d']]['billed'] = (float) $history[$r['d']]['billed'] + ((float) $r['quantity'] * (float) $r['unityp']);
                if ($r['type'] === 'med' && $r['name'] !== null) {
                    $q = (float) $r['quantity'];
                    $line = $r['name'] . ($q > 0 ? ' ×' . rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.') : '');
                    if (!in_array($line, $history[$r['d']]['medicines'], true)) $history[$r['d']]['medicines'][] = $line;
                }
            }
        } catch (Throwable $e) { /* order history is optional */ }

        try {
            $lq = $dbh->prepare("
                SELECT DATE(o.`date`) AS d, a.act AS name, r.pos_neg_result AS res, r.comment AS cmt
                FROM orders o
                LEFT JOIN acts a ON a.act_id = o.item
                LEFT JOIN lab_results r ON r.exam_id = o.item AND r.client_id = o.client_id AND DATE(r.`date`) = DATE(o.`date`)
                WHERE o.client_id = :pid AND o.deleted = 0 AND o.type = 'laboratoire' AND o.`date` > '1970-01-01'
                ORDER BY o.`date` DESC LIMIT 400
            ");
            $lq->execute([':pid' => $patient_id]);
            $seen = [];
            while ($r = $lq->fetch(PDO::FETCH_ASSOC)) {
                if (!isset($history[$r['d']]) || $r['name'] === null) continue;
                $key = $r['d'] . '|' . $r['name'];
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $res = $r['res'];
                if ($res === '1' || $res === 1)      $out = 'positive';
                elseif ($res === '3' || $res === 3)  $out = 'negative';
                elseif ($res === '2' || $res === 2)  $out = ($r['cmt'] !== null && $r['cmt'] !== '') ? $r['cmt'] : null;
                elseif ($res !== null && $res !== '') $out = (string) $res;   // blood group and the like
                else                                  $out = null;
                $history[$r['d']]['labs'][] = ['name' => $r['name'], 'result' => $out];
            }
        } catch (Throwable $e) { /* lab history is optional */ }

        if ($today !== null) unset($history[$today]);
        $history = array_values($history);
    }

    echo json_encode(['status' => 'success', 'data' => array_values($byDate), 'history' => $history]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Query failed']);
}
