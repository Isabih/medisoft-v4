-- 0003 Soft-delete / void support on clinical records.
-- Clinical data must be voided (with reason + actor), never hard-deleted.

ALTER TABLE encounters
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by BIGINT UNSIGNED NULL,
  ADD COLUMN void_reason VARCHAR(255) NULL,
  ADD CONSTRAINT fk_encounters_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE encounter_complaints
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by BIGINT UNSIGNED NULL,
  ADD COLUMN void_reason VARCHAR(255) NULL,
  ADD CONSTRAINT fk_complaints_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE vitals
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by BIGINT UNSIGNED NULL,
  ADD COLUMN void_reason VARCHAR(255) NULL,
  ADD CONSTRAINT fk_vitals_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE encounter_diagnoses
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by BIGINT UNSIGNED NULL,
  ADD COLUMN void_reason VARCHAR(255) NULL,
  ADD CONSTRAINT fk_diagnoses_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE lab_orders
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by BIGINT UNSIGNED NULL,
  ADD COLUMN void_reason VARCHAR(255) NULL,
  ADD CONSTRAINT fk_lab_orders_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE medication_orders
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by BIGINT UNSIGNED NULL,
  ADD COLUMN void_reason VARCHAR(255) NULL,
  ADD CONSTRAINT fk_med_orders_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE transfers
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by BIGINT UNSIGNED NULL,
  ADD COLUMN void_reason VARCHAR(255) NULL,
  ADD CONSTRAINT fk_transfers_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;
