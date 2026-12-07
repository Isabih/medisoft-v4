-- 2026-11-24: NCD worklist speed-up.
-- The HEARTS360 worklist and its KPI summary look up "today's service-10 visits" in clientts on
-- every load (the page refreshes every 15 s). Without an index on (service, date) that is a full
-- scan of the whole visit history each time. The queries were rewritten to be index-friendly
-- (date >= day AND date < next day instead of DATE(date) = day); this adds the index they use.
-- Idempotent: skipped when the index already exists or a column is missing. Supports both the
-- `service_id` and the older `service` column name. Online (no table lock) where supported.

SET @svc := (SELECT COLUMN_NAME FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts'
                AND COLUMN_NAME IN ('service_id', 'service')
              ORDER BY COLUMN_NAME = 'service_id' DESC LIMIT 1);
SET @hasDate := (SELECT COUNT(*) FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts' AND COLUMN_NAME = 'date');
SET @hasIdx := (SELECT COUNT(*) FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts' AND INDEX_NAME = 'idx_clientts_service_date');
SET @sql := IF(@svc IS NOT NULL AND @hasDate > 0 AND @hasIdx = 0,
    CONCAT('ALTER TABLE `clientts` ADD INDEX `idx_clientts_service_date` (`', @svc, '`, `date`, `client_id`), ALGORITHM=INPLACE, LOCK=NONE'),
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- The worklist join also looks clientts up by patient + day.
SET @hasIdx2 := (SELECT COUNT(*) FROM information_schema.STATISTICS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts' AND INDEX_NAME = 'idx_clientts_client_date');
SET @hasClient := (SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts' AND COLUMN_NAME = 'client_id');
SET @sql := IF(@hasDate > 0 AND @hasClient > 0 AND @hasIdx2 = 0,
    'ALTER TABLE `clientts` ADD INDEX `idx_clientts_client_date` (`client_id`, `date`), ALGORITHM=INPLACE, LOCK=NONE',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
