<?php
// Migration 001 — create_progress_note (first delivered 25 Sep 2026 as db/2026-09-25_create_progress_note.sql).
return [
    'name'   => 'create_progress_note',
    'tables' => ['progress_note'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->tableExists('progress_note'),
    'up'     => function (PDO $db, MigrationModel $m) {
        $m->exec('CREATE TABLE IF NOT EXISTS `progress_note` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`   INT NULL,
  `practitioner` INT NULL,
  `consultation` VARCHAR(255) NULL,
  `date_time`    DATETIME NULL,
  `subjective`   TEXT NULL,
  `objective`    TEXT NULL,
  `assessment`   TEXT NULL,
  `plan`         TEXT NULL,
  `user_id`      INT NULL,
  `created_at`   DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_progress_note_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    },
];
