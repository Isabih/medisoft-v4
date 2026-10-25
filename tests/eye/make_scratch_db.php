<?php
/**
 * Scratch database <current>_eyetest for the eye tests.
 * Structure of the host tables the module reads, plus the service 3 catalogue row.
 * No patient rows are copied. Drops only a database whose name ends in _eyetest.
 * Usage: php tests/eye/make_scratch_db.php
 */
$c = include dirname(__DIR__, 2) . '/config/database_config.php';
$src = $c['current_database'];
$dst = $src . '_eyetest';
if (!preg_match('/^[A-Za-z0-9_]+_eyetest$/', $dst)) exit("refusing\n");
$pdo = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS `$dst`");
$pdo->exec("CREATE DATABASE `$dst` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$tables = ['patients', 'clientts', 'services', 'orders', 'evaluations_old', 'diag_client'];
$have = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
foreach ($tables as $t) {
    $have->execute([$src, $t]);
    if (!(int) $have->fetchColumn()) { fwrite(STDERR, "source table $t is missing\n"); exit(1); }
    $pdo->exec("CREATE TABLE `$dst`.`$t` LIKE `$src`.`$t`");
}
$n = $pdo->exec("INSERT INTO `$dst`.`services` SELECT * FROM `$src`.`services` WHERE id = 3");
if ((int) $n !== 1) { fwrite(STDERR, "service 3 was not copied\n"); exit(1); }
$patients = (int) $pdo->query("SELECT COUNT(*) FROM `$dst`.`patients`")->fetchColumn();
if ($patients !== 0) { fwrite(STDERR, "scratch patients is not empty\n"); exit(1); }
echo "built $dst (structure only, service 3 reference row, no patients)\n";
