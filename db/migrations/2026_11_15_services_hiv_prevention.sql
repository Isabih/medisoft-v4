-- HIV prevention & care suite (prep, hts, pep, disco, kpop, vmmc): one queue service row each,
-- with the ids the Settings deployment pages (settings/*_deployment.php) register: 21-26.
-- Ids 1-20 belong to the reference catalogue (2026_11_07_services_catalogue_sync.sql), so 21-26 are free
-- unless a centre already used them for its own service; in that case nothing is written for that module
-- and the module's Settings page reports the clash (the modules also find their service by NAME).
-- The module tables (hts_*, prep_*, ...) create themselves on the first API call.
-- Safe to run multiple times (matches on the service name / id).

INSERT INTO services (id, service)
SELECT 21, 'PrEP Management' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE service LIKE '%PrEP%') AND NOT EXISTS (SELECT 1 FROM services WHERE id = 21);

INSERT INTO services (id, service)
SELECT 22, 'HIV Testing Services' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE service LIKE '%HIV Testing%') AND NOT EXISTS (SELECT 1 FROM services WHERE id = 22);

INSERT INTO services (id, service)
SELECT 23, 'Post-Exposure Prophylaxis (PEP)' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE service LIKE '%Post%Exposure%') AND NOT EXISTS (SELECT 1 FROM services WHERE id = 23);

INSERT INTO services (id, service)
SELECT 24, 'Discordant Couples' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE service LIKE '%Discordant%') AND NOT EXISTS (SELECT 1 FROM services WHERE id = 24);

INSERT INTO services (id, service)
SELECT 25, 'Key Population Services' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE service LIKE '%Key Population%') AND NOT EXISTS (SELECT 1 FROM services WHERE id = 25);

INSERT INTO services (id, service)
SELECT 26, 'VMMC (Voluntary Medical Male Circumcision)' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE service LIKE '%Circumcision%') AND NOT EXISTS (SELECT 1 FROM services WHERE id = 26);
