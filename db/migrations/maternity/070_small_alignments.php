<?php
// Migration 070 — Phase 6 of the maternity gap plan (6 Oct 2026): the last three columns
// eBuzima's register has and `maternity` lacked. All nullable.
//   accomodation_type           VARCHAR(40)  ward · semi_private · private · day_care (Hospitalization tab)
//                               — spelt as eBuzima spells it, so the HIE mapping is 1:1
//   history_of_present_illness  TEXT         (Hospitalization tab; the form had no column for it)
//   reason_for_modification     VARCHAR(255) (Discharge tab; why a closed record was changed)
// The other Phase 6 items need no DDL: allergy "Unknown", feeding "Formula", and the
// typed TDF (yes/no) and AZT+NVP (date) inputs all live in existing VARCHAR columns.
return [
    'name'   => 'small_alignments_accommodation_hpi_modification',
    'tables' => ['maternity'],
    'verify' => fn(PDO $db, MigrationModel $m) =>
        $m->columnExists('maternity', 'accomodation_type') && $m->columnExists('maternity', 'history_of_present_illness') && $m->columnExists('maternity', 'reason_for_modification'),
    'up' => function (PDO $db, MigrationModel $m) {
        foreach ([
            'accomodation_type'          => 'VARCHAR(40) NULL',
            'history_of_present_illness' => 'TEXT NULL',
            'reason_for_modification'    => 'VARCHAR(255) NULL',
        ] as $c => $def) {
            if (!$m->columnExists('maternity', $c)) $m->exec("ALTER TABLE maternity ADD COLUMN `$c` $def");
        }
    },
];
