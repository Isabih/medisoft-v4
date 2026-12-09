<?php
// Migration 092 — fields printed on the Revised Rwanda LCG's third-stage and PPH blocks.
// They live with the delivery record: one maternity row per woman.
return [
    'name'   => 'lcg_third_stage_pph_details',
    'tables' => ['maternity'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['uterotonic_dose', 'uterotonic_administered_at', 'placenta_complete', 'pph_diagnosed_at', 'pph_diagnosis_criteria'] as $c) {
            if (!$m->columnExists('maternity', $c)) return false;
        }
        return true;
    },
    'up' => function (PDO $db, MigrationModel $m) {
        $columns = [
            'uterotonic_dose'            => 'VARCHAR(80) NULL AFTER uterotonics_others',
            'uterotonic_administered_at' => 'DATETIME NULL AFTER uterotonic_dose',
            'placenta_complete'          => 'TINYINT NULL AFTER placenta_delivery_time',
            'pph_diagnosed_at'           => 'DATETIME NULL AFTER postpartum_hemorrhage',
            'pph_diagnosis_criteria'     => 'VARCHAR(30) NULL AFTER pph_diagnosed_at',
        ];
        foreach ($columns as $column => $definition) {
            if (!$m->columnExists('maternity', $column)) {
                $m->exec("ALTER TABLE maternity ADD COLUMN `$column` $definition");
            }
        }
    },
];
