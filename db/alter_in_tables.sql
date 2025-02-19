-- ================ orders =========================

-- Add rhie_status column to users table
ALTER TABLE orders
ADD COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Update rhie_status to 0 for all rows in orders table
UPDATE orders SET rhie_status = 2;

ALTER TABLE orders
ADD COLUMN discharge INT NOT NULL DEFAULT 0 ;

ALTER TABLE orders
ADD COLUMN online INT NOT NULL DEFAULT 0 ;

-- ======================= clients =========================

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


-- Add rhie_status column to users table
ALTER TABLE users
ADD COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Add rhie_status column to encounters table
ALTER TABLE encounters
ADD COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';


-- -- ======Script to add RHIE Status and default to ald data
-- ALTER TABLE `lab_results` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

-- -- ======Script to add RHIE Status and default to ald data
-- ALTER TABLE `evaluations` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

-- -- ======Script to add RHIE Status and default to ald data
-- ALTER TABLE `evaluations_red` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

-- -- ======Script to add RHIE Status and default to ald data
-- ALTER TABLE `evaluations_yellow` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

-- -- ======Script to add RHIE Status and default to ald data
-- ALTER TABLE `evaluations_old` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';


-- For `lab_results` table
IF NOT EXISTS (
    SELECT * 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'lab_results' AND COLUMN_NAME = 'online'
) THEN
    ALTER TABLE `lab_results` ADD COLUMN `rhie_status` INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';
ELSE
    ALTER TABLE `lab_results` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';
END IF;

-- For `evaluations` table
IF NOT EXISTS (
    SELECT * 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'evaluations' AND COLUMN_NAME = 'online'
) THEN
    ALTER TABLE `evaluations` ADD COLUMN `rhie_status` INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';
ELSE
    ALTER TABLE `evaluations` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';
END IF;

-- For `evaluations_red` table
IF NOT EXISTS (
    SELECT * 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'evaluations_red' AND COLUMN_NAME = 'online'
) THEN
    ALTER TABLE `evaluations_red` ADD COLUMN `rhie_status` INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';
ELSE
    ALTER TABLE `evaluations_red` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';
END IF;

-- For `evaluations_yellow` table
IF NOT EXISTS (
    SELECT * 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'evaluations_yellow' AND COLUMN_NAME = 'online'
) THEN
    ALTER TABLE `evaluations_yellow` ADD COLUMN `rhie_status` INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';
ELSE
    ALTER TABLE `evaluations_yellow` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';
END IF;

-- For `evaluations_old` table
IF NOT EXISTS (
    SELECT * 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_NAME = 'evaluations_old' AND COLUMN_NAME = 'online'
) THEN
    ALTER TABLE `evaluations_old` ADD COLUMN `rhie_status` INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';
ELSE
    ALTER TABLE `evaluations_old` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';
END IF;


-- Add rhie_status column to lab_results table
ALTER TABLE lab_results
MODIFY COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Add rhie_status column to diag_client table
ALTER TABLE diag_client
MODIFY COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Update rhie_status to 0 for all rows in users table
UPDATE users SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in lab_results table
UPDATE lab_results SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in diag_client table
UPDATE diag_client SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE encounters SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations_red SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations_yellow SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations_old SET rhie_status = 2;

-- Add code column to diags table
ALTER TABLE `diags` ADD `code` VARCHAR(30) NOT NULL DEFAULT 'NUM-00' AFTER `id`;

UPDATE clients SET famille = REPLACE(famille, '_', '') WHERE famille LIKE '%_%';

ALTER TABLE `acts` ADD `less_unit` FLOAT NOT NULL AFTER `act`, 
ADD `great_unit` FLOAT NOT NULL AFTER `less_unit`, 
ADD `unit_label` VARCHAR(30) NOT NULL DEFAULT '0.0-0.0 unit' AFTER `great_unit`;


-- update HC name with it's code

UPDATE `clients` SET `section` = '0028' WHERE `clients`.`section` = 'rubungo';
UPDATE `clients` SET `section` = '0028' WHERE `clients`.`section` = '';

-- update District name with it's code

UPDATE clients SET district = LEFT(CAST(sector AS CHAR), 2);
-- checking what's wrong with the patient with ID number
SELECT * FROM `clients` WHERE `nida` LIKE '1199970043114006';


UPDATE encounters SET rhie_status = 2 WHERE `type` LIKE 'medication';
UPDATE upids SET status = 2;

SELECT * FROM `encounters` WHERE `client_id` = 32 AND `date` = '2025-01-17';

UPDATE encounters SET rhie_status = 5 
UPDATE encounters SET rhie_status = 2, upid = '250213-0513-7594' WHERE `client_id` = 17322 AND `date` = '2025-02-12';
UPDATE encounters SET rhie_status = 2 WHERE type != 'encounter' AND  `client_id` = 17228

SELECT COUNT(*) AS encounter_count FROM encounters WHERE status = 1;

SELECT * FROM `encounters` WHERE `upid` LIKE '230206-0004-7555' ORDER BY `encounters`.`type` ASC


SELECT * FROM `upids` WHERE `upid` LIKE '%-0000-%';

-- Duplicate remove in upids
DELETE u1 FROM upids u1 JOIN upids u2 ON u1.upid = u2.upid AND u1.upid_id > u2.upid_id;


DELETE FROM encounters WHERE type = 'encounter';


DELETE FROM encounters WHERE item_id = 39 AND type NOT IN ('encountervital');

-- time the encounter uploaded
ALTER TABLE `encounters` ADD `rhie_uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `rhie_status`;


UPDATE encounters SET rhie_status = 1 WHERE item_id = 39 AND type NOT IN ('encountervital');

UPDATE encounters SET rhie_status = 2 WHERE type = 'medication';

-- update where encounters does not have upid
UPDATE encounters e JOIN upids u ON e.client_id = u.client_id SET e.upid = u.upid WHERE (e.upid IS NULL OR e.upid = '');

UPDATE upids u JOIN encounters e ON u.upid = e.upid SET u.client_id = e.client_id WHERE u.client_id = 0;

1.UPDATE clients SET nida = famille WHERE clients.nida = 0 AND insurance = "MUSA";

2.UPDATE clients SET nida = '0' WHERE clients.nida = '';

3.ALTER TABLE posologie add COLUMN duration INT DEFAULT 0;

4.ALTER TABLE acts add COLUMN code varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'NUM-00';


5.ALTER TABLE diags add COLUMN`code` varchar(30) CHARACTER SET utf8 COLLATE utf8_unicode_ci NOT NULL DEFAULT 'NUM-00';

SELECT COUNT(*) AS total FROM encounters WHERE client_id = 17380 AND type IN ('medication') AND rhie_status = 2

DELETE FROM clients
WHERE client_id NOT IN (
    SELECT client_id FROM (
        SELECT MIN(client_id) as id FROM clients GROUP BY client_id
    ) AS temp
);

SELECT client_id, COUNT(*) as count FROM clients GROUP BY client_id HAVING COUNT(*) > 1; 

UPDATE clients
SET date = CURDATE()
WHERE date LIKE '%-00';