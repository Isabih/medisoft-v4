<?php
/**
 * config/account_active.php - a deactivated account is signed out (19 Nov 2026).
 *
 * users.is_active = 0 means the account is deactivated (User Control > Deactivated Users). Signing in is refused by the
 * login scripts; this file ends a session that was already open: at most every 30 seconds, on a request that has a started
 * session of a signed-in user, it reads that user's is_active and, when it is 0, ends the session. A page is sent to
 * login.php?disabled=1, any other request (fetch / XHR / API) gets 401 JSON {code:"disabled"}.
 * Called from link.php and link2.php with their mysqli connection. Never throws (also with PHP 8.1+ mysqli exceptions);
 * when users.is_active does not exist yet the check is skipped and nothing happens.
 */
function ms_account_guard($link): void
{
    if (PHP_SAPI === 'cli' || defined('MS_IDLE_OFF') || !$link) {
        return;
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;                                   // pages that start their session later are checked by the next page
    }
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return;
    }
    $now = time();
    if (($_SESSION['_ms_active_chk'] ?? 0) > $now - 30) {
        return;
    }
    $_SESSION['_ms_active_chk'] = $now;
    /* 25 Nov 2026: PHP 8.1+ makes mysqli throw instead of returning false, so the "@" no longer kept this quiet:
       on a database where users.is_active is not there yet (a newly connected database: the migration
       2026_11_19_users_is_active.sql runs just after this guard, in link.php) every page died with
       "Unknown column 'is_active'". Any error now leaves the session alone, as documented above. */
    try {
        $r = mysqli_query($link, 'SELECT is_active FROM users WHERE id = ' . $uid . ' LIMIT 1');
    } catch (Throwable $e) {
        $r = false;
    }
    if (!$r) {
        unset($_SESSION['_ms_active_chk']);   // look again on the next request (the migration will have added the column)
        return;
    }
    $row = mysqli_fetch_assoc($r);
    if (!$row || (string) $row['is_active'] !== '0') {
        return;
    }
    $_SESSION = [];
    @session_destroy();
    if (is_file(__DIR__ . '/app_paths.php')) {
        require_once __DIR__ . '/app_paths.php';
    }
    $url = (function_exists('app_href') ? app_href('login.php') : 'login.php') . '?disabled=1';
    $page = function_exists('ms_idle_is_page') ? ms_idle_is_page() : (stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html') !== false);
    if ($page) {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
        }
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Account deactivated</title>'
            . '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '">'
            . '<script>try{window.top.location.replace(' . json_encode($url) . ');}catch(e){window.location.replace(' . json_encode($url) . ');}</script>'
            . '<p>This account has been deactivated. <a href="' . htmlspecialchars($url, ENT_QUOTES) . '" target="_top">Back to sign in</a>.</p>';
    } else {
        if (!headers_sent()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['status' => 'error', 'code' => 'disabled', 'message' => 'This account has been deactivated.']);
    }
    exit;
}
