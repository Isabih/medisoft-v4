-- =============================================================================
-- RHIE Rebuild — Phase 1 Verification Script
-- =============================================================================
-- Purpose : Post-regeneration integrity and consistency checks.
-- Usage   : mysql -u USER -p DATABASE < rhie-local/sql/phase1_verify.sql
-- Cutover : Must match RHIE_PROCESSING_START_DATE in .env (config/processing_baseline.php)
-- =============================================================================
-- Does NOT modify data. Read-only verification queries.
-- Any row returned from *_ISSUES sections indicates a problem.
-- =============================================================================

SET @rhie_cutover := '2026-06-28';

SELECT '=== PHASE 1 VERIFICATION ===' AS section;
SELECT DATABASE() AS database_name, @rhie_cutover AS cutover_date, NOW() AS verified_at;

-- ---------------------------------------------------------------------------
-- 1. ROW COUNTS — derived tables
-- ---------------------------------------------------------------------------
SELECT '--- encounter_main count ---' AS section;
SELECT COUNT(*) AS encounter_main_total FROM encounter_main;

SELECT '--- encounter_patients count ---' AS section;
SELECT COUNT(*) AS encounter_patients_total FROM encounter_patients;

-- ---------------------------------------------------------------------------
-- 2. GROUPED COUNTS
-- ---------------------------------------------------------------------------
SELECT '--- encounter_patients by type ---' AS section;
SELECT type, COUNT(*) AS row_count
FROM encounter_patients
GROUP BY type
ORDER BY type;

SELECT '--- encounter_main by rhie_status ---' AS section;
SELECT rhie_status, COUNT(*) AS row_count
FROM encounter_main
GROUP BY rhie_status
ORDER BY rhie_status;

SELECT '--- vital_sign by rhie_status (referred, >= cutover) ---' AS section;
SELECT vs.rhie_status, COUNT(*) AS row_count
FROM vital_sign vs
INNER JOIN referral r ON r.client_id = vs.patient_id AND r.deleted = 0
WHERE vs.date >= @rhie_cutover
GROUP BY vs.rhie_status
ORDER BY vs.rhie_status;

SELECT '--- diag_client by rhie_status (referred, >= cutover) ---' AS section;
SELECT dc.rhie_status, COUNT(*) AS row_count
FROM diag_client dc
INNER JOIN referral r ON r.client_id = dc.client_id AND r.deleted = 0
WHERE dc.date >= @rhie_cutover AND dc.deleted = 0
GROUP BY dc.rhie_status
ORDER BY dc.rhie_status;

SELECT '--- lab_results by rhie_status (referred, >= cutover) ---' AS section;
SELECT lr.rhie_status, COUNT(*) AS row_count
FROM lab_results lr
INNER JOIN referral r ON r.client_id = lr.client_id AND r.deleted = 0
WHERE lr.date >= @rhie_cutover AND lr.deleted = 0
GROUP BY lr.rhie_status
ORDER BY lr.rhie_status;

SELECT '--- orders by rhie_status (referred, >= cutover) ---' AS section;
SELECT o.rhie_status, COUNT(*) AS row_count
FROM orders o
INNER JOIN referral r ON r.client_id = o.client_id AND r.deleted = 0
WHERE o.date >= @rhie_cutover AND o.deleted = 0
GROUP BY o.rhie_status
ORDER BY o.rhie_status;

SELECT '--- upid_patients by status (referred) ---' AS section;
SELECT up.status, COUNT(*) AS row_count
FROM upid_patients up
INNER JOIN referral r ON r.client_id = up.patient_id AND r.deleted = 0
GROUP BY up.status
ORDER BY up.status;

-- ---------------------------------------------------------------------------
-- 3. DUPLICATE UUIDs (encount_id must be unique per table)
-- ---------------------------------------------------------------------------
SELECT '--- DUPLICATE UUIDs — encounter_main ---' AS section;
SELECT encount_id, COUNT(*) AS duplicate_count
FROM encounter_main
GROUP BY encount_id
HAVING COUNT(*) > 1;

