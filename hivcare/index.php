<?php
require_once __DIR__ . "/../config/idle_timeout.php";   // 15 Nov 2026: sign out after 15 minutes without activity
// Configure session to be shared across all Medisoft modules
ini_set('session.cookie_path', '/');
ini_set('session.cookie_domain', '');
ini_set('session.cookie_httponly', false);
ini_set('session.cookie_secure', false);
ini_set('session.cookie_samesite', 'Lax');

session_name('PHPSESSID');
session_start();

// Debug: log session data
error_log("HIVCARE index.php session data: " . json_encode($_SESSION));
error_log("HIVCARE index.php session ID: " . session_id());

if (!isset($_SESSION['valid_user']) || !$_SESSION['valid_user']) {
    error_log("HIVCARE: No valid user in session, redirecting to login");
    header("Location: ../login.php");
    exit;
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Inject session data for the React app (similar to OPD service=1)
$currentUser = [
    'id' => $_SESSION['user_id'] ?? '',
    'username' => $_SESSION['valid_user'] ?? '',
    'name' => $_SESSION['name'] ?? '',
    'post' => $_SESSION['post'] ?? '',
    'levels' => $_SESSION['levels'] ?? '',
    'percentage' => $_SESSION['percentage'] ?? ''
];

error_log("HIVCARE currentUser to inject: " . json_encode($currentUser));

/* ── Auto-build gate ────────────────────────────────────────────────────────
   If hivcare-frontend/src is newer than the deployed bundle, rebuild and
   redeploy once, then serve. Nobody needs `npm run build` / `npm run watch`:
   editing the source and opening the module is enough. A state file records
   the source timestamp per build so a failed build is not retried on every
   page load (it retries automatically after the next edit). */
function hiv_dir_mtime(string $root): int {
    $m = 0;
    if (!is_dir($root)) return 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { if ($f->isFile() && $f->getMTime() > $m) $m = $f->getMTime(); }
    return $m;
}

$feDir       = __DIR__ . DIRECTORY_SEPARATOR . 'hivcare-frontend';
$srcMtime    = hiv_dir_mtime($feDir . DIRECTORY_SEPARATOR . 'src');
$bundleMtime = 0;
foreach (glob(__DIR__ . '/assets/index-*.js') as $f) { $bundleMtime = max($bundleMtime, (int) filemtime($f)); }
$stateFile    = $feDir . DIRECTORY_SEPARATOR . '.autobuild-state.json';
$lockFile     = $feDir . DIRECTORY_SEPARATOR . '.autobuild.lock';
$state        = json_decode((string) @file_get_contents($stateFile), true) ?: [];
$needsBuild   = $srcMtime > 0 && $srcMtime > $bundleMtime;
$alreadyTried = (int) ($state['srcMtime'] ?? 0) === $srcMtime;

if ($needsBuild && !$alreadyTried) {
    if (empty($_GET['rebuild'])) {
        // Splash page: shows while the (blocking) rebuild request runs, then the app opens.
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>HIV Care - updating</title>'
           . '<body style="font:15px system-ui;display:grid;place-items:center;height:100vh;margin:0;background:#0b3c5d;color:#fff">'
           . '<div style="text-align:center"><div style="font-size:38px">&#10227;</div>'
           . '<h2>Applying latest changes&hellip;</h2>'
           . '<p>Rebuilding the HIV Care module &mdash; happens once per code update.</p></div>'
           . '<script>setTimeout(function(){location="index.php?rebuild=1"},600)</script></body>';
        exit;
    }

    @set_time_limit(600);
    // Wait if a parallel request is already building, then re-check.
    for ($i = 0; file_exists($lockFile) && $i < 300; $i++) { sleep(1); clearstatcache(); }
    $state = json_decode((string) @file_get_contents($stateFile), true) ?: [];
    if ((int) ($state['srcMtime'] ?? 0) !== $srcMtime) {
        @file_put_contents($lockFile, (string) getmypid());
        $log = $feDir . DIRECTORY_SEPARATOR . 'autobuild.log';
        exec('where npx 2>nul', $whereOut, $whereCode);
        $npx = ($whereCode === 0 && !empty($whereOut)) ? '"' . trim($whereOut[0]) . '"' : 'npx';
        exec('cd /d "' . $feDir . '" && ' . $npx . ' vite build 1>"' . $log . '" 2>&1', $buildOut, $buildCode);
        @file_put_contents($stateFile, json_encode([
            'srcMtime' => $srcMtime,
            'builtAt'  => date('c'),
            'result'   => $buildCode === 0 ? 'ok' : 'failed'
        ]));
        @unlink($lockFile);
        if ($buildCode !== 0) {
            error_log('HIVCARE auto-build failed (see hivcare-frontend/autobuild.log): code ' . $buildCode);
        }
    }
}

// Serve the current Vite build (index.html is rewritten by every build /
// auto-build; index_app.html was a stale snapshot kept by the old deploy script)
$html = file_get_contents(__DIR__ . '/index.html');
// Inject user data before the closing body tag
$script = '<script>window.__MEDISOFT_USER = ' . json_encode($currentUser) . ';</script>';
$html = str_replace('</body>', $script . '</body>', $html);
echo $html;
exit;
?>
