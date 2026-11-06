-- ASRH (Adolescent Sexual and Reproductive Health) as a queue service, id 19.
-- It works exactly like OPD Adults: reception -> triage -> opd/opd-adult.php and the
-- care/worklist.php?service=19 queue (HZ_ADULT_PAGE_SERVICES in care/api/hz_clinical.php,
-- the redirect map in app/views/complete_token.php).
-- The code routes by id, so the row is only inserted AS 19: when id 19 already holds
-- another service on a centre, nothing is written and that centre needs a decision.
-- Safe to run multiple times (matches on the service name / id).

INSERT INTO services (id, service)
SELECT 19, 'ASRH' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE UPPER(TRIM(service)) = 'ASRH')
  AND NOT EXISTS (SELECT 1 FROM services WHERE id = 19);
