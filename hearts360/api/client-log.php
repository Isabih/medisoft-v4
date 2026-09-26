<?php
/**
 * api/client-log.php - receives the errors the browser no longer shows (2026-09-23).
 * assets/js/error-guard.js batches them here; each becomes one line in the PHP /
 * Apache error log, tagged [hearts360-client], where db/errorlog.php shows it.
 * Writes nothing to the database. Signed-in Medisoft users only; at most 20 items
 * per call, 800 characters each, so it cannot be used to flood the log.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/log_target.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$uid = (int) ($_SESSION['user_id'] ?? 0);
session_write_close();
header('Content-Type: application/json');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('{"ok":false}'); }
if ($uid <= 0) { http_response_code(204); exit; }                      // not signed in: drop quietly
$in = json_decode((string) file_get_contents('php://input', false, null, 0, 65536), true);
$clean = static fn($v, int $len): string => (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', substr((string) $v, 0, $len));
$n = 0;
foreach (array_slice((array) ($in['errors'] ?? []), 0, 20) as $e) {
    if (!is_array($e)) { continue; }
    error_log(sprintf('[hearts360-client] user=%d kind=%s page=%s %s',
        $uid, $clean($e['kind'] ?? '?', 20), $clean($e['page'] ?? '', 80), $clean($e['detail'] ?? '', 800)));
    $n++;
}
echo json_encode(['ok' => true, 'logged' => $n]);
