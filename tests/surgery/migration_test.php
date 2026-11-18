<?php
/** Runner + schema: guard, up, idempotent up, constraints, no FK into host, down, re-up. Scratch DB only. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
$db = test_pdo();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
echo "migration_test on $name\n";
if (!preg_match('/_sgtest$/', $name)) { fwrite(STDERR, "refusing\n"); exit(2); }

$sg = new ModuleMigrationModel($db, 'surgery', null, sys_get_temp_dir());
ok(ModuleMigrationModel::MODULES['surgery']['prefix'] === 'sg_' && ModuleMigrationModel::MODULES['surgery']['requires'] === ['care'], 'module registered: prefix sg_, requires care');

echo "guard\n";
throws(fn() => $sg->guard('ALTER TABLE orders ADD COLUMN x INT'), 'refuses ALTER on host orders', 'outside');
throws(fn() => $sg->guard('UPDATE patients SET age = 1'), 'refuses UPDATE on host patients', 'outside');
throws(fn() => $sg->guard('DELETE FROM clientts'), 'refuses DELETE on host clientts', 'outside');
throws(fn() => $sg->guard('CREATE TABLE sg_x (o INT, FOREIGN KEY (o) REFERENCES orders (order_id))'), 'refuses FK into host', 'outside');
throws(fn() => $sg->guard('DROP TABLE kinyinya_25.sg_procedure'), 'refuses schema-qualified name', 'outside');
throws(fn() => $sg->guard('CREATE TABLE care_visit_history (id INT)'), 'surgery runner refuses care_ object', 'outside');
throws(fn() => $sg->guard('CREATE TABLE mh_visit (id INT)'), 'surgery runner refuses mh_ object', 'outside');
throws(fn() => $sg->guard('SELECT 1'), 'refuses unrecognised statement', 'not recognised');
$sg->guard('CREATE TABLE IF NOT EXISTS `sg_checklist` (procedure_id INT, CONSTRAINT f FOREIGN KEY (procedure_id) REFERENCES `sg_procedure` (id))');
ok(true, 'accepts sg_ DDL with an internal FK');

echo "up\n";
foreach (['sg_checklist', 'sg_procedure', 'sg_schema_migrations'] as $t) $db->exec("DROP TABLE IF EXISTS `$t`");
ok(count($sg->pending()) === 1, 'one pending migration on a clean module');
$r = $sg->up('test');
ok($r['ok'], 'surgery up: ' . implode(' | ', $r['log']));
ok($sg->moduleTables() === ['sg_checklist', 'sg_procedure', 'sg_schema_migrations'], 'sg_ tables: ' . implode(',', $sg->moduleTables()));
$r = $sg->up('test');
ok($r['ok'] && $r['log'] === ['nothing pending'], 'second up is a no-op');
ok($sg->foreignKeysOutside() === [], 'no FK from sg_ tables into host tables');
ok($sg->status()['migrations'][0]['state'] === 'applied', 'status = applied');
$idx = $db->query("SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sg_procedure'")->fetchAll(PDO::FETCH_COLUMN);
ok(!array_diff(['PRIMARY', 'idx_sg_procedure_visit', 'idx_sg_procedure_date', 'idx_sg_procedure_order'], $idx), 'indexes: ' . implode(',', $idx));

echo "constraints\n";
$ins = fn(string $extra = '', string $vals = '') => $db->exec("INSERT INTO sg_procedure (patient_id, visit_date, procedure_name$extra) VALUES (1, '2026-11-02', 'x'$vals)");
$ins(); $pid = (int) $db->lastInsertId();
ok($pid > 0, 'a minimal draft row inserts (service 8, status 1, deleted 0 by default)');
$row = $db->query("SELECT service_id, status, deleted FROM sg_procedure WHERE id = $pid")->fetch();
ok((int) $row['service_id'] === 8 && (int) $row['status'] === 1 && (int) $row['deleted'] === 0, 'defaults: service 8, draft, not deleted');
throws(fn() => $ins(', urgency', ', 7'), 'CHECK refuses urgency 7');
throws(fn() => $ins(', anaesthesia_type', ', 5'), 'CHECK refuses anaesthesia 5 (general)');
throws(fn() => $ins(', status', ', 3'), 'CHECK refuses status 3');
throws(fn() => $ins(', blood_loss_ml', ', 6000'), 'CHECK refuses blood loss 6000');
throws(fn() => $db->exec("INSERT INTO sg_checklist (procedure_id, item_code, response) VALUES ($pid, 'si_identity', 4)"), 'CHECK refuses checklist response 4');
throws(fn() => $db->exec("INSERT INTO sg_checklist (procedure_id, item_code, response) VALUES (999999, 'si_identity', 1)"), 'FK refuses a checklist row for no procedure');
$db->exec("INSERT INTO sg_checklist (procedure_id, item_code, response) VALUES ($pid, 'si_identity', 1)");
throws(fn() => $db->exec("INSERT INTO sg_checklist (procedure_id, item_code, response) VALUES ($pid, 'si_identity', 2)"), 'one answer per item and procedure (PK)');
$db->exec("DELETE FROM sg_checklist WHERE procedure_id = $pid");
$db->exec("DELETE FROM sg_procedure WHERE id = $pid");

echo "down / re-up\n";
$hostBefore = (int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME NOT LIKE 'sg\\_%'")->fetchColumn();
$r = $sg->down('test');
ok($r['ok'] && !in_array('sg_procedure', $sg->moduleTables(), true) && !in_array('sg_checklist', $sg->moduleTables(), true), 'down drops sg_procedure and sg_checklist');
$hostAfter = (int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME NOT LIKE 'sg\\_%'")->fetchColumn();
ok($hostBefore === $hostAfter, "down touched no other table ($hostBefore before, $hostAfter after)");
ok(count($sg->pending()) === 1, 'migration pending again after down');
$r = $sg->up('test');
ok($r['ok'] && in_array('sg_procedure', $sg->moduleTables(), true), 're-up restores the tables');
done();
