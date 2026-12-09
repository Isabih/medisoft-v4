<?php
require_once __DIR__ . '/common.php';
$db = hiv_pdo();
$stmt = $db->query('DESCRIBE users');
print_r($stmt->fetchAll());
