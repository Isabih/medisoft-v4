-- =========== encounter============

DELIMITER $$
DROP PROCEDURE IF EXISTS GetClientUpidDataByUpidPatients$$

CREATE PROCEDURE GetClientUpidDataByUpidPatients(IN input_upid VARCHAR
(50))
BEGIN
  SELECT
    u.upid AS UPID,
    c.age AS birthdate,
    TIMESTAMPDIFF(YEAR, c.age, CURDATE()) AS age,
    c.sex AS gender,
    c.tel AS phone,
    'Rwanda' AS country,
    p.province AS state,
    p.province_id AS state_id,
    d.district AS district,
    s.sector AS sector,
    ce.cell AS cell,
    CONCAT(d.district, ', ', s.sector, ', ', ce.cell) AS line,
    u.document_number AS nid,
    c.beneficiary AS full_names
  FROM
    upid_patients u
    INNER JOIN
    patients c ON u.client_id = c.client_id
    INNER JOIN
    districts_client d ON c.district = d.district_id
    INNER JOIN
    provinces p ON d.province_id = p.province_id
    INNER JOIN
    sectors_client s ON c.sector = s.sector_id AND d.district_id = s.district_id
    INNER JOIN
    cells_client ce ON s.sector_id = ce.sector_id AND c.cellule = ce.cell_id
  WHERE u.upid = input_upid;
  END$$

DELIMITER ;

-- =========== End Encounter============

-- 1) =========== upid - client id============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatientFromEncouterPatients$$

CREATE PROCEDURE GetClientIDAndUPIDForPatientFromEncouterPatients(IN entryType VARCHAR
(30),IN input_client_id INT)
BEGIN
  SELECT
    DISTINCT e.client_id,
    e.upid,
    e.encount_id,
    e.date,
    e.time,
    c.beneficiary AS beneficiary
  FROM encounter_patients e
    LEFT JOIN patients c ON e.client_id = c.client_id
  WHERE e.rhie_status = 3
    AND e.type = entryType
    AND e.client_id = input_client_id;
  END$$

DELIMITER ;

-- =========== End upid - client id============

-- 2) =========== upid - client id============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatientForObservation$$

CREATE PROCEDURE GetClientIDAndUPIDForPatientForObservation(IN entryType VARCHAR
(30),IN input_client_id INT)
BEGIN
  SELECT
    DISTINCT e.client_id,
    e.upid,
    e.encount_id,
    e.date,
    e.time
  FROM encounters e
  WHERE e.rhie_status = 1
    AND e.type = entryType
    AND e.client_id = input_client_id;
  END$$

DELIMITER
;

-- =========== End upid - client id============