SELECT '--- DUPLICATE UUIDs — encounter_patients ---' AS section;
SELECT encount_id, COUNT(*) AS duplicate_count
FROM encounter_patients
GROUP BY encount_id
HAVING COUNT(*) > 1;

SELECT '--- DUPLICATE UUIDs — cross-table collision ---' AS section;
SELECT em.encount_id
FROM encounter_main em
INNER JOIN encounter_patients ep ON ep.encount_id = em.encount_id;

-- ---------------------------------------------------------------------------
-- 4. MISSING PATIENT REFERENCES
-- ---------------------------------------------------------------------------
SELECT '--- MISSING PATIENT REFERENCES — encounter_main ---' AS section;
SELECT em.id, em.encount_id, em.client_id, em.upid, em.type, em.date
FROM encounter_main em
LEFT JOIN patients p ON p.patient_id = em.client_id
WHERE p.patient_id IS NULL;

SELECT '--- MISSING PATIENT REFERENCES — encounter_patients ---' AS section;
SELECT ep.id, ep.encount_id, ep.client_id, ep.upid, ep.type, ep.date
FROM encounter_patients ep
LEFT JOIN patients p ON p.patient_id = ep.client_id
WHERE p.patient_id IS NULL;

SELECT '--- MISSING UPID REFERENCES — encounter_main ---' AS section;
SELECT em.id, em.encount_id, em.client_id, em.upid
FROM encounter_main em
LEFT JOIN upid_patients up ON up.patient_id = em.client_id OR up.client_id = em.client_id
WHERE up.upid IS NULL;

SELECT '--- MISSING UPID REFERENCES — encounter_patients ---' AS section;
SELECT ep.id, ep.encount_id, ep.client_id, ep.upid
FROM encounter_patients ep
LEFT JOIN upid_patients up ON up.patient_id = ep.client_id OR up.client_id = ep.client_id
WHERE up.upid IS NULL;

-- ---------------------------------------------------------------------------
-- 5. MISSING ENCOUNTER REFERENCES (observations → parent VISIT_ENCOUNTER)
--    Upload layer joins ep.client_id + ep.date → em.type = 'VISIT_ENCOUNTER'
-- ---------------------------------------------------------------------------
SELECT '--- MISSING ENCOUNTER REFERENCES — observation rows without VISIT parent ---' AS section;
SELECT ep.id, ep.encount_id, ep.type, ep.client_id, ep.date, ep.source_id, ep.source_table
FROM encounter_patients ep
LEFT JOIN encounter_main em
  ON em.client_id = ep.client_id
 AND em.date = ep.date
 AND em.type = 'VISIT_ENCOUNTER'
WHERE ep.type IN (
  'complaint', 'vital_sign', 'diagnostic', 'lab_request', 'lab',
  'MEDICINE_ENCOUNTER', 'medicine', 'referral'
)
AND em.encount_id IS NULL;

-- NCD observation types use NCD-specific main encounter types (when enabled)
SELECT '--- MISSING ENCOUNTER REFERENCES — NCD observations without NCD main parent ---' AS section;
SELECT ep.id, ep.encount_id, ep.type, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN encounter_main em
  ON em.client_id = ep.client_id
 AND DATE(em.date) = DATE(ep.date)
 AND em.type IN ('encounterNCDsvital', 'encounterNCDsPlaintes', 'encounterNCDsDiagnostic')
WHERE ep.type IN ('vital_ncds', 'plainte_ncds', 'diagnostic_ncds')
AND em.encount_id IS NULL;

-- Medicine legacy main type (app/ path)
SELECT '--- MISSING ENCOUNTER REFERENCES — medicine rows without encountermedicine main ---' AS section;
SELECT ep.id, ep.encount_id, ep.type, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN encounter_main em
  ON em.client_id = ep.client_id
 AND em.date = ep.date
 AND em.type = 'encountermedicine'
