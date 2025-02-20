-- Duplicate remove in upids

DELETE u1 FROM upids u1 JOIN upids u2 ON u1.upid = u2.upid AND u1.upid_id > u2.upid_id;

UPDATE upids u JOIN encounters e ON u.upid = e.upid SET u.client_id = e.client_id WHERE u.client_id = 0;

DELETE FROM upids WHERE client_id = 0;

SELECT * FROM `upids` WHERE `upid` LIKE '%-0000-%';

SELECT COUNT(*) AS count_active FROM upids WHERE status = 1;

