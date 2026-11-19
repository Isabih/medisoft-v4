-- =====================================================================
-- 0041_settings_catalog_fields.sql
-- ---------------------------------------------------------------------
-- Makes the Settings page operational against the live catalogs.
--
--   * Medications formulary  -> medication_catalog gains the planning/
--     prescription metadata the Settings → Medications pane edits and that
--     Stock Visibility uses for request calculations:
--       stock_formula, hearts_factor, monthly_consumption,
--       visible_in_stock, clinical_use, default_use
--   * Lab tests catalog      -> lab_test_catalog gains the display columns
--     the Settings → Lab tests pane edits:
--       ref_low, ref_high, ref_text, availability, used_for
--
-- The v1 baseline (sql/schema.sql) already carries stock_formula/
-- hearts_factor/monthly_consumption on medication_catalog; the v2 schema
-- (sql/ncd_schema_v2.sql, what the live APIs query) does not. Every ALTER
-- below is therefore guarded against information_schema so it adds ONLY the
-- columns that are missing and is a safe no-op on whichever schema is live.
--
-- MariaDB + MySQL compatible (XAMPP). Idempotent. Seeds are NULL-guarded so
-- re-application never clobbers admin edits.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. medication_catalog formulary columns
-- ---------------------------------------------------------------------
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_catalog' AND COLUMN_NAME='stock_formula')=0,
  "ALTER TABLE medication_catalog ADD COLUMN stock_formula ENUM('hearts_factor','monthly_consumption','manual') NOT NULL DEFAULT 'manual'", 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_catalog' AND COLUMN_NAME='hearts_factor')=0,
  'ALTER TABLE medication_catalog ADD COLUMN hearts_factor DECIMAL(8,4) NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_catalog' AND COLUMN_NAME='monthly_consumption')=0,
  'ALTER TABLE medication_catalog ADD COLUMN monthly_consumption INT UNSIGNED NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_catalog' AND COLUMN_NAME='visible_in_stock')=0,
  'ALTER TABLE medication_catalog ADD COLUMN visible_in_stock TINYINT(1) NOT NULL DEFAULT 1', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_catalog' AND COLUMN_NAME='clinical_use')=0,
  'ALTER TABLE medication_catalog ADD COLUMN clinical_use VARCHAR(160) NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='medication_catalog' AND COLUMN_NAME='default_use')=0,
  'ALTER TABLE medication_catalog ADD COLUMN default_use VARCHAR(120) NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

-- ---------------------------------------------------------------------
-- 2. lab_test_catalog display columns
-- ---------------------------------------------------------------------
SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='ref_low')=0,
  'ALTER TABLE lab_test_catalog ADD COLUMN ref_low DECIMAL(10,3) NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='ref_high')=0,
  'ALTER TABLE lab_test_catalog ADD COLUMN ref_high DECIMAL(10,3) NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='ref_text')=0,
  'ALTER TABLE lab_test_catalog ADD COLUMN ref_text VARCHAR(120) NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='availability')=0,
  "ALTER TABLE lab_test_catalog ADD COLUMN availability VARCHAR(60) NOT NULL DEFAULT 'In-house'", 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_test_catalog' AND COLUMN_NAME='used_for')=0,
  'ALTER TABLE lab_test_catalog ADD COLUMN used_for VARCHAR(255) NULL', 'DO 0');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

-- ---------------------------------------------------------------------
-- 3. Seed formulary planning defaults for the seeded NCD medicines.
--    NULL-guarded: only fills rows that have not been configured yet.
-- ---------------------------------------------------------------------
UPDATE medication_catalog SET stock_formula='hearts_factor', hearts_factor=1.40, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'HTN · HEARTS'), default_use=COALESCE(NULLIF(default_use,''),'1× daily')
  WHERE code='AMLO' AND (hearts_factor IS NULL);
