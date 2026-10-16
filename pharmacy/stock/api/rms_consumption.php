<?php

require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
require __DIR__ . '/_rms_sync_lib.php';
ensure_rms_tables($pdo);
rms_cons_tables($pdo);
$CFG = require __DIR__ . '/_rms_config.php';

$action = (string) param('action', '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'preview') {
        $from = (string) param('from', ''); $to = (string) param('to', '');
        if (!isDate($from) || !isDate($to)) fail('Give the period as from/to dates');
        if ($to < $from) fail('The period end is before its start');
        $rows = period_rows($pdo, $from, $to);
        $fosa = $pdo->query('SELECT fosaid FROM address LIMIT 1')->fetchColumn();
        ok($rows, ['from' => $from, 'to' => $to, 'facility_id' => $fosa, 'source_system' => $CFG['source_system'], 'environment' => $CFG['environment'], 'catalogue' => (int) $pdo->query('SELECT COUNT(*) FROM rms_products')->fetchColumn()]);
    }
    if ($action === 'suggest') {
        $id = (int) param('prod_id', 0);
        $st = $pdo->prepare('SELECT description, code FROM products WHERE prod_id = ?'); $st->execute([$id]); $p = $st->fetch();
        if (!$p) fail('Product not found', 404);
        $prefix = substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $p['code']), 0, 7);
        $words = array_values(array_filter(preg_split('/[^a-z0-9]+/i', strtolower($p['description'])), function ($w) { return strlen($w) >= 4; }));
        $sql = 'SELECT npc_code, material_description, program, (npc_code LIKE ?) AS by_code'; $args = [$prefix !== '' ? $prefix . '%' : '__none__'];
        $where = ['npc_code LIKE ?']; $wargs = [$prefix !== '' ? $prefix . '%' : '__none__'];
        foreach (array_slice($words, 0, 2) as $w) { $where[] = 'material_description LIKE ?'; $wargs[] = '%' . $w . '%'; }
        $st = $pdo->prepare($sql . ' FROM rms_products WHERE ' . implode(' OR ', $where) . ' ORDER BY by_code DESC, material_description LIMIT 12');
        $st->execute(array_merge($args, $wargs));
        ok($st->fetchAll(), ['product' => $p, 'prefix' => $prefix]);
    }
    if ($action === 'automap') {
        $mapped = $pdo->query('SELECT prod_id FROM rms_product_map')->fetchAll(PDO::FETCH_COLUMN);
        $skip = array_flip(array_map('intval', $mapped));
        $out = [];
        foreach ($pdo->query("SELECT prod_id, description, code FROM products WHERE (type = 'med' OR type IS NULL OR type = '') ORDER BY description") as $p) {
            if (isset($skip[(int) $p['prod_id']])) continue;
            list($c, $sc, $conf, $why, $ties) = automap_product($pdo, $p);
            $out[] = ['prod_id' => (int) $p['prod_id'], 'description' => $p['description'], 'code' => $p['code'],
                      'npc_code' => $c ? $c['npc_code'] : null, 'npc_name' => $c ? $c['material_description'] : null, 'program' => $c ? $c['program'] : null,
                      'score' => $sc, 'confidence' => $conf, 'reasons' => $why, 'ties' => $ties];
        }
        ok($out);
    }
    if ($action === 'history') {
        $rows = $pdo->query('SELECT id, submission_id, kind, period_start, period_end, status, rms_reference, http_code, total_lines, accepted_lines, warning_lines, rejected_lines, message, sent_at, (SELECT fullname FROM users WHERE id = l.sent_by) AS sent_by_name FROM rms_consumption_log l ORDER BY id DESC LIMIT 50')->fetchAll();
        $last = [];
        foreach (['consumption', 'stock'] as $k) {
            $st = $pdo->prepare("SELECT id, period_start, period_end, status, rms_reference, sent_at, total_lines FROM rms_consumption_log WHERE kind = ? AND status IN ('ACCEPTED','PARTIALLY_ACCEPTED') ORDER BY id DESC LIMIT 1");
            $st->execute([$k]); $last[$k] = $st->fetch() ?: null;
        }
        ok($rows, ['last' => $last]);
    }
    if ($action === 'mappings') {
        $rows = $pdo->query("SELECT p.prod_id, p.description, p.code, p.qtty, m.npc_code, r.material_description AS npc_name, m.mapped_at
                             FROM products p LEFT JOIN rms_product_map m ON m.prod_id = p.prod_id LEFT JOIN rms_products r ON r.npc_code = m.npc_code
                             WHERE p.type = 'med' OR p.type IS NULL OR p.type = '' ORDER BY p.description")->fetchAll();
        ok($rows);
    }
    if ($action === 'auto_status') {
        ok(rms_auto_status($pdo));
    }
    if ($action === 'auto_tick') {

        $last = rms_setting_get($pdo, 'auto_last_run');
        $enabled = rms_setting_get($pdo, 'auto_sync_enabled'); $enabled = $enabled === null || $enabled === '1';
        if (!$enabled) ok(['ran' => false, 'reason' => 'disabled']);
        if ($last && time() - strtotime($last) < 3600) ok(['ran' => false, 'reason' => 'recent', 'last_run' => $last]);
        ignore_user_abort(true); set_time_limit(300);
        $r = rms_auto_run($pdo, $CFG, 'page');
        ok(array_merge(['ran' => !isset($r['skipped'])], $r));
    }
    if ($action === 'result') {
        $st = $pdo->prepare('SELECT * FROM rms_consumption_log WHERE id = ?'); $st->execute([(int) param('id', 0)]); $r = $st->fetch();
        if (!$r) fail('Submission not found', 404);
        $r['request'] = json_decode($r['request_json'], true); $r['response'] = json_decode($r['response_json'], true);
        unset($r['request_json'], $r['response_json']);
        ok($r);
    }
    fail('Unknown action');
}

