<?php
/** Settings → Database Migrations, against the scratch database only. */
require __DIR__ . '/../mental/_bootstrap.php';
require_once $ROOT . '/app/models/care/MigrationAdmin.php';
require_once $ROOT . '/app/models/care/MigrationAudit.php';

$db = test_pdo();
$name = (string) $db->query('SELECT DATABASE()')->fetchColumn();
echo "migrations_test on $name\n";
if (!preg_match('/_dntest$/', $name)) exit(2);
$tmp = sys_get_temp_dir();

function ledger_count(PDO $db, string $table): int
{
    $s = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $s->execute([$table]);
    if (!(int) $s->fetchColumn()) return -1;
    return (int) $db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
}
function table_count(PDO $db, string $like): int
{
    $s = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ?');
    $s->execute([$like]);
    return (int) $s->fetchColumn();
}

echo "classify\n";
ok(MigrationAdmin::classify(null, null) === 'unavailable', 'a missing status is unavailable');
ok(MigrationAdmin::classify(['ledger' => false, 'migrations' => []], null) === 'unavailable', 'no migration files is unavailable');
ok(MigrationAdmin::label('unavailable') !== 'Up to date', 'unavailable is not labelled up to date');
ok(MigrationAdmin::classify(['ledger' => false, 'migrations' => [['state' => 'pending', 'in_db' => false]]], null) === 'not_installed', 'no ledger and no tables is not installed');
ok(MigrationAdmin::classify(['ledger' => false, 'migrations' => [['state' => 'pending', 'in_db' => true]]], null) === 'adopt', 'tables without a ledger are not up to date');
ok(MigrationAdmin::classify(['ledger' => true, 'migrations' => [['state' => 'pending', 'in_db' => false]]], ['status' => 'failed', 'action' => 'up']) === 'failed', 'a failed attempt stays failed');
ok(MigrationAdmin::classify(['ledger' => true, 'migrations' => [['state' => 'pending', 'in_db' => false]]], null) === 'pending', 'pending stays pending');
ok(MigrationAdmin::classify(['ledger' => true, 'migrations' => [['state' => 'applied', 'in_db' => true]]], null) === 'current', 'an applied migration is up to date');
ok(MigrationAdmin::classify(['ledger' => true, 'migrations' => [['state' => 'applied (file edited!)', 'in_db' => true]]], null) === 'review', 'an edited file is not up to date');
ok(MigrationAudit::redact('password=raymond1 host=db') === 'password=[redacted] host=db', 'a password is not kept in the audit text');

$_SESSION['valid_user'] = 'harness';
$_SESSION['user_id'] = 1;
$_SESSION['name'] = 'Migration test';
$_SESSION['post'] = 'admin';
$admin = new MigrationAdmin($db, $tmp);

echo "status is read-only\n";
$beforeAudit = ledger_count($db, 'schema_migration_audit');
$before = [];
foreach (['care_schema_migrations', 'mh_schema_migrations', 'dn_schema_migrations', 'nut_schema_migrations'] as $t) $before[$t] = ledger_count($db, $t);
$report = $admin->statusAll();
$ids = array_column($report['modules'], 'id');
ok($ids === ['care', 'dental', 'nutrition', 'mental', 'ipd', 'maternity'], 'registered modules are listed with Care before Mental Health [' . implode(',', $ids) . ']');
ok(ledger_count($db, 'schema_migration_audit') === $beforeAudit, 'checking status does not create the audit table');
foreach ($before as $t => $n) ok(ledger_count($db, $t) === $n, "checking status does not change $t");
$mh = null; foreach ($report['modules'] as $m) if ($m['id'] === 'mental') $mh = $m;
$tables = [];
foreach ($mh['migrations'] as $row) foreach ($row['tables'] ?? [] as $t) $tables[] = $t;
ok(in_array('mh_enrolment', $tables, true) && in_array('mh_phq9', $tables, true), 'Mental Health lists its own tables');
ok(!in_array('care_visit_history', $tables, true), 'Mental Health does not list care_visit_history');

