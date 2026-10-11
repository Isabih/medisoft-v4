-- Phase 10.5 — FULL_E_TRANSFER database integrity audit (read-only)
-- Run manually or via phase10_aggregate_validation.php

-- ============================================================
-- 1. Summary counts
-- ============================================================
SELECT 'FULL_E_TRANSFER summary' AS section;
SELECT
    COUNT(*) AS generated,
    SUM(CASE WHEN rhie_status = 2 THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN rhie_status = 1 THEN 1 ELSE 0 END) AS uploaded,
    SUM(CASE WHEN rhie_status = 3 THEN 1 ELSE 0 END) AS failed
FROM encounter_main
WHERE type = 'FULL_E_TRANSFER';

-- ============================================================
-- 2. Duplicate encounters (same patient + date)
-- ============================================================
SELECT 'Duplicates by client_id + date' AS section;
SELECT
    client_id,
    date,
    COUNT(*) AS duplicate_count,
    GROUP_CONCAT(encount_id ORDER BY encount_id SEPARATOR ', ') AS encount_ids
FROM encounter_main
WHERE type = 'FULL_E_TRANSFER'
GROUP BY client_id, date
HAVING duplicate_count > 1;

-- ============================================================
-- 3. Duplicate encounters (same patient + referral + date)
-- ============================================================
SELECT 'Duplicates by client_id + referral + date' AS section;
SELECT
    ft.client_id,
    ft.date,
    r.id AS referral_id,
    COUNT(*) AS duplicate_count,
    GROUP_CONCAT(ft.encount_id ORDER BY ft.encount_id SEPARATOR ', ') AS encount_ids
FROM encounter_main ft
INNER JOIN referral r
    ON r.client_id = ft.client_id
   AND DATE(r.referral_date) = ft.date
   AND r.deleted = 0
WHERE ft.type = 'FULL_E_TRANSFER'
GROUP BY ft.client_id, ft.date, r.id
HAVING duplicate_count > 1;

-- ============================================================
-- 4. Parent VISIT_ENCOUNTER failures
-- ============================================================
SELECT 'Missing or invalid parent VISIT_ENCOUNTER' AS section;
SELECT
    ft.encount_id,
    ft.client_id,
    ft.date AS visit_date,
    ft.rhie_status,
    ve.encount_id AS parent_visit_id,
    ve.type AS parent_type,
    ve.rhie_status AS parent_rhie_status,
    CASE
        WHEN ve.encount_id IS NULL THEN 'missing_parent'
        WHEN ve.encount_id NOT REGEXP '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$' THEN 'invalid_parent_uuid'
        WHEN ve.type <> 'VISIT_ENCOUNTER' THEN 'parent_wrong_type'
        WHEN ve.rhie_status <> 1 THEN 'parent_not_uploaded'
        ELSE 'ok'
    END AS issue
FROM encounter_main ft
LEFT JOIN encounter_main ve
    ON ve.client_id = ft.client_id
   AND ve.date = ft.date
   AND ve.type = 'VISIT_ENCOUNTER'
WHERE ft.type = 'FULL_E_TRANSFER'
  AND ft.rhie_status IN (2, 3)
HAVING issue <> 'ok';

-- ============================================================
-- 5. Pending FULL_E_TRANSFER without uploaded visit
-- ============================================================
SELECT 'Pending without uploaded visit' AS section;
SELECT ft.encount_id, ft.client_id, ft.date
FROM encounter_main ft
LEFT JOIN encounter_main ve
    ON ve.client_id = ft.client_id
   AND ve.date = ft.date
   AND ve.type = 'VISIT_ENCOUNTER'
   AND ve.rhie_status = 1
WHERE ft.type = 'FULL_E_TRANSFER'
  AND ft.rhie_status = 2
  AND ve.encount_id IS NULL;

-- ============================================================
-- 6. Pending without registered patient (upid_patients.status = 2)
-- ============================================================
SELECT 'Pending without registered patient' AS section;
SELECT ft.encount_id, ft.client_id, ft.date
FROM encounter_main ft
LEFT JOIN upid_patients up
    ON up.patient_id = ft.client_id
   AND up.status = 2
WHERE ft.type = 'FULL_E_TRANSFER'
  AND ft.rhie_status = 2
  AND up.upid IS NULL;

-- ============================================================
-- 7. Pending without referral reason
-- ============================================================
SELECT 'Pending without referral reason' AS section;
SELECT ft.encount_id, ft.client_id, ft.date
FROM encounter_main ft
LEFT JOIN referral r
    ON r.client_id = ft.client_id
   AND DATE(r.referral_date) = ft.date
   AND r.deleted = 0
   AND r.referral_reason_id IS NOT NULL
   AND TRIM(r.referral_reason_id) <> ''
WHERE ft.type = 'FULL_E_TRANSFER'
  AND ft.rhie_status = 2
  AND r.id IS NULL;

-- ============================================================
-- 8. Orphan FULL_E_TRANSFER (no matching clientts row)
-- ============================================================
SELECT 'Orphan FULL_E_TRANSFER (no clientts visit)' AS section;
SELECT ft.encount_id, ft.client_id, ft.date
FROM encounter_main ft
LEFT JOIN clientts c
    ON c.client_id = ft.client_id
   AND c.date = ft.date
   AND c.deleted = 0
WHERE ft.type = 'FULL_E_TRANSFER'
  AND c.client_id IS NULL;
