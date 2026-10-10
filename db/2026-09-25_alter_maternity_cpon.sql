-- Maternity: postnatal care (CPoN) storage, 25 Sep 2026.
-- At zaza_445 the table `maternity_cpon` exists but lacks the columns that
-- labour-guide/save-cpon.php reads and writes ("Unknown column 'row_index'"), so the
-- Postnatal tab could never save. This adds every column the endpoint uses, only when
-- it is missing (MySQL 8 has no ADD COLUMN IF NOT EXISTS, hence the procedure).
-- Run on zaza_445 after a backup. Idempotent: safe to run twice.
DROP PROCEDURE IF EXISTS mat_cpon_add_col;
DELIMITER $$
CREATE PROCEDURE mat_cpon_add_col(IN col VARCHAR(64), IN def TEXT)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'maternity_cpon' AND COLUMN_NAME = col) THEN
    SET @s = CONCAT('ALTER TABLE maternity_cpon ADD COLUMN `', col, '` ', def);
    PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;

CREATE TABLE IF NOT EXISTS maternity_cpon (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  section VARCHAR(120) NOT NULL,
  complaint VARCHAR(160) NOT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CALL mat_cpon_add_col('patient_id',            'INT NOT NULL');
CALL mat_cpon_add_col('section',               'VARCHAR(120) NOT NULL');
CALL mat_cpon_add_col('complaint',             'VARCHAR(160) NOT NULL');
CALL mat_cpon_add_col('row_index',             'INT NOT NULL DEFAULT 0');
CALL mat_cpon_add_col('cpon1',                 'VARCHAR(255) NULL');
CALL mat_cpon_add_col('cpon2',                 'VARCHAR(255) NULL');
CALL mat_cpon_add_col('cpon3',                 'VARCHAR(255) NULL');
CALL mat_cpon_add_col('cpon4',                 'VARCHAR(255) NULL');
CALL mat_cpon_add_col('overall_comment_cpon1', 'TEXT NULL');
CALL mat_cpon_add_col('overall_comment_cpon2', 'TEXT NULL');
CALL mat_cpon_add_col('overall_comment_cpon3', 'TEXT NULL');
CALL mat_cpon_add_col('overall_comment_cpon4', 'TEXT NULL');
CALL mat_cpon_add_col('next_consultation',     'DATE NULL');
CALL mat_cpon_add_col('user_id',               'INT NULL');
DROP PROCEDURE IF EXISTS mat_cpon_add_col;

-- one row per (patient, section, complaint, row_index) is what the endpoint assumes
-- (MySQL 8 has no CREATE INDEX IF NOT EXISTS; skip if it already exists)
CREATE INDEX ix_maternity_cpon_key ON maternity_cpon (patient_id, section, complaint, row_index);
