<?php

/* Shared Medisoft laboratory queue - same logic as prep/api/index.php
   lab-acts / lab-orders / lab-latest / lab-result: orders of
   type 'laboratoire' land in the real laboratory workbench queue and
   point-of-care (rapid) results write straight to lab_results.
   Difference vs PrEP: orders are tagged with the ARV/HIV service. */
class SharedLabController
{
    private function pdo(): PDO { return hiv_pdo(); }

    /* acts.rapid (point-of-care flag) does not exist in every centre's schema -
       falls back to the name-based check in labRapid(). */
    private function actsRapidSql(PDO $pdo, string $alias = ''): string
    {
        static $has = null;
        if ($has === null) {
            try { $has = (bool) $pdo->query("SHOW COLUMNS FROM acts LIKE 'rapid'")->fetchColumn(); }
            catch (Throwable $e) { $has = false; }
        }
        return $has ? ($alias !== '' ? $alias . '.' : '') . 'rapid' : '0 AS rapid';
    }

    /* insurance name -> acts price column (same mapping as APIs/opd/exam/addExamService.php) */
    private function priceCol(?string $ins): string
    {
        switch (strtoupper(trim((string) $ins))) {
            case 'MUSA': case 'CBHI': case 'MUTUELLE': case 'ALIGHT/UNHCR': return 'ta';
            case 'RSSB': case 'RAMA': return 'tc';
            case 'MMI': case 'UR': return 'tb';
            case 'MEDIPLAN': case 'SANLAM': case 'RADIANT': case 'PRIME': case 'UBF':
            case 'EDEN CARE': case 'EDENCARE': return 'td';
            case 'INDIGENT': case 'COMPASSION': case 'PRIVE': case 'PRISONER': return 'te';
            default: return 'ta';
        }
    }

