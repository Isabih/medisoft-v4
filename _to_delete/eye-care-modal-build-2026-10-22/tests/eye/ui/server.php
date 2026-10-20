<?php
/**
 * Router for the eye-care UI test: `php -S 127.0.0.1:PORT -t <repo> tests/eye/ui/server.php`.
 * Serves the harness page and the three eye endpoints through the REAL EyeController on the SCRATCH
 * database (no login guard: the role comes from the ?role= query of the page, passed along as a cookie),
 * everything else as static files from the repo root. Refuses any database that is not *_eyetest.
 */
require_once __DIR__ . '/../_bootstrap.php';
require_once $ROOT . '/app/controllers/eye/EyeController.php';
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/app/api/eye/(visit|complaints|assessment)\.php$#', $uri, $m)) {
    header('Content-Type: application/json; charset=utf-8');
    $ctl = new EyeController(test_pdo(), 7, (string) ($_COOKIE['role'] ?? 'nurse'));
    $post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    if ($post && stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) { http_response_code(415); echo '{"ok":false,"error":"json only"}'; return true; }
    $in = $post ? (json_decode((string) file_get_contents('php://input'), true) ?: []) : $_GET;
    $fn = ['visit' => $post ? 'visitSave' : 'visitGet', 'complaints' => $post ? 'complaintsSave' : 'complaintsGet', 'assessment' => $post ? 'assessmentSave' : 'assessmentGet'][$m[1]];
    $r = $ctl->$fn($in);
    http_response_code($r['http'] ?? 200); unset($r['http']);
    echo json_encode($r);
    return true;
}
if ($uri === '/harness.php') { require __DIR__ . '/harness.php'; return true; }
if (strpos($uri, '/_staged/') === 0) {
    $f = '/mnt/user-data/uploads/rhie-medisoft-v-2026/' . substr($uri, 9);
    if (is_file($f)) { header('Content-Type: ' . (substr($f, -4) === '.css' ? 'text/css' : 'text/plain')); readfile($f); return true; }
}
return false;
