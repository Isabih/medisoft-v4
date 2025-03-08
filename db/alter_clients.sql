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
UPDATE clients SET district = LEFT(CAST(sector AS CHAR), 2);

-- update District name with it's code
UPDATE clients SET section = 552;

UPDATE clients JOIN cells_client ON clients.cellule = cells_client.cell SET clients.cellule = cells_client.cell_id;

SELECT * FROM clients WHERE client_id = 7127;

-- remove underscoll national ID 
UPDATE clients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%';

UPDATE clients SET nida = famille WHERE clients.nida = 0 AND insurance = "MUSA";

UPDATE clients SET nida = '0' WHERE clients.nida = '';
-- 
UPDATE `clients` SET `insurance` = 'SAVE THE CHILDREN' WHERE insurance ='Save the Children';

ALTER TABLE clients
ADD COLUMN rhie_status INT NOT NULL DEFAULT 2 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';
