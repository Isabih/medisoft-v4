<?php
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) { http_response_code(404); exit; }
header('Content-Type: text/plain'); define('MS_IDLE_OFF', true); require __DIR__ . '/../link.php';
foreach ($dbh->query("SHOW COLUMNS FROM users") as $c) echo $c['Field'],' ';
echo "\n";
foreach ($dbh->query("SELECT CONCAT(post,' | ',IFNULL(role,'-')) post, COUNT(*) n FROM users GROUP BY post, role ORDER BY n DESC") as $r) echo json_encode([$r['post'],$r['n']]),"\n";
