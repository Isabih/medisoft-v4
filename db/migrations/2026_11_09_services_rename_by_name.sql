-- 2026_11_09_services_rename_by_name.sql
-- Renames two services by NAME, wherever they sit in the `services` table (the catalogue sync of 2026_11_07 works by id):
--   INTER-TRANSFER -> DOCTORS&SPECIALIST      OPHTALMOLOGY -> EYE CARE
-- Idempotent: once renamed, nothing matches and nothing changes. No row is inserted or deleted, ids never change.
UPDATE services SET service = 'DOCTORS&SPECIALIST' WHERE UPPER(TRIM(service)) = 'INTER-TRANSFER';
UPDATE services SET service = 'EYE CARE' WHERE UPPER(TRIM(service)) IN ('OPHTALMOLOGY', 'OPHTHALMOLOGY');
