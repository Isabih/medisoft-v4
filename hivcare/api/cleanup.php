<?php
require_once __DIR__ . '/common.php';
$db = hiv_pdo();
$db->query("DELETE FROM users WHERE username='testuser99'");
echo "Deleted\n";
