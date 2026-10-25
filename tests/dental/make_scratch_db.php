<?php
// Builds the scratch DB <dev>_dntest for the dental integration tests: structure of the host tables the module
// reads, plus a copy of the small reference tables (no users rows, so no credentials). READ ONLY on the dev DB;
// drops and recreates ONLY a database whose name ends in _dntest.  Usage: php tests/dental/make_scratch_db.php
$c = include dirname(__DIR__, 2) . '/config/database_config.php';
$src = $c['current_database']; $dst = $src . '_dntest';
if (!preg_match('/_dntest$/', $dst)) exit("refusing\n");
$pdo = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS `$dst`");
$pdo->exec("CREATE DATABASE `$dst` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$copyData = ['patients', 'clientts', 'acts', 'services', 'diags', 'orders', 'insurance_patients', 'insurances', 'upid_patients'];
$structOnly = ['users', 'diag_client', 'vital_sign', 'evaluations_old', 'products', 'posologies', 'lab_results', 'plaintes', 'villages', 'cells_client', 'sectors_client', 'districts_client', 'diagnostic'];
foreach (array_merge($copyData, $structOnly) as $t) {
    $pdo->exec("CREATE TABLE `$dst`.`$t` LIKE `$src`.`$t`");
    if (in_array($t, $copyData, true)) $pdo->exec("INSERT INTO `$dst`.`$t` SELECT * FROM `$src`.`$t`");
}
echo "built $dst\n";
