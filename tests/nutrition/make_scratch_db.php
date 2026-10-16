<?php
// Builds the scratch DB <dev>_nuttest for the nutrition integration tests: the host tables the module reads
// (patients, services, clientts, products, orders copied; vital_sign structure only). No users rows, so no
// credentials. READ ONLY on the dev DB; drops and recreates ONLY a database whose name ends in _nuttest.
// Usage: php tests/nutrition/make_scratch_db.php
require __DIR__ . '/_bootstrap.php';
$c = db_config();
$src = $c['db']; $dst = $src . '_nuttest';
if (!preg_match('/_nuttest$/', $dst)) exit("refusing\n");
$pdo = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS `$dst`");
$pdo->exec("CREATE DATABASE `$dst` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$copyData = ['patients', 'services', 'clientts', 'products', 'orders'];
$structOnly = ['vital_sign'];
foreach (array_merge($copyData, $structOnly) as $t) {
    $pdo->exec("CREATE TABLE `$dst`.`$t` LIKE `$src`.`$t`");
    if (in_array($t, $copyData, true)) $pdo->exec("INSERT INTO `$dst`.`$t` SELECT * FROM `$src`.`$t`");
}
echo "built $dst\n";
