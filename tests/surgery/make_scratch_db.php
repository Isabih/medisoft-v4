<?php
/**
 * Builds the scratch DB <dev>_sgtest for the Surgery tests: the STRUCTURE of every host table (so the real
 * consultation page renders), DATA only for small reference tables (no users, signatures or keys), then the
 * care + surgery migrations, then a fixture: patient queued in Surgery (8) today with one billed act, a second
 * patient queued in OPD (1) only. READ ONLY on the dev DB; drops and recreates ONLY a database ending in _sgtest.
 * Usage: php tests/surgery/make_scratch_db.php   → prints the fixture as JSON on the last line
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
$c = include $ROOT . '/config/database_config.php';
$src = $c['current_database']; $dst = $src . '_sgtest';
if (!preg_match('/_sgtest$/', $dst) || $dst === $src) exit("refusing\n");
$pdo = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['username'], $c['password'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DROP DATABASE IF EXISTS `$dst`");
$pdo->exec("CREATE DATABASE `$dst` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$copyData = ['patients', 'upid_patients', 'clientts', 'acts', 'services', 'diags', 'diagnostic', 'products', 'consommables',
             'insurances', 'insurance_patients', 'address', 'reference_hospital', 'districts_client', 'sectors_client', 'cells_client', 'villages'];
$s = $pdo->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
                    AND TABLE_NAME NOT REGEXP '^(sg|dn|mh|care|nut|ipd|eye|asrh)_'");
$s->execute([$src]);
$n = 0;
foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $t) {
    $pdo->exec("CREATE TABLE `$dst`.`$t` LIKE `$src`.`$t`");
    if (in_array($t, $copyData, true)) $pdo->exec("INSERT INTO `$dst`.`$t` SELECT * FROM `$src`.`$t`");
    $n++;
}
echo "built $dst ($n host tables, data for " . count($copyData) . ")\n";

$db = test_pdo();
foreach (['care', 'surgery'] as $mod) {
    $r = (new ModuleMigrationModel($db, $mod, null, sys_get_temp_dir()))->up('make_scratch_db');
    echo "$mod: " . implode(' | ', $r['log']) . "\n";
    if (!$r['ok']) exit(1);
}

/* fixture: two existing patients of the copy, queued today */
$today = date('Y-m-d');
$ids = $db->query('SELECT patient_id FROM patients ORDER BY patient_id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
if (count($ids) < 2) exit("need two patients in $src\n");
[$p1, $p2] = array_map('intval', $ids);
$db->prepare('DELETE FROM clientts WHERE client_id IN (?, ?) AND `date` = ?')->execute([$p1, $p2, $today]);
$q = $db->prepare("INSERT INTO clientts (client_id, service_id, `date`, `time`, token, user_id, deleted) VALUES (?, ?, ?, '08:00:00', ?, 1, 0)");
$q->execute([$p1, 8, $today, 901]);
$q->execute([$p2, 1, $today, 902]);
$act = (int) $db->query("SELECT act_id FROM acts WHERE act LIKE 'Incision and drainage%' LIMIT 1")->fetchColumn();
$db->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, service, `time`, period, `date`, status, insured, user, deleted)
              VALUES (?, ?, 'soins', 1, 0, 8, NOW(), ?, ?, 'finished', 0, '1', 0)")->execute([$p1, $act, date('F-Y'), $today]);
$order = (int) $db->lastInsertId();
echo json_encode(['db' => $dst, 'date' => $today, 'patient' => $p1, 'other_patient' => $p2, 'order_id' => $order, 'act_id' => $act]) . "\n";
