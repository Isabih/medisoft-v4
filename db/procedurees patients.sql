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

-- 5) ===========Request Diagnostics============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetItemDetailsDiagnosticWithEncounters$$

CREATE PROCEDURE GetItemDetailsDiagnosticWithEncounters(IN input_client_id INT, IN input_date DATE)
BEGIN
  -- Skip client_id if they have any encounter with rhie_status = 1 on or before the given date
  IF EXISTS (
      SELECT 1 FROM encounters 
      WHERE client_id = input_client_id 
        AND rhie_status = 1 
        AND type = 'diagnostic'
        AND date <= input_date
  ) THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Client has disqualifying encounters';
  END IF;

  -- Fetch the longest item description for eligible client_id on the given date
  SELECT 
      d.code AS item_code,
      d.english AS item_description,
      dc.client_id,
      dc.diag_id AS service_item_id,
      dc.user AS Practitioner,
      dc.date AS item_date,
      e.time AS item_time,
      enc.Diagnostics_encount_id,
      COALESCE(enc.upid, '') AS upid
  FROM diag_client dc
  INNER JOIN diags d 
      ON dc.diag_id = d.id
  LEFT JOIN encounters e
      ON e.client_id = dc.client_id
      AND e.date = dc.date
      AND e.item_id = dc.diag_id
      AND e.rhie_status = 3
  LEFT JOIN (
      SELECT 
          client_id,
          encount_id AS Diagnostics_encount_id,
          upid
      FROM encounters
      WHERE type = 'diagnostic'
          AND rhie_status <> 1  -- Exclude rhie_status = 1
          AND client_id = input_client_id
          AND date <= input_date  -- Consider only encounters on or before input_date
      ORDER BY date DESC, time DESC
      LIMIT 1
  ) AS enc
      ON enc.client_id = dc.client_id
  WHERE dc.client_id = input_client_id
    AND dc.date = input_date  -- Filter by input date
  ORDER BY LENGTH(d.english) DESC  -- Get the longest description
  LIMIT 1;
  
END$$

DELIMITER ;

-- =========== End Diagnostics========