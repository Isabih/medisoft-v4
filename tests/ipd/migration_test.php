<?php
require __DIR__ . '/_bootstrap.php';
$db = ipd_pdo();
echo "migration_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";

echo "discover and apply\n";
$care = ipd_mig($db, 'care');
$ipd = ipd_mig($db, 'ipd');
ok(array_column($care->status()['migrations'], 'version') === ['001', '002'], 'care migrations are 001 and 002');
ok(array_column($ipd->status()['migrations'], 'version') === ['001', '002', '003'], 'inpatient migrations are 001, 002 and 003');
$up = $care->up('ipd-test');
ok(!empty($up['ok']), 'care applied: ' . implode('; ', $up['log'] ?? []));
ok($ipd->pending() !== [], 'inpatient is pending until its own runner is used');
$up = $ipd->up('ipd-test');
ok(!empty($up['ok']), 'inpatient applied: ' . implode('; ', $up['log'] ?? []));
ok($ipd->pending() === [], 'a second look shows nothing pending');
ok($ipd->foreignKeysOutside() === [], 'no inpatient foreign key points at a host table');
throws(fn() => $ipd->guard('DROP TABLE `patients`'), 'the guard refuses a host table', 'patients');
$again = $ipd->up('ipd-test');
ok(!empty($again['ok']) && $again['log'] === ['nothing pending'], 'running up again applies nothing');

echo "revert the latest inpatient migration and apply it again\n";
$down = $ipd->down('ipd-test');
ok(!empty($down['ok']) && !$ipd->tableExists('ipd_oxygen'), 'down removes the monitoring tables');
ok($ipd->tableExists('ipd_admission'), 'down of 003 leaves the admission table');
$up = $ipd->up('ipd-test');
ok(!empty($up['ok']) && $ipd->tableExists('ipd_oxygen'), '003 applies again');

require_once $ROOT . '/app/models/care/MigrationAdmin.php';
$_SESSION['valid_user'] = 'harness';
$_SESSION['post'] = 'admin';
$report = (new MigrationAdmin($db, sys_get_temp_dir()))->statusAll();
$ids = array_column($report['modules'], 'id');
ok($ids === ['care', 'dental', 'nutrition', 'mental', 'ipd', 'maternity'], 'Settings lists Inpatient before Maternity [' . implode(',', $ids) . ']');
$ipdRow = null;
foreach ($report['modules'] as $row) if ($row['id'] === 'ipd') $ipdRow = $row;
ok(($ipdRow['state'] ?? '') === 'current', 'Inpatient status is up to date on the scratch database');
ok(str_ends_with((string) $report['database'], '_ipdtest'), 'status was read from the scratch database');
done();