UPDATE medication_catalog SET stock_formula='hearts_factor', hearts_factor=0.05, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'HTN · HEARTS'), default_use=COALESCE(NULLIF(default_use,''),'1× daily')
  WHERE code='HCTZ' AND (hearts_factor IS NULL);
UPDATE medication_catalog SET stock_formula='hearts_factor', hearts_factor=0.13, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'HTN · HEARTS'), default_use=COALESCE(NULLIF(default_use,''),'1× daily')
  WHERE code='LISI' AND (hearts_factor IS NULL);
UPDATE medication_catalog SET stock_formula='hearts_factor', hearts_factor=0.12, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'HTN · HEARTS'), default_use=COALESCE(NULLIF(default_use,''),'1× daily')
  WHERE code='LOSA' AND (hearts_factor IS NULL);
UPDATE medication_catalog SET stock_formula='monthly_consumption', monthly_consumption=2000, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'Diabetes Type 2'), default_use=COALESCE(NULLIF(default_use,''),'2× daily')
  WHERE code='METF' AND (monthly_consumption IS NULL);
UPDATE medication_catalog SET stock_formula='monthly_consumption', monthly_consumption=800, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'Diabetes Type 2'), default_use=COALESCE(NULLIF(default_use,''),'1–2× daily')
  WHERE code='GLIB' AND (monthly_consumption IS NULL);
UPDATE medication_catalog SET stock_formula='monthly_consumption', monthly_consumption=900, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'HTN, CVD risk'), default_use=COALESCE(NULLIF(default_use,''),'1× daily evening')
  WHERE code='ATOR' AND (monthly_consumption IS NULL);
UPDATE medication_catalog SET stock_formula='monthly_consumption', monthly_consumption=1500, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'Stroke, CVD'), default_use=COALESCE(NULLIF(default_use,''),'1× daily')
  WHERE code='ASPI' AND (monthly_consumption IS NULL);
UPDATE medication_catalog SET stock_formula='monthly_consumption', monthly_consumption=60, visible_in_stock=1,
  clinical_use=COALESCE(NULLIF(clinical_use,''),'T1DM, T2DM'), default_use=COALESCE(NULLIF(default_use,''),'2× daily')
  WHERE code='INSU' AND (monthly_consumption IS NULL);

-- ---------------------------------------------------------------------
-- 4. Seed lab display defaults for the seeded tests.
-- ---------------------------------------------------------------------
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'70 – 100'), used_for=COALESCE(NULLIF(used_for,''),'T2DM, T1DM screening & follow-up')
  WHERE code='FBS' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'< 200'), used_for=COALESCE(NULLIF(used_for,''),'Quick screening')
  WHERE code='RBS' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'< 6.5'), used_for=COALESCE(NULLIF(used_for,''),'Diabetes control')
  WHERE code='HBA1C' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'0.6 – 1.1 (F), 0.7 – 1.3 (M)'), used_for=COALESCE(NULLIF(used_for,''),'CKD, HTN annual')
  WHERE code='CREAT' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'> 60'), used_for=COALESCE(NULLIF(used_for,''),'CKD staging')
  WHERE code='EGFR' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'LDL < 100 · HDL > 40'), used_for=COALESCE(NULLIF(used_for,''),'HTN, CVD risk')
  WHERE code='LIPID' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'Sent to district lab'),
  ref_text=COALESCE(NULLIF(ref_text,''),'< 30'), used_for=COALESCE(NULLIF(used_for,''),'Diabetic / HTN nephropathy')
  WHERE code='UACR' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'3.5 – 5.0'), used_for=COALESCE(NULLIF(used_for,''),'On diuretics, HF')
  WHERE code='POTAS' AND (used_for IS NULL);
UPDATE lab_test_catalog SET availability=COALESCE(NULLIF(availability,''),'In-house'),
  ref_text=COALESCE(NULLIF(ref_text,''),'135 – 145'), used_for=COALESCE(NULLIF(used_for,''),'HF, on diuretics')
  WHERE code='SODIU' AND (used_for IS NULL);
