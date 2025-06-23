-- update indegent clients on categorie by 0
UPDATE `clients` SET `categorie` = '0' WHERE `clients`.`insurance` = 'INDIGENT';


-- update clients with insurance PRIVE to have categorie 100
UPDATE `clients` SET `categorie` = '100' WHERE `clients`.`insurance` = 'PRIVE';

-- update clients with insurance MUSA who have cat other than 1,2,3 to have categorie 2
UPDATE `clients` 
SET `categorie` = '2'
WHERE `clients`.`insurance` = 'MUSA'
AND `clients`.`categorie` NOT IN ('1', '2', '3');

UPDATE `clients` SET `nida` = '0' 
WHERE `clients`.`nida` IS NULL OR `clients`.`nida` = '' OR `clients`.`nida` = '-';

-- how many clients are in the view clients_with_insurance_mapping?
SELECT COUNT(*) AS total_clients
FROM clients_with_insurance_mapping;

-- how many duplicates are in the view clients_with_insurance_mapping?

SELECT COUNT(*) AS total_duplicates
FROM (
  SELECT client_id, COUNT(*) AS count
  FROM clients_with_insurance_mapping
  GROUP BY client_id HAVING count > 1
) AS duplicates;


UPDATE clients
SET cellule = CONCAT(sector, '01')
WHERE cellule IS NULL OR cellule = '' OR cellule
NOT REGEXP '^[0-9]+$';


UPDATE clients
SET village = CONCAT(cellule, '01')
WHERE village IS NULL OR village = '' OR village
NOT REGEXP '^[0-9]+$';




ALTER TABLE clients ADD COLUMN transfered TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE patients ADD COLUMN client_id INT(11) NOT NULL DEFAULT 0;

INSERT INTO patients (
    patient_id, district, section, sector, cellule, village, nida, famille, 
    insurance_code, insurance_id, department_aff, beneficiary, chef, age, sex, tel, 
    num_affiliation, serie, adherent, disability, prisoner, created_at, updated_at
)
SELECT 
    c.client_id AS patient_id,
    CAST(NULLIF(c.district, '') AS UNSIGNED) AS district,
    CAST(NULLIF(c.section, '') AS UNSIGNED) AS section,
    c.sector,
    CAST(NULLIF(c.cellule, '') AS UNSIGNED) AS cellule,
    COALESCE(CAST(NULLIF(c.village, '') AS UNSIGNED), CAST(NULLIF(c.cellule, '') AS UNSIGNED) * 100 + 1) AS village,
    c.nida,
    c.famille,
    c.insurance_code,
    ip.id AS insurance_id,
    c.department_aff,
    c.beneficiary,
    c.chef,
    DATE_FORMAT(c.age, '%Y-%m-%d') AS age,
    CASE 
        WHEN c.sex = 'M' THEN 1 ELSE 2
    END AS sex,
    c.tel,
    c.num_affiliation,
    c.serie,
    c.adherent,
    CASE WHEN NULLIF(c.disability, '') IS NOT NULL THEN 1 ELSE 0 END AS disability,
    CASE WHEN NULLIF(c.prisoner, '') IS NOT NULL THEN 1 ELSE 0 END AS prisoner,
    c.time AS created_at,
    c.time AS updated_at
FROM clients c
LEFT JOIN insurances i ON c.insurance = i.insurance
LEFT JOIN insurance_patients ip ON i.id = ip.insu_id AND c.categorie = ip.categorie
WHERE LENGTH(c.nida) = 16 AND c.transfered = 0 
AND NOT EXISTS (
    SELECT 1 FROM patients p WHERE p.nida = c.nida
);

UPDATE clients SET transfered = 1 WHERE LENGTH(nida) = 16 AND transfered = 0;




-- Insert unique patients and map insurance properly
INSERT INTO patients (
    patient_id, district, section, sector, cellule, village, nida, 
    famille, insurance_code, insurance_id, department_aff, beneficiary, 
    chef, age, sex, tel, num_affiliation, serie, adherent, 
    disability, prisoner, created_at, updated_at
)
SELECT 
    c.client_id AS patient_id,
    COALESCE(NULLIF(c.district, ''), '0') AS district, 
    COALESCE(NULLIF(c.section, ''), '0') AS section,
    c.sector,
    COALESCE(NULLIF(c.cellule, ''), '0') AS cellule,
    COALESCE(NULLIF(c.village, ''), '0') AS village,
    c.nida,
    c.famille,
    c.insurance_code,
    ip.insu_id AS insurance_id, -- Get correct insurance ID
    c.department_aff,
    c.beneficiary,
    c.chef,
    DATE_FORMAT(c.age, '%Y-%m-%d') AS age, -- Convert age to string
    CASE 
        WHEN c.sex = 'M' THEN 1 ELSE 2
    END AS sex,
    c.tel,
    c.num_affiliation,
    c.serie,
    c.adherent,
    CASE WHEN c.disability = 'yes' THEN 1 ELSE 0 END AS disability,
    CASE WHEN c.prisoner = 'yes' THEN 1 ELSE 0 END AS prisoner,
    c.date AS created_at,
    c.time AS updated_at
FROM clients c
LEFT JOIN insurances i ON c.insurance = i.insurance
LEFT JOIN insurance_patients ip 
    ON ip.categorie = c.categorie 
    AND ip.insu_id = i.id -- Ensure correct mapping
WHERE LENGTH(c.nida) = 16  -- Ensure NIDA is exactly 16 characters
AND c.transfered = 0  -- Only process records where transfered = 0
AND NOT EXISTS (SELECT 1 FROM patients p WHERE p.nida = c.nida);

UPDATE clients 
SET transfered = 1 
WHERE transfered = 0 
AND LENGTH(nida) = 16 
AND NOT EXISTS (SELECT 1 FROM patients p WHERE p.nida = clients.nida);

-- transfert data from encounters table to encounter_patients
INSERT INTO encounter_patients (
    encount_id, type, upid, client_id, item_id, date, time, rhie_status, rhie_uploaded_at, patient_id
)
SELECT 
    encount_id, type, upid, client_id, item_id, date, time, rhie_status, rhie_uploaded_at, 0 AS patient_id
FROM encounters WHERE rhie_status=1 AND upid !='' AND upid IS NOT NULL;

UPDATE encounters
SET rhie_status = 9
WHERE encount_id IN (SELECT encount_id FROM encounter_patients WHERE rhie_status=1);