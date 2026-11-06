<?php
/** Runner + schema. Scratch database only. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
require_once $ROOT . '/app/models/eye/EyeSelftestModel.php';

$db = test_pdo();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
echo "migration_test on $name\n";
if (!preg_match('/_eyetest$/', $name)) { fwrite(STDERR, "refusing\n"); exit(2); }

$eye = new ModuleMigrationModel($db, 'eye', null, sys_get_temp_dir());
foreach (['eye_assessment', 'eye_complaint', 'eye_visit', 'eye_schema_migrations'] as $t) {
    $db->exec("DROP TABLE IF EXISTS `$t`");
}

echo "guard\n";
throws(fn() => $eye->guard('ALTER TABLE patients ADD COLUMN eye_note TEXT'), 'refuses ALTER on host patients', 'outside');
throws(fn() => $eye->guard('UPDATE clientts SET service_id = 3'), 'refuses UPDATE on host clientts', 'outside');
throws(fn() => $eye->guard('CREATE TABLE eye_visit (id INT, p INT, FOREIGN KEY (p) REFERENCES patients (patient_id))'), 'refuses FK into patients', 'outside');
throws(fn() => $eye->guard('DROP TABLE kinyinya_25.eye_visit'), 'refuses schema-qualified name', 'outside');
throws(fn() => $eye->guard('CREATE TABLE mh_visit (id INT)'), 'eye runner refuses mh_ object', 'outside');
$eye->guard('CREATE TABLE IF NOT EXISTS `eye_complaint` (id INT, CONSTRAINT f FOREIGN KEY (visit_id) REFERENCES `eye_visit` (id))');
ok(true, 'accepts eye_ DDL with an internal foreign key');

echo "up\n";
$patientCols = (int) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients'")->fetchColumn();
$clientCols = (int) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts'")->fetchColumn();
ok(count($eye->pending()) === 1, 'one pending migration on a clean module');
$r = $eye->up('test');
ok($r['ok'], 'eye up: ' . implode(' | ', $r['log']));
ok($eye->moduleTables() === ['eye_assessment', 'eye_complaint', 'eye_schema_migrations', 'eye_visit'], 'eye_ tables: ' . implode(',', $eye->moduleTables()));
$r = $eye->up('test');
ok($r['ok'] && $r['log'] === ['nothing pending'], 'second up is a no-op');
ok($eye->foreignKeysOutside() === [], 'no foreign key from eye_ tables into host tables');
ok($eye->status()['migrations'][0]['state'] === 'applied' && $eye->status()['migrations'][0]['version'] === '001', 'version 001 applied');
$patientCols2 = (int) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients'")->fetchColumn();
$clientCols2 = (int) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts'")->fetchColumn();
ok($patientCols === $patientCols2 && $clientCols === $clientCols2, 'patients and clientts columns are unchanged');

echo "constraints\n";
$db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id) VALUES (910001, '2026-10-20', 3)");
$vid = (int) $db->lastInsertId();
throws(fn() => $db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id) VALUES (910001, '2026-10-20', 3)"), 'one visit per patient, date and service', 'Duplicate');
$db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id) VALUES (999999, '2026-10-20', 3)");
ok(true, 'eye_visit has no foreign key to patients');
throws(fn() => $db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id, context) VALUES (910001, '2026-10-21', 3, 9)"), 'CHECK: context outside 1-2 refused', 'CONSTRAINT');
throws(fn() => $db->exec("INSERT INTO eye_visit (patient_id, visit_date, service_id, treatment_type) VALUES (910001, '2026-10-22', 3, 4)"), 'CHECK: treatment outside 1-3 refused', 'CONSTRAINT');

$db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 1, 1)");
throws(fn() => $db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 1, 2)"), 'unique symptom per visit', 'Duplicate');
$db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 2, NULL)");
ok(true, 'affected eye may be null in the table; the API still requires one');
throws(fn() => $db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES ($vid, 25, 1)"), 'CHECK: symptom outside 1-24 refused', 'CONSTRAINT');
throws(fn() => $db->exec("INSERT INTO eye_complaint (visit_id, symptom_code, affected_eye) VALUES (999999, 3, 1)"), 'complaint foreign key is eye_visit', 'foreign key');

$db->exec("INSERT INTO eye_assessment (visit_id, item_no, right_code, left_code) VALUES ($vid, 8, NULL, NULL)");
ok(true, 'unanswered assessment codes stay null');
throws(fn() => $db->exec("INSERT INTO eye_assessment (visit_id, item_no, right_code, left_code) VALUES ($vid, 8, 1, 3)"), 'unique item per visit', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO eye_assessment (visit_id, item_no, right_code) VALUES ($vid, 12, 1)"), 'CHECK: item outside 1-11 refused', 'CONSTRAINT');
throws(fn() => $db->exec("INSERT INTO eye_assessment (visit_id, item_no, right_code) VALUES ($vid, 1, 4)"), 'CHECK: answer outside 1-3 refused', 'CONSTRAINT');

echo "self-test\n";
$st = (new EyeSelftestModel($db))->run();
ok($st['ok'] === true && $st['fail'] === 0 && $st['warn'] >= 1, 'self-test passes with the unsigned-wording warning');

echo "down / re-up\n";
$r = $eye->down('test');
ok($r['ok'], 'eye down: ' . implode(' | ', $r['log']));
ok($eye->moduleTables() === ['eye_schema_migrations'], 'only the ledger remains after down');
ok(count($eye->pending()) === 1, 'migration pending again after down');
$r = $eye->up('test');
ok($r['ok'], 're-up after down');
$patientCols3 = (int) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients'")->fetchColumn();
ok($patientCols3 === $patientCols, 'down and re-up did not change patients');
done();
