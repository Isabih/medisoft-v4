<?php
/**
 * config/idle_timeout.php - sign the user out after 15 minutes without activity, on every page (13 Nov 2026).
 *
 * Loaded by link.php, link1.php and link2.php (the database includes that nearly every page and API already pulls
 * in), once per request. Two halves that work together:
 *
 * SERVER (this file). A signed cookie `ms_act` ("<unix time>.<hmac>", bound to the PHP session id, so it cannot be
 *   moved to another session or edited) remembers when the user was last active.
 *     - A request that arrives more than MS_IDLE_SECONDS after that moment, while a user is signed in, ends the
 *       session: a page request is answered with a tiny page that sends the whole window to login.php?idle=1, any
 *       other request (fetch / XHR / API) gets 401 JSON {status:"error", code:"idle"}. Nothing else of the page runs.
 *     - Only real activity moves the moment forward: a top-level page navigation, or the "I am still here" ping
 *       (idle_ping.php) that the browser script sends while the user moves the mouse, types, scrolls or touches.
 *       Background requests (auto-refresh of a worklist, polling, iframes that reload themselves) do NOT, so a
 *       screen left open on its own is signed out like any other.
 *   No session is started here (pages call session_start() themselves, later, as before).
 *
 * BROWSER (js/idle-logout.js). Added to every HTML page just before </body> (output buffering, below): it watches
 *   the mouse, keyboard, scroll and touch in all open tabs and windows of Medisoft (shared through localStorage),
 *   pings the server at most once a minute while the user is active, and sends the window to logout.php after 15
 *   idle minutes even if no request is made (a worklist page sitting open).
 *
 * To change the delay: MS_IDLE_SECONDS below (and data-minutes follows it). To skip a script: define('MS_IDLE_OFF', true)
 * before including the link file. Command-line scripts (cron, tests) are never affected.
 */
// 5 Dec 2026: this file is loaded by every link file (link.php, link1.php, link2.php), so it also keeps the Medisoft
// .htaccess pointing at THIS machine's config/session_nolock.php (any OS / install folder). Never prints anything.
if (PHP_SAPI !== 'cli' && is_file(__DIR__ . '/session_nolock_setup.php')) {
    require_once __DIR__ . '/session_nolock_setup.php';
    medisoft_session_nolock_htaccess();
}

if (defined('MS_IDLE_LOADED')) {
    return;
}
define('MS_IDLE_LOADED', true);

if (PHP_SAPI === 'cli' && !defined('MS_IDLE_FORCE')) {
    return;
}
if (defined('MS_IDLE_OFF')) {
    return;
}
if (!defined('MS_IDLE_SECONDS')) {
    define('MS_IDLE_SECONDS', 900);   // 15 minutes
}

/* the signature key: stable for this installation, unknown to the browser */
function ms_idle_key(): string
{
    return hash('sha256', 'ms-idle|' . __DIR__ . '|' . php_uname('n'));
}
function ms_idle_sign(int $ts, string $sid): string
{
    return hash_hmac('sha256', $ts . '|' . $sid, ms_idle_key());
}
function ms_idle_cookie_set(string $value, int $expires): void
{
    $GLOBALS['MS_IDLE_SET'] = [$value, $expires];   // what the last call wrote (read by the tests)
    if (headers_sent()) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    @setcookie('ms_act', $value, ['expires' => $expires, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}

/** Top-level page navigation (the user went somewhere), as opposed to a background fetch / XHR / iframe reload. */
function ms_idle_is_page(): bool
{
    $dest = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''));
    if ($dest !== '') {
        return $dest === 'document';
    }
    // plain http on a LAN address: the browser sends no Sec-Fetch-* headers, so go by what a navigation looks like
    if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
        return false;
    }
    return stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html') !== false;
}
/** A request that expects an HTML page back (top level or inside a frame). */
function ms_idle_wants_html(): bool
{
    $dest = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''));
    if ($dest !== '') {
        return in_array($dest, ['document', 'iframe', 'frame'], true);
    }
    if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
        return false;
    }
    return stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html') !== false;
}

function ms_idle_login_url(): string
{
    if (is_file(__DIR__ . '/app_paths.php')) {
        require_once __DIR__ . '/app_paths.php';
    }
    return (function_exists('app_href') ? app_href('login.php') : 'login.php') . '?idle=1';
}

