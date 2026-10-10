<?php
// Migration 006 — postnatal.temperature INT -> DECIMAL(4,1) (36.9 was stored as 37).
return [
    'name'   => 'alter_postnatal_temperature_decimal',
    'tables' => ['postnatal'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->tableExists('postnatal') && stripos((string) $m->columnType('postnatal', 'temperature'), 'decimal') !== false,
    'up'     => function (PDO $db, MigrationModel $m) {
        $m->exec("ALTER TABLE postnatal MODIFY temperature DECIMAL(4,1) NULL");
    },
];
