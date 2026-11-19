-- One active referral per patient per calendar day.
-- Soft-deleted rows are excluded via generated NULL (unique index allows multiple NULLs).
--
-- Already applied on environments that ran the Aug 2026 referral UX enhancement.
-- Re-run only the steps that are missing.

-- 1) Soft-delete older duplicates (keep newest id per client + day)
UPDATE referral r
INNER JOIN (
  SELECT client_id, DATE(referral_date) AS d, MAX(id) AS keep_id
  FROM referral
  WHERE deleted = 0
  GROUP BY client_id, DATE(referral_date)
  HAVING COUNT(*) > 1
) d ON d.client_id = r.client_id AND DATE(r.referral_date) = d.d
SET r.deleted = 1, r.deleted_at = NOW()
WHERE r.deleted = 0 AND r.id <> d.keep_id;

-- 2) Generated column (skip if already present)
-- ALTER TABLE referral
--   ADD COLUMN referral_day_active DATE
--     GENERATED ALWAYS AS (CASE WHEN deleted = 0 THEN DATE(referral_date) ELSE NULL END) STORED
--     COMMENT 'Active calendar day for unique one-referral-per-patient-per-day; NULL when soft-deleted';

-- 3) Unique safeguard (skip if already present)
-- ALTER TABLE referral
--   ADD UNIQUE KEY uq_referral_one_per_client_day (client_id, referral_day_active);
