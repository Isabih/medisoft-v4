<?php
require_once __DIR__ . '/common.php';
$db = hiv_pdo();
try {
    $db->query("SELECT active FROM users LIMIT 1");
} catch (PDOException $e) {
    $db->query("ALTER TABLE users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1");
}
$stmt = $db->prepare("INSERT INTO users (fullname, username, post, password, `1qts`, `1ans`, `2qts`, `2ans`, levels, signature, active) VALUES (?, ?, ?, ?, '', '', '', '', 1, '', 1)");
$stmt->execute(['Test User', 'testuser99', 'Admin', md5('password')]);
echo "User created successfully.\n";
