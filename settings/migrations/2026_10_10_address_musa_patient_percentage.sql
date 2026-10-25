-- Settings > Insurance Billing (settings/insurance-billing.php): the patient's share,
-- in Percentage mode, of insured MUSA orders (patients.insurance_id 1-3, orders.insured = 1).
-- The insurer pays the rest. The mode itself stays in the existing address.percentage
-- flag (1 = Percentage, otherwise Ticket Moderateur).
-- DEFAULT 10 = the share app/api/make_tot_invoice.php had hardcoded, so adding the
-- column changes no amount. Some facility databases already have it.
-- Belongs in db/migrations/ (read-only on this machine when this was written).
-- Safe to run multiple times (checks information_schema).

SET @db := DATABASE();

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'address' AND column_name = 'musa_patient_percentage') = 0,
  'ALTER TABLE address ADD COLUMN musa_patient_percentage INT(11) NOT NULL DEFAULT 10 AFTER percentage',
  'SELECT ''address.musa_patient_percentage already exists'' AS migration_note'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
