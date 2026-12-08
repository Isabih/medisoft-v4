<?php
/**
 * anc 001 — the ANC (CPN, service 2) record: the 18 anc_ tables written by anc/api/anc_api.php (8 Dec 2026).
 *
 * Built from the LIVE tables (nyanza_0040, 8 Dec 2026), not from anc/schema.sql: that file has a syntax error
 * (missing comma after age_of_last_born), lacks the 8 columns the forms now save (partner_hiv_status, partner_hiv_type,
 * partner_on_art, partner_art_start_date, number_of_abortions, hiv_status_type, on_art, art_start_date) and declares
 * foreign keys into `patients`, which the module guard refuses (no FK outside the anc_ prefix, like every module).
 *
 * Two definitions follow what the forms send rather than the old live type (002 widens existing databases):
 *   anc_obstetrical_history.delivery_mode   includes 'AVD' (offered by anc/sections/consultation.php)
 *   anc_general_info.diabetes_medication_specify  TEXT (a free-text input; it was INT)
 *
 * On a database that already has these tables (every facility running CPN), this migration is ADOPTED, not run:
 * Settings → CPN and Settings → Database Migrations record it and add any column a facility is missing.
 * The follow-up log tables (anc_fu_actions, anc_chw_assignments, anc_sms_queue) stay with
 * db/migrations/2026_10_11_anc_followup_log.sql.
 */
$anc001Tables = ['anc_patient_details', 'anc_consultation', 'anc_general_info', 'anc_previous_pregnancy',
    'anc_obstetrical_history', 'anc_current_pregnancy', 'anc_lab_orders', 'anc_rapid_tests', 'anc_final_diagnosis',
    'anc_med_admin', 'anc_consumables', 'anc_followup', 'anc_ultrasound', 'anc_vitals', 'anc_lab_panel',
    'anc_prevention_education', 'anc_vaccinations', 'anc_discharge'];

