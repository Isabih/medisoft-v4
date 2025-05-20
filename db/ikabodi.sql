
UPDATE patients SET district = LEFT(CAST(sector AS CHAR), 2);
UPDATE clients SET district = LEFT(CAST(sector AS CHAR), 2);

UPDATE patients SET section = (SELECT fosaid FROM address) WHERE section = 0;

UPDATE patients p JOIN (SELECT c.sector_id, MIN(c.cell_id) AS min_cell_id FROM cells_client c GROUP BY c.sector_id) AS cc ON cc.sector_id = p.sector SET p.cellule = cc.min_cell_id WHERE p.cellule = 0;


UPDATE patients p JOIN(SELECT v.cell_id, MIN(v.village_id) AS min_village_id FROM villages v GROUP BY v.cell_id) AS vv ON vv.cell_id = p.cellule SET p.village = vv.min_village_id WHERE p.village = 0;
-- remove underscoll national ID 
UPDATE patients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%';
UPDATE clients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%';

-- transfer national ID
UPDATE clients c
JOIN (
    SELECT famille
    FROM clients
    WHERE LENGTH(famille) = 16
    GROUP BY famille
    HAVING COUNT(*) = 1
      AND famille NOT IN (
          SELECT nida FROM clients WHERE LENGTH(nida) = 16
      )
) AS sub ON c.famille = sub.famille
SET c.nida = c.famille;

-- transfer national ID
UPDATE patients c
JOIN (
    SELECT famille
    FROM patients
    WHERE LENGTH(famille) = 16
    GROUP BY famille
    HAVING COUNT(*) = 1
      AND famille NOT IN (
          SELECT nida FROM patients WHERE LENGTH(nida) = 16
      )
) AS sub ON c.famille = sub.famille
SET c.nida = c.famille;

UPDATE patients p
JOIN (
    SELECT 
        ip.id AS insurance_patient_id,
        c.client_id,
        c.insurance AS client_insurance
    FROM clients c
    INNER JOIN insurances i ON c.insurance = i.insurance
    INNER JOIN insurance_patients ip ON i.id = ip.insu_id
    WHERE (
        c.insurance = 'MUSA' AND c.categorie = ip.categorie
    ) OR (
        c.insurance <> 'MUSA' AND c.categorie = ip.percentage
    )
) AS iip ON iip.client_id = p.client_id
SET p.insurance_id = iip.insurance_patient_id
WHERE p.insurance_id IS NOT NULL;

-- delete all patients with a created_at date of 2025-05-09 but created_at is timestamp

DELETE FROM patients WHERE DATE(created_at) = '2025-05-09';