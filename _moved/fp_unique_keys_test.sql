-- =============================================================================
-- 2026_12_11_fp_unique_keys.sql - FP (PF) tables: put back the keys that make a save UPDATE the client's row
-- -----------------------------------------------------------------------------
-- Found 11 Dec 2026: the "Reproductive / obstetric context" said "Saved, except Desired children,
-- Complications, Pregnancy status, Breastfeeding - check the value" and the On-file box showed them UNSAVED.
--
-- Cause: on this database the FP tables were created WITHOUT their keys (fp/db/pf-schema.sql and the FP
-- migrations 008/011/012/013 define them). The FP API saves with INSERT ... ON DUPLICATE KEY UPDATE, which
-- needs the UNIQUE key on patient_id; without it every Save added one more row for the client, and the page
-- then read back the client's OLDEST row (... WHERE patient_id = ? LIMIT 1), where those fields were empty.
-- Measured: fp_obstetric_history 2050 rows for 167 clients, fp_clinical_screening 501 for 159,
-- fp_enrollments 290 for 187 (duplicates since 17 Sep 2026).
--
-- What this file does, per table, only while its unique key is missing:
--   1. copies every row of a client that has more than one row into <table>_dupes_20261211 (untouched copy,
--      to check or restore from);
--   2. merges them into the client's NEWEST row: an empty field takes the latest value saved in an older row
--      (the same "a save writes the fields it sent" rule the API uses); for fp_enrollments enrolled_date is
--      the EARLIEST one, as the API keeps it (COALESCE(enrolled_date, ...)); created_at = earliest,
--      updated_at = latest;
--   3. removes the client's other rows;
--   4. adds the UNIQUE key, so the next Save updates that one row.
-- Then it adds the PRIMARY KEY that four small FP tables lost (their rows are already unique).
--
-- Idempotent: a table that already has the key is left alone; run again, it changes nothing.
-- =============================================================================

DROP PROCEDURE IF EXISTS _ms_fp_dedupe;

DELIMITER //
CREATE PROCEDURE _ms_fp_dedupe(IN p_tbl VARCHAR(64), IN p_keys VARCHAR(200), IN p_idx VARCHAR(64), IN p_min_cols VARCHAR(200))
proc: BEGIN
    DECLARE v_done INT DEFAULT 0;
    DECLARE v_col VARCHAR(64);
    DECLARE v_on TEXT DEFAULT '';
    DECLARE v_k VARCHAR(64);
    DECLARE v_rest VARCHAR(200);
    DECLARE v_n INT DEFAULT 0;
    DECLARE v_has_upd INT DEFAULT 0;
    DECLARE v_has_cre INT DEFAULT 0;
    DECLARE v_bak VARCHAR(80);
    DECLARE cur CURSOR FOR
        SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tbl
           AND COLUMN_NAME NOT IN ('id', 'created_at', 'updated_at')
           AND FIND_IN_SET(COLUMN_NAME, p_keys) = 0
         ORDER BY ORDINAL_POSITION;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    IF (SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tbl AND TABLE_TYPE = 'BASE TABLE') = 0 THEN
        LEAVE proc;
    END IF;

    /* already has a unique key on exactly these columns: nothing to do */
    IF (SELECT COUNT(*) FROM (
            SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ',') AS cols
              FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tbl AND NON_UNIQUE = 0
             GROUP BY INDEX_NAME) z
         WHERE z.cols = p_keys) > 0 THEN
        LEAVE proc;
    END IF;

    /* "X.`k` <=> Y.`k` AND ..." - X / Y replaced by the aliases of each statement */
    SET v_rest = p_keys;
    WHILE v_rest <> '' DO
        SET v_k = SUBSTRING_INDEX(v_rest, ',', 1);
        SET v_rest = IF(LOCATE(',', v_rest) > 0, SUBSTRING(v_rest, LOCATE(',', v_rest) + 1), '');
        SET v_on = CONCAT(v_on, IF(v_on = '', '', ' AND '), 'X.`', v_k, '` <=> Y.`', v_k, '`');
    END WHILE;

    SET v_has_upd = (SELECT COUNT(*) FROM information_schema.COLUMNS
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tbl AND COLUMN_NAME = 'updated_at');
    SET v_has_cre = (SELECT COUNT(*) FROM information_schema.COLUMNS
                      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tbl AND COLUMN_NAME = 'created_at');
    SET v_bak = CONCAT(p_tbl, '_dupes_20261211');

    /* the newest row of each key that has more than one */
    DROP TEMPORARY TABLE IF EXISTS _ms_fp_keep;
    SET @ms_s = CONCAT('CREATE TEMPORARY TABLE _ms_fp_keep AS SELECT ', p_keys, ', MAX(id) AS keep_id FROM `', p_tbl,
                       '` GROUP BY ', p_keys, ' HAVING COUNT(*) > 1');
    PREPARE ms_st FROM @ms_s; EXECUTE ms_st; DEALLOCATE PREPARE ms_st;
    SELECT COUNT(*) INTO v_n FROM _ms_fp_keep;

    IF v_n > 0 THEN
        /* 1. untouched copy of every row involved */
        SET @ms_s = CONCAT('CREATE TABLE IF NOT EXISTS `', v_bak, '` LIKE `', p_tbl, '`');
        PREPARE ms_st FROM @ms_s; EXECUTE ms_st; DEALLOCATE PREPARE ms_st;
        SET @ms_s = CONCAT('INSERT IGNORE INTO `', v_bak, '` SELECT t.* FROM `', p_tbl, '` t JOIN _ms_fp_keep g ON ',
                           REPLACE(REPLACE(v_on, 'X.`', 'g.`'), 'Y.`', 't.`'));
        PREPARE ms_st FROM @ms_s; EXECUTE ms_st; DEALLOCATE PREPARE ms_st;

        /* 2. merge into the newest row, field by field */
        SET v_done = 0;
        OPEN cur;
        col_loop: LOOP
            FETCH cur INTO v_col;
            IF v_done = 1 THEN LEAVE col_loop; END IF;
            IF FIND_IN_SET(v_col, p_min_cols) > 0 THEN
                SET @ms_s = CONCAT('UPDATE `', p_tbl, '` k JOIN _ms_fp_keep g ON k.id = g.keep_id SET k.`', v_col,
                                   '` = (SELECT MIN(b.`', v_col, '`) FROM `', v_bak, '` b WHERE ',
                                   REPLACE(REPLACE(v_on, 'X.`', 'b.`'), 'Y.`', 'k.`'), ')',
                                   IF(v_has_upd = 1, ', k.`updated_at` = k.`updated_at`', ''));
            ELSE
                SET @ms_s = CONCAT('UPDATE `', p_tbl, '` k JOIN _ms_fp_keep g ON k.id = g.keep_id SET k.`', v_col,
                                   '` = (SELECT b.`', v_col, '` FROM `', v_bak, '` b WHERE ',
                                   REPLACE(REPLACE(v_on, 'X.`', 'b.`'), 'Y.`', 'k.`'),
                                   ' AND b.`', v_col, '` IS NOT NULL ORDER BY b.id DESC LIMIT 1)',
                                   IF(v_has_upd = 1, ', k.`updated_at` = k.`updated_at`', ''),
                                   ' WHERE k.`', v_col, '` IS NULL');
            END IF;
            PREPARE ms_st FROM @ms_s; EXECUTE ms_st; DEALLOCATE PREPARE ms_st;
        END LOOP;
        CLOSE cur;

        IF v_has_cre = 1 AND v_has_upd = 1 THEN
            SET @ms_s = CONCAT('UPDATE `', p_tbl, '` k JOIN _ms_fp_keep g ON k.id = g.keep_id',
                               ' SET k.`created_at` = (SELECT MIN(b.`created_at`) FROM `', v_bak, '` b WHERE ',
                               REPLACE(REPLACE(v_on, 'X.`', 'b.`'), 'Y.`', 'k.`'), '),',
                               ' k.`updated_at` = (SELECT MAX(b.`updated_at`) FROM `', v_bak, '` b WHERE ',
                               REPLACE(REPLACE(v_on, 'X.`', 'b.`'), 'Y.`', 'k.`'), ')');
            PREPARE ms_st FROM @ms_s; EXECUTE ms_st; DEALLOCATE PREPARE ms_st;
        END IF;

        /* 3. the client's other rows (they are in the copy) */
        SET @ms_s = CONCAT('DELETE t FROM `', p_tbl, '` t JOIN _ms_fp_keep g ON ',
                           REPLACE(REPLACE(v_on, 'X.`', 'g.`'), 'Y.`', 't.`'), ' WHERE t.id <> g.keep_id');
        PREPARE ms_st FROM @ms_s; EXECUTE ms_st; DEALLOCATE PREPARE ms_st;
    END IF;
    DROP TEMPORARY TABLE IF EXISTS _ms_fp_keep;

    /* 4. the key itself */
    SET @ms_s = CONCAT('ALTER TABLE `', p_tbl, '` ADD UNIQUE KEY `', p_idx, '` (', p_keys, ')');
    PREPARE ms_st FROM @ms_s; EXECUTE ms_st; DEALLOCATE PREPARE ms_st;
