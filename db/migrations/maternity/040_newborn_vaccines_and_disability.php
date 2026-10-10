<?php
// Migration 040 — Phase 3 of the maternity gap plan (6 Oct 2026): the newborn block.
//
// A. `newborn_details` gains what eBuzima records and Medisoft could not:
//      cord_cut_time   DATETIME   — time the cord was clamped/cut
//      bcg, polio, hep_b, eye_care  TINYINT  (1 = yes · 2 = no · 3 = not available)
// B. `maternity` gains `child_hbv_vaccine_24h` TINYINT — the "HBV vaccine within 24 h for the
//    child" question of the Syphilis & HIV block (mother-level in Medisoft, like its siblings).
// C. `newborn_disability` — a new table, ONE ROW PER NEWBORN, for the newborn disability
//    screen eBuzima has and Medisoft had nothing for (0 % of that block before today).
//
//    Coding, deliberately the host's own: 1 = Yes · 2 = No · 3 = not assessed. The QUESTION
//    carries the meaning, not the code, so "reflex_moro = 2" reads as "Moro reflex present? No"
//    (abnormal) while "eye_cataract = 2" reads as "Cataract? No" (normal). The view states each
//    question in full; nothing here infers normality.
//
//    Field names mirror eBuzima's screen section by section so a future HIE mapping is 1:1.
//    Apgar and birth weight are NOT repeated here — the modal shows them from newborn_details,
//    so the midwife never types the same number twice.
return [
    'name'   => 'newborn_vaccines_cord_and_disability_screen',
    'tables' => ['newborn_details', 'maternity', 'newborn_disability'],
    'verify' => function (PDO $db, MigrationModel $m) {
        foreach (['cord_cut_time', 'bcg', 'polio', 'hep_b', 'eye_care'] as $c) {
            if (!$m->columnExists('newborn_details', $c)) return false;
        }
        return $m->columnExists('maternity', 'child_hbv_vaccine_24h') && $m->tableExists('newborn_disability');
    },
    'up' => function (PDO $db, MigrationModel $m) {
        $nb = [
            'cord_cut_time' => 'DATETIME NULL AFTER date_time_delivery',
            'bcg'           => 'TINYINT NULL AFTER vit_k_delivery',
            'polio'         => 'TINYINT NULL AFTER bcg',
            'hep_b'         => 'TINYINT NULL AFTER polio',
            'eye_care'      => 'TINYINT NULL AFTER hep_b',
        ];
        foreach ($nb as $c => $def) {
            if (!$m->columnExists('newborn_details', $c)) $m->exec("ALTER TABLE newborn_details ADD COLUMN `$c` $def");
        }
        if (!$m->columnExists('maternity', 'child_hbv_vaccine_24h')) {
            $m->exec("ALTER TABLE maternity ADD COLUMN child_hbv_vaccine_24h TINYINT NULL AFTER rpr_result");
        }
        $m->exec("CREATE TABLE IF NOT EXISTS `newborn_disability` (
  `id`                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `newborn_id`              INT UNSIGNED NOT NULL,          -- newborn_details.id (one screen per baby)
  `patient_id`              INT NULL,                       -- the mother, so the record reads like its siblings
  `screen_date`             DATETIME NULL,
  -- context
  `place_of_birth`          TINYINT NULL,                   -- 1 home · 2 health facility · 3 district hospital · 4 referral hospital
  `preterm_weeks`           VARCHAR(10) NULL,               -- gestation at birth, weeks
  `birth_weight_under_1500` TINYINT NULL,
  -- eyes
  `eye_cataract`            TINYINT NULL,
  `eye_corneal_opacity`     TINYINT NULL,
  `eye_squint`              TINYINT NULL,
  `eye_nystagmus`           TINYINT NULL,
  `eye_other`               TINYINT NULL,
  `eyes_comment`            VARCHAR(255) NULL,
  -- hearing
  `hearing_response`        TINYINT NULL,                   -- responds to sound?
  `hearing_comment`         VARCHAR(255) NULL,
  -- head
  `head_size`               TINYINT NULL,                   -- 1 normal · 2 microcephaly · 3 macrocephaly
  `head_comment`            VARCHAR(255) NULL,
  -- limbs
  `limb_upper`              TINYINT NULL,
  `limb_lower`              TINYINT NULL,
  `polydactyly`             TINYINT NULL,
  `club_foot`               TINYINT NULL,
  `limbs_comment`           VARCHAR(255) NULL,
  -- spine
  `spina_bifida`            TINYINT NULL,
  `meningocele`             TINYINT NULL,
  `sacral_dimple`           TINYINT NULL,
  `scoliosis`               TINYINT NULL,
  `spine_comment`           VARCHAR(255) NULL,
  -- face and mouth
  `cleft_lip`               TINYINT NULL,
  `cleft_palate`            TINYINT NULL,
  `micrognathia`            TINYINT NULL,
  `face_comment`            VARCHAR(255) NULL,
  `swallowing_difficulty`   TINYINT NULL,
  `swallowing_comment`      VARCHAR(255) NULL,
  -- reflexes (present?)
  `reflex_moro`             TINYINT NULL,
  `reflex_suck`             TINYINT NULL,
  `reflex_grasp`            TINYINT NULL,
  `reflex_rooting`          TINYINT NULL,
  `reflexes_comment`        VARCHAR(255) NULL,
  -- other
  `albinism`                TINYINT NULL,
  `down_features`           TINYINT NULL,
  `genital_abnormality`     TINYINT NULL,
  `other_abnormality`       TINYINT NULL,
  `other_comment`           VARCHAR(255) NULL,
  -- conclusion
  `conclusion`              TINYINT NULL,                   -- 1 nothing found · 2 suspected, follow up · 3 referred
  `referred_to`             VARCHAR(155) NULL,
  `notes`                   TEXT NULL,
  `user_id`                 INT NULL,
  `created_at`              TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_newborn_disability_newborn` (`newborn_id`),
  KEY `idx_newborn_disability_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
];
