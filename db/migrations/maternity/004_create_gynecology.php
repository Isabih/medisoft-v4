<?php
// Migration 004 — create_gynecology (first delivered 25 Sep 2026 as db/2026-09-25_create_gynecology.sql).
return [
    'name'   => 'create_gynecology',
    'tables' => ['gynecology'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->tableExists('gynecology'),
    'up'     => function (PDO $db, MigrationModel $m) {
        $m->exec('CREATE TABLE IF NOT EXISTS `gynecology` (
  `id`                          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`                  INT NULL,
  `sfh`                         VARCHAR(50) NULL,
  `fhr`                         VARCHAR(50) NULL,
  `contraction_sec`             VARCHAR(20) NULL,
  `contraction_min`             VARCHAR(20) NULL,
  `state_mebrane`               VARCHAR(50) NULL,
  `date_time_membrane`          DATETIME NULL,
  `quantity_amniotic`           VARCHAR(50) NULL,
  `colour_amniotic`             VARCHAR(50) NULL,
  `odor_amniotic`               VARCHAR(50) NULL,
  `inspection`                  TEXT NULL,
  `sub_public_angle`            VARCHAR(50) NULL,
  `cervical_position`           VARCHAR(50) NULL,
  `head_descent`                VARCHAR(50) NULL,
  `cervical_consistancy`        VARCHAR(50) NULL,
  `cervical_dilatation`         VARCHAR(50) NULL,
  `feotus_presentation`         VARCHAR(100) NULL,
  `specify_feotus_presentation` VARCHAR(255) NULL,
  `molding`                     VARCHAR(50) NULL,
  `sacral_promontary`           VARCHAR(50) NULL,
  `Coccygeal_mobility`          VARCHAR(50) NULL,
  `user_id`                     INT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gynecology_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    },
];
