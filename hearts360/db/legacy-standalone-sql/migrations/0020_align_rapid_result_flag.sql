-- 0020 Make rapid_tests.result_flag a pure interpretation flag (like lab_results):
-- positive/negative are RESULTS (stored in result_value), not flags. Remap any
-- existing positive→abnormal / negative→normal, then align the ENUM to
-- ('normal','high','low','critical','abnormal','unknown').
UPDATE rapid_tests SET result_flag = 'abnormal' WHERE result_flag = 'positive';
UPDATE rapid_tests SET result_flag = 'normal'   WHERE result_flag = 'negative';
ALTER TABLE rapid_tests MODIFY COLUMN result_flag
  ENUM('normal','high','low','critical','abnormal','unknown') NOT NULL DEFAULT 'unknown';
