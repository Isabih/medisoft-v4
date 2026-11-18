<?php
/**
 * db/probe-web.php - READ-ONLY. Runs bin/ubuntu/probe.php (every GET endpoint, as a
 * Medisoft admin, in a separate command-line PHP) and returns the one-line result
 * per endpoint. Works on Windows (XAMPP) and Linux. Added 2026-09-23.
 *
 *   db/probe-web.php               all endpoints, text
 *   db/probe-web.php?ep=worklist   one endpoint, full error
 *   &format=json
 * Only summaries leave the server: status, time, row count or the error text.
 * Access: localhost only (like the other db/ tools).
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('probe-web: localhost only'); }
set_time_limit(600);

$cands = array_filter([getenv('PHP_BIN') ?: null, PHP_BINDIR . DIRECTORY_SEPARATOR . (DIRECTORY_SEPARATOR === '\\' ? 'php.exe' : 'php'),
                       'C:\\xampp\\php\\php.exe', '/opt/lampp/bin/php', '/usr/bin/php', PHP_BINARY]);
$php = null;
foreach ($cands as $c) { if ($c && is_file($c) && stripos(basename($c), 'php') === 0) { $php = $c; break; } }
if (!$php) { http_response_code(500); exit('probe-web: no command-line PHP found (tried ' . implode(', ', $cands) . ')'); }

$ep = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_GET['ep'] ?? 'all'));
$cmd = [$php, __DIR__ . '/../bin/ubuntu/probe.php', $ep];
if ($ep !== 'all') { $cmd[] = '--short'; }   // summaries only: never patient rows
// optional ?pid=N: run a patient endpoint for that patient (digits only)
if ($ep !== 'all' && preg_match('/^\d{1,10}$/', (string) ($_GET['pid'] ?? ''))) { $cmd[] = 'patient_id=' . $_GET['pid']; }
$p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
$out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
fclose($pipes[1]); fclose($pipes[2]); $rc = proc_close($p);

if (($_GET['format'] ?? '') === 'json') {
    $rows = [];
    foreach (preg_split('/\R/', trim($out)) as $l) {
        if (preg_match('/^(OK|CRASH|DEGRADED|ERROR)\s+(\S+)\s+(.*)$/', $l, $m)) { $rows[] = ['status' => $m[1], 'endpoint' => $m[2], 'detail' => trim($m[3])]; }
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => $rc === 0, 'php' => $php, 'rows' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}
header('Content-Type: text/plain; charset=utf-8');
echo "probe via $php\n\n$out";
