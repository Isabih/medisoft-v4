-- 0056 Appointment lab-review queue support.
-- Adds the combined NCD follow-up + lab-review visit type and links scheduled
-- lab orders back to the appointment that generated them.

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='appointments' AND COLUMN_NAME='visit_type'
             AND COLUMN_TYPE LIKE '%ncd_followup_lab_review%');
SET @ddl := IF(@c=0,
  "ALTER TABLE appointments MODIFY visit_type ENUM('ncd_followup','ncd_followup_lab_review','bp_confirmation','bs_confirmation','lab_review','refill','urgent','transfer_review','counselling') NOT NULL DEFAULT 'ncd_followup'",
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='lab_orders' AND COLUMN_NAME='appointment_id');
SET @ddl := IF(@c=0,
  'ALTER TABLE lab_orders ADD COLUMN appointment_id BIGINT UNSIGNED NULL AFTER encounter_id, ADD INDEX idx_lab_orders_appt (appointment_id)',
  'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
