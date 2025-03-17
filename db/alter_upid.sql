-- Duplicate remove in upids

DELETE u1 FROM upids u1 JOIN upids u2 ON u1.document_number = u2.document_number AND u1.upid_id > u2.upid_id;
SELECT * FROM upids u1 JOIN upids u2 ON u1.document_number = u2.document_number AND u1.upid_id > u2.upid_id;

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


-- Assuming you want to update the first matching upid from upids
-- Optional: Only update where the upid is currently NULL in encounters
UPDATE encounters e SET e.upid = (SELECT u.upid FROM upids u WHERE u.client_id = e.client_id AND u.upid IS NOT NULL LIMIT 1) 
WHERE e.upid IS NULL AND EXISTS ( SELECT 1 FROM upids u WHERE u.client_id = e.client_id AND u.upid != e.upid );
 

SELECT client_id, document_number, upid_id, document_type FROM upids WHERE upid = '' AND document_number IS NOT NULL AND document_number NOT LIKE 'TP%';

SELECT u.client_id, u.status AS upids_status, u.upid AS upids_upid, e.rhie_status AS encounters_rhie_status, e.upid AS encounters_upid, u.created_at AS upid_date,e.date AS encounter_date FROM upids u JOIN encounters e ON u.client_id = e.client_id;