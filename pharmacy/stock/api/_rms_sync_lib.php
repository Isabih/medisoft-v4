<?php

function rms_cons_tables(PDO $pdo)
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS rms_settings (k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT NULL, updated_at DATETIME NULL, updated_by VARCHAR(120) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    /* rssb_npc_code = the local facility's own code for this product (products.code - the RSSB-
       issued code), rms_npc_code = the code of the rms_products row it was matched to. Kept as two
       separate columns (rather than the single npc_code this table originally had) because they can
       legitimately differ - rssb_npc_code documents what the facility's own catalogue called this
       medicine at the time it was mapped, rms_npc_code is what actually drives the join back to
       rms_products everywhere else in this codebase. */
    $pdo->exec('CREATE TABLE IF NOT EXISTS rms_product_map (
        prod_id INT NOT NULL PRIMARY KEY,
        rssb_npc_code VARCHAR(50) NULL,
        rms_npc_code VARCHAR(20) NOT NULL,
        mapped_by INT NULL,
        mapped_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_rms_npc (rms_npc_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    /* Self-healing upgrade for an install that already has the original single-column shape:
       add the two new columns, backfill them from the old npc_code column and from products.code,
       then drop the superseded npc_code column (and its index) once the backfill is done. */
    $mapCols = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
                             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rms_product_map'")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('rms_npc_code', $mapCols, true)) {
        $pdo->exec("ALTER TABLE rms_product_map ADD COLUMN rms_npc_code VARCHAR(20) NULL AFTER prod_id");
        if (in_array('npc_code', $mapCols, true)) $pdo->exec("UPDATE rms_product_map SET rms_npc_code = npc_code");
        $pdo->exec("ALTER TABLE rms_product_map MODIFY rms_npc_code VARCHAR(20) NOT NULL");
        $pdo->exec("ALTER TABLE rms_product_map ADD KEY idx_rms_npc (rms_npc_code)");
    }
    if (!in_array('rssb_npc_code', $mapCols, true)) {
        $pdo->exec("ALTER TABLE rms_product_map ADD COLUMN rssb_npc_code VARCHAR(50) NULL AFTER rms_npc_code");
        $pdo->exec("UPDATE rms_product_map m JOIN products p ON p.prod_id = m.prod_id SET m.rssb_npc_code = p.code");
    }
    if (in_array('npc_code', $mapCols, true)) {
        $oldIdx = $pdo->query("SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
                                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rms_product_map'
                                  AND COLUMN_NAME = 'npc_code' AND INDEX_NAME <> 'PRIMARY'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($oldIdx as $iname) $pdo->exec("ALTER TABLE rms_product_map DROP INDEX `$iname`");
        $pdo->exec("ALTER TABLE rms_product_map DROP COLUMN npc_code");
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS rms_consumption_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        submission_id VARCHAR(80) NOT NULL,
        source_system VARCHAR(40) NOT NULL,
        period_start DATE NOT NULL,
        period_end DATE NOT NULL,
        status VARCHAR(30) NULL,
        rms_reference VARCHAR(80) NULL,
        http_code INT NULL,
        total_lines INT NOT NULL DEFAULT 0,
        accepted_lines INT NOT NULL DEFAULT 0,
        warning_lines INT NOT NULL DEFAULT 0,
        rejected_lines INT NOT NULL DEFAULT 0,
        message VARCHAR(255) NULL,
        request_json MEDIUMTEXT NULL,
        response_json MEDIUMTEXT NULL,
        sent_by INT NULL,
        sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_submission (submission_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $hasKind = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rms_consumption_log' AND COLUMN_NAME = 'kind'")->fetchColumn();
    if (!$hasKind) $pdo->exec("ALTER TABLE rms_consumption_log ADD COLUMN kind VARCHAR(20) NOT NULL DEFAULT 'consumption' AFTER source_system");
    $pdo->exec("CREATE TABLE IF NOT EXISTS rms_sync_runs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        started_at DATETIME NOT NULL,
        finished_at DATETIME NULL,
        trigger_by VARCHAR(40) NOT NULL DEFAULT 'scheduler',
        actions_json MEDIUMTEXT NULL,
        sent INT NOT NULL DEFAULT 0,
        errors INT NOT NULL DEFAULT 0,
        summary VARCHAR(255) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function rms_setting_get(PDO $pdo, $k)
{
    $s = $pdo->prepare('SELECT v FROM rms_settings WHERE k = ?'); $s->execute([$k]);
    $v = $s->fetchColumn(); return $v === false ? null : $v;
}
function rms_setting_put(PDO $pdo, $k, $v, $by = '')
{
    $s = $pdo->prepare('INSERT INTO rms_settings (k, v, updated_at, updated_by) VALUES (?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_at = NOW(), updated_by = VALUES(updated_by)');
    $s->execute([$k, $v, $by]);
}

function isDate($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }

function period_rows(PDO $pdo, $from, $to)
{
    $dayBefore = date('Y-m-d', strtotime($from . ' -1 day'));
    $byProd = function (array $rows, $k = 'prod_id', $v = 'n') { $o = []; foreach ($rows as $r) $o[(int) $r[$k]] = $r[$v]; return $o; };

    $st = $pdo->prepare("SELECT item AS prod_id, COALESCE(SUM(quantity),0) AS n FROM orders WHERE type = 'med' AND done = 2 AND date BETWEEN ? AND ? GROUP BY item"); $st->execute([$from, $to]); $consumed = $byProd($st->fetchAll());
    $st = $pdo->prepare("SELECT item AS prod_id, COALESCE(SUM(quantity),0) AS n FROM orders WHERE type = 'med' AND done = 2 AND date > ? GROUP BY item"); $st->execute([$to]); $consumedAfter = $byProd($st->fetchAll());
    $st = $pdo->prepare("SELECT prod_id, COALESCE(SUM(received),0) AS n FROM stock WHERE received > 0 AND date BETWEEN ? AND ? GROUP BY prod_id"); $st->execute([$from, $to]); $received = $byProd($st->fetchAll());
    $st = $pdo->prepare("SELECT prod_id, COALESCE(SUM(issued),0) AS n FROM stock WHERE from_to = 'Loss' AND date BETWEEN ? AND ? GROUP BY prod_id"); $st->execute([$from, $to]); $losses = $byProd($st->fetchAll());
    $st = $pdo->prepare("SELECT prod_id, COALESCE(SUM(issued),0) AS n FROM stock WHERE from_to = 'Distribution' AND date BETWEEN ? AND ? GROUP BY prod_id"); $st->execute([$from, $to]); $issued = $byProd($st->fetchAll());
    $st = $pdo->prepare("SELECT prod_id, COALESCE(SUM(issued),0) AS n FROM stock WHERE from_to = 'Distribution' AND date > ? GROUP BY prod_id"); $st->execute([$to]); $issuedAfter = $byProd($st->fetchAll());
    $balAt = function ($date) use ($pdo, $byProd) {
        $st = $pdo->prepare('SELECT s.prod_id, s.balance AS n FROM stock s JOIN (SELECT prod_id, MAX(stock_id) AS mx FROM stock WHERE date <= ? GROUP BY prod_id) l ON l.mx = s.stock_id');
        $st->execute([$date]); return $byProd($st->fetchAll());
    };
    $storeOpen = $balAt($dayBefore); $storeClose = $balAt($to);
    $latest = $pdo->query('SELECT s.prod_id, s.batchno, s.expdate FROM stock s JOIN (SELECT prod_id, MAX(stock_id) AS mx FROM stock GROUP BY prod_id) l ON l.mx = s.stock_id')->fetchAll();
    $batch = []; foreach ($latest as $r) $batch[(int) $r['prod_id']] = $r;
    $maps = $byProd($pdo->query('SELECT prod_id, rms_npc_code AS n FROM rms_product_map')->fetchAll());
    $npcNames = []; if ($maps) { $in = implode(',', array_fill(0, count($maps), '?')); $st = $pdo->prepare("SELECT npc_code, material_description FROM rms_products WHERE npc_code IN ($in)"); $st->execute(array_values($maps)); foreach ($st->fetchAll() as $r) $npcNames[$r['npc_code']] = $r['material_description']; }

    $out = [];
    foreach ($pdo->query("SELECT prod_id, description, code, qtty FROM products WHERE type = 'med' OR type IS NULL OR type = '' ORDER BY description") as $p) {
        $id = (int) $p['prod_id'];
        $c = (int) ($consumed[$id] ?? 0); $r = (int) ($received[$id] ?? 0); $l = (int) ($losses[$id] ?? 0); $i = (int) ($issued[$id] ?? 0);
        $counterClose = (int) $p['qtty'] - (int) ($issuedAfter[$id] ?? 0) + (int) ($consumedAfter[$id] ?? 0);
        $counterOpen  = $counterClose - $i + $c;
        $sOpen = (int) ($storeOpen[$id] ?? 0); $sClose = (int) ($storeClose[$id] ?? 0);
        $opening = $sOpen + $counterOpen; $closing = $sClose + $counterClose;
        if ($c === 0 && $r === 0 && $l === 0 && $closing <= 0 && $opening <= 0) continue;
        $adj = $closing - ($opening + $r - $c - $l);
        $npc = $maps[$id] ?? null;
        $out[] = [
            'prod_id' => $id, 'description' => $p['description'], 'code' => $p['code'],
            'npc_code' => $npc, 'npc_name' => $npc ? ($npcNames[$npc] ?? null) : null,
            'opening' => $opening, 'received' => $r, 'consumed' => $c, 'losses' => $l, 'adjustments' => $adj, 'closing' => $closing,
            'store_close' => $sClose, 'counter_close' => $counterClose, 'issued' => $i,
            'batch' => $batch[$id]['batchno'] ?? null, 'expiry' => (isset($batch[$id]['expdate']) && $batch[$id]['expdate'] !== '0000-00-00') ? $batch[$id]['expdate'] : null,
        ];
    }
    return $out;
}

function norm_desc($s) { return strtolower(preg_replace('/\s+/', ' ', str_replace(['/', '-', '(', ')', ','], ' ', (string) $s))); }
function desc_strengths($s) { preg_match_all('/(\d+(?:\.\d+)?)\s*(mg|g|ml|mcg|µg|ug|iu|ui|%)/i', str_replace(',', '.', (string) $s), $m); $o = []; foreach ($m[1] as $i => $n) { $u = strtolower($m[2][$i]); if ($u === 'µg' || $u === 'ug') $u = 'mcg'; if ($u === 'ui') $u = 'iu'; $o[(float) $n . $u] = 1; } return $o; }
function desc_form($s) {
    $s = strtolower((string) $s);
    $forms = ['tab' => ['tablet', 'tab', 'tabs', 'comp', 'comprime', 'comprimé'], 'cap' => ['capsule', 'caps', 'cap', 'gelule', 'gélule'], 'syr' => ['syrup', 'syr', 'suspension', 'susp', 'sirop', 'oral solution', 'solution orale'],
              'inj' => ['injection', 'inj', 'injectable', 'vial', 'ampoule', 'amp', 'powder inj', 'iv', 'im'], 'crm' => ['cream', 'creme', 'crème', 'ointment', 'pommade', 'gel'], 'drp' => ['drops', 'gouttes', 'eye', 'ear', 'collyre'],
              'sup' => ['suppository', 'supp', 'pessary', 'ovule'], 'inh' => ['inhaler', 'aerosol', 'spray', 'nebul']];
    foreach ($forms as $k => $words) foreach ($words as $w) if (preg_match('/\b' . preg_quote($w, '/') . '\b/', $s)) return $k;
    return '';
}
function score_candidate(array $p, array $c) {
    $pd = norm_desc($p['description']); $cd = norm_desc($c['material_description']);
    $score = 0; $why = [];
    $prefix = substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $p['code']), 0, 7);
    if ($prefix !== '' && strlen($prefix) === 7 && stripos((string) $c['npc_code'], $prefix) === 0) { $score += 3; $why[] = 'same code family'; }
    $ps = desc_strengths($pd); $cs = desc_strengths($cd);
    if ($ps) { $hit = count(array_intersect_key($ps, $cs)); if ($hit && $hit === count($ps)) { $score += 3; $why[] = 'strength matches'; } elseif ($hit) { $score += 1; $why[] = 'strength partly matches'; } else { $score -= 2; } }
    $pf = desc_form($pd); $cf = desc_form($cd);
    if ($pf && $cf) { if ($pf === $cf) { $score += 2; $why[] = 'same form'; } else { $score -= 2; } }
    $first = preg_split('/\s+/', trim($pd))[0] ?? '';
    if (strlen($first) >= 4 && strpos($cd, substr($first, 0, min(strlen($first), 6))) !== false) { $score += 2; $why[] = 'name matches'; }
    return [$score, $why];
}

function automap_product(PDO $pdo, array $p) {
    $prefix = substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $p['code']), 0, 7);
    $cands = [];
    if (strlen($prefix) === 7) { $st = $pdo->prepare('SELECT npc_code, material_description, program FROM rms_products WHERE npc_code LIKE ? LIMIT 60'); $st->execute([$prefix . '%']); $cands = $st->fetchAll(); }
    if (!$cands) {
        $first = preg_split('/\s+/', norm_desc($p['description']))[0] ?? '';
        if (strlen($first) >= 4) { $st = $pdo->prepare('SELECT npc_code, material_description, program FROM rms_products WHERE material_description LIKE ? LIMIT 60'); $st->execute(['%' . substr($first, 0, 6) . '%']); $cands = $st->fetchAll(); }
    }
    $best = null; $bestScore = -99; $bestWhy = []; $ties = 0;
    foreach ($cands as $c) { list($sc, $why) = score_candidate($p, $c); if ($sc > $bestScore) { $best = $c; $bestScore = $sc; $bestWhy = $why; $ties = 0; } elseif ($sc === $bestScore) { $ties++; } }
    if (!$best) return [null, 0, 'none', [], 0];
    $conf = ($bestScore >= 8 && $ties === 0) ? 'high' : (($bestScore >= 5 && $ties === 0) ? 'medium' : 'low');
    return [$best, $bestScore, $conf, $bestWhy, $ties];
}

function rms_submit(PDO $pdo, array $CFG, $kind, $from, $to, $byName = '', $byId = null)
{
    $kind = $kind === 'stock' ? 'stock' : 'consumption';
    if ($kind === 'stock') { $from = $to = date('Y-m-d'); }
    if (!isDate($from) || !isDate($to)) throw new RuntimeException('Give the period as from/to dates');
    if ($to < $from) throw new RuntimeException('The period end is before its start');
    $fosa = (string) $pdo->query('SELECT fosaid FROM address LIMIT 1')->fetchColumn();
    if ($fosa === '') throw new RuntimeException('The facility FOSAID (address.fosaid) is not set');

    $rows = array_values(array_filter(period_rows($pdo, $from, $to), function ($r) use ($kind) { return !empty($r['npc_code']) && ($kind === 'consumption' || (int) $r['closing'] > 0); }));
    if (!$rows) throw new RuntimeException($kind === 'stock' ? 'No mapped medicine has stock on hand' : 'No mapped medicine has figures for this period - map products to NPC codes first', 404);

    $seq = (int) $pdo->query("SELECT COUNT(*) FROM rms_consumption_log WHERE DATE(sent_at) = CURDATE()")->fetchColumn() + 1;
    $submissionId = $CFG['source_system'] . '-' . $fosa . '-' . date('Ymd') . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    $facilityName = ''; try { $facilityName = (string) ($pdo->query('SELECT name FROM address LIMIT 1')->fetchColumn() ?: ''); } catch (Exception $e) { $facilityName = ''; }

    $items = []; $n = 0;
    foreach ($rows as $r) {
        $n++;
        $line = [
            'lineId' => (string) $n, 'npcCode' => $r['npc_code'], 'itemDescription' => $r['description'], 'unitOfMeasure' => $CFG['unit'],
            'openingBalance' => max(0, (int) $r['opening']), 'quantityReceived' => (int) $r['received'], 'quantityConsumed' => (int) $r['consumed'],
            'adjustments' => (int) $r['adjustments'], 'losses' => (int) $r['losses'], 'closingBalance' => max(0, (int) $r['closing']),
        ];
        if ((int) $r['opening'] < 0) { $line['adjustments'] += (int) $r['opening']; }
        if (!empty($r['batch'])) $line['batchNumber'] = $r['batch'];
        if (!empty($r['expiry'])) $line['expiryDate'] = $r['expiry'];
        if ((int) $r['adjustments'] !== 0) $line['remarks'] = 'Adjustment reconciles store ledger and counter count';
        if ($kind === 'stock') $line['remarks'] = 'Stock level snapshot as of ' . $to . (isset($line['remarks']) ? '; ' . $line['remarks'] : '');
        $items[] = $line;
    }
    $payload = [
        'submissionId' => $submissionId, 'sourceSystem' => $CFG['source_system'], 'facilityId' => $fosa, 'facilityName' => $facilityName,
        'reportingPeriodStart' => $from, 'reportingPeriodEnd' => $to, 'submittedAt' => date('c'), 'submittedBy' => $byName !== '' ? $byName : $CFG['username'], 'items' => $items,
    ];

    $token = rms_setting_get($pdo, 'cons_token'); $exp = (int) rms_setting_get($pdo, 'cons_token_exp');
    if (!$token || time() > $exp - 60) {
        $ch = curl_init($CFG['base_url'] . $CFG['auth_path']);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['username' => $CFG['username'], 'password' => $CFG['password']]), CURLOPT_TIMEOUT => $CFG['timeout'], CURLOPT_CONNECTTIMEOUT => 15]);
        $body = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
        if ($body === false || $err) throw new RuntimeException('Could not reach the RMS consumption API: ' . $err, 502);
        $j = json_decode($body, true);
        if ($code !== 200 || empty($j['token'])) throw new RuntimeException('RMS consumption API refused the service login (HTTP ' . $code . ')', 502);
        $token = $j['token']; $exp = time() + (int) ($j['expiresIn'] ?? 3600);
        rms_setting_put($pdo, 'cons_token', $token, $byName); rms_setting_put($pdo, 'cons_token_exp', (string) $exp, $byName);
    }

    $ch = curl_init($CFG['base_url'] . $CFG['submit_path']);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $token],
        CURLOPT_POSTFIELDS => json_encode($payload), CURLOPT_TIMEOUT => $CFG['timeout'], CURLOPT_CONNECTTIMEOUT => 15]);
    $body = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($body === false || $err) throw new RuntimeException('Could not reach the RMS consumption API: ' . $err, 502);
    if ($code === 401) { rms_setting_put($pdo, 'cons_token', '', $byName); throw new RuntimeException('RMS consumption API rejected the token - try again', 502); }
    $resp = json_decode($body, true); if (!is_array($resp)) $resp = ['raw' => substr((string) $body, 0, 500)];

    $status = (string) ($resp['status'] ?? ('HTTP ' . $code));
    $sum = $resp['summary'] ?? [];
    $msg = (string) ($resp['message'] ?? '');
    if ($code === 400 && !empty($resp['errors'])) $msg = implode('; ', array_map(function ($e) { return ($e['field'] ?? '') . ': ' . ($e['message'] ?? ''); }, array_slice($resp['errors'], 0, 5)));
    $st = $pdo->prepare('INSERT INTO rms_consumption_log (submission_id, source_system, kind, period_start, period_end, status, rms_reference, http_code, total_lines, accepted_lines, warning_lines, rejected_lines, message, request_json, response_json, sent_by)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([$submissionId, $CFG['source_system'], $kind, $from, $to, $status, $resp['rmsSubmissionReference'] ?? null, $code,
        (int) ($sum['totalLines'] ?? count($items)), (int) ($sum['acceptedLines'] ?? 0), (int) ($sum['warningLines'] ?? 0), (int) ($sum['rejectedLines'] ?? 0),
        mb_substr($msg, 0, 255), json_encode($payload), json_encode($resp), $byId ?: null]);
    $logId = (int) $pdo->lastInsertId();

    $okStatus = in_array($status, ['ACCEPTED', 'PARTIALLY_ACCEPTED', 'DUPLICATE'], true);
    return ['ok' => $okStatus, 'log_id' => $logId, 'kind' => $kind, 'from' => $from, 'to' => $to, 'submission_id' => $submissionId, 'status' => $status, 'http_code' => $code,
            'reference' => $resp['rmsSubmissionReference'] ?? null, 'summary' => $sum, 'line_results' => $resp['lineResults'] ?? [], 'message' => $msg, 'lines' => count($items),
            'label' => $okStatus ? 'Submission ' . strtolower(str_replace('_', ' ', $status)) : 'Submission ' . strtolower($status)];
}

