<?php
// Migration 060 — Phase 5 of the maternity gap plan (6 Oct 2026): the transfer record.
//
// eBuzima's register has a "Transfer" block Medisoft had nothing for (0 %): where the
// woman was sent, when, to which department, why, with what diagnosis and treatment,
// how she travelled, whether monitoring en route was needed, and whether she consented.
// The host's Internal Orientation (service → service inside the centre) and the RHIE
// referral are a different thing — this is the clinical transfer note the midwife
// writes. Own table per decision E.2 (not `ncd_transfers`).
//
// Codes (the host's own numeric style):
//   transport_type       1 ambulance · 2 private vehicle · 3 public transport · 4 on foot · 5 other
//   monitoring_required  1 yes · 2 no
//   consent              1 yes · 2 no · 3 unable to consent (relative consented)
return [
    'name'   => 'create_maternity_transfer',
    'tables' => ['maternity_transfer'],
    'verify' => fn(PDO $db, MigrationModel $m) => $m->tableExists('maternity_transfer'),
    'up' => function (PDO $db, MigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `maternity_transfer` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `patient_id`           INT NOT NULL,
  `transfer_datetime`    DATETIME NULL,
  `transfer_from`        VARCHAR(155) NULL,     -- this facility, prefilled from address.hc
  `transfer_to`          VARCHAR(155) NULL,     -- receiving facility
  `receiving_department` VARCHAR(120) NULL,
  `reason`               TEXT NULL,
  `diagnosis`            VARCHAR(255) NULL,     -- free text: the working diagnosis sent with her
  `treatment_received`   TEXT NULL,             -- what was given before she left
  `transport_type`       TINYINT NULL,
  `transport_other`      VARCHAR(100) NULL,
  `monitoring_required`  TINYINT NULL,
  `accompanied_by`       VARCHAR(120) NULL,     -- cadre / name of the escort
  `consent`              TINYINT NULL,
  `notes`                TEXT NULL,
  `user_id`              INT NULL,
  `created_at`           TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_maternity_transfer_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
];