WHERE ep.type = 'medicine'
AND em.encount_id IS NULL;

-- ---------------------------------------------------------------------------
-- 6. MISSING REFERRAL REFERENCES (source_id → referral.id)
-- ---------------------------------------------------------------------------
SELECT '--- MISSING REFERRAL REFERENCES — encounter_patients type=referral ---' AS section;
SELECT ep.id, ep.encount_id, ep.client_id, ep.source_id, ep.date
FROM encounter_patients ep
LEFT JOIN referral r ON r.id = ep.source_id AND r.client_id = ep.client_id AND r.deleted = 0
WHERE ep.type = 'referral'
AND r.id IS NULL;

SELECT '--- MISSING REFERRAL PARENT ENCOUNTER — referral without linked VISIT_ENCOUNTER ---' AS section;
SELECT ep.id, ep.encount_id, ep.client_id, ep.source_id, ep.date AS linked_visit_date,
       r.referral_date AS referral_issued
FROM encounter_patients ep
INNER JOIN referral r ON r.id = ep.source_id AND r.client_id = ep.client_id AND r.deleted = 0
LEFT JOIN encounter_main em
  ON em.client_id = ep.client_id
 AND em.date = ep.date
 AND em.type = 'VISIT_ENCOUNTER'
WHERE ep.type = 'referral'
AND em.encount_id IS NULL;

SELECT '--- REFERRALS DEFERRED — valid referral with no visit in validity window (expected unstaged) ---' AS section;
SELECT r.id, r.client_id, DATE(r.referral_date) AS referral_date
FROM referral r
WHERE r.deleted = 0
  AND r.referral_reason_id IS NOT NULL
  AND DATE(r.referral_date) >= @rhie_cutover
  AND NOT EXISTS (
    SELECT 1 FROM encounter_patients ep
    WHERE ep.type = 'referral' AND ep.source_id = r.id
  )
  AND NOT EXISTS (
    SELECT 1 FROM encounter_main em
    WHERE em.client_id = r.client_id
      AND em.type = 'VISIT_ENCOUNTER'
      AND em.date >= DATE(r.referral_date)
      AND (
        (DAY(DATE(r.referral_date)) < 25 AND em.date <= LAST_DAY(DATE(r.referral_date)))
        OR (DAY(DATE(r.referral_date)) >= 25 AND em.date <= LAST_DAY(DATE_ADD(DATE(r.referral_date), INTERVAL 1 MONTH)))
      )
  );

-- ---------------------------------------------------------------------------
-- 7. ORPHAN SOURCE REFERENCES (source_id / source_table → clinical row)
-- ---------------------------------------------------------------------------
SELECT '--- ORPHAN SOURCE — vital_sign ---' AS section;
SELECT ep.id, ep.encount_id, ep.source_id, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN vital_sign vs ON vs.vital_sign_id = ep.source_id AND vs.patient_id = ep.client_id
WHERE ep.source_table = 'vital_sign' AND vs.vital_sign_id IS NULL;

SELECT '--- ORPHAN SOURCE — diag_client ---' AS section;
SELECT ep.id, ep.encount_id, ep.source_id, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN diag_client dc ON dc.id = ep.source_id AND dc.client_id = ep.client_id
WHERE ep.source_table = 'diag_client' AND dc.id IS NULL;

SELECT '--- ORPHAN SOURCE — orders ---' AS section;
SELECT ep.id, ep.encount_id, ep.source_id, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN orders o ON o.order_id = ep.source_id AND o.client_id = ep.client_id
WHERE ep.source_table = 'orders' AND o.order_id IS NULL;

SELECT '--- ORPHAN SOURCE — lab_results ---' AS section;
SELECT ep.id, ep.encount_id, ep.source_id, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN lab_results lr ON lr.test_id = ep.source_id AND lr.client_id = ep.client_id
WHERE ep.source_table = 'lab_results' AND lr.test_id IS NULL;

