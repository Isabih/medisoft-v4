<?php
// Migration 020 — Phase 2: Delivery detail columns on `maternity` (28 Sep 2026),
// see claude/maternity-gap-plan.md §C "Delivery". All nullable; coded like the existing
// columns (1 yes · 2 no unless stated). Option lists live in the Delivery view and in
// MaternityRecordModel::CODES.
//   vacuum_extraction          1 yes · 2 no
//   fundus_contracted          1 yes · 2 no
//   perineum                   1 intact · 2 1st degree · 3 2nd · 4 3rd · 5 4th · 6 episiotomy
//   repaired_by                free text (name / cadre)
//   preeclampsia_case          1 yes · 2 no
//   magnesium_sulfate          1 yes · 2 no
//   perineal_tear_complication 1 yes · 2 no
//   delivery_complication      comma list: 1 tight nuchal cord · 2 loose nuchal cord · 3 shoulder dystocia · 4 cord prolapse · 5 other
//   delivery_complication_specify  free text
// (newborn complication "specify" already exists as `specify_complication`; maternal
//  outcome code 4 "Relatively good" and rpr_result code 3 "Not done" need no DDL.)
return [
    'name'   => 'delivery_detail_columns',
    'tables' => ['maternity'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['vacuum_extraction', 'fundus_contracted', 'perineum', 'repaired_by', 'preeclampsia_case', 'magnesium_sulfate',
                  'perineal_tear_complication', 'delivery_complication', 'delivery_complication_specify'] as $c) {
            if (!$m->columnExists('maternity', $c)) return false;
        }
        return true;
    },
    'up' => function (PDO $db, MigrationModel $m) {
        $add = [
            'vacuum_extraction'             => 'TINYINT NULL AFTER mode_delivery',
            'fundus_contracted'             => 'TINYINT NULL AFTER delivery_episiotomy',
            'perineum'                      => 'TINYINT NULL AFTER fundus_contracted',
            'repaired_by'                   => 'VARCHAR(120) NULL AFTER perineum',
            'perineal_tear_complication'    => 'TINYINT NULL AFTER repaired_by',
            'preeclampsia_case'             => 'TINYINT NULL AFTER hypertensive_disorder',
            'magnesium_sulfate'             => 'TINYINT NULL AFTER preeclampsia_case',
            'delivery_complication'         => 'VARCHAR(40) NULL AFTER specify_complication',
            'delivery_complication_specify' => 'VARCHAR(255) NULL AFTER delivery_complication',
        ];
        foreach ($add as $c => $def) {
            if (!$m->columnExists('maternity', $c)) $m->exec("ALTER TABLE maternity ADD COLUMN `$c` $def");
        }
    },
];
