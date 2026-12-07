-- 2026_11_07_services_catalogue_sync.sql
-- Makes the `services` catalogue identical, id for id, to the reference Medisoft database (ids 1-20).
-- Every id gets the reference name: a missing id is inserted, a different name is corrected. Ids above 20
-- (a centre's own extra services) are left alone, and no row is ever deleted.
--
-- Names that changed on the reference database: id 3 OPHTALMOLOGY -> EYE CARE, id 20 INTER-TRANSFER -> DOCTORS&SPECIALIST.
-- (The code routes by id; the few places that check a name accept both spellings.)
--
-- Idempotent: running it again changes nothing. Plain INSERT ... ON DUPLICATE KEY UPDATE; no DDL.
INSERT INTO services (id, service) VALUES
  (1,  'OPD ADULTS'),
  (2,  'CPN'),
  (3,  'EYE CARE'),
  (4,  'PF'),
  (5,  'MATERNITY'),
  (6,  'ARV'),
  (7,  'PCIME KIDS'),
  (8,  'SURGERY'),
  (9,  'DENTISTRY'),
  (10, 'NCDs'),
  (11, 'MENTAL HEALTH'),
  (12, 'BABYL'),
  (13, 'EMERGENCY'),
  (14, 'ECHOGRAPHY'),
  (15, 'PHYSIOTHERAPY'),
  (16, 'LABORATORY'),
  (17, 'RECEPTION'),
  (18, 'NUTRITION'),
  (19, 'ASRH'),
  (20, 'DOCTORS&SPECIALIST')
ON DUPLICATE KEY UPDATE service = VALUES(service);
