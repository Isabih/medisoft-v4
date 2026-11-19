<?php
/** Runner + schema: guard, up, idempotent up, constraints, no FK into host, down, re-up. Scratch DB only. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
$db = test_pdo();
echo "migration_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";

$dn = new ModuleMigrationModel($db, 'dental', null, sys_get_temp_dir());
$care = new ModuleMigrationModel($db, 'care', null, sys_get_temp_dir());

echo "guard\n";
throws(fn() => $dn->guard('ALTER TABLE orders ADD COLUMN tooth INT'), 'refuses ALTER on host orders', 'outside');
throws(fn() => $dn->guard('UPDATE orders SET quantity = 1'), 'refuses UPDATE on host orders', 'outside');
throws(fn() => $dn->guard('CREATE TABLE dn_x (id INT, o INT, FOREIGN KEY (o) REFERENCES orders (order_id))'), 'refuses FK into host', 'outside');
throws(fn() => $dn->guard('DROP TABLE kinyinya_25.dn_visit'), 'refuses schema-qualified name', 'outside');
throws(fn() => $dn->guard('CREATE TABLE care_visit_history (id INT)'), 'dental runner refuses care_ object', 'outside');
throws(fn() => $care->guard('CREATE TABLE dn_visit (id INT)'), 'care runner refuses dn_ object', 'outside');
throws(fn() => $dn->guard('SELECT 1'), 'refuses unrecognised statement', 'not recognised');
$dn->guard('CREATE TABLE IF NOT EXISTS `dn_tooth` (id INT, CONSTRAINT f FOREIGN KEY (v) REFERENCES `dn_visit` (id))');
ok(true, 'accepts dn_ DDL with an internal FK');
$dn->guard('CREATE TABLE dn_x (u DATETIME NULL ON UPDATE CURRENT_TIMESTAMP, v INT, FOREIGN KEY (v) REFERENCES dn_visit (id) ON DELETE CASCADE)');
ok(true, 'ON UPDATE / ON DELETE clauses are not mistaken for statements');
throws(fn() => $dn->guard('CREATE TABLE dn_x (u DATETIME ON UPDATE CURRENT_TIMESTAMP); UPDATE orders SET x = 1'), 'a real UPDATE after such a clause is still caught', 'outside');

echo "up\n";
// clean slate (scratch only)
foreach (['dn_act_note', 'dn_visit_presumptive', 'dn_tooth', 'dn_visit', 'dn_schema_migrations', 'care_visit_history', 'care_schema_migrations'] as $t) $db->exec("DROP TABLE IF EXISTS `$t`");
ok(count($dn->pending()) === 1 && count($care->pending()) === 1, 'one pending migration per module on a clean DB');
$r = $care->up('test'); ok($r['ok'], 'care up: ' . implode(' | ', $r['log']));
$r = $dn->up('test');   ok($r['ok'], 'dental up: ' . implode(' | ', $r['log']));
ok($dn->moduleTables() === ['dn_act_note', 'dn_schema_migrations', 'dn_tooth', 'dn_visit', 'dn_visit_presumptive'], 'dn_ tables: ' . implode(',', $dn->moduleTables()));
ok($care->tableExists('care_visit_history'), 'care_visit_history exists');
$r = $dn->up('test'); ok($r['ok'] && $r['log'] === ['nothing pending'], 'second up is a no-op');
ok($dn->foreignKeysOutside() === [] && $care->foreignKeysOutside() === [], 'no FK from module tables into host tables');
ok($dn->status()['migrations'][0]['state'] === 'applied', 'status = applied');

echo "constraints\n";
$db->exec("INSERT INTO dn_visit (patient_id, visit_date, service_id) VALUES (1, '2026-10-14', 9)");
$vid = (int) $db->lastInsertId();
throws(fn() => $db->exec("INSERT INTO dn_visit (patient_id, visit_date, service_id) VALUES (1, '2026-10-14', 9)"), 'one dn_visit per patient/date/service', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO dn_tooth (visit_id, order_id, act_id, tooth, quadrant) VALUES ($vid, 1, 5, 36, 1)"), 'CHECK: tooth AND quadrant refused', 'CONSTRAINT');
throws(fn() => $db->exec("INSERT INTO dn_tooth (visit_id, order_id, act_id) VALUES ($vid, 1, 5)"), 'CHECK: no unit refused', 'CONSTRAINT');
$db->exec("INSERT INTO dn_tooth (visit_id, order_id, act_id, tooth) VALUES ($vid, 1, 5, 36)");
throws(fn() => $db->exec("INSERT INTO dn_tooth (visit_id, order_id, act_id, tooth) VALUES ($vid, 1, 5, 36)"), 'UNIQUE (order_id, tooth)', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO dn_tooth (visit_id, order_id, act_id, tooth) VALUES (999999, 2, 5, 36)"), 'internal FK to dn_visit', 'foreign key');
throws(fn() => $db->exec("INSERT INTO dn_visit (patient_id, visit_date, service_id, hiv_detail) VALUES (2, '2026-10-14', 9, 7)"), 'CHECK: bad code refused', 'CONSTRAINT');
$db->exec("DELETE FROM dn_tooth"); $db->exec("DELETE FROM dn_visit");

echo "down / re-up (recovery)\n";
$r = $dn->down('test'); ok($r['ok'], 'dental down: ' . implode(' | ', $r['log']));
ok($dn->moduleTables() === ['dn_schema_migrations'], 'only the ledger remains after down');
ok(count($dn->pending()) === 1, 'migration pending again after down');
$r = $dn->up('test'); ok($r['ok'], 're-up after down');
done();
