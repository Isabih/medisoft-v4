<?php
// Migration 002 — create_maternity_discharge (first delivered 25 Sep 2026 as db/2026-09-25_create_maternity_discharge.sql).
return [
    'name'   => 'create_maternity_discharge',
    'tables' => ['maternity_discharge'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->tableExists('maternity_discharge'),
    'up'     => function (PDO $db, MigrationModel $m) {
        $m->exec('CREATE TABLE IF NOT EXISTS `maternity_discharge` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id`     INT NOT NULL,
  `date`          DATE NOT NULL,
  `discharged_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `discharged_by` INT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_maternity_discharge_visit` (`client_id`, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    },
];
