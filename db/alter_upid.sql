-- Duplicate remove in upids

DELETE u1 FROM upids u1 JOIN upids u2 ON u1.document_number = u2.document_number AND u1.upid_id > u2.upid_id;
SELECT * FROM upids u1 JOIN upids u2 ON u1.document_number = u2.document_number AND u1.upid_id > u2.upid_id;
SELECT * FROM patients u1 JOIN patients u2 ON u1.nida = u2.nida AND u1.patient_id > u2.patient_id;

UPDATE upids u JOIN encounters e ON u.upid = e.upid SET u.client_id = e.client_id WHERE u.client_id = 0;

DELETE FROM upids WHERE client_id = 0;

SELECT * FROM `upids` WHERE `upid` LIKE '%-0000-%';

SELECT * FROM `upids` WHERE `upid` = '250308-0022-6210';

SELECT COUNT(*) AS count_active FROM upids WHERE status = 1;

SELECT DISTINCT client_id FROM `upids` ORDER BY `upids`.`client_id` ASC

SELECT DISTINCT u.upid FROM upids u
JOIN orders o ON u.client_id = o.client_id
WHERE u.status IN (0, 1, 3) ORDER BY u.upid ASC;


UPDATE upids u JOIN clients c ON u.document_number = c.nida SET u.client_id = c.client_id WHERE u.client_id = 0 AND u.document_number IS NOT NULL AND u.document_number <> '0';

SELECT * FROM `upids` WHERE `client_id` = 0

SELECT * FROM `upids` WHERE `rhie_status` = 4;

SELECT * FROM `upids` WHERE `document_type` LIKE 'TEMPID' AND `client_id` = 0;

SELECT e.client_id,e.upid FROM encounters e WHERE EXISTS (SELECT 1 FROM upids u WHERE u.client_id = e.client_id) AND e.rhie_status = 3;

-- This query will select all encounters that have a matching client_id in the upids table
-- It will return the client_id and upid columns from the encounters table
SELECT e.client_id,e.upid FROM encounters e WHERE EXISTS (SELECT 1 FROM upids u WHERE u.client_id = e.client_id);

-- i need query to select only client_id that have an empty upid in encounters that have a matching client_id in the upids table and where the upid is not null or empty into the encounters table
-- It will return the client_id and upid columns from the encounters table and the upid from the upids table
SELECT e.client_id, e.upid, u.upid AS upid_upids FROM encounters e JOIN upids u ON e.client_id = u.client_id WHERE e.upid ='' AND u.upid IS NOT NULL AND u.upid != '';

-- can you update the select client_id from encounters with the upid found in the upids table
UPDATE encounters e JOIN upids u ON e.client_id = u.client_id SET e.upid = u.upid WHERE e.upid = '' AND u.upid IS NOT NULL AND u.upid != '';





-- Assuming you want to update the first matching upid from upids
-- Optional: Only update where the upid is currently NULL in encounters
UPDATE encounters e SET e.upid = (SELECT u.upid FROM upids u WHERE u.client_id = e.client_id AND u.upid IS NOT NULL LIMIT 1) 
WHERE e.upid IS NULL AND EXISTS ( SELECT 1 FROM upids u WHERE u.client_id = e.client_id AND u.upid != e.upid );
 

SELECT client_id, document_number, upid_id, document_type FROM upids WHERE upid = '' AND document_number IS NOT NULL AND document_number NOT LIKE 'TP%';

SELECT u.client_id, u.status AS upids_status, u.upid AS upids_upid, e.rhie_status AS encounters_rhie_status, e.upid AS encounters_upid, u.created_at AS upid_date,e.date AS encounter_date FROM upids u JOIN encounters e ON u.client_id = e.client_id;

-- This query will select all upids that have duplicates based on document_number, upid, and client_id
-- It will return the upid_id, upid, document_type, document_number, client_id, status, created_at, and updated_at columns

SELECT upid_id, upid, document_type, document_number, client_id, status, created_at, updated_at FROM upids WHERE (document_number, upid, client_id) IN ( SELECT document_number, upid, client_id FROM upids GROUP BY document_number, upid, client_id HAVING COUNT(*) > 1 ) ORDER BY `upids`.`upid` ASC;

-- This query will delete all but the first occurrence of each duplicate based on document_number, upid, and client_id
-- It will keep the one with the minimum upid_id for each group of duplicates
DELETE u1 FROM upids u1 JOIN ( SELECT MIN(upid_id) AS min_upid_id, document_number, upid, client_id FROM upids GROUP BY document_number, upid, client_id ) u2 ON u1.document_number = u2.document_number AND u1.upid = u2.upid AND u1.client_id = u2.client_id AND u1.upid_id != u2.min_upid_id;