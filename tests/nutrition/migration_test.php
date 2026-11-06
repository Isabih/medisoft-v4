<?php
/**
 * Nutrition migration + service-registration tests (scratch DB <dev>_nuttest only): the shared runner's guard
 * on nut_, up, repeat-run safety, constraints (one open episode, one ledger row per order, one month per
 * episode), no FK into host tables, down + re-up, and the services row (register, idempotent, blocked, remove).
 * Leaves the nut_ tables installed and NUTRITION registered in the scratch DB.
 * Usage: php tests/nutrition/migration_test.php
 */
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';
require_once $ROOT . '/app/models/nutrition/NutritionService.php';
$db = test_pdo();
$tmp = sys_get_temp_dir();

section('clean start');
foreach (['nut_growth_visit', 'nut_growth', 'nut_referral', 'nut_fbf_month', 'nut_distribution', 'nut_followup', 'nut_anthro', 'nut_enrolment', 'nut_schema_migrations'] as $t) $db->exec("DROP TABLE IF EXISTS `$t`");
$m = new ModuleMigrationModel($db, 'nutrition', null, $tmp);
ok($m->prefix() === 'nut_' && $m->ledgerName() === 'nut_schema_migrations', 'module nutrition: prefix nut_, ledger nut_schema_migrations');
ok(count($m->pending()) === 5, '5 migrations pending');

section('guard: a nutrition migration can only touch nut_ objects');
throws(fn() => $m->guard('CREATE TABLE patients (id INT)'), 'CREATE TABLE patients refused', 'boundary');
throws(fn() => $m->guard('INSERT INTO services (id, service) VALUES (18, "NUTRITION")'), 'INSERT INTO services refused (registration is not a migration)', 'boundary');
throws(fn() => $m->guard('ALTER TABLE orders ADD x INT'), 'ALTER TABLE orders refused', 'boundary');
throws(fn() => $m->guard('CREATE TABLE nut_x (a INT, FOREIGN KEY (a) REFERENCES patients(patient_id))'), 'FK into patients refused', 'boundary');
throws(fn() => $m->guard('DROP TABLE dn_visit'), 'another module\'s table refused', 'boundary');
throws(fn() => $m->guard('UPDATE zaza.nut_enrolment SET x = 1'), 'schema-qualified name refused', 'boundary');

section('up, and up again');
$r = $m->up('test');
ok($r['ok'] && count($r['log']) === 5, 'up applies 001-005: ' . implode(' | ', $r['log']));
$tables = $m->moduleTables();
foreach (['nut_enrolment', 'nut_anthro', 'nut_followup', 'nut_distribution', 'nut_fbf_month', 'nut_referral', 'nut_growth', 'nut_growth_visit'] as $t) ok(in_array($t, $tables, true), "$t exists");
$r = $m->up('test');
ok($r['ok'] && $r['log'] === ['nothing pending'], 'second up: nothing pending (repeat-safe)');
ok(!$m->foreignKeysOutside(), 'no foreign key from a nut_ table into a host table');
ok(count($m->applied()) === 5 && !$m->pending(), 'ledger holds 5 versions');

section('constraints');
$db->exec("INSERT INTO nut_enrolment (patient_id, entered_on, arm, status, open_key) VALUES (999001, '2026-10-01', 1, 1, 999001)");
throws(fn() => $db->exec("INSERT INTO nut_enrolment (patient_id, entered_on, arm, status, open_key) VALUES (999001, '2026-10-02', 2, 1, 999001)"), 'second open episode for the same patient refused (concurrent-safe)', 'Duplicate');
$db->exec("UPDATE nut_enrolment SET status = 2, open_key = NULL WHERE patient_id = 999001");
$db->exec("INSERT INTO nut_enrolment (patient_id, entered_on, arm, status, open_key) VALUES (999001, '2026-10-05', 1, 1, 999001)");
ok((int) $db->query('SELECT COUNT(*) FROM nut_enrolment WHERE patient_id = 999001')->fetchColumn() === 2, 'after discharge, a new episode can open');
$db->exec("INSERT INTO nut_distribution (enrolment_id, patient_id, dist_date, product_id, order_id, funder, criteria_code, quantity) VALUES (1, 999001, '2026-10-05', 1, 777001, 2, 2, 1)");
throws(fn() => $db->exec("INSERT INTO nut_distribution (enrolment_id, patient_id, dist_date, product_id, order_id, funder, criteria_code, quantity) VALUES (1, 999001, '2026-10-05', 1, 777001, 1, 1, 1)"),
       'second ledger row for the same host order refused (one hand-out, one row)', 'Duplicate');
$db->exec("INSERT INTO nut_fbf_month (enrolment_id, month_label) VALUES (1, '2026-10')");
throws(fn() => $db->exec("INSERT INTO nut_fbf_month (enrolment_id, month_label) VALUES (1, '2026-10')"), 'second row for the same month refused', 'Duplicate');
$db->exec("INSERT INTO nut_followup (enrolment_id, visit_date) VALUES (1, '2026-10-05')");
throws(fn() => $db->exec("INSERT INTO nut_followup (enrolment_id, visit_date) VALUES (1, '2026-10-05')"), 'second follow-up on the same day refused', 'Duplicate');
foreach (['nut_followup', 'nut_fbf_month', 'nut_distribution', 'nut_enrolment'] as $t) $db->exec("DELETE FROM `$t`");

section('down + re-up (recovery path)');
$r = $m->down('test');
ok($r['ok'] && !$m->tableExists('nut_growth') && !$m->tableExists('nut_growth_visit') && $m->tableExists('nut_referral'), 'down reverts only the latest (005)');
ok(count($m->pending()) === 1, '005 pending again');
$r = $m->up('test');
ok($r['ok'] && $m->tableExists('nut_growth_visit') && !$m->pending(), 're-up applies 005 again');

section('service registration (host `services`, by name)');
$db->exec("DELETE FROM services WHERE UPPER(service) = 'NUTRITION'");
$db->exec('DELETE FROM clientts WHERE service_id = 18');
ok(NutritionService::id($db) === null && NutritionService::status($db)['state'] === 'pending', 'no NUTRITION row: pending');
$s = NutritionService::register($db);
ok($s['registered'] && $s['id'] === 18 && $s['state'] === 'registered', 'registered as 18');
$s = NutritionService::register($db);
ok($s['id'] === 18 && (int) $db->query("SELECT COUNT(*) FROM services WHERE UPPER(service) = 'NUTRITION'")->fetchColumn() === 1, 'register again: still one row (idempotent)');
$fresh = test_pdo();
ok(NutritionService::is($fresh, 18) && !NutritionService::is($fresh, 1), 'is(18) true, is(1) false');
NutritionService::unregister($db);
$db->exec("INSERT INTO services (id, service) VALUES (18, 'SOMETHING ELSE')");
throws(fn() => NutritionService::register($db), 'id 18 held by another service: not registered', 'already');
ok(NutritionService::status($db)['state'] === 'blocked: id 18 is SOMETHING ELSE', 'status says blocked');
$db->exec("DELETE FROM services WHERE id = 18");
NutritionService::register($db);
$db->exec("INSERT INTO nut_enrolment (patient_id, entered_on, arm, status, open_key) VALUES (999002, '2026-10-01', 1, 1, 999002)");
throws(fn() => NutritionService::unregister($db), 'cannot remove the service once episodes exist', 'episodes');
$db->exec('DELETE FROM nut_enrolment');
ok(NutritionService::status($db)['registered'], 'NUTRITION left registered in the scratch DB');

done();
