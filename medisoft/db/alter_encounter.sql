
CREATE TABLE encounters0229 LIKE encounters;

TRUNCATE TABLE `gihogwenew`.`encounters`

DELETE FROM encounters WHERE type = 'encounter';


DELETE FROM encounters WHERE item_id = 39 AND type NOT IN ('encountervital');

-- time the encounter uploaded
ALTER TABLE `encounters` ADD `rhie_uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP 
AFTER `rhie_status`;

UPDATE encounters SET rhie_status = 1 WHERE item_id = 39 AND type NOT IN ('encountervital');

UPDATE encounters SET rhie_status = 1 WHERE item_id = 39 AND type ='encountervital';

UPDATE encounters SET rhie_status = 2 WHERE type ='observationlabo' AND rhie_status = 3;
UPDATE encounters SET rhie_status = 2 WHERE type ='medication' AND rhie_status = 3;
UPDATE encounters SET rhie_status = 2 WHERE type ='observationvital' AND rhie_status = 3;
UPDATE encounters SET rhie_status = 2 WHERE type ='observationpaint' AND rhie_status = 3;
UPDATE encounters SET rhie_status = 2 WHERE type ='diagnostic' AND rhie_status = 3;
UPDATE encounters SET rhie_status = 2 WHERE type ='encountervital' AND rhie_status = 3;

UPDATE encounters SET rhie_status = 2 WHERE type ='encountermed';

UPDATE encounters SET rhie_status = 2 WHERE rhie_status = 3;

UPDATE posologie SET transfered = 0;
UPDATE encounters SET rhie_status = 2;
UPDATE encounter_main SET rhie_status = 2;
UPDATE encounter_patients SET rhie_status = 2;

UPDATE patients SET rhie_status = 0;
UPDATE orders SET rhie_status = 0;

UPDATE encounters SET rhie_status = 2, upid = '250307-0025-2250' WHERE type = 12881;

-- update where encounters does not have upid 
UPDATE encounters e JOIN upids u
ON e.client_id = u.client_id
SET e.upid = u.upid WHERE
(e.upid IS NULL OR e.upid = '');

DELETE FROM encounters WHERE upid = '';

DELETE FROM encounters WHERE client_id NOT IN (12712, 10814, 4248);

SELECT COUNT(*) AS encounter_count
FROM encounters
WHERE rhie_status = 1;

SELECT *
FROM encounters
WHERE rhie_status = 2 AND type ='medication';

SELECT * FROM encounters WHERE rhie_status = 2;


SELECT * FROM encounters WHERE type = 'observationpaint' 
AND (upid, client_id, date) IN ( SELECT upid, client_id, date FROM encounters 
WHERE type = 'observationpaint' GROUP BY upid, client_id, date HAVING COUNT(*) > 1 );

DELETE e1 FROM encounters212 e1 JOIN ( SELECT upid, client_id, date FROM encounters212 
WHERE type = 'observationpaint' GROUP BY upid, client_id, date HAVING COUNT(*) > 1 ) e2 
ON e1.upid = e2.upid AND e1.client_id = e2.client_id AND e1.date = e2.date 
WHERE e1.type = 'observationpaint';

