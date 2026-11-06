<?php
/** Runner + schema: guard, up, idempotent up, constraints, no FK into host, down, re-up. Scratch DB only. */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
$db = test_pdo();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
echo "migration_test on $name\n";
if (!preg_match('/_dntest$/', $name)) { fwrite(STDERR, "refusing\n"); exit(2); }

$mh = new ModuleMigrationModel($db, 'mental', null, sys_get_temp_dir());

echo "guard\n";
throws(fn() => $mh->guard('ALTER TABLE orders ADD COLUMN tooth INT'), 'refuses ALTER on host orders', 'outside');
throws(fn() => $mh->guard('UPDATE patients SET names = 1'), 'refuses UPDATE on host patients', 'outside');
throws(fn() => $mh->guard('CREATE TABLE mh_x (id INT, o INT, FOREIGN KEY (o) REFERENCES patients (patient_id))'), 'refuses FK into host', 'outside');
throws(fn() => $mh->guard('DROP TABLE kinyinya_25.mh_visit'), 'refuses schema-qualified name', 'outside');
throws(fn() => $mh->guard('CREATE TABLE care_visit_history (id INT)'), 'mental runner refuses care_ object', 'outside');
throws(fn() => $mh->guard('CREATE TABLE dn_visit (id INT)'), 'mental runner refuses dn_ object', 'outside');
throws(fn() => $mh->guard('SELECT 1'), 'refuses unrecognised statement', 'not recognised');
$mh->guard('CREATE TABLE IF NOT EXISTS `mh_visit` (id INT, CONSTRAINT f FOREIGN KEY (e) REFERENCES `mh_enrolment` (id))');
ok(true, 'accepts mh_ DDL with an internal FK');
$mh->guard('CREATE TABLE mh_x (u DATETIME NULL ON UPDATE CURRENT_TIMESTAMP, v INT, FOREIGN KEY (v) REFERENCES mh_visit (id) ON DELETE CASCADE)');
ok(true, 'ON UPDATE / ON DELETE clauses are not mistaken for statements');

echo "up\n";
foreach (['mh_phq9', 'mh_mse', 'mh_relative', 'mh_visit', 'mh_enrolment', 'mh_schema_migrations'] as $t) {
    $db->exec("DROP TABLE IF EXISTS `$t`");
}
ok(count($mh->pending()) === 1, 'one pending migration on a clean module');
$r = $mh->up('test');
ok($r['ok'], 'mental up: ' . implode(' | ', $r['log']));
ok($mh->moduleTables() === ['mh_enrolment', 'mh_mse', 'mh_phq9', 'mh_relative', 'mh_schema_migrations', 'mh_visit'], 'mh_ tables: ' . implode(',', $mh->moduleTables()));
$beforeCare = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'care_visit_history'")->fetchColumn();
$r = $mh->up('test');
ok($r['ok'] && $r['log'] === ['nothing pending'], 'second up is a no-op');
ok($mh->foreignKeysOutside() === [], 'no FK from mh_ tables into host tables');
ok($mh->status()['migrations'][0]['state'] === 'applied', 'status = applied');
$afterCare = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'care_visit_history'")->fetchColumn();
ok((string) $beforeCare === (string) $afterCare, 'care_visit_history was not created or dropped by the mental migration');

echo "constraints\n";
$db->exec("INSERT INTO mh_enrolment (patient_id, enrolled_on) VALUES (900001, '2026-10-25')");
$eid = (int) $db->lastInsertId();
throws(fn() => $db->exec("INSERT INTO mh_enrolment (patient_id, enrolled_on) VALUES (900001, '2026-10-26')"), 'one open enrolment per patient', 'Duplicate');
$db->exec("UPDATE mh_enrolment SET discharged = 1, discharge_status = 1, discharge_date = '2026-10-25' WHERE id = $eid");
$db->exec("INSERT INTO mh_enrolment (patient_id, enrolled_on) VALUES (900001, '2026-10-26')");
ok(true, 'a discharged patient can be enrolled again');
$eid2 = (int) $db->lastInsertId();
throws(fn() => $db->exec("INSERT INTO mh_enrolment (patient_id, enrolled_on, programme_status) VALUES (900002, '2026-10-25', 9)"), 'CHECK: bad programme status refused', 'CONSTRAINT');
throws(fn() => $db->exec("INSERT INTO mh_enrolment (patient_id, enrolled_on, referral_source) VALUES (900003, '2026-10-25', 8)"), 'CHECK: bad referral source refused', 'CONSTRAINT');

$db->exec("INSERT INTO mh_visit (enrolment_id, patient_id, visit_date, service_id) VALUES ($eid2, 900001, '2026-10-26', 11)");
$vid = (int) $db->lastInsertId();
throws(fn() => $db->exec("INSERT INTO mh_visit (enrolment_id, patient_id, visit_date, service_id) VALUES ($eid2, 900001, '2026-10-26', 11)"), 'one visit per patient/date/service', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO mh_visit (enrolment_id, patient_id, visit_date, service_id) VALUES ($eid2, 900001, '2026-10-27', 9)"), 'CHECK: service other than 11 refused', 'CONSTRAINT');
throws(fn() => $db->exec("INSERT INTO mh_visit (enrolment_id, patient_id, visit_date, service_id) VALUES (999999, 900001, '2026-10-27', 11)"), 'internal FK to mh_enrolment', 'foreign key');
throws(fn() => $db->exec("INSERT INTO mh_visit (enrolment_id, patient_id, visit_date, service_id, classification) VALUES ($eid2, 900004, '2026-10-27', 11, 12)"), 'CHECK: classification outside 1-11 refused', 'CONSTRAINT');

$db->exec("INSERT INTO mh_mse (visit_id, item_code, response) VALUES ($vid, 'hallucinations', 'auditory')");
throws(fn() => $db->exec("INSERT INTO mh_mse (visit_id, item_code, response) VALUES ($vid, 'hallucinations', 'visual')"), 'UNIQUE (visit_id, item_code)', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO mh_mse (visit_id, item_code, response) VALUES ($vid, 'not_an_item', 'none')"), 'CHECK: unknown MSE item refused', 'CONSTRAINT');

$db->exec("INSERT INTO mh_phq9 (visit_id, item_no, score) VALUES ($vid, 9, 1)");
throws(fn() => $db->exec("INSERT INTO mh_phq9 (visit_id, item_no, score) VALUES ($vid, 9, 2)"), 'UNIQUE (visit_id, item_no)', 'Duplicate');
throws(fn() => $db->exec("INSERT INTO mh_phq9 (visit_id, item_no, score) VALUES ($vid, 10, 1)"), 'CHECK: item_no outside 1-9 refused', 'CONSTRAINT');
throws(fn() => $db->exec("INSERT INTO mh_phq9 (visit_id, item_no, score) VALUES ($vid, 1, 4)"), 'CHECK: score outside 0-3 refused', 'CONSTRAINT');

$db->exec("INSERT INTO mh_relative (enrolment_id, relation, seq, sex) VALUES ($eid2, 4, 1, 1)");
throws(fn() => $db->exec("INSERT INTO mh_relative (enrolment_id, relation) VALUES ($eid2, 9)"), 'CHECK: relation outside 1-8 refused', 'CONSTRAINT');

echo "down / re-up (recovery)\n";
$r = $mh->down('test');
ok($r['ok'], 'mental down: ' . implode(' | ', $r['log']));
ok($mh->moduleTables() === ['mh_schema_migrations'], 'only the ledger remains after down');
ok(count($mh->pending()) === 1, 'migration pending again after down');
$r = $mh->up('test');
ok($r['ok'], 're-up after down');
done();