require_stock_manager();

if ($action === 'map' || $action === 'unmap') {
    $id = (int) param('prod_id', 0); if ($id <= 0) fail('Missing product');
    if ($action === 'unmap') { $pdo->prepare('DELETE FROM rms_product_map WHERE prod_id = ?')->execute([$id]); ok(['prod_id' => $id, 'npc_code' => null], ['message' => 'Mapping removed']); }
    $npc = trim((string) param('npc_code', '')); if ($npc === '') fail('Choose an NPC code');
    $st = $pdo->prepare('SELECT material_description FROM rms_products WHERE npc_code = ?'); $st->execute([$npc]); $name = $st->fetchColumn();
    if ($name === false) fail('That NPC code is not in the catalogue - sync the catalogue first', 404);
    $pdo->prepare('INSERT INTO rms_product_map (prod_id, npc_code, mapped_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE npc_code = VALUES(npc_code), mapped_by = VALUES(mapped_by), mapped_at = CURRENT_TIMESTAMP')->execute([$id, $npc, $ME['id'] ?: null]);
    ok(['prod_id' => $id, 'npc_code' => $npc, 'npc_name' => $name], ['message' => 'Mapped']);
}

if ($action === 'auto_run') {
    set_time_limit(300);
    $r = rms_auto_run($pdo, $CFG, 'manual:' . ($ME['name'] ?? ''), true);
    if (isset($r['skipped'])) fail($r['skipped'] === 'running' ? 'A sync is already running - try again in a minute' : 'Automatic sync is switched off');
    ok($r, ['message' => 'Sync finished: ' . $r['summary']]);
}
if ($action === 'auto_toggle') {
    $on = (int) param('enabled', 1) === 1;
    rms_setting_put($pdo, 'auto_sync_enabled', $on ? '1' : '0', (string) ($ME['name'] ?? ''));
    ok(['enabled' => $on], ['message' => $on ? 'Automatic sync switched on' : 'Automatic sync switched off']);
}
if ($action === 'automap_apply') {
    $items = param('items', []); if (!is_array($items) || !$items) fail('Nothing to map');
    $chk = $pdo->prepare('SELECT 1 FROM rms_products WHERE npc_code = ?');
    $ins = $pdo->prepare('INSERT INTO rms_product_map (prod_id, npc_code, mapped_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE npc_code = VALUES(npc_code), mapped_by = VALUES(mapped_by), mapped_at = CURRENT_TIMESTAMP');
    $n = 0; $bad = 0;
    $pdo->beginTransaction();
    foreach ($items as $it) {
        $pid = (int) ($it['prod_id'] ?? 0); $npc = trim((string) ($it['npc_code'] ?? ''));
        if ($pid <= 0 || $npc === '') { $bad++; continue; }
        $chk->execute([$npc]); if (!$chk->fetchColumn()) { $bad++; continue; }
        $ins->execute([$pid, $npc, $ME['id'] ?: null]); $n++;
    }
    $pdo->commit();
    ok(['mapped' => $n, 'skipped' => $bad], ['message' => $n . ' medicine' . ($n === 1 ? '' : 's') . ' mapped']);
}
if ($action === 'send') {
    $kind = (string) param('kind', 'consumption');
    try {
        $r = rms_submit($pdo, $CFG, $kind, (string) param('from', ''), (string) param('to', ''), (string) ($ME['name'] ?? ''), $ME['id'] ?: null);
    } catch (RuntimeException $e) {
        fail($e->getMessage(), $e->getCode() === 502 ? 502 : 400);
    }
    $label = $r['label']; unset($r['label']);
    ok($r, ['message' => $label]);
}

fail('Unknown action');
