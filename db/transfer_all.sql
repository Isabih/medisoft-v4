SELECT DISTINCT insurance,categorie FROM `clients` WHERE 1;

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