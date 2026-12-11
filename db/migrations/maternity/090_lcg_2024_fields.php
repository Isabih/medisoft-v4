<?php
// Migration 090 — Revised Rwanda Labour Care Guide (2024) fields, 6 Oct 2026.
// maternity: header facts the 2024 guide asks for (number of live children, risk factors).
// surveillance: per-observation fields the revised guide needs (pushing marker, urine
// protein/acetone grades, meconium thickness for the M+++ alert).
return [
    'name'   => 'lcg_2024_fields',
    'tables' => ['maternity', 'surveillance'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['number_live_children', 'risk_factors'] as $c) {
            if (!$m->columnExists('maternity', $c)) return false;
        }
        foreach (['pushing_started', 'meconium_grade', 'urine_protein', 'urine_acetone'] as $c) {
            if (!$m->columnExists('surveillance', $c)) return false;
        }
        return true;
    },
    'up' => function (PDO $db, MigrationModel $m) {
        $add = [
            'maternity' => [
                'number_live_children' => 'INT NULL AFTER parity',
                'risk_factors'         => 'TEXT NULL AFTER number_abortions',
            ],
            'surveillance' => [
                'pushing_started' => 'VARCHAR(1) NULL AFTER labour_stage',
                'meconium_grade'  => 'VARCHAR(3) NULL AFTER color_amniotic',
                'urine_protein'   => 'VARCHAR(5) NULL AFTER urine_protein_acetone',
                'urine_acetone'   => 'VARCHAR(5) NULL AFTER urine_protein',
            ],
        ];
        foreach ($add as $t => $cols) {
            foreach ($cols as $c => $def) {
                if (!$m->columnExists($t, $c)) $m->exec("ALTER TABLE `$t` ADD COLUMN `$c` $def");
            }
        }
    },
];
