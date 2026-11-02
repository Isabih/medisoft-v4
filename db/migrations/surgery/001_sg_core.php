<?php
/**
 * surgery 001 — the surgical record (PLANS/12-surgery §5).
 *
 * sg_procedure: one row per procedure on a visit (patient + date + service 8). A visit may hold several.
 * sg_checklist: the WHO safety checklist answers of one procedure (item codes from care/config/sg-catalogue.json).
 * Shared clinical history stays in care_visit_history and is not created here.
 *
 * No foreign key into a host table. order_id / act_id (host orders / acts) and patient_id are checked by
 * the models. The only foreign key is sg_checklist -> sg_procedure.
 *
 * Codes are catalogue keys, never labels. Yes/no columns are 1 yes · 2 no. Blank is NULL.
 * status 1 draft · 2 completed. Removal is soft (deleted = 1).
 */
return [
    'name'   => 'create_sg_procedure_checklist',
    'tables' => ['sg_procedure', 'sg_checklist'],
    'verify' => fn(PDO $db, ModuleMigrationModel $m) => $m->tableExists('sg_procedure') && $m->tableExists('sg_checklist'),
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $m->exec("CREATE TABLE IF NOT EXISTS `sg_procedure` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `visit_date` DATE NOT NULL,
            `service_id` INT NOT NULL DEFAULT 8,
            `order_id` INT NULL,
            `act_id` INT NULL,
            `procedure_name` VARCHAR(255) NOT NULL,
            `indication` TEXT NULL,
            `urgency` TINYINT UNSIGNED NULL,
            `site` VARCHAR(150) NULL,
            `laterality` TINYINT UNSIGNED NULL,
            `asa_class` TINYINT UNSIGNED NULL,
            `consent` TINYINT UNSIGNED NULL,
            `consent_by` TINYINT UNSIGNED NULL,
            `anaesthesia_type` TINYINT UNSIGNED NULL,
            `anaesthesia_agent` VARCHAR(255) NULL,
            `performed_by` VARCHAR(150) NULL,
            `assistant` VARCHAR(150) NULL,
            `started_at` TIME NULL,
            `ended_at` TIME NULL,
            `findings` TEXT NULL,
            `procedure_note` TEXT NULL,
            `wound_class` TINYINT UNSIGNED NULL,
            `closure` TINYINT UNSIGNED NULL,
            `blood_loss_ml` SMALLINT UNSIGNED NULL,
            `specimen` TINYINT UNSIGNED NULL,
            `specimen_detail` VARCHAR(255) NULL,
            `complication` TINYINT UNSIGNED NULL,
            `complication_detail` TEXT NULL,
            `condition_end` TINYINT UNSIGNED NULL,
            `post_op_instructions` TEXT NULL,
            `follow_up` TINYINT UNSIGNED NULL,
            `follow_up_reason` TINYINT UNSIGNED NULL,
            `follow_up_date` DATE NULL,
            `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
            `completed_at` DATETIME NULL,
            `completed_by` INT NULL,
            `reopened_at` DATETIME NULL,
            `reopened_by` INT NULL,
            `reopen_reason` VARCHAR(255) NULL,
            `deleted` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `deleted_at` DATETIME NULL,
            `deleted_by` INT NULL,
            `user_id` INT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_sg_procedure_visit` (`patient_id`, `visit_date`, `service_id`, `deleted`),
            KEY `idx_sg_procedure_date` (`visit_date`, `deleted`),
            KEY `idx_sg_procedure_order` (`order_id`),
            CONSTRAINT `ck_sg_procedure_codes` CHECK (
                (`urgency` IS NULL OR `urgency` IN (1, 2, 3)) AND
                (`laterality` IS NULL OR `laterality` IN (1, 2, 3, 4, 5)) AND
                (`asa_class` IS NULL OR `asa_class` IN (1, 2, 3, 4, 5)) AND
                (`consent` IS NULL OR `consent` IN (1, 2)) AND
                (`consent_by` IS NULL OR `consent_by` IN (1, 2, 3)) AND
                (`anaesthesia_type` IS NULL OR `anaesthesia_type` IN (1, 2, 3, 4)) AND
                (`wound_class` IS NULL OR `wound_class` IN (1, 2, 3, 4)) AND
                (`closure` IS NULL OR `closure` IN (1, 2, 3, 4, 5)) AND
                (`specimen` IS NULL OR `specimen` IN (1, 2)) AND
                (`complication` IS NULL OR `complication` IN (1, 2)) AND
                (`condition_end` IS NULL OR `condition_end` IN (1, 2)) AND
                (`follow_up` IS NULL OR `follow_up` IN (1, 2)) AND
                (`follow_up_reason` IS NULL OR `follow_up_reason` IN (1, 2, 3, 4, 5)) AND
                (`status` IN (1, 2)) AND (`deleted` IN (0, 1)) AND
                (`blood_loss_ml` IS NULL OR `blood_loss_ml` <= 5000)
            )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $m->exec("CREATE TABLE IF NOT EXISTS `sg_checklist` (
            `procedure_id` INT UNSIGNED NOT NULL,
            `item_code` VARCHAR(40) NOT NULL,
            `response` TINYINT UNSIGNED NOT NULL,
            `user_id` INT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`procedure_id`, `item_code`),
            CONSTRAINT `fk_sg_checklist_procedure` FOREIGN KEY (`procedure_id`) REFERENCES `sg_procedure` (`id`),
            CONSTRAINT `ck_sg_checklist_response` CHECK (`response` IN (1, 2, 3))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
    'down'   => function (PDO $db, ModuleMigrationModel $m) {
        foreach (['sg_checklist', 'sg_procedure'] as $t) {
            $m->exec("DROP TABLE IF EXISTS `$t`");
        }
    },
];