SELECT '--- ORPHAN SOURCE — referral ---' AS section;
SELECT ep.id, ep.encount_id, ep.source_id, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN referral r ON r.id = ep.source_id AND r.client_id = ep.client_id
WHERE ep.source_table = 'referral' AND r.id IS NULL;

SELECT '--- ORPHAN SOURCE — ncds ---' AS section;
SELECT ep.id, ep.encount_id, ep.source_id, ep.client_id, ep.date
FROM encounter_patients ep
LEFT JOIN ncds nc ON nc.id = ep.source_id AND nc.client_id = ep.client_id
WHERE ep.source_table = 'ncds' AND nc.id IS NULL;

-- ---------------------------------------------------------------------------
-- 8. ORPHAN encounter_main (no matching clientts visit for VISIT_ENCOUNTER)
-- ---------------------------------------------------------------------------
SELECT '--- ORPHAN encounter_main — VISIT_ENCOUNTER without clientts row ---' AS section;
SELECT em.id, em.encount_id, em.client_id, em.date
FROM encounter_main em
LEFT JOIN clientts c ON c.client_id = em.client_id AND c.date = em.date AND c.deleted = 0
WHERE em.type = 'VISIT_ENCOUNTER'
AND c.client_id IS NULL;

-- ---------------------------------------------------------------------------
-- 9. REGENERATION EXPECTATIONS (post-generate_encounters_batch, pre-upload)
-- ---------------------------------------------------------------------------
SELECT '--- POST-GENERATION EXPECTATION — encounter_main should be pending (rhie_status=2) ---' AS section;
SELECT rhie_status, COUNT(*) AS row_count
FROM encounter_main
WHERE rhie_status != 2
GROUP BY rhie_status;

SELECT '--- POST-GENERATION EXPECTATION — encounter_patients should be pending (rhie_status=2) ---' AS section;
SELECT rhie_status, COUNT(*) AS row_count
FROM encounter_patients
WHERE rhie_status != 2
GROUP BY rhie_status;

-- ---------------------------------------------------------------------------
-- 10. NON-REFERRED PATIENTS IN DERIVED TABLES (business rule check)
-- ---------------------------------------------------------------------------
SELECT '--- BUSINESS RULE — encounter_main rows for non-referred clients ---' AS section;
SELECT em.id, em.encount_id, em.client_id, em.type, em.date
FROM encounter_main em
LEFT JOIN referral r ON r.client_id = em.client_id AND r.deleted = 0
WHERE r.client_id IS NULL;

SELECT '--- BUSINESS RULE — encounter_patients rows for non-referred clients ---' AS section;
SELECT ep.id, ep.encount_id, ep.client_id, ep.type, ep.date
FROM encounter_patients ep
LEFT JOIN referral r ON r.client_id = ep.client_id AND r.deleted = 0
WHERE r.client_id IS NULL;

-- ---------------------------------------------------------------------------
-- 11. SUMMARY — issue counts (all should be 0 after successful regeneration)
-- ---------------------------------------------------------------------------
SELECT '=== ISSUE SUMMARY (expect all zeros) ===' AS section;

SELECT 'duplicate_encount_id_main' AS check_name,
       COUNT(*) AS issue_count
FROM (
  SELECT encount_id FROM encounter_main GROUP BY encount_id HAVING COUNT(*) > 1
) t

UNION ALL
SELECT 'duplicate_encount_id_patients',
       COUNT(*)
FROM (
  SELECT encount_id FROM encounter_patients GROUP BY encount_id HAVING COUNT(*) > 1
) t

UNION ALL
SELECT 'cross_table_uuid_collision',
       COUNT(*)
FROM encounter_main em
INNER JOIN encounter_patients ep ON ep.encount_id = em.encount_id

UNION ALL
SELECT 'missing_patient_main',
       COUNT(*)
