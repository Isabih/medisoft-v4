<?php
/** Runner on the scratch DB: guard, up, idempotent up, CHECK / UNIQUE / internal FK, down + re-up. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
$db = test_pdo();
echo "migration_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";
$m = new ModuleMigrationModel($db, 'eye', null, sys_get_temp_dir());
ok($m->prefix() === 'eye_' && $m->ledgerName() === 'eye_schema_migrations', 'module eye: prefix eye_, ledger eye_schema_migrations');

echo "boundary guard\n";
throws(fn() => $m->exec('DROP TABLE patients'), 'refuses a host table', 'boundary');
throws(fn() => $m->exec('ALTER TABLE patients ADD x INT'), 'refuses ALTER on a host table', 'boundary');
throws(fn() => $m->exec('CREATE TABLE dn_x (id INT)'), 'refuses another module prefix', 'boundary');
throws(fn() => $m->exec('CREATE TABLE eye_x (id INT, FOREIGN KEY (id) REFERENCES patients (patient_id))'), 'refuses an FK into a host table', 'boundary');

echo "up\n";
foreach (['eye_assessment', 'eye_complaint', 'eye_visit', 'eye_schema_migrations'] as $t) $db->exec("DROP TABLE IF EXISTS `$t`");
$st = $m->status();
ok(count($st['migrations']) === 1 && $st['migrations'][0]['state'] === 'pending', 'one migration, pending');
$r = $m->up('test'); ok($r['ok'] === true, 'up applies');
ok($m->tableExists('eye_visit') && $m->tableExists('eye_complaint') && $m->tableExists('eye_assessment'), 'three tables exist');
$r = $m->up('test'); ok($r['ok'] === true && $r['log'] === ['nothing pending'], 'second up changes nothing');
ok($m->foreignKeysOutside() === [], 'no FK into host tables');

echo "constraints\n";
$db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id, context) VALUES (1, '2026-10-20', 3, 2)");
$vid = (int) $db->lastInsertId();
throws(fn() => $db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id) VALUES (1, '2026-10-20', 3)"), 'one visit per patient/date/service', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id, context) VALUES (2, '2026-10-20', 3, 3)"), 'context 3 refused');
throws(fn() => $db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id, treatment_type) VALUES (2, '2026-10-20', 3, 4)"), 'treatment_type 4 refused');
throws(fn() => $db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 25, 1)"), 'symptom 25 refused');
throws(fn() => $db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 3, 5)"), 'eye 5 refused');
$db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 3, NULL)"); ok(true, 'ticked symptom with no eye yet is allowed (NULL)');
throws(fn() => $db->exec("INSERT INTO eye_complaint (visit_id, symptom_code) VALUES ($vid, 3)"), 'a symptom once per visit', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO eye_complaint (visit_id, symptom_code) VALUES (999999, 4)"), 'complaint needs its visit (FK)', 'foreign key');
throws(fn() => $db->exec("INSERT INTO eye_assessment (visit_id, item_no, right_code) VALUES ($vid, 12, 1)"), 'item 12 refused');
throws(fn() => $db->exec("INSERT INTO eye_assessment (visit_id, item_no, right_code) VALUES ($vid, 8, 4)"), 'answer code 4 refused');
$db->exec("INSERT INTO eye_assessment (visit_id, item_no, right_code, left_code) VALUES ($vid, 8, 1, NULL)"); ok(true, 'one eye answered, the other NULL (not assessed)');
throws(fn() => $db->exec("INSERT INTO eye_assessment (visit_id, item_no) VALUES ($vid, 8)"), 'an item once per visit', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO eye_assessment (visit_id, item_no) VALUES (999999, 1)"), 'assessment needs its visit (FK)', 'foreign key');
$db->exec('DELETE FROM eye_assessment'); $db->exec('DELETE FROM eye_complaint'); $db->exec('DELETE FROM eye_visit');

echo "down + re-up\n";
$r = $m->down('test'); ok(!$m->tableExists('eye_visit') && !$m->tableExists('eye_complaint') && !$m->tableExists('eye_assessment'), 'down drops the three tables');
$r = $m->up('test'); ok($r['ok'] === true && $m->tableExists('eye_visit'), 're-up recreates them');
ok(count($m->applied()) === 1, 'ledger holds one applied migration');
done();
