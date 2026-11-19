<?php
// Migration 007 — maternity.placenta_delivery_time (Delivery tab field + Labour Care Guide read it).
return [
    'name'   => 'alter_maternity_placenta_delivery_time',
    'tables' => ['maternity'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->columnExists('maternity', 'placenta_delivery_time'),
    'up'     => function (PDO $db, MigrationModel $m) {
        if ($m->columnExists('maternity', 'placenta_delivery_time')) return;
        $m->exec("ALTER TABLE maternity ADD COLUMN placenta_delivery_time DATETIME NULL" . ($m->columnExists('maternity', 'placenta_delivery') ? " AFTER placenta_delivery" : ""));
    },
];
