-- 0029: Seed dosage form / route / frequency controlled vocabularies.
--
-- WHY: api/encounters.php (close transaction) and api/medications.php resolve the
-- prescription's form/route/frequency text to catalog IDs via lookup_id(), which
-- matches on `name` and returns NULL when no row exists. On a fresh v2 install
-- these three catalogs were never seeded, so every saved prescription stored
-- NULL form_id/route_id/frequency_id -- silent data loss. The exact `name` values
-- below match the strings the Medication tab UI emits (assets/js/modals.js).
--
-- Idempotent: keyed on the UNIQUE `code` column.

INSERT IGNORE INTO dosage_form_catalog (code, name) VALUES
 ('TAB', 'Tablet'),
 ('CAP', 'Capsule'),
 ('INH', 'Inhaler'),
 ('INJ', 'Injection'),
 ('SYR', 'Syrup');

INSERT IGNORE INTO route_catalog (code, name) VALUES
 ('PO',  'Oral'),
 ('SC',  'Subcutaneous'),
 ('INH', 'Inhaled'),
 ('IM',  'Intramuscular'),
 ('IV',  'Intravenous');

INSERT IGNORE INTO frequency_catalog (code, name, times_per_day) VALUES
 ('OD',   'Once daily',        1),
 ('BD',   'Twice daily',       2),
 ('TDS',  'Three times daily', 3),
 ('NOCTE','At night',          1),
 ('MANE', 'Morning',           1),
 ('Q8H',  'Every 8 hours',     3),
 ('Q12H', 'Every 12 hours',    2),
 ('Q6H',  'Every 6 hours',     4),
 ('PRN',  'As needed (PRN)',   NULL),
 ('PRN2', 'PRN',               NULL);