function rms_stock_fingerprint(PDO $pdo)
{
    $q = $pdo->query("SELECT p.prod_id, p.qtty FROM products p JOIN rms_product_map m ON m.prod_id = p.prod_id ORDER BY p.prod_id");
    $parts = []; foreach ($q as $r) $parts[] = $r['prod_id'] . ':' . $r['qtty'];
    $ledger = ''; try { $ledger = (string) $pdo->query('SELECT CONCAT(COUNT(*), "-", COALESCE(MAX(id), 0)) FROM stock')->fetchColumn(); } catch (Exception $e) { $ledger = ''; }
    return md5(implode('|', $parts) . '#' . $ledger);
}

function rms_auto_status(PDO $pdo)
{
    $enabled = rms_setting_get($pdo, 'auto_sync_enabled'); $enabled = $enabled === null ? true : $enabled === '1';
    $lastRun = $pdo->query('SELECT * FROM rms_sync_runs ORDER BY id DESC LIMIT 1')->fetch() ?: null;
    if ($lastRun) { $lastRun['actions'] = json_decode((string) $lastRun['actions_json'], true) ?: []; unset($lastRun['actions_json']); }
    $runs = $pdo->query('SELECT id, started_at, finished_at, trigger_by, sent, errors, summary FROM rms_sync_runs ORDER BY id DESC LIMIT 20')->fetchAll();
    $through = rms_setting_get($pdo, 'auto_cons_through');
    $pending = 0;
    if ($through && $through < date('Y-m-d', strtotime('-1 day'))) $pending = (int) ((strtotime(date('Y-m-d', strtotime('-1 day'))) - strtotime($through)) / 86400);
    return ['enabled' => $enabled, 'last_run' => $lastRun, 'runs' => $runs, 'cons_through' => $through, 'days_pending' => $pending,
            'stock_last_at' => rms_setting_get($pdo, 'auto_stock_at'), 'stock_changed' => rms_stock_fingerprint($pdo) !== rms_setting_get($pdo, 'auto_stock_fp'),
            'lock' => rms_setting_get($pdo, 'auto_lock')];
}

