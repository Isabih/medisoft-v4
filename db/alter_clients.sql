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
SELECT client_id, village, district FROM clients LIMIT 10;

UPDATE clients c JOIN villages v ON c.village = v.village SET c.village = v.village_id;

UPDATE `clients` SET `village` = '1110201' WHERE `clients`.`village` = '';

ALTER TABLE clients MODIFY COLUMN sector VARCHAR(50);
ALTER TABLE clients MODIFY COLUMN sector INTEGER;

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

-- update District name with it's code 
UPDATE clients SET section = 440;
UPDATE patients SET section = 552;
UPDATE patients SET status = 0;
UPDATE clients SET transfered = 0;
UPDATE posologie SET transfered = 0;
UPDATE receipts SET deleted = 1,deleted_at = now() WHERE order_id = 2;

UPDATE clients JOIN cells_client ON clients.cellule = cells_client.cell SET clients.cellule = cells_client.cell_id;

SELECT * FROM clients WHERE client_id = 7127;

-- remove underscoll national ID 
UPDATE patients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%';
UPDATE clients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%';

UPDATE clients SET nida = famille WHERE clients.nida = 0 AND insurance = "MUSA";
UPDATE clients SET nida = famille WHERE insurance = "MUSA";

UPDATE clients SET nida = '0' WHERE clients.nida = '';
UPDATE clients SET nida = '0' WHERE insurance = "MUSA";
-- 
UPDATE `clients` SET `insurance` = 'SAVE THE CHILDREN' WHERE insurance ='Save the Children';

ALTER TABLE clients
ADD COLUMN rhie_status INT NOT NULL DEFAULT 2 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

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
