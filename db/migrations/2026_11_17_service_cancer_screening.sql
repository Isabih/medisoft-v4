-- Cancer Screening (Breast + Cervical) as a queue service, preferred id 21 (17 Nov 2026).
-- Tile: applications1x.php → care/worklist.php?service={id} → cancer/cancer-care.php
-- Id is resolved by name in app/models/cancer/CancerService.php (never hard-typed for routing).
-- Safe to run multiple times.

INSERT INTO services (id, service)
SELECT 21, 'CANCER SCREENING' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM services WHERE UPPER(TRIM(service)) = 'CANCER SCREENING')
  AND NOT EXISTS (SELECT 1 FROM services WHERE id = 21);
