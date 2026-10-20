<?php
/* =============================================================================
   eye/db/selftest.php - Eye-care health check. READ ONLY, localhost only (like fp/db/selftest.php).
   Verifies the schema is at version, the eye_ tables stay separate from the host, the stored codes are
   in the catalogue, completed records are complete, and that the API refuses anonymous requests.
   Expected: "STATUS: HEALTHY" or "OK (with warnings)". A FAIL line names the problem directly.
   ?format=json for JSON.
   ============================================================================= */
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (PHP_SAPI !== 'cli' && !in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../../link.php';
require_once __DIR__ . '/../api/site-constants.php';
require_once __DIR__ . '/../lib/EyeSelftest.php';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$apiBase = PHP_SAPI === 'cli' ? null : $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/eye/db/selftest.php')), '/') . '/api/';

try {
    $r = (new EyeSelftest($dbh, $apiBase, __DIR__ . '/migrations', EYE_SERVICE_ID, EYE_HOST_SERVICE_NAME))->run();
} catch (Throwable $e) {
    $r = ['database' => '?', 'lines' => [['FAIL', 'selftest crashed: ' . $e->getMessage()]], 'summary' => ['PASS' => 0, 'WARN' => 0, 'FAIL' => 1]];
}
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode($r, JSON_PRETTY_PRINT); }
else { header('Content-Type: text/plain; charset=utf-8'); echo EyeSelftest::asText($r); }
