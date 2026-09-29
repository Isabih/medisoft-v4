<?php
/**
 * db/nightly.php - the nightly job, run by the module itself when nobody installed it (2026-09-23).
 *
 * The nightly recompute (bin/recompute_status.php: missed appointments, LTFU,
 * drop-outs, follow-up lists, the vitals snapshot) is normally run at 01:00 by
 * Task Scheduler (Windows) or /etc/cron.d/hearts360 (Linux). When that job was
 * never installed, or has stopped, the module notices on the next NCDs open
 * (includes/auto_install.php) and calls this page once in the background.
 *
 * It answers at once and then works on its own (the user never waits), appends
 * to bin/recompute_status.log in the same format as the scheduled job - so the
 * NCDs Deployment page shows the run - and only one run happens at a time.
 * It runs only when the last run is more than 20 hours old (or never happened),
 * or with &force=1.
 *
 * Access: localhost only (the module calls it on 127.0.0.1).
 */
declare(strict_types=1);
ini_set('display_errors', '0');
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('nightly: localhost only'); }

$bin  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bin';
$log  = $bin . DIRECTORY_SEPARATOR . 'recompute_status.log';
$dir  = __DIR__ . DIRECTORY_SEPARATOR . 'logs';
if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
$lockFile = (is_dir($dir) && is_writable($dir) ? $dir : sys_get_temp_dir()) . DIRECTORY_SEPARATOR . 'nightly.lock';

$age = PHP_INT_MAX;
foreach ([$log, $dir . DIRECTORY_SEPARATOR . 'recompute_status.log'] as $f) { if (is_file($f)) { $age = min($age, time() - (int) filemtime($f)); } }
$force = ($_GET['force'] ?? '') === '1';
header('Content-Type: text/plain; charset=utf-8');
if (!$force && $age < 20 * 3600) { exit('skipped: last run ' . round($age / 3600, 1) . " h ago\n"); }

$lock = @fopen($lockFile, 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { exit("skipped: a run is already in progress\n"); }

/* Answer now and carry on alone: the caller only waits for this line. */
ignore_user_abort(true);
set_time_limit(900);
ini_set('memory_limit', '512M');
header('Content-Length: 8');
header('Connection: close');
echo "started\n";
while (ob_get_level() > 0) { ob_end_flush(); }
flush();
if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); }

$app = @include dirname(__DIR__) . '/config/app.php';
date_default_timezone_set(is_array($app) && !empty($app['timezone']) ? (string) $app['timezone'] : 'Africa/Kigali');
$head = '---- ' . date('D d/m/Y H:i:s') . ($force ? ' (run by the module: the vitals snapshot was never built)' : ' (run by the module: no nightly run in the last 20 h)') . " ----\n";
ob_start();
try {
    // same script as the scheduled job; isolated so its variables stay its own
    (static function (string $f): void { include $f; })($bin . DIRECTORY_SEPARATOR . 'recompute_status.php');
} catch (Throwable $e) {
    echo '[' . date('c') . '] recompute_status FAILED: ' . $e->getMessage() . "\n";
}
$out = '';
while (ob_get_level() > 0) { $out = (string) ob_get_clean() . $out; }
$ok = @file_put_contents($log, $head . $out, FILE_APPEND | LOCK_EX);
if ($ok === false) {   // bin/ not writable by the web server: keep it in db/logs instead
    @file_put_contents($dir . DIRECTORY_SEPARATOR . 'recompute_status.log', $head . $out, FILE_APPEND | LOCK_EX);
}
error_log('[hearts360] nightly job run by the module: ' . trim(str_replace("\n", ' | ', $out)));
flock($lock, LOCK_UN);
fclose($lock);
