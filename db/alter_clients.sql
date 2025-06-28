-- Add nida column to clients table
ALTER TABLE clients
ADD COLUMN nida VARCHAR(30) NOT NULL DEFAULT '0' AFTER `cellule`;

-- Add num_affiliation column to clients table
ALTER TABLE `clients` 
ADD `num_affiliation` VARCHAR(30) NOT NULL DEFAULT '0' AFTER `insurance_code`;

-- Add tel column to clients table
ALTER TABLE `clients` 
ADD `tel` VARCHAR(20) NOT NULL AFTER `sex`;

-- Add tel column to clients table
ALTER TABLE `clients` 
ADD `online` INT  NULL AFTER `disability` DEFAULT '0';

-- transfert ID to nida
UPDATE `clients` SET `nida` = `famille` WHERE `clients`.`nida` = 0 AND `insurance` = "MUSA";

UPDATE `clients` SET `nida` = '0' WHERE `clients`.`nida` = ''; 


-- update District name with it's code
SELECT client_id, village, district, cellule FROM clients WHERE cellule = '';

UPDATE clients c JOIN cells_client v ON c.cellule = v.cell_id SET c.sector = v.cell_id;


UPDATE clients c JOIN villages v ON c.village = v.village SET c.cellule = v.cell_id WHERE c.cellule = '';
UPDATE patients c JOIN clients v ON c.client_id = v.client_id SET c.village = v.village WHERE c.cellule = 0 OR c.cellule = '' OR c.cellule IS NULL;


UPDATE clients c JOIN villages v ON c.village = v.village SET c.village = v.village_id;
SELECT village FROM `clients` WHERE village REGEXP '[^0-9]';
SELECT client_id,cellule,village FROM `clients` WHERE cellule REGEXP '[^0-9]';
--  Update village_id in clients table based on village name
UPDATE clients c JOIN villages v ON c.village = v.village SET c.village = v.village_id WHERE c.village REGEXP '[^0-9]';
--  Update village_id in patients table based on village name
UPDATE clients c JOIN villages v ON c.village = v.village_id SET c.cellule = v.cell_id WHERE c.cellule REGEXP '[^0-9]' OR c.cellule = '' OR c.cellule IS NOT NULL OR c.cellule = '0';

UPDATE patients c JOIN villages v ON c.village = v.village_id SET c.cellule = v.cell_id WHERE c.cellule REGEXP '[^0-9]' OR c.cellule = '' OR c.cellule IS NOT NULL OR c.cellule = 0;

UPDATE patients c JOIN cells_client v ON c.cellule = v.cell_id SET c.sector = v.sector_id WHERE c.sector REGEXP '[^0-9]' OR c.sector = '' OR c.sector IS NOT NULL OR c.sector = 0;

UPDATE clients c  SET c.village = 117302 WHERE c.village REGEXP '[^0-9]';
UPDATE `clients` SET `village` = '1110201' WHERE `clients`.`village` = '';

ALTER TABLE clients MODIFY COLUMN sector VARCHAR(50);
ALTER TABLE clients MODIFY COLUMN sector INTEGER;
117302

UPDATE clients 
SET sector = CASE 
    WHEN LENGTH(CAST(cellule AS CHAR)) = 4 THEN LEFT(CAST(cellule AS CHAR), 3)
    WHEN LENGTH(CAST(cellule AS CHAR)) = 5 THEN LEFT(CAST(cellule AS CHAR), 4)
    WHEN LENGTH(CAST(cellule AS CHAR)) = 6 THEN LEFT(CAST(cellule AS CHAR), 4)
END;

-- remove two last number
UPDATE clients 
SET cellule = LEFT(CAST(village AS CHAR), LENGTH(CAST(village AS CHAR)) - 2);

UPDATE clients 
SET cellule = CONCAT(CAST(sector AS CHAR), '01'),
    village = CONCAT(CAST(sector AS CHAR), '0101');



UPDATE clients 
SET cellule = CASE 
    WHEN LENGTH(CAST(village AS CHAR)) = 6 THEN LEFT(CAST(village AS CHAR), 4)
    WHEN LENGTH(CAST(village AS CHAR)) = 7 THEN LEFT(CAST(village AS CHAR), 5)
END;

UPDATE clients SET district = LEFT(CAST(sector AS CHAR), 2);
UPDATE patients SET district = LEFT(CAST(sector AS CHAR), 2);

-- update District name with it's code 
UPDATE clients SET section = 440;
UPDATE patients SET section = 440;
UPDATE patients SET status = 0;
UPDATE clients SET transfered = 0;

UPDATE clients JOIN cells_client ON clients.cellule = cells_client.cell SET clients.cellule = cells_client.cell_id;

SELECT * FROM clients WHERE client_id = 7127;

-- remove underscoll national ID 
UPDATE patients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%';

UPDATE clients SET nida = famille WHERE clients.nida = 0 AND insurance = "MUSA";

UPDATE clients SET nida = '0' WHERE clients.nida = '';
-- 
UPDATE `clients` SET `insurance` = 'SAVE THE CHILDREN' WHERE insurance ='Save the Children';

ALTER TABLE clients
ADD COLUMN rhie_status INT NOT NULL DEFAULT 2 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Transfer unique family IDs to nida in patients table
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

-- Transfer unique family IDs to nida in clients table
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
