
-- trasfert insurances name

INSERT INTO insurances (insurance)
SELECT DISTINCT insurance 
FROM clients
ON DUPLICATE KEY UPDATE insurance = VALUES(insurance);


-- ==============insurance_patients=============

-- trasfert MUSA categorie and department_aff

INSERT INTO insurance_patients (percentage, department_aff, insu_id)
SELECT DISTINCT c.categorie, department_aff, 1 
FROM clients c
WHERE c.insurance = 'MUSA'
ON DUPLICATE KEY UPDATE percentage = VALUES(percentage);

-- clean up

UPDATE clients
SET categorie = 3
WHERE insurance = 'MUSA' 
AND categorie REGEXP '^[A-Za-z]+$';

UPDATE clients
SET categorie = 0
WHERE insurance = 'INDIGENT';

UPDATE clients
SET categorie = 3
WHERE insurance = 'MUSA' AND categorie =0;

UPDATE clients
SET department_aff = 'Z'
WHERE insurance = 'MUSA' AND department_aff = '';

UPDATE clients 
SET categorie = 3 
WHERE insurance = 'MUSA' 
AND CHAR_LENGTH(categorie) > 4;

SELECT * FROM clients 
WHERE categorie REGEXP '^[A-Za-z]+$';


-- =======================patients table================

INSERT INTO patients (nida, insurance_code, insurance_id,beneficiary,chef,age,sex,tel,num_affiliation,serie,section,adherent,famille,created_at,district,sector,cellule,village,disability)
SELECT DISTINCT c.nida, insurance_code, 2 ,beneficiary,chef,age,sex,tel,num_affiliation,serie,section,adherent,famille,date,district,sector,cellule,village,0
FROM clients c
WHERE c.insurance = 'MUSA' AND categorie = 3 AND department_aff = 'Z'
ON DUPLICATE KEY UPDATE nida = VALUES(nida);


UPDATE clients
SET disability = 0
WHERE disability = '';


-- ========================clients TABLE=================

INSERT INTO clientts (patient_id,service_id,user_id)
SELECT DISTINCT patients ,1,1
FROM patients
ON DUPLICATE KEY UPDATE patient_id = VALUES(patient_id);