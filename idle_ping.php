<?php
/* idle_ping.php - "the user is still here" (13 Nov 2026).
   Called by js/idle-logout.js at most once a minute while the user moves the mouse, types, scrolls or touches the
   screen. config/idle_timeout.php notes the activity (cookie ms_act); if the session had already been idle for more
   than 15 minutes it answers 401 instead, and the script sends the window to the login page. Reads and writes no data. */
define('MS_IDLE_PING', true);
require_once __DIR__ . '/config/idle_timeout.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['status' => 'ok']);
