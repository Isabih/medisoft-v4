-- Insurance Billing settings (settings/insurance-coverage.php) - 2026-10-07
--
-- address.percentage already holds the health center's insurance billing
-- method for MUSA (1 = Percentage, anything else = Ticket Moderateur) and is
-- read as that flag across the app. This adds the one value Percentage mode
-- needs: the share of an insured MUSA order the patient pays. Until now it
-- was hardcoded as 10% in app/api/make_tot_invoice.php and
-- app/views/js/manage_orders_details.js; the default keeps exactly that.
-- Safe to run multiple times (checks information_schema).

SET @db := DATABASE();

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'address' AND column_name = 'musa_patient_percentage') = 0,
  'ALTER TABLE address ADD COLUMN musa_patient_percentage INT(11) NOT NULL DEFAULT 10 COMMENT ''Percentage mode: % of an insured MUSA order the patient pays (0-100)'' AFTER percentage',
  'SELECT ''address.musa_patient_percentage already exists'' AS migration_note'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
