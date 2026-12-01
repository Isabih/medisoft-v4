<?php
// temporary check (29 Nov 2026): saved sender details of the waiting support messages - localhost only, read-only
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit; }
define('MS_IDLE_OFF', true);
require __DIR__ . '/../link2.php';
header('Content-Type: text/plain; charset=utf-8');
$db = (new Database())->connect();
foreach ($db->query("SELECT id, username, fullname, sender_email, facility, fosaid, status FROM support_messages ORDER BY id") as $r) echo json_encode($r), "\n";
