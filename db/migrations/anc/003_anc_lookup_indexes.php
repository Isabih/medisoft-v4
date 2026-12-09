<?php
/**
 * anc 003 — lookup indexes (8 Dec 2026). The anc_ tables had a primary key only, so every read of a woman's record
 * (anc/api/anc_api.php ?action=list&patient_id=…, the follow-up view, the dashboards) scanned the whole table.
 * One index on patient_id per table, plus consultation_id where the table has it. Added in place (no table copy,
 * no lock); an index that already exists is skipped. Rows are not touched.
 */
$anc003Want = [];
foreach (['anc_patient_details', 'anc_general_info', 'anc_previous_pregnancy', 'anc_obstetrical_history', 'anc_current_pregnancy',
          'anc_lab_orders', 'anc_rapid_tests', 'anc_final_diagnosis', 'anc_med_admin', 'anc_consumables', 'anc_followup',
          'anc_ultrasound', 'anc_vitals', 'anc_lab_panel', 'anc_prevention_education', 'anc_vaccinations', 'anc_discharge'] as $t) {
    $anc003Want[$t]["idx_{$t}_patient"] = '`patient_id`';
    if ($t !== 'anc_patient_details' && $t !== 'anc_discharge') $anc003Want[$t]["idx_{$t}_consult"] = '`consultation_id`';
}
$anc003Want['anc_consultation']['idx_anc_consultation_patient_date'] = '`patient_id`, `visit_date`';

$anc003Missing = function (PDO $db) use ($anc003Want): array {
    $have = [];
    foreach ($db->query("SELECT TABLE_NAME, INDEX_NAME FROM information_schema.STATISTICS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'anc\\_%'")->fetchAll(PDO::FETCH_NUM) as [$t, $i]) {
        $have[strtolower($t)][strtolower($i)] = true;
    }
    $out = [];
    foreach ($anc003Want as $t => $idx) foreach ($idx as $name => $cols) {
        if (empty($have[$t][strtolower($name)])) $out[] = [$t, $name, $cols];
    }
    return $out;
};

return [
    'name'   => 'anc_lookup_indexes',
    'tables' => [],          // indexes only: no data changes, so no backup needed
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => !$anc003Missing($db),
    'up'     => function (PDO $db, ModuleMigrationModel $m) use ($anc003Missing) {
        foreach ($anc003Missing($db) as [$t, $name, $cols]) {
            if (!$m->tableExists($t)) continue;
            $m->exec("ALTER TABLE `$t` ADD INDEX `$name` ($cols), ALGORITHM=INPLACE, LOCK=NONE");
        }
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) use ($anc003Want) {
        foreach ($anc003Want as $t => $idx) foreach (array_keys($idx) as $name) {
            try { $m->exec("ALTER TABLE `$t` DROP INDEX `$name`"); } catch (Throwable $e) { /* not there */ }
        }
    },
];
