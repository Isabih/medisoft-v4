<?php
// Builds the scratch DB <dev>_eyetest for the eye-care integration tests: structure of the host tables the module
// reads (patients, clientts, services) plus a copy of services. READ ONLY on the dev DB; drops and recreates ONLY a
// database whose name ends in _eyetest.   Usage: php tests/eye/make_scratch_db.php
$c = @include dirname(__DIR__, 2) . '/config/database_config.php';
if (!is_array($c) || empty($c['current_database'])) exit("no config/database_config.php found - run this from the project\n");
$src = $c['current_database']; $dst = $src . '_eyetest';
if (!preg_match('/_eyetest$/', $dst)) exit("refusing\n");
$pdo = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS `$dst`");
$pdo->exec("CREATE DATABASE `$dst` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$copyData = ['patients', 'clientts', 'services', 'diags', 'diag_client', 'insurance_patients', 'insurances', 'upid_patients'];
foreach ($copyData as $t) {
    $pdo->exec("CREATE TABLE `$dst`.`$t` LIKE `$src`.`$t`");
    $pdo->exec("INSERT INTO `$dst`.`$t` SELECT * FROM `$src`.`$t`");
}
echo "built $dst\n";
