

UPDATE clients
SET cellule = CONCAT(sector, '01')
WHERE cellule IS NULL OR cellule = '' OR cellule
NOT REGEXP '^[0-9]+$';


UPDATE clients
SET village = CONCAT(cellule, '01')
WHERE village IS NULL OR village = '' OR village
NOT REGEXP '^[0-9]+$';




ALTER TABLE clients ADD COLUMN transfered TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE clients ADD COLUMN transfered TINYINT(1) NOT NULL DEFAULT 0;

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
