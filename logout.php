<?php
/* logout.php - sign out (25 Nov 2026).
   The old page called session_start() first. PHP lets only one request at a time hold a session, so when another
   request of the same user was still running (a slow page or report in another tab, a call to the HIE / Irembo
   that hangs), logout waited for it and died after 120 s: "Maximum execution time exceeded ... logout.php line 3".
   Now logout never waits:
     - session free  -> the session is destroyed on the server, as before;
     - session busy  -> its stored data is emptied if the file can be taken without waiting, and in every case the
                        browser's session and activity cookies are deleted, so this browser is signed out at once
                        (the running request can no longer be reached from it, and the next page starts a new session).
   Then the user goes to the login page. */
@set_time_limit(15);

$name = session_name();
$sid = (string) ($_COOKIE[$name] ?? '');
$validSid = $sid !== '' && preg_match('/^[A-Za-z0-9,-]{1,128}$/', $sid);

/* 1. is the session free?  (files handler only: the default on XAMPP and on Ubuntu PHP) */
$busy = false;
if ($validSid && ini_get('session.save_handler') === 'files') {
    $dir = (string) session_save_path();
    if (strpos($dir, ';') !== false) $dir = substr($dir, strrpos($dir, ';') + 1);   // "N;/path" or "N;MODE;/path"
    if ($dir === '') $dir = sys_get_temp_dir();
    $file = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sid;
    if (is_file($file) && ($fh = @fopen($file, 'r+'))) {
        if (@flock($fh, LOCK_EX | LOCK_NB)) {
            @flock($fh, LOCK_UN);                 // free: the normal way below will not wait
        } else {
            $busy = true;                         // another request of this user holds it
        }
        @fclose($fh);
    }
}

/* 2. destroy the session on the server when that does not mean waiting */
if (!$busy && $validSid) {
    session_start();
    $_SESSION = [];
    session_unset();
    session_destroy();
}

/* 3. always: forget the session in this browser */
$p = session_get_cookie_params();
setcookie($name, '', ['expires' => time() - 3600, 'path' => $p['path'] ?: '/', 'domain' => $p['domain'] ?? '',
                      'secure' => !empty($p['secure']), 'httponly' => !empty($p['httponly']), 'samesite' => $p['samesite'] ?? 'Lax']);
setcookie('ms_act', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);   // idle-timeout stamp
if ($busy) error_log('[logout] session ' . substr($sid, 0, 6) . '... was busy (another request still running): signed out by cookie');

header('Cache-Control: no-store');
header('Location: login.php');
exit;
