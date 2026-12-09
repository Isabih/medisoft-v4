<?php
// Migration 091 — Revised Rwanda Labour Care Guide (2024): provider initials on each
// labour observation (the "INITIALS" row of SHARED DECISION-MAKING).
return [
    'name'   => 'lcg_2024_provider_initials',
    'tables' => ['surveillance'],
    'verify' => function (PDO $db, MigrationModel $m) {
        return $m->columnExists('surveillance', 'provider_initials');
    },
    'up' => function (PDO $db, MigrationModel $m) {
        if (!$m->columnExists('surveillance', 'provider_initials')) {
            $m->exec("ALTER TABLE surveillance ADD COLUMN `provider_initials` VARCHAR(30) NULL AFTER `plan`");
        }
    },
];