FROM encounter_main em
LEFT JOIN patients p ON p.patient_id = em.client_id
WHERE p.patient_id IS NULL

UNION ALL
SELECT 'missing_visit_parent_observations',
       COUNT(*)
FROM encounter_patients ep
LEFT JOIN encounter_main em
  ON em.client_id = ep.client_id AND em.date = ep.date AND em.type = 'VISIT_ENCOUNTER'
WHERE ep.type IN ('complaint','vital_sign','diagnostic','lab_request','lab','MEDICINE_ENCOUNTER','medicine','referral')
AND em.encount_id IS NULL

UNION ALL
SELECT 'missing_referral_source',
       COUNT(*)
FROM encounter_patients ep
LEFT JOIN referral r ON r.id = ep.source_id AND r.client_id = ep.client_id
WHERE ep.type = 'referral' AND r.id IS NULL

UNION ALL
SELECT 'non_referred_encounter_main',
       COUNT(*)
FROM encounter_main em
LEFT JOIN referral r ON r.client_id = em.client_id AND r.deleted = 0
WHERE r.client_id IS NULL

UNION ALL
SELECT 'non_referred_encounter_patients',
       COUNT(*)
FROM encounter_patients ep
LEFT JOIN referral r ON r.client_id = ep.client_id AND r.deleted = 0
WHERE r.client_id IS NULL;

SELECT '=== END PHASE 1 VERIFICATION ===' AS section;

-- ---------------------------------------------------------------------------
-- 12. DUPLICATE SOURCE ROWS (same client + type + source_id + date)
-- ---------------------------------------------------------------------------
SELECT '--- DUPLICATE SOURCE MAPPINGS — encounter_patients ---' AS section;
SELECT client_id, type, source_id, date, COUNT(*) AS duplicate_count
FROM encounter_patients
GROUP BY client_id, type, source_id, date
HAVING COUNT(*) > 1;

-- ---------------------------------------------------------------------------
-- 13. DUPLICATE UUIDs ACROSS ALL RHIE STAGING TABLES
-- ---------------------------------------------------------------------------
SELECT '--- DUPLICATE UUIDs — all RHIE tables (encounter_main + encounter_patients + legacy encounters) ---' AS section;
SELECT encount_id, GROUP_CONCAT(source_table ORDER BY source_table) AS sources, SUM(cnt) AS total
FROM (
  SELECT encount_id, 'encounter_main' AS source_table, COUNT(*) AS cnt
  FROM encounter_main GROUP BY encount_id
  UNION ALL
  SELECT encount_id, 'encounter_patients', COUNT(*)
  FROM encounter_patients GROUP BY encount_id
  UNION ALL
  SELECT encount_id, 'encounters_legacy', COUNT(*)
  FROM encounters GROUP BY encount_id
) u
GROUP BY encount_id
HAVING SUM(cnt) > 1 OR COUNT(*) > 1;

-- ---------------------------------------------------------------------------
-- 14. INVALID encounter_main.type VALUES
-- ---------------------------------------------------------------------------
SELECT '--- INVALID encounter_main.type ---' AS section;
SELECT em.id, em.encount_id, em.type
FROM encounter_main em
WHERE em.type NOT IN (
  'VISIT_ENCOUNTER', 'E_TRANSFER', 'encounter_vital', 'encountervital',
  'consultation', 'encountermedicine', 'encounterNCDsvital',
  'encounterNCDsPlaintes', 'encounterNCDsDiagnostic', 'CONSULTATION_ENCOUNTER'
);

-- ---------------------------------------------------------------------------
-- 15. INVALID encounter_patients.type VALUES
-- ---------------------------------------------------------------------------
SELECT '--- INVALID encounter_patients.type ---' AS section;
SELECT ep.id, ep.encount_id, ep.type
FROM encounter_patients ep
WHERE ep.type NOT IN (
  'complaint', 'vital_sign', 'diagnostic', 'lab_request', 'lab',
  'MEDICINE_ENCOUNTER', 'medicine', 'referral',
  'vital_ncds', 'plainte_ncds', 'diagnostic_ncds', 'CONSULTATION_ENCOUNTER'
);

