<?php
/**
 * _retired/unused-2026-12-08/restore.php - safety net for the pages retired on 8 Dec 2026.
 *
 * 1 180 files that nothing in Medisoft referred to (or backup copies) were moved here, keeping their paths
 * (fp/x.php -> _retired/unused-2026-12-08/fp/x.php). The Medisoft .htaccess sends a request for a page that does not
 * exist to this script. When the page is one of the retired ones it is moved back to its original place, the event is
 * written to restored.log, and the browser is sent to the same address again (307: method and form data kept), so the
 * user simply gets the page. Anything else is an ordinary 404, as before.
 *
 * After a trial period, restored.log lists what was still needed; everything still here can be deleted for good.
 * A page loaded by PHP itself (include/require, a command-line job) never comes through here: restore it by moving
 * it back by hand (the file and its path are in MANIFEST.txt).
 */
$root = dirname(__DIR__, 2);                                   // the Medisoft folder
$f = str_replace('\\', '/', (string) ($_GET['__retired_f'] ?? ''));

$notFound = function () {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><title>404 Not Found</title><h1>Not Found</h1><p>The requested page was not found on this server.</p>';
    exit;
};
if ($f === '' || strpos($f, '..') !== false || $f[0] === '/' || stripos($f, '_retired/') === 0
    || !preg_match('#^[A-Za-z0-9_\-./ ()]+\.(php|html?)$#i', $f)) {
    $notFound();
}
$src = __DIR__ . '/' . $f;
$dst = $root . '/' . $f;
if (!is_file($src) || file_exists($dst)) {
    $notFound();
}
if (!is_dir(dirname($dst))) @mkdir(dirname($dst), 0775, true);
$ok = @rename($src, $dst);
@file_put_contents(__DIR__ . '/restored.log',
    date('Y-m-d H:i:s') . "\t" . ($ok ? 'restored' : 'FAILED') . "\t" . $f . "\t" . ($_SERVER['REMOTE_ADDR'] ?? '') . "\t" . ($_SERVER['HTTP_REFERER'] ?? '-') . "\n",
    FILE_APPEND | LOCK_EX);
if (!$ok) {
    http_response_code(500);
    echo 'This page was retired and could not be restored automatically: move _retired/unused-2026-12-08/' . htmlspecialchars($f) . ' back to ' . htmlspecialchars($f) . '.';
    exit;
}
header('Cache-Control: no-store');
header('Location: ' . ($_SERVER['REQUEST_URI'] ?? '/'), true, 307);
exit;