    private function patientIns(PDO $pdo, int $pid): ?string
    {
        try {
            return $pdo->query("SELECT i.insurance FROM patients p
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE p.patient_id = " . $pid . " LIMIT 1")->fetchColumn() ?: null;
        } catch (Throwable $e) { return null; }
    }

    private function labRapid(array $a): bool
    {
        if (isset($a['rapid']) && (int) $a['rapid'] === 1) { return true; }
        $n = (string) ($a['act'] ?? '');
        foreach (['rapid', 'tdr', 'pregnancy test', 'syphilis', 'hepatitis b', 'hepatitis c', 'hiv 1 2'] as $f) {
            if (stripos($n, $f) !== false) { return true; }
        }
        return false;
    }

    private function labResult(?array $r): ?array
    {
        if (!$r) { return null; }
        $v = trim((string) ($r['pos_neg_result'] ?? ''));
        $c = trim((string) ($r['comment'] ?? ''));
        if ($v === '1') { $label = 'Positive'; $tone = 'bad'; }
        elseif ($v === '3') { $label = 'Negative'; $tone = 'ok'; }
        elseif ($v === '2') { $label = ($c !== '' && strcasecmp($c, '2') !== 0) ? $c : 'Indeterminate'; $tone = 'warn'; }
        elseif ($v === '' || $v === '0') { $label = $c !== '' ? $c : 'Recorded'; $tone = 'info'; }
        // single-digit codes keep the legacy "Not done" meaning; a real numeric
        // result (e.g. a creatinine "88") must reach the client as a value.
        elseif (is_numeric($v)) { $label = (ctype_digit($v) && strlen($v) === 1) ? 'Not done' : $v; $tone = 'info'; }
        else { $label = $v; $tone = 'info'; }
        if ($c !== '' && stripos($c, $label . ' - ') === 0) { $c = trim(substr($c, strlen($label) + 3)); }
        return ['code' => $v, 'label' => $label, 'tone' => $tone,
            'comment' => ($c !== '' && strcasecmp($c, $label) !== 0 && $c !== $v) ? $c : ''];
    }

    /* ART Initiation orders are tagged with the ARV service so they stay
       attributable to HIV Care in the shared orders queue. */
    private function serviceId(PDO $pdo): int
    {
        return (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%ARV%' LIMIT 1")->fetchColumn()
            ?: $pdo->query("SELECT id FROM services WHERE service LIKE '%HIV%' LIMIT 1")->fetchColumn() ?: 21);
    }

    private function sessionUid(PDO $pdo): int
    {
        if (session_status() === PHP_SESSION_NONE) { @session_name('PHPSESSID'); @session_start(); }
        $name = trim((string) ($_SESSION['name'] ?? ($_SESSION['valid_user'] ?? '')));
        if ($name === '') { return 0; }
        $q = $pdo->prepare("SELECT id FROM users WHERE fullname = ? OR username = ? ORDER BY id LIMIT 1");
        $q->execute([$name, $name]);
        return (int) $q->fetchColumn();
    }

    /* Resolve the Medisoft patients.patient_id - same chain as the PrEP api
       (clientId -> nida -> name). No auto-create: an ART-initiation client is
       always an already-registered patient file. */
    private function resolvePatient(PDO $pdo, array $b): int
    {
        $pid = (int) ($b['clientId'] ?? 0);
        if ($pid > 0) { return $pid; }
        $nida = trim((string) ($b['nida'] ?? ''));
        $name = trim((string) ($b['clientName'] ?? ''));
        if ($nida !== '') { $pid = (int) $pdo->query("SELECT patient_id FROM patients WHERE nida = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
        if (!$pid && $nida !== '') { $pid = (int) $pdo->query("SELECT patient_id FROM patients WHERE CAST(patient_id AS CHAR) = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
        if (!$pid && $name !== '') {
            $pid = (int) $pdo->query("SELECT patient_id FROM patients WHERE beneficiary = " . $pdo->quote($name) .
                " OR CONCAT_WS(' ', family_name, given_name) = " . $pdo->quote($name) . " LIMIT 1")->fetchColumn();
        }
        return $pid;
    }

    private function day(?string $d): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) ? $d : date('Y-m-d');
    }

    // ---- Lab exam catalog (acts WHERE type='laboratoire'), priced for the client ----
    public function acts()
    {
        $pdo = $this->pdo();
        $client = (int) ($_GET['client'] ?? 0);
        $col = $client > 0 ? $this->priceCol($this->patientIns($pdo, $client)) : 'ta';
        $q = trim((string) ($_GET['q'] ?? ''));
        $sql = "SELECT act_id, act, insured, " . $this->actsRapidSql($pdo) . ", {$col} AS price FROM acts WHERE type = 'laboratoire'";
        $args = [];
        if ($q !== '') { $sql .= " AND act LIKE ?"; $args[] = '%' . $q . '%'; }
        $sql .= " ORDER BY act ASC" . ($q !== '' ? " LIMIT 30" : "");
        $st = $pdo->prepare($sql);
        $st->execute($args);
        $all = array_map(fn ($a) => [
            'actId' => (int) $a['act_id'], 'label' => (string) $a['act'],
            'insured' => (int) $a['insured'], 'rapid' => $this->labRapid($a), 'price' => (float) $a['price'],
        ], $st->fetchAll());
        // Baseline ART quick picks - first catalog hit per keyword group
        $quick = [];
        if ($q === '') {
            foreach (['Creatinine', 'Cd4', 'HIV Viral Load', 'Hepatitis b', 'Hepatitis c', 'Sgpt',
                      'Pregnancy', 'Syphilis', 'Urinalysis', 'Glucose', 'Hb', 'Chest'] as $frag) {
                foreach ($all as $a) {
                    if (stripos($a['label'], $frag) !== false && !isset($quick[$a['actId']])) { $quick[$a['actId']] = $a; break; }
                }
            }
        }
        hiv_json(['ok' => true, 'acts' => $all, 'quick' => array_values($quick), 'priceColumn' => $col]);
    }

    // ---- This client's lab orders + results for a date ----
    public function orders()
    {
        $pdo = $this->pdo();
        $client = (int) ($_GET['client'] ?? 0);
        if ($client <= 0) {
            $client = $this->resolvePatient($pdo, [
                'nida' => $_GET['nida'] ?? '',
                'clientName' => $_GET['clientName'] ?? '',
            ]);
        }
        $date = $this->day($_GET['date'] ?? '');
        $any = !empty($_GET['any']); // any=1 -> pending orders from the last 30 days, not only today
        if ($client <= 0) { hiv_fail('client not found - send the order first or pass clientName/nida', 422); }
        $svc = $this->serviceId($pdo);
        $st = $pdo->prepare("SELECT o.order_id, o.item AS act_id, o.quantity, o.unityp, o.done, o.time, o.service, o.date AS o_date, a.act, a.insured, " . $this->actsRapidSql($pdo, 'a') . ",
                r.pos_neg_result, r.comment, r.exam, r.time AS r_time
            FROM orders o
            JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
            LEFT JOIN lab_results r ON r.test_id = (
                SELECT r2.test_id FROM lab_results r2
                WHERE r2.client_id = o.client_id AND r2.exam_id = o.item AND r2.date >= o.date AND COALESCE(r2.deleted,0) = 0
                ORDER BY r2.date DESC, r2.time DESC LIMIT 1)
            WHERE o.client_id = ? AND " . ($any ? "o.date >= DATE_SUB(?, INTERVAL 30 DAY)" : "o.date = ?") . " AND o.type = 'laboratoire' AND o.deleted = 0
            ORDER BY o.time ASC");
        $st->execute([$client, $date]);
        $today = [];
        foreach ($st->fetchAll() as $r) {
            $res = $r['pos_neg_result'] !== null ? $this->labResult($r) : null;
            $today[] = [
                'orderId' => (int) $r['order_id'], 'actId' => (int) $r['act_id'], 'label' => (string) $r['act'],
                'rapid' => $this->labRapid($r), 'price' => (float) $r['unityp'], 'quantity' => (int) $r['quantity'],
                'date' => (string) ($r['o_date'] ?? $date),
                'done' => (int) ($r['done'] ?? 0) === 1, 'mine' => (int) $r['service'] === $svc,
                'status' => $res ? 'resulted' : 'pending', 'result' => $res,
            ];
        }
        // earlier results (last 90 days, other dates) - ARV-service orders only
        $st = $pdo->prepare("SELECT r.exam_id, r.pos_neg_result, r.comment, r.exam, r.date, a.act
            FROM lab_results r
            JOIN acts a ON a.act_id = r.exam_id
            JOIN orders o ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
                AND o.type = 'laboratoire' AND o.deleted = 0 AND o.service = ?
            WHERE r.client_id = ? AND r.date <> ? AND r.date >= DATE_SUB(?, INTERVAL 90 DAY)
            ORDER BY r.date DESC LIMIT 20");
        $st->execute([$svc, $client, $date, $date]);
        $earlier = array_map(fn ($r) => ['actId' => (int) $r['exam_id'], 'label' => (string) $r['act'],
            'date' => (string) $r['date'], 'result' => $this->labResult($r)], $st->fetchAll());
        hiv_json(['ok' => true, 'today' => $today, 'earlier' => $earlier, 'service' => $svc,
            'pendingCount' => count(array_filter($today, fn ($t) => $t['status'] === 'pending'))]);
    }

    // ---- Latest result per exam for a client (any service) ----
    public function latest()
    {
        $pdo = $this->pdo();
        $client = (int) ($_GET['client'] ?? 0);
        if ($client <= 0) {
            $client = $this->resolvePatient($pdo, [
                'nida' => $_GET['nida'] ?? '',
                'clientName' => $_GET['clientName'] ?? '',
            ]);
        }
        if ($client <= 0) { hiv_json(['ok' => true, 'results' => []]); }
        $st = $pdo->prepare("SELECT r.exam_id, r.pos_neg_result, r.comment, r.exam, r.date, r.time, a.act
            FROM lab_results r
            JOIN acts a ON a.act_id = r.exam_id
            JOIN (SELECT exam_id, MAX(CONCAT(date,' ',time)) AS mx FROM lab_results
                  WHERE client_id = ? AND COALESCE(deleted,0) = 0 GROUP BY exam_id) last
              ON last.exam_id = r.exam_id AND CONCAT(r.date,' ',r.time) = last.mx
            WHERE r.client_id = ? AND COALESCE(r.deleted,0) = 0
            ORDER BY r.date DESC LIMIT 60");
        $st->execute([$client, $client]);
        $rows = [];
        foreach ($st->fetchAll() as $r) {
            $rows[] = [
                'actId' => (int) $r['exam_id'], 'label' => (string) ($r['act'] ?: $r['exam']),
                'date' => (string) $r['date'], 'result' => $this->labResult($r),
                'comment' => (string) ($r['comment'] ?? ''), 'posNeg' => $r['pos_neg_result'],
            ];
        }
        hiv_json(['ok' => true, 'results' => $rows, 'clientId' => $client]);
    }

    // ---- Post lab requests to the laboratory queue (orders type='laboratoire') ----
    public function order()
    {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) { hiv_fail('Invalid JSON payload', 422); }
        $pdo = $this->pdo();
        $client = $this->resolvePatient($pdo, $body);
        $date = $this->day($body['date'] ?? '');
        $items = array_values(array_unique(array_filter(array_map('intval', (array) ($body['items'] ?? [])))));
        if ($client <= 0) { hiv_fail('Could not identify the client - pick a client first', 422); }
        if (!$items) { hiv_fail('items (act_id list) required', 422); }
        $svc = $this->serviceId($pdo);
        $uid = $this->sessionUid($pdo);
        // The lab workbench resolves patients via today's clientts ticket (reception record) -
        // make sure the client has one or the technician sees "Client not found".
        try {
            $has = (int) $pdo->query("SELECT COUNT(*) FROM clientts WHERE client_id = " . (int) $client . " AND date = " . $pdo->quote($date) . " AND COALESCE(deleted,0) = 0")->fetchColumn();
            if (!$has) {
                $tok = (int) $pdo->query('SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = ' . $pdo->quote($date) . ' AND service_id = ' . $svc)->fetchColumn();
                $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
                    VALUES (?,?,?, '', ?, NOW(), NOW(), ?, 0, 0, 0, NOW())")->execute([$client, $svc, $tok, $date, $uid ?: 1]);
            }
        } catch (Throwable $e) { /* ticket is best-effort - the orders still land in the queue */ }
        $col = $this->priceCol($this->patientIns($pdo, $client));
        $period = date('F-Y', strtotime($date));
        $created = 0; $skipped = 0; $errors = [];
        $dupSt = $pdo->prepare("SELECT order_id FROM orders WHERE type='laboratoire' AND item=? AND client_id=? AND date=? AND deleted=0 LIMIT 1");
        $actSt = $pdo->prepare("SELECT act, insured, {$col} AS price FROM acts WHERE act_id=? AND type='laboratoire' LIMIT 1");
        $insSt = $pdo->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, cases, service, period, date, status, insured, user, done, discharge, deleted)
            VALUES (?,?, 'laboratoire', 1, ?, 0, ?, ?, ?, 'finished', ?, ?, 0, 0, 0)");
        $createdNames = [];
        foreach ($items as $actId) {
            try {
                $dupSt->execute([$actId, $client, $date]);
                if ($dupSt->fetchColumn()) { $skipped++; continue; }
                $actSt->execute([$actId]);
                $a = $actSt->fetch();
                if (!$a) { $errors[] = "act $actId not a lab test"; continue; }
                $insSt->execute([$client, $actId, (float) $a['price'], $svc, $period, $date, (int) $a['insured'], $uid]);
                $created++;
                $createdNames[] = (string) $a['act'];
            } catch (Throwable $e) { $errors[] = "act $actId: " . $e->getMessage(); }
        }
        /* Mirror into hiv_labs - the module's own tracking (LabRequest /
           LaboratoryManagement pages, ClientProfile laboratory history) reads
           that table, so a panel order must surface there the same way a
           workflow-saved lab appointment does. Keyed on hiv_patients.id via
           the medisoft_patient_id link; duplicates per test+date are skipped. */
        if ($createdNames) {
            try {
                $hivPid = (int) $pdo->query("SELECT id FROM hiv_patients WHERE medisoft_patient_id = " . (int) $client . " LIMIT 1")->fetchColumn();
                if ($hivPid) {
                    $chk = $pdo->prepare("SELECT 1 FROM hiv_labs WHERE patient_id = ? AND test_name = ? AND request_date = ? LIMIT 1");
                    $ins = $pdo->prepare("INSERT INTO hiv_labs (patient_id, test_name, request_date, status, created_at, updated_at) VALUES (?, ?, ?, 'Requested', NOW(), NOW())");
                    foreach ($createdNames as $tn) {
                        $tn = mb_substr($tn, 0, 150);
                        $chk->execute([$hivPid, $tn, $date]);
                        if ($chk->fetchColumn()) continue;
                        $ins->execute([$hivPid, $tn, $date]);
                    }
                }
            } catch (Throwable $e) { /* hiv_labs mirror is best-effort - the shared orders are the record */ }
        }
        hiv_json(['ok' => true, 'ordered' => $created, 'skipped' => $skipped, 'errors' => $errors,
            'service' => $svc, 'priceColumn' => $col]);
    }

    // ---- Record a point-of-care result (rapid tests only without orderId) ----
    public function result()
    {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) { hiv_fail('Invalid JSON payload', 422); }
        $pdo = $this->pdo();
        // orderId path - full lab entry (any exam, pos/neg or panel comment; no rapid restriction)
        if (!empty($body['orderId'])) {
            $oid = (int) $body['orderId'];
            $o = $pdo->prepare("SELECT order_id, client_id, item, date FROM orders WHERE order_id = ? AND type='laboratoire' AND deleted=0");
            $o->execute([$oid]); $ord = $o->fetch();
            if (!$ord) { hiv_fail('Order not found', 404); }
            $client = (int) $ord['client_id']; $actId = (int) $ord['item'];
            $date = $ord['date']; $rapidOnly = false;
        } else {
            $client = $this->resolvePatient($pdo, $body);
            $actId = (int) ($body['actId'] ?? 0);
            $date = $this->day($body['date'] ?? '');
            $rapidOnly = true;
        }
        $result = (string) ($body['result'] ?? '');
        $comment = trim((string) ($body['comment'] ?? ''));
        // normalize: frontend sends labels; store 1=Pos, 2=Indet, 3=Neg
        if (!in_array($result, ['1', '2', '3'], true)) {
            $result = $result === 'Positive' ? '1' : ($result === 'Indeterminate' ? '2' : ($result === 'Negative' ? '3' : ''));
        }
        if ($result === '' && $comment === '') { hiv_fail('result or comment required', 422); }
        if ($client <= 0) { hiv_fail('Could not identify the client - pick a client first', 422); }
        if ($actId <= 0) { hiv_fail('actId required', 422); }
        $svc = $this->serviceId($pdo);
        $a = $pdo->prepare("SELECT act_id, act, " . $this->actsRapidSql($pdo) . " FROM acts WHERE act_id = ? AND type='laboratoire' LIMIT 1");
        $a->execute([$actId]);
        $act = $a->fetch();
        if (!$act) { hiv_fail('Not a lab test', 404); }
        /* A laboratory result received after the fact is still a valid clinical
           record.  When no request exists, create a completed historical order
           below instead of limiting entry to rapid/point-of-care tests. */
        if (empty($oid)) {
            $o = $pdo->prepare("SELECT order_id FROM orders WHERE client_id=? AND item=? AND type='laboratoire' AND date=? AND deleted=0 LIMIT 1");
            $o->execute([$client, $actId, $date]);
            $oid = (int) $o->fetchColumn();
        }
        if ($oid <= 0) {
            // A result may be entered for a past visit even when its original
            // request was not recorded in Medisoft.  Create a completed order
            // for that result date so it remains auditable and appears in the
            // normal laboratory report without entering today's queue.
            $col = $this->priceCol($this->patientIns($pdo, $client));
            $ap = $pdo->prepare("SELECT insured, {$col} AS price FROM acts WHERE act_id = ? AND type='laboratoire' LIMIT 1");
            $ap->execute([$actId]);
            $actRow = $ap->fetch() ?: ['insured' => 0, 'price' => 0];
            $ruid = $this->sessionUid($pdo);
            $pdo->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, cases, service, period, date, status, insured, user, done, discharge, deleted)
                VALUES (?,?, 'laboratoire', 1, ?, 0, ?, ?, ?, 'finished', ?, ?, 1, 2, 0)")
                ->execute([$client, $actId, (float) $actRow['price'], $svc, date('F-Y', strtotime($date)), $date,
                    (int) $actRow['insured'], $ruid ?: 1]);
            $oid = (int) $pdo->lastInsertId();
        }
        $orderId = $oid;
        if ($orderId <= 0) { hiv_fail('No lab order for this exam today - request it first', 409); }
        $label = $result === '1' ? 'Positive' : ($result === '3' ? 'Negative' : ($result === '2' ? 'Indeterminate' : ''));
        $stored = $comment !== '' ? ($label !== '' ? $label . ' - ' . $comment : $comment) : $label;
        $uid = $this->sessionUid($pdo);
        // lab_results convention: `exam` = urlencoded user name, `lab_tech` = users.id
        $uname = urlencode(trim((string) ($_SESSION['name'] ?? 'HIV nurse')));
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare("SELECT test_id FROM lab_results WHERE client_id=? AND exam_id=? AND date=? LIMIT 1");
            $chk->execute([$client, $actId, $date]);
            if ($chk->fetchColumn()) {
                $pdo->prepare("UPDATE lab_results SET pos_neg_result=?, comment=?, exam=?, lab_tech=?, time=NOW() WHERE client_id=? AND exam_id=? AND date=?")
                    ->execute([$result !== '' ? $result : null, $stored, $uname, $uid, $client, $actId, $date]);
            } else {
                $pdo->prepare("INSERT INTO lab_results (client_id, exam_id, pos_neg_result, service, exam, comment, date, lab_tech, done, deleted)
                    VALUES (?,?,?,?,?,?,?,?,0,0)")
                    ->execute([$client, $actId, $result !== '' ? $result : null, $svc, $uname, $stored, $date, $uid]);
            }
            $pdo->prepare("UPDATE orders SET done = 1 WHERE order_id = ?")->execute([$orderId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            hiv_fail('Could not save result: ' . $e->getMessage(), 500);
        }
        hiv_json(['ok' => true, 'orderId' => $orderId, 'label' => $label]);
    }
}