function ms_idle_run(): void
{
    $sid = (string) ($_COOKIE[session_name()] ?? '');
    if ($sid === '') {
        return;                                    // nobody is signed in on this browser
    }
    $now = time();
    /* 14 Dec 2026: the login screens never sign anyone out. Signing in IS activity: an old stamp left in the browser
       (from the session before) signed the user out on the login itself or on the first page after it
       ("I log in and it logs me out again"). Here the stamp simply starts again. */
    $last = null;
    $c = (string) ($_COOKIE['ms_act'] ?? '');
    if ($c !== '' && preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $c, $m) && hash_equals(ms_idle_sign((int) $m[1], $sid), $m[2])) {
        $last = (int) $m[1];
    }
    if (in_array(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')), ['login.php', 'authentificating.php', 'logout.php'], true)) {
        /* an expired session is still emptied (quietly: no "signed out" page, the login goes on), so a failed login
           attempt never keeps an idle session alive */
        if ($last !== null && ($now - $last) > MS_IDLE_SECONDS && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['valid_user'])) {
            $_SESSION = [];
        }
        ms_idle_cookie_set($now . '.' . ms_idle_sign($now, $sid), 0);
        $GLOBALS['MS_IDLE_TOUCHED'] = true;
        return;
    }

    if ($last !== null && ($now - $last) > MS_IDLE_SECONDS) {
        /* idle for too long: end the session, if there is a signed-in user in it */
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (!empty($_SESSION['valid_user'])) {
            $_SESSION = [];
            @session_destroy();
            ms_idle_cookie_set('', $now - 3600);
            /* 14 Dec 2026: also forget the session in this browser (as logout.php does), so the next login starts a new
               session instead of reusing this one - a request still running could otherwise write the old user back */
            if (!headers_sent()) {
                $cp = session_get_cookie_params();
                @setcookie(session_name(), '', ['expires' => $now - 3600, 'path' => $cp['path'] ?: '/', 'domain' => $cp['domain'] ?? '',
                    'secure' => !empty($cp['secure']), 'httponly' => !empty($cp['httponly']), 'samesite' => $cp['samesite'] ?? 'Lax']);
            }
            $GLOBALS['MS_IDLE_EXPIRED'] = true;
            if (PHP_SAPI === 'cli') {
                return;                            // tests: report, do not exit
            }
            if (ms_idle_wants_html()) {
                $url = ms_idle_login_url();
                if (!headers_sent()) {
                    header('Content-Type: text/html; charset=utf-8');
                    header('Cache-Control: no-store');
                }
                echo '<!DOCTYPE html><meta charset="utf-8"><title>Signed out</title>'
                    . '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '">'
                    . '<script>try{window.top.location.replace(' . json_encode($url) . ');}catch(e){window.location.replace(' . json_encode($url) . ');}</script>'
                    . '<p>You were signed out after 15 minutes without activity. <a href="' . htmlspecialchars($url, ENT_QUOTES) . '" target="_top">Sign in again</a>.</p>';
            } else {
                if (!headers_sent()) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                }
                echo json_encode(['status' => 'error', 'code' => 'idle', 'message' => 'Signed out after 15 minutes without activity.']);
            }
            exit;
        }
        $last = null;                              // an old cookie of a session nobody is signed in to: start over
    }

    /* real activity moves the moment forward: a page navigation, or the browser's "still here" ping */
    $touch = ms_idle_is_page() || defined('MS_IDLE_PING');
    if ($touch || $last === null) {
        ms_idle_cookie_set($now . '.' . ms_idle_sign($now, $sid), 0);
    }
    $GLOBALS['MS_IDLE_TOUCHED'] = $touch;
}

/** Adds the browser script to HTML pages. Called when the page is complete. */
function ms_idle_inject(string $html): string
{
    if ($html === '' || (stripos($html, '</body>') === false && stripos($html, '<body') === false)) {
        return $html;                              // a fragment, JSON, a file: leave alone
    }
    foreach (headers_list() as $h) {
        $l = strtolower($h);
        if (strpos($l, 'content-type:') === 0 && strpos($l, 'text/html') === false) return $html;
        if (strpos($l, 'content-length:') === 0 || strpos($l, 'content-disposition:') === 0) return $html;
    }
    if (is_file(__DIR__ . '/app_paths.php')) {
        require_once __DIR__ . '/app_paths.php';
    }
    $base = function_exists('app_href') ? app_href('') : '/';
    /* 15 Nov 2026: every full page gets the Medisoft logo as its tab icon, unless it already sets one
       (a page of its own, opened as the top-level document; frames and fragments are left alone) */
    if (ms_idle_is_page() && stripos($html, '</head>') !== false && !preg_match('/<link[^>]+rel=["\'](?:shortcut )?icon["\']/i', $html)) {
        $html = preg_replace('#</head>#i', '<link rel="icon" type="image/jpeg" href="' . htmlspecialchars($base, ENT_QUOTES) . 'img/icon.jpg">' . "\n" . '</head>', $html, 1);
    }
    $v = @filemtime(dirname(__DIR__) . '/js/idle-logout.js') ?: 1;
    $tag = '<script src="' . htmlspecialchars($base, ENT_QUOTES) . 'js/idle-logout.js?v=' . $v . '"'
        . ' data-minutes="' . (int) (MS_IDLE_SECONDS / 60) . '"'
        . ' data-logout="' . htmlspecialchars($base, ENT_QUOTES) . 'logout.php?idle=1"'
        . ' data-ping="' . htmlspecialchars($base, ENT_QUOTES) . 'idle_ping.php"'
        . (!empty($GLOBALS['MS_IDLE_TOUCHED']) ? ' data-fresh="1"' : '')
        . '></script>';
    $pos = strripos($html, '</body>');
    if ($pos === false) {
        return $html . "\n" . $tag;                // a page that never closes its <body> (some older pages): add at the end
    }
    return substr($html, 0, $pos) . $tag . "\n" . substr($html, $pos);
}

ms_idle_run();

/* inject the browser script into signed-in HTML pages (not the login screens, not pings) */
if (PHP_SAPI !== 'cli' && !defined('MS_IDLE_PING') && ms_idle_wants_html() && !empty($_COOKIE[session_name()])
    && !in_array(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')), ['login.php', 'logout.php', 'authentificating.php', 'no.php'], true)) {
    ob_start('ms_idle_inject');
}
