<?php
require __DIR__ . '/_bootstrap.php';
require_once $ROOT . '/app/models/care/ModuleMigrationModel.php';

$db = test_pdo();
echo "migration_test on " . $db->query('SELECT DATABASE()')->fetchColumn() . "\n";

$m = new ModuleMigrationModel($db, 'cancer', null, sys_get_temp_dir());
if ($m->pending()) {
    $r = $m->up('test');
    ok(!empty($r['ok']), 'migration up ok');
    if (empty($r['ok'])) {
        fwrite(STDERR, implode("\n", $r['log'] ?? []) . "\n");
    }
} else {
    ok(true, 'already migrated');
}
$st = $m->status();
ok(empty($st['pending']), 'no pending migrations');
foreach (['cancer_visit', 'cancer_cervical', 'cancer_breast', 'cancer_hpv_lab', 'cancer_breast_us_request', 'cancer_breast_us_report'] as $t) {
    ok($m->tableExists($t), "table $t exists");
}
ok(empty($m->foreignKeysOutside()), 'no FKs outside cancer_ prefix');
done();
