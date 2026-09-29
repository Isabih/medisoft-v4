-- 0036_consumables.sql
-- Medication-related consumables (syringes, needles, swabs, glucose strips, etc.).
-- Catalog + stock ledger (mirrors medication_stock) + per-encounter usage records.
-- Stock is tracked and decremented on use, with a low-stock block in the API.
-- MySQL-compatible + idempotent (CREATE TABLE IF NOT EXISTS; guarded seed).

CREATE TABLE IF NOT EXISTS consumable_catalog (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(60) UNIQUE NULL,
  name          VARCHAR(180) NOT NULL,
  unit          VARCHAR(40) NULL,
  default_qty   INT UNSIGNED NOT NULL DEFAULT 1,
  reorder_level INT UNSIGNED NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_consumable_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consumable_stock (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  consumable_id   BIGINT UNSIGNED NOT NULL,
  facility_id     BIGINT UNSIGNED NULL,
  movement_type   ENUM('receipt','use','adjustment','expiry','transfer_in','transfer_out') NOT NULL,
  quantity_change DECIMAL(12,2) NOT NULL,
  balance_after   DECIMAL(12,2) NULL,
  reference_type  VARCHAR(60) NULL,
  reference_id    BIGINT UNSIGNED NULL,
  note            VARCHAR(255) NULL,
  created_by      BIGINT UNSIGNED NULL,
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cstock_cons (consumable_id, created_at),
  CONSTRAINT fk_cstock_cons FOREIGN KEY (consumable_id) REFERENCES consumable_catalog(id) ON DELETE CASCADE,
  CONSTRAINT fk_cstock_fac  FOREIGN KEY (facility_id)   REFERENCES facilities(id)         ON DELETE SET NULL,
  CONSTRAINT fk_cstock_user FOREIGN KEY (created_by)    REFERENCES users(id)              ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS encounter_consumables (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_id    BIGINT UNSIGNED NOT NULL,
  encounter_id  BIGINT UNSIGNED NULL,
  consumable_id BIGINT UNSIGNED NOT NULL,
  quantity      DECIMAL(10,2) NOT NULL DEFAULT 1,
  note          VARCHAR(255) NULL,
  recorded_by   BIGINT UNSIGNED NULL,
  voided_at     DATETIME NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ec_patient (patient_id, created_at),
  INDEX idx_ec_encounter (encounter_id),
  CONSTRAINT fk_ec_patient FOREIGN KEY (patient_id)    REFERENCES patients(id)             ON DELETE CASCADE,
  CONSTRAINT fk_ec_enc     FOREIGN KEY (encounter_id)  REFERENCES encounters(id)           ON DELETE SET NULL,
  CONSTRAINT fk_ec_cons    FOREIGN KEY (consumable_id) REFERENCES consumable_catalog(id)   ON DELETE RESTRICT,
  CONSTRAINT fk_ec_user    FOREIGN KEY (recorded_by)   REFERENCES users(id)                ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---- Seed common NCD consumables (idempotent on code) ----
INSERT IGNORE INTO consumable_catalog (code, name, unit, default_qty, reorder_level) VALUES
 ('SYR-INS',    'Insulin syringe',    'piece', 30, 50),
 ('NEEDLE',     'Needle',             'piece', 30, 50),
 ('SWAB',       'Alcohol swab',       'piece', 30, 100),
 ('GLUC-STRIP', 'Glucose test strip', 'strip', 25, 50),
 ('LANCET',     'Lancet',             'piece', 25, 50),
 ('GLOVES',     'Examination gloves', 'pair',  2,  100),
 ('COTTON',     'Cotton wool',        'roll',  1,  10),
 ('SYRINGE',    'Syringe 5ml',        'piece', 1,  30);

-- ---- Opening stock receipts (only if the consumable has no receipt yet) ----
SET @cfac := (SELECT id FROM facilities ORDER BY id LIMIT 1);
INSERT INTO consumable_stock (consumable_id, facility_id, movement_type, quantity_change, balance_after, reference_type, note, created_at)
SELECT cc.id, @cfac, 'receipt', v.qty, v.qty, 'opening_balance', 'Opening stock (seed 0036)', NOW()
FROM consumable_catalog cc
JOIN (
  SELECT 'SYR-INS' AS code, 300 AS qty UNION ALL
  SELECT 'NEEDLE', 300 UNION ALL
  SELECT 'SWAB', 600 UNION ALL
  SELECT 'GLUC-STRIP', 250 UNION ALL
  SELECT 'LANCET', 250 UNION ALL
  SELECT 'GLOVES', 400 UNION ALL
  SELECT 'COTTON', 40 UNION ALL
  SELECT 'SYRINGE', 150
) v ON v.code = cc.code
WHERE NOT EXISTS (
  SELECT 1 FROM consumable_stock cs WHERE cs.consumable_id = cc.id AND cs.movement_type = 'receipt'
);
