-- Catalog seed data for the v2 schema (sql/ncd_schema_v2.sql). Idempotent.
--
-- NOTE ON SETUP PATHS:
--   • Fresh v2 install:   load sql/ncd_schema_v2.sql, run sql/migrate.php, then load this file.
--   • Upgrading from v1:  use migrate_v1_to_v2.php (it copies the full v1 catalogs/data).
-- This file seeds only the minimal controlled vocabularies the app needs to run.
-- (The older v1 column names display_name/sample_type/form/route no longer exist in v2;
-- lab tests now use name + specimen_id, medications use FK form/route/freq ids.)

-- ---- Specimen types referenced by the lab catalog ----
INSERT IGNORE INTO specimen_type (name) VALUES ('Plasma'), ('Blood'), ('Serum'), ('Urine');

-- ---- Lab test catalog (v2: code, name, specimen_id, unit, ref/derived flags) ----
INSERT INTO lab_test_catalog (code, name, specimen_id, unit, ref_low, is_derived, is_active) VALUES
 ('FBS',   'Fasting Blood Sugar',      (SELECT id FROM specimen_type WHERE name='Plasma'), 'mg/dL',          NULL, 0, 1),
 ('RBS',   'Random Blood Sugar',       (SELECT id FROM specimen_type WHERE name='Plasma'), 'mg/dL',          NULL, 0, 1),
 ('HBA1C', 'HbA1c',                    (SELECT id FROM specimen_type WHERE name='Blood'),  '%',              NULL, 0, 1),
 ('CREAT', 'Serum Creatinine',         (SELECT id FROM specimen_type WHERE name='Serum'),  'mg/dL',          NULL, 0, 1),
 ('EGFR',  'Estimated GFR',            (SELECT id FROM specimen_type WHERE name='Serum'),  'mL/min/1.73m2',  60,   1, 1),
 ('LIPID', 'Lipid Profile',            (SELECT id FROM specimen_type WHERE name='Serum'),  'mg/dL',          NULL, 0, 1),
 ('UACR',  'Urine Albumin-Creatinine', (SELECT id FROM specimen_type WHERE name='Urine'),  'mg/g',           NULL, 0, 1),
 ('POTAS', 'Serum Potassium',          (SELECT id FROM specimen_type WHERE name='Serum'),  'mmol/L',         NULL, 0, 1),
 ('SODIU', 'Serum Sodium',             (SELECT id FROM specimen_type WHERE name='Serum'),  'mmol/L',         NULL, 0, 1)
ON DUPLICATE KEY UPDATE specimen_id = VALUES(specimen_id), unit = VALUES(unit), ref_low = VALUES(ref_low), is_derived = VALUES(is_derived);

-- ---- Dosage form / route / frequency vocabularies ----
-- Names MUST match the strings the Medication tab UI sends (assets/js/modals.js);
-- api/encounters.php resolves them to FK ids via lookup_id() (NULL if missing).
INSERT IGNORE INTO dosage_form_catalog (code, name) VALUES
 ('TAB','Tablet'), ('CAP','Capsule'), ('INH','Inhaler'), ('INJ','Injection'), ('SYR','Syrup');

INSERT IGNORE INTO route_catalog (code, name) VALUES
 ('PO','Oral'), ('SC','Subcutaneous'), ('INH','Inhaled'), ('IM','Intramuscular'), ('IV','Intravenous');

INSERT IGNORE INTO frequency_catalog (code, name, times_per_day) VALUES
 ('OD','Once daily',1), ('BD','Twice daily',2), ('TDS','Three times daily',3),
 ('NOCTE','At night',1), ('MANE','Morning',1), ('Q8H','Every 8 hours',3),
 ('Q12H','Every 12 hours',2), ('Q6H','Every 6 hours',4),
 ('PRN','As needed (PRN)',NULL), ('PRN2','PRN',NULL);

-- ---- Medication catalog (v2: FK form/route/freq ids are nullable; left NULL here) ----
INSERT INTO medication_catalog (code, name, default_dose, pack_size) VALUES
 ('AMLO',  'Amlodipine',          '5 mg',      30),
 ('HCTZ',  'Hydrochlorothiazide', '25 mg',     30),
 ('LISI',  'Lisinopril',          '10 mg',     30),
 ('LOSA',  'Losartan',            '50 mg',     30),
 ('METF',  'Metformin',           '500 mg',    60),
 ('GLIB',  'Glibenclamide',       '5 mg',      30),
 ('ATOR',  'Atorvastatin',        '20 mg',     30),
 ('ASPI',  'Aspirin',             '75 mg',     30),
 ('INSU',  'Insulin (Soluble)',   '100 IU/mL',  1)
ON DUPLICATE KEY UPDATE default_dose = VALUES(default_dose), pack_size = VALUES(pack_size);

-- ---- App settings ----
INSERT INTO app_settings (setting_key, setting_value, setting_group) VALUES
 ('facility_name', 'Default Health Center', 'general'),
 ('default_followup_days', '90', 'clinical'),
 ('ltfu_threshold_days', '90', 'clinical'),
 ('dropout_threshold_months', '12', 'clinical'),
 ('bp_control_target', '140/90', 'clinical'),
 ('sms_sender_id', 'HEARTS360', 'outreach')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group);
