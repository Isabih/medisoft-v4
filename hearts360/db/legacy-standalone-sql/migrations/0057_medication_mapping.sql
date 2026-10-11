-- 0057_medication_mapping.sql
-- Adds Medisoft mapping columns to medication_catalog

SET @sql = (
    SELECT IF(
        EXISTS(
            SELECT 1
            FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'medication_catalog'
              AND column_name = 'prod_id'
        ),
        'SELECT 1',
        'ALTER TABLE medication_catalog ADD COLUMN prod_id INT NULL'
    )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(
        EXISTS(
            SELECT 1
            FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name = 'medication_catalog'
              AND column_name = 'medisoft_mapping'
        ),
        'SELECT 1',
        'ALTER TABLE medication_catalog ADD COLUMN medisoft_mapping VARCHAR(10) DEFAULT ''No'''
    )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
