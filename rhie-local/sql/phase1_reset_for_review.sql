-- =============================================================================
-- RHIE REBUILD — Phase 1 Reset SQL (FOR REVIEW ONLY — DO NOT RUN YET)
-- =============================================================================
-- Database : facility DB (e.g. gisenyi_198)
-- Cutover  : 2026-06-28
-- Policy   : ONLY referred patients are RHIE-eligible (INNER JOIN referral).
--            Source clinical data is NEVER deleted — only tracking flags reset.
-- Derived  : encounter_main + encounter_patients are fully regenerated → TRUNCATE.
-- Legacy   : `encounters` table is NOT used by rhie-local pipeline (see note).
-- =============================================================================

SET @rhie_cutover := '2026-06-28';

-- Referred patients (business scope for all resets below)
CREATE TEMPORARY TABLE IF NOT EXISTS rhie_referred_clients AS
SELECT DISTINCT r.client_id
FROM referral r
WHERE r.deleted = 0;

-- Optional: preview counts before executing
-- SELECT 'encounter_main' AS tbl, COUNT(*) AS rows FROM encounter_main;
-- SELECT 'encounter_patients' AS tbl, COUNT(*) AS rows FROM encounter_patients;

START TRANSACTION;

-- ---------------------------------------------------------------------------
-- 1. DERIVED TABLES — truncate and regenerate with new UUIDs
-- ---------------------------------------------------------------------------
-- encounter_main: generated from clientts visits (+ E_TRANSFER)
-- encounter_patients: generated from vital_sign, diag_client, orders, lab_results, referral

TRUNCATE TABLE encounter_patients;
TRUNCATE TABLE encounter_main;

-- ---------------------------------------------------------------------------
-- 2. SOURCE CLINICAL TABLES — reset rhie_status for cutover window (referred only)
-- ---------------------------------------------------------------------------
-- Semantics: source rhie_status reset aids clinical-table generators (vitals/diag/labs).
-- VISIT_ENCOUNTER generation no longer gates on clientts.rhie_status=0; it keys off
-- same-day referral+clientts and dedups via encounter_main. Resetting clientts is still
-- recommended after truncate so other pipelines stay consistent.

UPDATE clientts c
INNER JOIN rhie_referred_clients rc ON rc.client_id = c.client_id
SET c.rhie_status = 0
WHERE c.date >= @rhie_cutover
  AND c.deleted = 0;

UPDATE vital_sign vs
INNER JOIN rhie_referred_clients rc ON rc.client_id = vs.patient_id
SET vs.rhie_status = 0
WHERE vs.date >= @rhie_cutover;

UPDATE diag_client dc
INNER JOIN rhie_referred_clients rc ON rc.client_id = dc.client_id
SET dc.rhie_status = 0
WHERE dc.date >= @rhie_cutover
  AND dc.deleted = 0;

UPDATE lab_results lr
INNER JOIN rhie_referred_clients rc ON rc.client_id = lr.client_id
SET lr.rhie_status = 0
WHERE lr.date >= @rhie_cutover
  AND lr.deleted = 0;

UPDATE orders o
INNER JOIN rhie_referred_clients rc ON rc.client_id = o.client_id
SET o.rhie_status = 0
WHERE o.date >= @rhie_cutover
  AND o.deleted = 0;

UPDATE ncds nc
INNER JOIN rhie_referred_clients rc ON rc.client_id = nc.client_id
SET nc.rhie_status = 0
WHERE DATE(nc.date) >= @rhie_cutover;

UPDATE referral r
INNER JOIN rhie_referred_clients rc ON rc.client_id = r.client_id
SET r.rhie_status = 0
WHERE DATE(r.referral_date) >= @rhie_cutover
  AND r.deleted = 0;

-- ---------------------------------------------------------------------------
-- 3. UPID PATIENTS — reset registry upload flag so Patient Registry re-uploads
-- ---------------------------------------------------------------------------
-- status: 0=pending, 1=generated/retry, 2=uploaded to HIE registry, 3=error

UPDATE upid_patients up
INNER JOIN rhie_referred_clients rc ON rc.client_id = up.patient_id
SET up.status = 1
WHERE up.status IN (2, 3);

-- ---------------------------------------------------------------------------
-- 4. LEGACY TABLE (optional — review before running)
-- ---------------------------------------------------------------------------
-- The legacy `encounters` table contains corrupted test rows (invalid encount_id
-- values). rhie-local uses encounter_main / encounter_patients instead.
-- Uncomment ONLY if you confirm nothing else reads `encounters`:
--
-- TRUNCATE TABLE encounters;

COMMIT;

DROP TEMPORARY TABLE IF EXISTS rhie_referred_clients;

-- ---------------------------------------------------------------------------
-- Expected post-reset counts (gisenyi_198, executed analysis 2026-07-01):
-- ---------------------------------------------------------------------------
-- encounter_main              : 0 (truncated)
-- encounter_patients          : 0 (truncated)
-- clientts reset (referred)   : ~78 rows >= 2026-06-28
-- vital_sign reset            : ~1,030 rows >= 2026-06-28 (referred)
-- diag_client reset           : ~196 rows
-- lab_results reset           : ~15 rows
-- orders reset                : ~406 rows
-- ncds reset                  : ~29 rows
-- referral reset              : ~79 rows
-- upid_patients status→1      : ~1 row (was status=2)
-- ---------------------------------------------------------------------------
