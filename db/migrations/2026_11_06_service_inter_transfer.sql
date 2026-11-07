-- Inter-transfer (Internal Transfer) as a queue service, id 20 (6 Nov 2026).
-- It receives the patients another service sends through the "Internal transfer" tab of the consultation pages
-- (APIs/opd/internal_transfer.php puts the patient in this service's queue for the day). It works exactly like
-- OPD Adults: the Clinical Services tile INTER-TRANSFER -> care/worklist.php?service=20 -> opd/opd-adult.php
-- (HZ_ADULT_PAGE_SERVICES in care/api/hz_clinical.php, the redirect map in app/views/complete_token.php).
-- The code routes by id, so the row is only inserted AS 20: when id 20 already holds another service on a centre,
-- nothing is written and that centre needs a decision (Settings > Internal Transfer shows it).
-- Safe to run multiple times (matches on the service name / id). The internal_transfers log table is created by
-- 2026_11_02_internal_transfers.sql.

INSERT INTO services (id, service)
SELECT 20, 'INTER-TRANSFER' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE UPPER(TRIM(service)) = 'INTER-TRANSFER')
  AND NOT EXISTS (SELECT 1 FROM services WHERE id = 20);