END //
DELIMITER ;

CALL _ms_fp_dedupe('fp_obstetric_history',   'patient_id',                           'uniq_patient',           '');
CALL _ms_fp_dedupe('fp_clinical_screening',  'patient_id',                           'uniq_patient',           '');
CALL _ms_fp_dedupe('fp_enrollments',         'patient_id',                           'fp_uq_enroll_patient',   'enrolled_date');
CALL _ms_fp_dedupe('fp_lab_requests',        'patient_id,visit_date',                'uniq_patient_date',      '');
CALL _ms_fp_dedupe('fp_eligibility_working', 'patient_id,visit_date,criterion_code', 'uniq_patient_date_code', '');

DROP PROCEDURE IF EXISTS _ms_fp_dedupe;

-- Primary keys lost by four small FP tables (checked 11 Dec 2026: no duplicate rows in any of them)
SET @c = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_methods' AND TABLE_TYPE = 'BASE TABLE');
SET @p = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_methods' AND CONSTRAINT_TYPE = 'PRIMARY KEY');
SET @s = IF(@c = 1 AND @p = 0, 'ALTER TABLE `fp_methods` ADD PRIMARY KEY (`method_key`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_stock_items' AND TABLE_TYPE = 'BASE TABLE');
SET @p = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_stock_items' AND CONSTRAINT_TYPE = 'PRIMARY KEY');
SET @s = IF(@c = 1 AND @p = 0, 'ALTER TABLE `fp_stock_items` ADD PRIMARY KEY (`code`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_consultation_eligibility' AND TABLE_TYPE = 'BASE TABLE');
SET @p = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_consultation_eligibility' AND CONSTRAINT_TYPE = 'PRIMARY KEY');
SET @s = IF(@c = 1 AND @p = 0, 'ALTER TABLE `fp_consultation_eligibility` ADD PRIMARY KEY (`consultation_id`, `criterion_code`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_schema_migrations' AND TABLE_TYPE = 'BASE TABLE');
SET @p = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fp_schema_migrations' AND CONSTRAINT_TYPE = 'PRIMARY KEY');
SET @s = IF(@c = 1 AND @p = 0, 'ALTER TABLE `fp_schema_migrations` ADD PRIMARY KEY (`version`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