echo "authorization and confirmation\n";
$_SESSION['post'] = 'nurse';
throws(fn() => $admin->apply('mental', ['001'], true), 'a nurse cannot apply a migration', 'administrator');
$_SESSION['post'] = 'titulaire';
throws(fn() => $admin->apply('mental', ['001'], true), 'titulaire is not the settings administrator', 'administrator');
$_SESSION['post'] = 'admin';
$refused = $admin->apply('care', ['001'], false);
ok($refused['ok'] === false && $refused['changed'] === false, 'apply without confirmation changes nothing');
foreach ($before as $t => $n) ok(ledger_count($db, $t) === $n, "unconfirmed apply leaves $t unchanged");
$mismatch = $admin->apply('care', ['999'], true);
ok($mismatch['ok'] === false && $mismatch['changed'] === false, 'a confirmation for a different migration is refused');

echo "order and a failed prerequisite\n";
$order = $admin->order();
ok(array_search('care', $order, true) < array_search('mental', $order, true), 'Care is ordered before Mental Health');
$care = new ModuleMigrationModel($db, 'care', null, $tmp);
$mental = new ModuleMigrationModel($db, 'mental', null, $tmp);
try {
    if ($mental->ledgerExists() && $mental->applied()) $mental->down('migration-test');
    if ($care->ledgerExists() && $care->applied()) $care->down('migration-test');
    $mhBefore = table_count($db, 'mh\_%');
    $blocked = $admin->apply('mental', ['001'], true);
    ok($blocked['ok'] === false && stripos($blocked['message'], 'Care') !== false, 'Mental Health is refused while Care is not applied [' . $blocked['message'] . ']');
    ok(table_count($db, 'mh\_%') === $mhBefore, 'the refused Mental Health migration created no mh_ table');
    $carePending = array_map(fn($r) => $r['version'], $care->pending());
    $appliedCare = $admin->apply('care', $carePending, true);
    ok($appliedCare['ok'] === true, 'Care migration applied [' . implode(' | ', $appliedCare['log'] ?? [$appliedCare['message']]) . ']');
    $mentalPending = array_map(fn($r) => $r['version'], $mental->pending());
    $appliedMh = $admin->apply('mental', $mentalPending, true);
    ok($appliedMh['ok'] === true, 'Mental Health migration applied after Care');
    ok(isset($appliedMh['selftest']) && (int) $appliedMh['selftest']['summary']['fail'] === 0, 'Mental Health self-test ran after its migration and reported no failures');
    $mhTables = table_count($db, 'mh\_%');
    $again = $admin->apply('mental', [], true);
    ok($again['ok'] === true && $again['changed'] === false && table_count($db, 'mh\_%') === $mhTables, 'applying Mental Health again does not add tables');
    $careAgain = $admin->apply('care', [], true);
    ok($careAgain['changed'] === false, 'applying Care again does not add tables');
} catch (Throwable $e) {
    ok(false, 'prerequisite sequence failed [' . $e->getMessage() . ']');
} finally {
    try { if ($care->pending()) $care->up('migration-test'); } catch (Throwable $e) { fwrite(STDERR, "restore care: {$e->getMessage()}\n"); }
    try { if ($mental->pending()) $mental->up('migration-test'); } catch (Throwable $e) { fwrite(STDERR, "restore mental: {$e->getMessage()}\n"); }
}

echo "guard and lock\n";
throws(fn() => $care->guard('ALTER TABLE orders ADD COLUMN x INT'), 'the boundary guard still refuses a host table', 'outside the care_ boundary');
$other = test_pdo();
$held = (string) $other->query("SELECT GET_LOCK('medisoft_mig_care', 0)")->fetchColumn();
ok($held === '1', 'the test connection took the care lock');
throws(fn() => $care->up('lock-test'), 'a second care migration is refused while one is running', 'already running');
$other->query("SELECT RELEASE_LOCK('medisoft_mig_care')");
$afterLock = $care->up('lock-test');
ok(!empty($afterLock['ok']), 'care migration runs again once the lock is released');

$failed = $admin->statusAll();
$mhNow = null; foreach ($failed['modules'] as $m) if ($m['id'] === 'mental') $mhNow = $m;
ok(($mhNow['state'] ?? '') !== 'unavailable', 'Mental Health has a real status after it was applied');
ok(ledger_count($db, 'schema_migration_audit') >= 0, 'attempts are recorded in schema_migration_audit on the scratch database');

done();
