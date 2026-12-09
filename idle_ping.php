<?php
/* idle_ping.php - "the user is still here" (13 Nov 2026).
   Called by js/idle-logout.js at most once a minute while the user moves the mouse, types, scrolls or touches the
   screen. config/idle_timeout.php notes the activity (cookie ms_act); if the session had already been idle for more
   than 15 minutes it answers 401 instead, and the script sends the window to the login page. Reads and writes no data. */
define('MS_IDLE_PING', true);
require_once __DIR__ . '/config/idle_timeout.php';
/* 7 Dec 2026: the user is active, so keep the session file fresh too (PHP deletes session files untouched for
   session.gc_maxlifetime). Pages that only read data never rewrite it, e.g. the FP module. No lock, no read. */
$msSid = (string) ($_COOKIE[session_name()] ?? '');
if ($msSid !== '' && preg_match('/^[A-Za-z0-9,-]{1,256}$/', $msSid) && ini_get('session.save_handler') === 'files') {
    $msP = (string) session_save_path();
    if (strpos($msP, ';') !== false) $msP = substr($msP, strrpos($msP, ';') + 1);
    if ($msP === '') $msP = sys_get_temp_dir();
    $msF = rtrim($msP, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $msSid;
    if (is_file($msF)) @touch($msF);
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['status' => 'ok']);
