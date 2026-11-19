<?php
// Migration 030 — retire the two dead labour tables (6 Oct 2026), gap plan §A and decision E.3.
//
// `labour_care_entries` (190 columns) and `labour_newborn_records` come from an earlier
// labour-guide design: one row per patient, upserted by patient_id, so they could never hold
// hourly observations. Both were empty at zaza_445 on 28 Sep and no page has called their
// endpoints (save_field.php, save_entry.php, delete_enrty.php, lnr_save_field.php — all 410
// since 6 Oct). The live record is `maternity` + `surveillance` + `gynecology` +
// `newborn_details`, written through app/api/maternity/*.
//
// They are RENAMED, not dropped: a rename is reversible in one statement, and the runner's
// backup() has already written their structure and rows to db/backup_*_before_030.sql.
//
// `maternal_records` is deliberately NOT touched — the view `fp_v_deliveries` reads it and the
// Family Planning module counts deliveries through that view.
return [
    'name'   => 'retire_dead_labour_tables',
    'tables' => ['labour_care_entries', 'labour_newborn_records'],
    'verify' => fn(PDO $db, MigrationModel $m) =>
        !$m->tableExists('labour_care_entries') && !$m->tableExists('labour_newborn_records'),
    'up' => function (PDO $db, MigrationModel $m) {
        foreach (['labour_care_entries', 'labour_newborn_records'] as $t) {
            if (!$m->tableExists($t)) continue;                       // already retired
            $n = (int) $db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
            if ($n > 0) {
                // Somebody started using it after the audit: stop rather than hide their data.
                throw new RuntimeException("`$t` holds $n row(s) — refusing to retire it. Review the rows first (gap plan §A).");
            }
            if ($m->tableExists('_legacy_' . $t)) $m->exec("DROP TABLE IF EXISTS `_legacy_$t`");
            $m->exec("RENAME TABLE `$t` TO `_legacy_$t`");
        }
    },
];
