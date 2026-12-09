<?php

require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
ensure_rms_tables($pdo);

$action = (string) param('action', '');

function catalogue_status(PDO $pdo)
{
    $total = (int) $pdo->query('SELECT COUNT(*) FROM rms_products')->fetchColumn();
    $programs = $pdo->query('SELECT program, COUNT(*) AS count FROM rms_products GROUP BY program ORDER BY program')->fetchAll();
    $last = $pdo->query("SELECT fetch_date, status, new_products_count FROM rms_fetch_log WHERE endpoint = 'product_master' ORDER BY fetch_date DESC LIMIT 1")->fetch();
    return ['total' => $total, 'programs' => $programs, 'last_sync' => $last ? $last['fetch_date'] : null, 'last_status' => $last ? $last['status'] : null];
}

function upsert_products(PDO $pdo, array $rows)
{
    $st = $pdo->prepare('INSERT INTO rms_products (npc_code, program, material_description, material_type) VALUES (?,?,?,?)
                         ON DUPLICATE KEY UPDATE program = VALUES(program), material_description = VALUES(material_description), material_type = VALUES(material_type)');
    $ins = 0; $upd = 0;
    $pdo->beginTransaction();
    foreach ($rows as $r) {
        if ($r['npc'] === '' || $r['program'] === '') continue;
        $st->execute([$r['npc'], $r['program'], $r['desc'], $r['type']]);
        $n = $st->rowCount();
        if ($n === 1) $ins++; elseif ($n === 2) $upd++;
    }
    $pdo->commit();
    return [$ins, $upd];
}

function log_fetch(PDO $pdo, $status, $count, $error = null)
{
    $st = $pdo->prepare('INSERT INTO rms_fetch_log (endpoint, status, new_products_count, error_message) VALUES (?,?,?,?)');
    $st->execute(['product_master', $status, (int) $count, $error]);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    ok(catalogue_status($pdo));
}

if ($action === 'sync') {

    $auth = '';
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) $auth = $_SERVER['HTTP_AUTHORIZATION'];
    elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    elseif (function_exists('apache_request_headers')) { $h = apache_request_headers(); foreach ($h as $k => $v) if (strtolower($k) === 'authorization') $auth = $v; }
    $token = preg_match('/Bearer\s+(.+)/i', trim($auth), $m) ? trim($m[1]) : trim($auth);
    if ($token === '') fail('Not connected to RMS', 401, ['code' => 'rms-auth']);

    $url = 'https://api.rms.rw/emr/api/integration/product-master';
    $ch = curl_init($url);
    $caBundle = __DIR__ . '/cacert.pem';
    if (!file_exists($caBundle)) {
        $caBundle = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
    }

    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Authorization: Bearer ' . $token],
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    if (file_exists($caBundle)) {
        $opts[CURLOPT_CAINFO] = $caBundle;
    }

    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body === false || $err) { log_fetch($pdo, 'error', 0, $err); fail('Could not reach RMS: ' . $err, 502); }
    if ($http === 401)           { log_fetch($pdo, 'error', 0, 'unauthorized'); fail('RMS rejected the session', 401, ['code' => 'rms-auth']); }
    if ($http !== 200)           { log_fetch($pdo, 'error', 0, 'HTTP ' . $http); fail('RMS returned HTTP ' . $http, 502); }

    $data = json_decode($body, true);
    if (!is_array($data)) { log_fetch($pdo, 'error', 0, 'bad json'); fail('RMS returned an unreadable product master', 502); }

    $rows = [];
    foreach ($data as $prog) {
        if (!isset($prog['program'], $prog['items']) || !is_array($prog['items'])) continue;
        foreach ($prog['items'] as $it) {
            $rows[] = ['npc' => trim((string) ($it['npcCode'] ?? '')), 'program' => trim((string) $prog['program']),
                       'desc' => (string) ($it['materialDescription'] ?? ''), 'type' => (string) ($it['materialType'] ?? '')];
        }
    }
    if (!$rows) { log_fetch($pdo, 'error', 0, 'empty'); fail('RMS sent an empty product master', 502); }

    list($ins, $upd) = upsert_products($pdo, $rows);
    log_fetch($pdo, 'success', $ins);
    ok(array_merge(catalogue_status($pdo), ['seen' => count($rows), 'inserted' => $ins, 'updated' => $upd]), ['message' => 'Catalogue synced from RMS']);
}

if ($action === 'import_dump') {
    $file = __DIR__ . '/../../../rms/rms_products.sql';
    if (!is_readable($file)) fail('Bundled catalogue not found (rms/rms_products.sql)', 404);
    $sql = file_get_contents($file);

    $rows = [];
    if (preg_match_all("/\\(\\d+,\\s*'([^']*)',\\s*'([^']*)',\\s*(NULL|'(?:[^'\\\\]|\\\\.)*'),\\s*(NULL|'[^']*')\\)/", $sql, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $m) {
            $desc = $m[3] === 'NULL' ? '' : stripslashes(substr($m[3], 1, -1));
            $rows[] = ['npc' => $m[1], 'program' => $m[2], 'desc' => $desc, 'type' => $m[4] === 'NULL' ? null : trim($m[4], "'")];
        }
    }
    if (!$rows) fail('Could not read any product from the bundled file', 500);

    list($ins, $upd) = upsert_products($pdo, $rows);
    log_fetch($pdo, 'success', $ins, 'bundled rms_products.sql');
    ok(array_merge(catalogue_status($pdo), ['seen' => count($rows), 'inserted' => $ins, 'updated' => $upd]), ['message' => 'Bundled catalogue loaded']);
}

fail('Unknown action');
