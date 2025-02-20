
CREATE TABLE encounters0229 LIKE encounters;

TRUNCATE TABLE `gihogwe`.`encounters`

DELETE FROM encounters WHERE type = 'encounter';


DELETE FROM encounters WHERE item_id = 39 AND type NOT IN ('encountervital');

-- time the encounter uploaded
ALTER TABLE `encounters` ADD `rhie_uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `rhie_status`;

UPDATE encounters SET rhie_status = 1 WHERE item_id = 39 AND type NOT IN ('encountervital');

-- update where encounters does not have upid
UPDATE encounters e JOIN upids u ON e.client_id = u.client_id SET e.upid = u.upid WHERE (e.upid IS NULL OR e.upid = '');

DELETE FROM encounters WHERE upid = '';