return [
    'name'   => 'create_anc_record',
    'tables' => $anc001Tables,
    'verify' => function (PDO $db, ModuleMigrationModel $m) use ($anc001Tables) {
        foreach ($anc001Tables as $t) if (!$m->tableExists($t)) return false;
        return true;
    },
    'up'     => function (PDO $db, ModuleMigrationModel $m) {
        $yn = "ENUM('Yes','No')";
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_patient_details` (
            `anc_patient_details_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `upid` VARCHAR(50) DEFAULT NULL,
            `religion` VARCHAR(50) DEFAULT NULL,
            `marital_status` ENUM('Single','Married','Separated','Divorced','Cohabitant') DEFAULT NULL,
            `blood_group` ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
            `phone_number` VARCHAR(30) DEFAULT NULL,
            `accompanied_by_partner` TINYINT(1) NOT NULL DEFAULT 0,
            `partner_name` VARCHAR(150) DEFAULT NULL,
            `partner_hiv_status` ENUM('Negative','Positive','Unknown') DEFAULT NULL,
            `partner_hiv_type` ENUM('known','new') DEFAULT NULL,
            `partner_on_art` TINYINT(1) DEFAULT NULL,
            `partner_art_start_date` DATE DEFAULT NULL,
            `visit_date` DATE NOT NULL,
            `invoiced` TINYINT(1) NOT NULL DEFAULT 0,
            `gravida` INT DEFAULT NULL,
            `age_of_last_born` INT DEFAULT NULL,
            `term_deliveries` INT DEFAULT NULL,
            `alive_children` INT DEFAULT NULL,
            `premature_deliveries` INT DEFAULT NULL,
            `parity_with_alive_births` INT DEFAULT NULL,
            `months_since_last_born` INT DEFAULT NULL,
            `number_of_abortions` INT DEFAULT NULL,
            `abortions` INT NOT NULL DEFAULT 0,
            `lmp_date` DATE DEFAULT NULL,
            `edd_date` DATE DEFAULT NULL,
            `pregnancy_weeks` INT DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_patient_details_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_consultation` (
            `anc_consultation_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `practitioner_name` VARCHAR(150) DEFAULT NULL,
            `catchment_area` VARCHAR(150) NOT NULL,
            `visit_date` DATE NOT NULL,
            `is_risky` TINYINT(1) DEFAULT NULL,
            `comment` TEXT,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_consultation_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_general_info` (
            `anc_general_info_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `surgical_cervical_trauma` $yn NOT NULL,
            `kidney_history` $yn NOT NULL,
            `taking_medicines` $yn NOT NULL,
            `specify_medicines` TEXT NOT NULL,
            `diabetes_history` $yn NOT NULL,
            `diabetes_medication` $yn DEFAULT NULL,
            `diabetes_medication_specify` TEXT NULL,
            `lung_disease_history` $yn NOT NULL,
            `medical_allergies` $yn NOT NULL,
            `allergy_spec` TEXT,
            `hypertension_history` $yn NOT NULL,
            `hypertension_medication` $yn DEFAULT NULL,
            `hypertension_medication_specify` TEXT,
            `alcohol_use` $yn NOT NULL,
            `mental_illness` $yn NOT NULL,
            `tobacco_use` $yn NOT NULL,
            `hiv_test` ENUM('Negative','Positive','Unknown') NOT NULL,
            `heart_disease_history` $yn NOT NULL,
            `heart_disease_type` TEXT,
            `heart_disease_med_specify` TEXT,
            `torch_screening` $yn DEFAULT NULL,
            `sti_screening` ENUM('Negative','Positive','Not Done','Not Applicable') NOT NULL,
            `is_risky` TINYINT(1) DEFAULT NULL,
            `hiv_status_type` ENUM('known','new') DEFAULT NULL,
            `on_art` TINYINT(1) DEFAULT NULL,
            `art_start_date` DATE DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_general_info_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_previous_pregnancy` (
            `anc_previous_pregnancy_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `premature_delivery` $yn NOT NULL,
            `macrosomia` $yn NOT NULL,
            `congenital_malformation` $yn NOT NULL,
            `hypertension_disorders` $yn NOT NULL,
            `hypertension_specific` TEXT,
            `previous_cs` $yn NOT NULL,
            `previous_cs_date` DATE DEFAULT NULL,
            `multiple_pregnancy` $yn NOT NULL,
            `ante_post_bleeding` $yn NOT NULL,
            `stillbirth_or_neonatal_death` $yn NOT NULL,
            `fp_before_pregnancy` $yn NOT NULL,
            `fp_method` VARCHAR(120) DEFAULT NULL,
            `recurrent_pregnancy_loss` $yn NOT NULL,
            `lt_25kg_term` $yn NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_previous_pregnancy_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_obstetrical_history` (
            `anc_obstetrical_history_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `pregnancy_number` INT NOT NULL,
            `ante_post_bleeding` $yn NOT NULL,
            `gest_age_at_birth` ENUM('Preterm','Term','Post Term','Abortion') NOT NULL,
            `outcome` ENUM('Stillbirth','Alive birth','N/A') NOT NULL,
            `hypertension_disorders` $yn NOT NULL,
            `birth_weight_kg` DECIMAL(5,2) DEFAULT NULL,
            `fetuses_count` INT DEFAULT NULL,
            `child_alive_now` $yn NOT NULL,
            `delivery_mode` ENUM('C/S','SVD','N/A','AVD') NOT NULL,
            `child_death_time_months` INT DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_obstetrical_history_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_current_pregnancy` (
            `anc_current_pregnancy_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `age_risk` $yn NOT NULL,
            `vaginal_bleeding` $yn NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_current_pregnancy_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_lab_orders` (
            `anc_lab_order_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `who` ENUM('Woman','Partner') NOT NULL,
            `lab_test_code` VARCHAR(80) NOT NULL,
            `lab_test_name` VARCHAR(150) DEFAULT NULL,
            `clinical_info` TEXT,
            `request_reason` ENUM('Diagnostic','Urgent','Control','Check Up') NOT NULL,
            `is_billable` TINYINT(1) NOT NULL DEFAULT 0,
            `non_insured_consumables` TEXT,
            `test_requested` TINYINT(1) NOT NULL DEFAULT 0,
            `invoiced` TINYINT(1) NOT NULL DEFAULT 0,
            `requested_at` DATETIME NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_lab_order_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_rapid_tests` (
            `anc_rapid_test_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `who` ENUM('Woman','Partner') NOT NULL,
            `rapid_test_code` VARCHAR(80) NOT NULL,
            `rapid_test_name` VARCHAR(150) DEFAULT NULL,
            `result_value` VARCHAR(120) DEFAULT NULL,
            `result_select` VARCHAR(120) DEFAULT NULL,
            `result_type` VARCHAR(120) DEFAULT NULL,
            `item_code` VARCHAR(80) DEFAULT NULL,
            `item` VARCHAR(150) DEFAULT NULL,
            `performed_at` DATETIME NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_rapid_test_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_final_diagnosis` (
            `anc_final_diagnosis_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `department` VARCHAR(150) DEFAULT NULL,
            `treatment_action` TEXT,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_final_diagnosis_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_med_admin` (
            `anc_med_admin_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `drug_presentation` VARCHAR(150) NOT NULL,
            `route` VARCHAR(80) NOT NULL,
            `drug_name` VARCHAR(150) DEFAULT NULL,
            `practitioner_name` VARCHAR(150) NOT NULL,
            `administered_at` DATETIME NOT NULL,
            `end_at` DATETIME DEFAULT NULL,
            `dosage` VARCHAR(80) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_med_admin_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_consumables` (
            `anc_consumable_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `who` ENUM('Woman','Partner') NOT NULL,
            `item_code` VARCHAR(80) NOT NULL,
            `stock_qty` INT DEFAULT NULL,
            `name_desc` VARCHAR(200) DEFAULT NULL,
            `qty` INT NOT NULL,
            `uom` VARCHAR(30) NOT NULL,
            `inv_date` DATE NOT NULL,
            `invoiced` TINYINT(1) NOT NULL DEFAULT 0,
            `dispensed` TINYINT(1) NOT NULL DEFAULT 0,
            `comment` TEXT,
            `patient_code` VARCHAR(50) DEFAULT NULL,
            `company` VARCHAR(120) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_consumable_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_followup` (
            `anc_followup_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `visit_type` ENUM('Routine ANC Checkup (Standard)','Visit Due to Health Concern (Non-standard)','Continuing Care Visit (Non-standard)') NOT NULL,
            `health_concern_details` TEXT,
            `visit_label` ENUM('First Visit','Second Visit','Third Visit','Fourth Visit','Fifth Visit','Sixth Visit','Seventh Visit','Eighth Visit') DEFAULT NULL,
            `followup_date` DATE NOT NULL,
            `rendezvous` DATETIME NOT NULL,
            `practitioner` VARCHAR(150) DEFAULT NULL,
            `practitioner_name` VARCHAR(150) DEFAULT NULL,
            `consultation_type` VARCHAR(120) DEFAULT NULL,
            `is_risky` $yn NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_followup_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_ultrasound` (
            `anc_ultrasound_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `lmp` DATE DEFAULT NULL,
            `edd` DATE DEFAULT NULL,
            `pregnancy_weeks` VARCHAR(40) DEFAULT NULL,
            `ultrasound` $yn NOT NULL,
            `ultrasound_results` TEXT,
            `preg_location` ENUM('Intrauterine','Ectopic','Not Visualized') DEFAULT NULL,
            `fhr_present` $yn DEFAULT NULL,
            `fhr_value` VARCHAR(40) DEFAULT NULL,
            `fetuses_count` INT DEFAULT NULL,
            `fetal_presentation` ENUM('Cephalic','Breech','Transverse','Oblique') DEFAULT NULL,
            `placental_location` ENUM('Fundal','Anterior','Posterior','Low-lying','Placenta previa') DEFAULT NULL,
            `estimated_fetal_weight` VARCHAR(40) DEFAULT NULL,
            `crown_rump_length` VARCHAR(40) DEFAULT NULL,
            `afi_cm` DECIMAL(5,2) DEFAULT NULL,
            `est_gest_age` VARCHAR(40) DEFAULT NULL,
            `ultrasound_edd` DATE DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_ultrasound_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_vitals` (
            `anc_vitals_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `temperature` DECIMAL(4,1) NOT NULL,
            `height_cm` DECIMAL(5,1) NOT NULL,
            `weight_kg` DECIMAL(5,1) NOT NULL,
            `bmi` DECIMAL(4,1) NOT NULL,
            `bmi_status` VARCHAR(40) DEFAULT NULL,
            `muac_cm` DECIMAL(4,1) NOT NULL,
            `rr` INT NOT NULL,
            `hr` INT NOT NULL,
            `bp` VARCHAR(20) NOT NULL,
            `bp_status` VARCHAR(40) DEFAULT NULL,
            `fundal_height_cm` DECIMAL(4,1) NOT NULL,
            `fetal_presentation` VARCHAR(40) NOT NULL,
            `fetal_heartbeat_bpm` INT NOT NULL,
            `fetal_movement` VARCHAR(20) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_vitals_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $lab = '';
        foreach (['glucosuria', 'albuminuria', 'hiv_mother', 'rpr_mother', 'hepatitis_b', 'rbc', 'ecbu', 'gs_rhesus', 'hemoglobin',
                  'malaria', 'hiv_father', 'rpr_father', 'hepatitis_c', 'wbc', 'glycemia', 'platelets'] as $c) $lab .= "`$c` VARCHAR(40) DEFAULT NULL,\n            ";
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_lab_panel` (
            `anc_lab_panel_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            $lab`additional_info` TEXT,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_lab_panel_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $edu = '';
        foreach (['edu_family_planning', 'edu_ppfp', 'edu_malaria_prevention', 'edu_hiv_prevention', 'edu_nutrition', 'edu_birth_preparedness',
                  'edu_anc_calendar', 'edu_preg_complications', 'edu_danger_signs', 'edu_mental_health', 'edu_avoid_violence',
                  'edu_avoid_tobacco_alcohol_meds', 'edu_caffeine', 'edu_hygiene', 'vital_signs_fetched'] as $c) $edu .= "`$c` TINYINT(1) DEFAULT 0,\n            ";
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_prevention_education` (
            `anc_prevention_education_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT NOT NULL,
            `iron_folic` $yn NOT NULL,
            `mebendazole` $yn NOT NULL,
            `uti_treatment` $yn NOT NULL,
            `mms` $yn NOT NULL,
            `calcium` $yn NOT NULL,
            `mosquito_net` $yn NOT NULL,
            `visit_completed` TINYINT(1) NOT NULL DEFAULT 0,
            $edu`created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_prevention_education_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_vaccinations` (
            `anc_vaccination_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `consultation_id` INT DEFAULT NULL,
            `taken_on` DATE NOT NULL,
            `vaccine` VARCHAR(120) NOT NULL,
            `dosage` ENUM('TD1','TD2','TD3','TD4','TD5','Full completed') NOT NULL,
            `patient_code` VARCHAR(50) DEFAULT NULL,
            `practitioner` VARCHAR(150) DEFAULT NULL,
            `practitioner_name` VARCHAR(150) DEFAULT NULL,
            `dispensed` TINYINT(1) DEFAULT 0,
            `invoiced` TINYINT(1) DEFAULT 0,
            `company` VARCHAR(120) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_vaccination_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $m->exec("CREATE TABLE IF NOT EXISTS `anc_discharge` (
            `anc_discharge_id` INT NOT NULL AUTO_INCREMENT,
            `patient_id` INT NOT NULL,
            `status` ENUM('Discharged','Following','OnAntiretrovirals','PatientCured','PatientDefaulted','PatientDied','PatientTransferredOut','PatientLostFollowUp') NOT NULL,
            `discharge_date` DATE NOT NULL,
            `service` VARCHAR(150) DEFAULT NULL,
            `clinical_summary` TEXT,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`anc_discharge_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
    // no down(): these tables hold clinical records that existed before this module; never dropped from here
];