-- ---------------------------------------------------------------------------
-- 16. INVALID source_table VALUES
-- ---------------------------------------------------------------------------
SELECT '--- INVALID encounter_patients.source_table ---' AS section;
SELECT ep.id, ep.encount_id, ep.source_table
FROM encounter_patients ep
WHERE ep.source_table NOT IN ('vital_sign', 'diag_client', 'orders', 'lab_results', 'referral', 'ncds');

-- ---------------------------------------------------------------------------
-- 17. INVALID rhie_status VALUES
-- ---------------------------------------------------------------------------
SELECT '--- INVALID rhie_status — encounter_main ---' AS section;
SELECT id, encount_id, rhie_status FROM encounter_main WHERE rhie_status NOT IN (0, 1, 2, 3);

SELECT '--- INVALID rhie_status — encounter_patients ---' AS section;
SELECT id, encount_id, rhie_status FROM encounter_patients WHERE rhie_status NOT IN (0, 1, 2, 3);

-- ---------------------------------------------------------------------------
-- 18. INVALID rhie_status TRANSITIONS (post-generation: expect status=2 only)
-- ---------------------------------------------------------------------------
SELECT '--- UNEXPECTED rhie_status — encounter_main not pending after generation ---' AS section;
SELECT id, encount_id, type, rhie_status, rhie_uploaded_at
FROM encounter_main
WHERE rhie_status NOT IN (0, 2)
  AND date >= @rhie_cutover;

SELECT '--- UNEXPECTED rhie_status — encounter_patients not pending after generation ---' AS section;
SELECT id, encount_id, type, rhie_status, rhie_uploaded_at
FROM encounter_patients
WHERE rhie_status NOT IN (0, 2)
  AND date >= @rhie_cutover;

-- ---------------------------------------------------------------------------
-- 19. FAIL LOUDLY — aggregate all issue counts; SIGNAL if any > 0
-- ---------------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS phase1_verify_issues;
CREATE TEMPORARY TABLE phase1_verify_issues (
  check_name VARCHAR(80) NOT NULL,
  issue_count INT NOT NULL DEFAULT 0
);

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'duplicate_encount_id_main', COUNT(*) FROM (
  SELECT encount_id FROM encounter_main GROUP BY encount_id HAVING COUNT(*) > 1
) t;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'duplicate_encount_id_patients', COUNT(*) FROM (
  SELECT encount_id FROM encounter_patients GROUP BY encount_id HAVING COUNT(*) > 1
) t;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'duplicate_source_mapping', COUNT(*) FROM (
  SELECT client_id, type, source_id, date FROM encounter_patients
  GROUP BY client_id, type, source_id, date HAVING COUNT(*) > 1
) t;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'cross_table_uuid_collision', COUNT(*)
FROM encounter_main em INNER JOIN encounter_patients ep ON ep.encount_id = em.encount_id;

