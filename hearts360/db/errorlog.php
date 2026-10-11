<?php
/**
 * db/errorlog.php - the module's recent database errors from the PHP/Apache error log.
 * safe_endpoint() logs every failed GET as "[resource] PDO error: ..." before it
 * degrades the response; this is where to look when db/sweep.php says DEGRADED.
 *   ?n=80        lines (default 60)   ?all=1  every line, not only PDO/HEARTS360 ones
 * Read-only. Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('errorlog: localhost or an admin session is required'); }
header('Content-Type: text/plain; charset=utf-8');
$n = max(5, min(500, (int) ($_GET['n'] ?? 60)));
$all = isset($_GET['all']);
/* 2026-09-23: the module's own log first (includes/log_target.php) - the same
   file on Windows and Linux, and the only readable one on Ubuntu, where
   /var/log/apache2/error.log is root-only. The server logs stay as fallbacks. */
require_once __DIR__ . '/../includes/log_target.php';
$candidates = array_filter([NCD_LOG_FILE, ini_get('error_log'), 'C:/xampp/apache/logs/error.log', '/opt/lampp/logs/error_log', '/var/log/apache2/error.log', '/var/log/httpd/error_log']);
$file = null; foreach ($candidates as $c) { if ($c && is_readable($c)) { $file = $c; break; } }
if (!$file) { exit("no readable error log among: " . implode(', ', $candidates)); }
$size = filesize($file); $chunk = min($size, 2 * 1024 * 1024);
$fh = fopen($file, 'rb'); fseek($fh, $size - $chunk); $tail = (string) fread($fh, $chunk); fclose($fh);
$lines = explode("\n", $tail);
if (!$all) { $lines = array_values(array_filter($lines, fn($l) => preg_match('/PDO error|hearts360|fatal|Error: |\[sync\]|\[ms_vitals\]|GUARD|ncd_/i', $l))); }
$lines = array_slice($lines, -$n);
echo "$file (last " . count($lines) . ($all ? '' : ' matching') . " lines of the final " . round($chunk / 1024) . " KB)\n\n";
foreach ($lines as $l) { echo preg_replace('/(raymond1|password=\S+)/i', '***', $l), "\n"; }
