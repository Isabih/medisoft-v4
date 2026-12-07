<?php
// Migration 006 — postnatal.temperature INT -> DECIMAL(4,1) (36.9 was stored as 37).
//
// 4 Dec 2026: the MODIFY used to abort on kinyinya_0025 with error 1264 — a few rows hold
// readings typed without the dot (367 = 36.7, 373 = 37.3, 3606 = 36.06) or plainly
// impossible (137). Stopping there starved every later migration (007-080, including the
// newborn_disability table). The run now first widens to DECIMAL(12,2), which accepts every
// value an INT/VARCHAR column can already hold, repairs the obvious decimal shifts, clears
// what cannot be a temperature (full rows are in the backup_*_before_006.sql dump taken
// just before this), and only then narrows to DECIMAL(4,1). Non-numeric text (on sites
// where the column is a VARCHAR) is cleared the same way.
return [
    'name'   => 'alter_postnatal_temperature_decimal',
    'tables' => ['postnatal'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->tableExists('postnatal') && stripos((string) $m->columnType('postnatal', 'temperature'), 'decimal') !== false,
    'up'     => function (PDO $db, MigrationModel $m) {
        if (!$m->tableExists('postnatal')) return;
        if (stripos((string) $m->columnType('postnatal', 'temperature'), 'decimal') !== false) return;
        // text junk that cannot survive any numeric conversion
        $m->exec("UPDATE postnatal SET temperature = NULL WHERE temperature IS NOT NULL AND TRIM(temperature) NOT REGEXP '^-?[0-9]+(\\.[0-9]+)?$'");
        // widen first: DECIMAL(12,2) holds every possible INT, so nothing is truncated
        $m->exec("ALTER TABLE postnatal MODIFY temperature DECIMAL(12,2) NULL");
        // the obvious "typed without the dot" entries: 373 -> 37.3, 3606 -> 36.06
        $m->exec("UPDATE postnatal SET temperature = temperature / 10 WHERE temperature BETWEEN 300 AND 449");
        $m->exec("UPDATE postnatal SET temperature = temperature / 100 WHERE temperature BETWEEN 3000 AND 4499");
        // what still cannot be a temperature (e.g. 137) is not data — clear it
        $m->exec("UPDATE postnatal SET temperature = NULL WHERE temperature IS NOT NULL AND temperature NOT BETWEEN -99.9 AND 99.9");
        $m->exec("ALTER TABLE postnatal MODIFY temperature DECIMAL(4,1) NULL");
    },
];
