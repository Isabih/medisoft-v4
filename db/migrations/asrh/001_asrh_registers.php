<?php
/**
 * asrh 001 — the two MoH ASRH paper registers (version of 2019), one table each (PLANS/10-asrh).
 *
 *   asrh_iec_session   ASRH IEC GROUP REGISTER        one row per group session: date, topic, provider,
 *                                                      participants by sex x age band (10-14, 15-19, 20-24), comments
 *   asrh_counselling   ASRH INDIVIDUAL COUNSELLING    one row per one-to-one session: date, names, age, sex,
 *                      REGISTER                       in/out of school, sector / cell / village, reason, action taken
 *
 * patient_id is optional (a counselled young person need not be registered in Medisoft); no foreign key into
 * host tables. Rows are soft-deleted (deleted / deleted_at / deleted_by).
 */
return [
    'name'   => 'create_asrh_registers',
    'tables' => ['asrh_iec_session', 'asrh_counselling'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('asrh_iec_session') && $m->tableExists('asrh_counselling'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `asrh_iec_session` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `session_date` DATE NOT NULL,
            `topic` VARCHAR(500) NOT NULL,
            `provider_name` VARCHAR(150) NOT NULL,
            `f_10_14` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `f_15_19` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `f_20_24` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `m_10_14` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `m_15_19` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `m_20_24` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            `comments` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            `deleted` TINYINT(1) NOT NULL DEFAULT 0,
            `deleted_at` DATETIME NULL,
            `deleted_by` INT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_asrh_iec_date` (`deleted`, `session_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `asrh_counselling` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `counsel_date` DATE NOT NULL,
            `patient_id` INT NULL,
            `names` VARCHAR(200) NOT NULL,
            `age` TINYINT UNSIGNED NOT NULL,
            `sex` CHAR(1) NOT NULL,
            `school_status` TINYINT UNSIGNED NOT NULL COMMENT '1 = in school, 2 = out of school',
            `sector` VARCHAR(100) NULL,
            `cell` VARCHAR(100) NULL,
            `village` VARCHAR(100) NULL,
            `reason` TEXT NOT NULL,
            `action_taken` TEXT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            `deleted` TINYINT(1) NOT NULL DEFAULT 0,
            `deleted_at` DATETIME NULL,
            `deleted_by` INT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_asrh_couns_date` (`deleted`, `counsel_date`),
            KEY `idx_asrh_couns_patient` (`patient_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec('DROP TABLE IF EXISTS `asrh_counselling`');
        $m->exec('DROP TABLE IF EXISTS `asrh_iec_session`');
    },
];
