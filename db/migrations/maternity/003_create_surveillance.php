<?php
// Migration 003 — create_surveillance (first delivered 25 Sep 2026 as db/2026-09-25_create_surveillance.sql).
return [
    'name'   => 'create_surveillance',
    'tables' => ['surveillance'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->tableExists('surveillance'),
    'up'     => function (PDO $db, MigrationModel $m) {
        $m->exec('CREATE TABLE IF NOT EXISTS `surveillance` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`         INT NULL,
  `done_on`            DATETIME NULL,
  `bp_diastolic`       VARCHAR(20) NULL,
  `bp_systolic`        VARCHAR(20) NULL,
  `temperature`        VARCHAR(20) NULL,
  `heart_rate`         VARCHAR(20) NULL,
  `fhr`                VARCHAR(20) NULL,
  `state_membrane`     VARCHAR(50) NULL,
  `date_time_membrane` DATETIME NULL,
  `quanttity_amniotic` VARCHAR(50) NULL,
  `color_amniotic`     VARCHAR(50) NULL,
  `odor_amniotic`      VARCHAR(50) NULL,
  `molding`            VARCHAR(50) NULL,
  `cervical_duratation` VARCHAR(50) NULL,
  `head_descent`       VARCHAR(50) NULL,
  `duration_sec`       VARCHAR(20) NULL,
  `duration_min`       VARCHAR(20) NULL,
  `observation`        TEXT NULL,
  `user_id`            INT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_surveillance_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    },
];
