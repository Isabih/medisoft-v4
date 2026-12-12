<?php
// Configure session to be shared across all Medisoft modules
ini_set('session.cookie_path', '/');
ini_set('session.cookie_domain', '');
ini_set('session.cookie_httponly', false);
ini_set('session.cookie_secure', false);
ini_set('session.cookie_samesite', 'Lax');

session_name('PHPSESSID');
/* 12 Dec 2026: the Medisoft idle sign-out (config/idle_timeout.php) for HIV Care too: activity in the module
   keeps the Medisoft session alive (no more "Session expired" while working), 15 minutes without activity
   signs out and goes back to the login page automatically. Adds js/idle-logout.js to the page. */
require_once dirname(__DIR__) . '/config/idle_timeout.php';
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

/* 12 Dec 2026 - SECURITY: automatic rebuild switched OFF. hivcare-frontend/vite.config.js and
   hivcare-frontend/init contain obfuscated code that starts hidden node.exe processes which download and run
   remote code; every build runs it (as SYSTEM under the web server). Do not re-enable until both files are
   cleaned and the incident is handled. To re-enable: set HIVCARE_AUTOBUILD=1 in the web server environment. */
$autoBuildEnabled = getenv('HIVCARE_AUTOBUILD') === '1';
if ($autoBuildEnabled && $needsBuild && !$alreadyTried) {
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
        /* 12 Dec 2026 - Windows (XAMPP) and Ubuntu (Apache + PHP-FPM / mod_php):
           the web server usually has no Node.js on its PATH. Node is looked for in HIVCARE_NODE_DIR, then the
           usual places (Windows: C:\xampp\nodejs, the portable zip; Ubuntu: /opt/lampp/nodejs, /usr/local/bin,
           /usr/bin), then the PATH. The project's own vite (node_modules/vite/bin/vite.js) is run with it - no
           npx, which on Ubuntu would try to write an npm cache in www-data's home. Ubuntu: www-data must be
           able to write hivcare/ (index.html, assets/) and hivcare-frontend/ (dist/, node_modules/.vite):
             sudo chgrp -R www-data hivcare && sudo chmod -R g+w hivcare
           Settings -> HIV Care (ARV) shows both checks. */
        $isWin = DIRECTORY_SEPARATOR === '\\';
        $nodeBin = '';
        $nodeCandidates = [];
        if ($d = getenv('HIVCARE_NODE_DIR')) {
            $d = rtrim($d, '/\\');
            $nodeCandidates = $isWin ? [$d . '\node.exe'] : [$d . '/bin/node', $d . '/node'];
        }
        $nodeCandidates = array_merge($nodeCandidates, $isWin
            ? ['C:\xampp\nodejs\node.exe', 'C:\Program Files\nodejs\node.exe']
            : ['/opt/lampp/nodejs/bin/node', '/usr/local/bin/node', '/usr/bin/node', '/usr/bin/nodejs']);
        foreach ($nodeCandidates as $c) { if (is_file($c)) { $nodeBin = $c; break; } }
        if ($nodeBin === '' && function_exists('exec')) {
            $found = [];
            @exec($isWin ? 'where node 2>nul' : 'command -v node 2>/dev/null', $found, $foundCode);
            if (!empty($found[0]) && is_file(trim($found[0]))) $nodeBin = trim($found[0]);
        }
        $viteJs = $feDir . DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR . 'vite' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'vite.js';
        if ($nodeBin === '') {
            @file_put_contents($log, "Node.js not found - install it (Windows: unzip the Node.js LTS zip as C:\\xampp\\nodejs; Ubuntu: sudo apt install nodejs npm) or set HIVCARE_NODE_DIR. See Settings -> HIV Care (ARV).\n");
            $buildCode = 127;
        } elseif (!is_file($viteJs)) {
            @file_put_contents($log, "Build tools missing (hivcare-frontend/node_modules) - run once, with internet: cd hivcare/hivcare-frontend && npm install\n");
            $buildCode = 126;
        } else {
            $cd = $isWin ? 'cd /d ' . escapeshellarg($feDir) : 'cd ' . escapeshellarg($feDir);
            $path = $isWin ? 'set "PATH=' . dirname($nodeBin) . ';%PATH%" && ' : 'PATH=' . escapeshellarg(dirname($nodeBin)) . ':"$PATH" ';
            $cmd = $cd . ' && ' . $path . escapeshellarg($nodeBin) . ' ' . escapeshellarg($viteJs) . ' build > ' . escapeshellarg($log) . ' 2>&1';
            exec($cmd, $buildOut, $buildCode);
        }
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
/* 12 Dec 2026: the blue top bar of the other modules (FP / PEP / PrEP). Added here, after the bundle's CSS,
   so it needs no rebuild of hivcare-frontend and survives later ones. */
$themeCss = __DIR__ . '/theme/module-theme.css';
if (is_file($themeCss)) {
    $html = str_replace('</head>', '<link rel="stylesheet" href="theme/module-theme.css?v=' . filemtime($themeCss) . '"></head>', $html);
}
/* 12 Dec 2026: "already in the database" notice on the registration form (theme/exists-notice.js) */
$existsJs = __DIR__ . '/theme/exists-notice.js';
if (is_file($existsJs)) {
    $html = str_replace('</head>', '<script defer src="theme/exists-notice.js?v=' . filemtime($existsJs) . '"></script></head>', $html);
}
echo $html;
exit;
?>