function rms_auto_run(PDO $pdo, array $CFG, $trigger = 'scheduler', $force = false)
{
    $enabled = rms_setting_get($pdo, 'auto_sync_enabled');
    if (!$force && $enabled !== null && $enabled !== '1') return ['skipped' => 'disabled'];

    $lock = rms_setting_get($pdo, 'auto_lock');
    if ($lock && time() - (int) $lock < 600) return ['skipped' => 'running'];
    rms_setting_put($pdo, 'auto_lock', (string) time(), $trigger);

    $pdo->prepare('INSERT INTO rms_sync_runs (started_at, trigger_by) VALUES (NOW(), ?)')->execute([$trigger]);
    $runId = (int) $pdo->lastInsertId();
    $actions = []; $sent = 0; $errors = 0;
    $by = 'Automatic sync';

    try {

        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $through = rms_setting_get($pdo, 'auto_cons_through');
        if (!$through) {
            $last = $pdo->query("SELECT MAX(period_end) FROM rms_consumption_log WHERE kind = 'consumption' AND status IN ('ACCEPTED','PARTIALLY_ACCEPTED','DUPLICATE')")->fetchColumn();
            $through = $last ?: date('Y-m-d', strtotime('-2 days'));
            rms_setting_put($pdo, 'auto_cons_through', $through, $by);
        }
        $day = date('Y-m-d', strtotime($through . ' +1 day')); $n = 0;
        while ($day <= $yesterday && $n < 31) {
            $n++;
            $rows = array_filter(period_rows($pdo, $day, $day), function ($r) { return !empty($r['npc_code']); });
            $moved = false; foreach ($rows as $r) { if ((int) $r['consumed'] > 0 || (int) $r['received'] > 0 || (int) $r['losses'] > 0) { $moved = true; break; } }
            if (!$moved) {
                $actions[] = ['kind' => 'consumption', 'day' => $day, 'result' => 'skipped', 'message' => 'No movement on mapped medicines'];
                rms_setting_put($pdo, 'auto_cons_through', $day, $by);
            } else {
                try {
                    $r = rms_submit($pdo, $CFG, 'consumption', $day, $day, $by, null);
                    $actions[] = ['kind' => 'consumption', 'day' => $day, 'result' => $r['ok'] ? 'sent' : 'failed', 'status' => $r['status'], 'reference' => $r['reference'], 'lines' => $r['lines'], 'message' => $r['message']];
                    if ($r['ok']) { $sent++; rms_setting_put($pdo, 'auto_cons_through', $day, $by); }
                    else { $errors++; break; }
                } catch (RuntimeException $e) {
                    $errors++; $actions[] = ['kind' => 'consumption', 'day' => $day, 'result' => 'error', 'message' => $e->getMessage()];
                    break;
                }
            }
            $day = date('Y-m-d', strtotime($day . ' +1 day'));
        }

        $fp = rms_stock_fingerprint($pdo);
        $lastFp = rms_setting_get($pdo, 'auto_stock_fp'); $lastAt = (int) rms_setting_get($pdo, 'auto_stock_ts');
        if ($fp !== $lastFp || time() - $lastAt > 24 * 3600) {
            try {
                $r = rms_submit($pdo, $CFG, 'stock', '', '', $by, null);
                $actions[] = ['kind' => 'stock', 'day' => date('Y-m-d'), 'result' => $r['ok'] ? 'sent' : 'failed', 'status' => $r['status'], 'reference' => $r['reference'], 'lines' => $r['lines'], 'message' => $r['message']];
                if ($r['ok']) { $sent++; rms_setting_put($pdo, 'auto_stock_fp', $fp, $by); rms_setting_put($pdo, 'auto_stock_ts', (string) time(), $by); rms_setting_put($pdo, 'auto_stock_at', date('Y-m-d H:i:s'), $by); }
                else $errors++;
            } catch (RuntimeException $e) {
                if ($e->getCode() === 404) { $actions[] = ['kind' => 'stock', 'day' => date('Y-m-d'), 'result' => 'skipped', 'message' => $e->getMessage()]; rms_setting_put($pdo, 'auto_stock_fp', $fp, $by); }
                else { $errors++; $actions[] = ['kind' => 'stock', 'day' => date('Y-m-d'), 'result' => 'error', 'message' => $e->getMessage()]; }
            }
        } else {
            $actions[] = ['kind' => 'stock', 'day' => date('Y-m-d'), 'result' => 'skipped', 'message' => 'Unchanged since the last snapshot'];
        }
    } catch (Exception $e) {
        $errors++; $actions[] = ['kind' => 'run', 'result' => 'error', 'message' => $e->getMessage()];
    }

    $summary = $sent . ' sent, ' . $errors . ' error' . ($errors === 1 ? '' : 's') . ', ' . count(array_filter($actions, function ($a) { return $a['result'] === 'skipped'; })) . ' skipped';
    $pdo->prepare('UPDATE rms_sync_runs SET finished_at = NOW(), actions_json = ?, sent = ?, errors = ?, summary = ? WHERE id = ?')->execute([json_encode($actions), $sent, $errors, $summary, $runId]);
    rms_setting_put($pdo, 'auto_lock', '', $trigger);
    rms_setting_put($pdo, 'auto_last_run', date('Y-m-d H:i:s'), $trigger);
    return ['run_id' => $runId, 'sent' => $sent, 'errors' => $errors, 'summary' => $summary, 'actions' => $actions];
}

/* Lazy, page-load trigger for the daily catch-up (2026-09-28): any logged-in page can call this
   once on load - see receive-rms.js's autoTick() (Stock) and dispense/api/rms_auto_tick.php
   (Dispensing) - without needing a Windows Task Scheduler entry running rms_sync_run.php. Safe to
   call on every page load: it no-ops immediately unless automatic sync is switched on and at least
   an hour has passed since the last attempt (rms_auto_run()'s own 10-minute lock also guards
   against two page loads racing each other into a real run at the same moment). */
function rms_auto_tick(PDO $pdo, array $CFG, $trigger = 'page')
{
    $last = rms_setting_get($pdo, 'auto_last_run');
    $enabled = rms_setting_get($pdo, 'auto_sync_enabled'); $enabled = $enabled === null || $enabled === '1';
    if (!$enabled) return ['ran' => false, 'reason' => 'disabled'];
    if ($last && time() - strtotime($last) < 3600) return ['ran' => false, 'reason' => 'recent', 'last_run' => $last];
    $r = rms_auto_run($pdo, $CFG, $trigger);
    return array_merge(['ran' => !isset($r['skipped'])], $r);
}