-- Staging tables only — legacy `encounters` holds pre-Phase-1 rows with corrupt encount_id values.
INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'global_uuid_collision', COUNT(*) FROM (
  SELECT encount_id FROM (
    SELECT encount_id FROM encounter_main
    UNION ALL SELECT encount_id FROM encounter_patients
  ) all_ids
  GROUP BY encount_id HAVING COUNT(*) > 1
) t;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'missing_patient_main', COUNT(*)
FROM encounter_main em LEFT JOIN patients p ON p.patient_id = em.client_id WHERE p.patient_id IS NULL;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'missing_patient_patients', COUNT(*)
FROM encounter_patients ep LEFT JOIN patients p ON p.patient_id = ep.client_id WHERE p.patient_id IS NULL;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'missing_visit_parent_observations', COUNT(*)
FROM encounter_patients ep
LEFT JOIN encounter_main em ON em.client_id = ep.client_id AND em.date = ep.date AND em.type = 'VISIT_ENCOUNTER'
WHERE ep.type IN ('complaint','vital_sign','diagnostic','lab_request','lab','MEDICINE_ENCOUNTER','medicine','referral')
AND em.encount_id IS NULL;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'missing_referral_source', COUNT(*)
FROM encounter_patients ep
LEFT JOIN referral r ON r.id = ep.source_id AND r.client_id = ep.client_id AND r.deleted = 0
WHERE ep.type = 'referral' AND r.id IS NULL;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'non_referred_encounter_main', COUNT(*)
FROM encounter_main em
LEFT JOIN referral r ON r.client_id = em.client_id AND r.deleted = 0
WHERE r.client_id IS NULL;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'non_referred_encounter_patients', COUNT(*)
FROM encounter_patients ep
LEFT JOIN referral r ON r.client_id = ep.client_id AND r.deleted = 0
WHERE r.client_id IS NULL;

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'invalid_main_type', COUNT(*)
FROM encounter_main WHERE type NOT IN (
  'VISIT_ENCOUNTER','E_TRANSFER','encounter_vital','encountervital','consultation',
  'encountermedicine','encounterNCDsvital','encounterNCDsPlaintes','encounterNCDsDiagnostic','CONSULTATION_ENCOUNTER'
);

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'invalid_patients_type', COUNT(*)
FROM encounter_patients WHERE type NOT IN (
  'complaint','vital_sign','diagnostic','lab_request','lab','MEDICINE_ENCOUNTER','medicine','referral',
  'vital_ncds','plainte_ncds','diagnostic_ncds','CONSULTATION_ENCOUNTER'
);

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'invalid_source_table', COUNT(*)
FROM encounter_patients WHERE source_table NOT IN (
  'vital_sign','diag_client','orders','lab_results','referral','ncds'
);

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'invalid_rhie_status_main', COUNT(*)
FROM encounter_main WHERE rhie_status NOT IN (0,1,2,3);

INSERT INTO phase1_verify_issues (check_name, issue_count)
SELECT 'invalid_rhie_status_patients', COUNT(*)
FROM encounter_patients WHERE rhie_status NOT IN (0,1,2,3);

SELECT '=== FINAL ISSUE SUMMARY ===' AS section;
SELECT check_name, issue_count FROM phase1_verify_issues ORDER BY check_name;

SELECT @total_issues := COALESCE(SUM(issue_count), 0) FROM phase1_verify_issues;

SELECT IF(
  @total_issues = 0,
  '✅ PHASE 1 VERIFICATION PASSED — no inconsistencies detected',
  CONCAT('❌ PHASE 1 VERIFICATION FAILED — ', @total_issues, ' issue(s) detected')
) AS verification_result;

-- Abort with SQL error if any issues found (fail loudly for CI / scripting)
DROP PROCEDURE IF EXISTS phase1_verify_fail_if_issues;
DELIMITER //
CREATE PROCEDURE phase1_verify_fail_if_issues()
BEGIN
  DECLARE total INT DEFAULT 0;
  DECLARE details TEXT DEFAULT '';

  SELECT COALESCE(SUM(issue_count), 0) INTO total FROM phase1_verify_issues;

  IF total > 0 THEN
    SELECT GROUP_CONCAT(CONCAT(check_name, '=', issue_count) ORDER BY check_name SEPARATOR ', ')
      INTO details
    FROM phase1_verify_issues
    WHERE issue_count > 0;

    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = CONCAT('Phase 1 verification failed: ', details);
  END IF;
END//
DELIMITER ;

CALL phase1_verify_fail_if_issues();
DROP PROCEDURE IF EXISTS phase1_verify_fail_if_issues;
DROP TEMPORARY TABLE IF EXISTS phase1_verify_issues;
