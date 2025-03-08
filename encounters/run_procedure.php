<?php

include '../link.php';

try {
  $procedures = [
    "DROP PROCEDURE IF EXISTS GetClientUpidDataByUpid
    -- =========== encounter============
    
    ",

    "CREATE PROCEDURE GetClientUpidDataByUpid(IN input_upid VARCHAR(50))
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
  -- CONCAT(c.beneficiary, ' ', c.chef) AS full_names
  FROM
    upids u
    INNER JOIN
    clients c ON u.client_id = c.client_id
    INNER JOIN
    districts_client d ON c.district = d.district_id
    INNER JOIN
    provinces p ON d.province_id = p.province_id
    INNER JOIN
    sectors_client s ON c.sector = s.sector_id AND d.district_id = s.district_id
    INNER JOIN
    cells_client ce ON s.sector_id = ce.sector_id AND c.cellule = ce.cell_id
  WHERE 
        u.upid = input_upid;
  END",
    "DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatientForEncouter",
    "CREATE PROCEDURE GetClientIDAndUPIDForPatientForEncouter(IN entryType VARCHAR
(30))
BEGIN
  SELECT
    DISTINCT e.client_id,
    e.upid,
    e.encount_id,
    e.date,
    e.time,
    c.beneficiary AS beneficiary
  FROM encounters e
    LEFT JOIN clients c ON e.client_id = c.client_id
  WHERE e.rhie_status = 2
    AND e.type = entryType;
  END
  -- =========== End Encounter============
  ",
    "-- 1) =========== upid - client id============

DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatientForEncouter",
    "CREATE PROCEDURE GetClientIDAndUPIDForPatientForEncouter(IN entryType VARCHAR
(30))
BEGIN
  SELECT
    DISTINCT e.client_id,
    e.upid,
    e.encount_id,
    e.date,
    e.time,
    c.beneficiary AS beneficiary
  FROM encounters e
    LEFT JOIN clients c ON e.client_id = c.client_id
  WHERE e.rhie_status = 2
    AND e.type = entryType;
  END


-- =========== End upid - client id============",
    "-- 1) =========== upid - client id============

DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatientForObservation",
    "CREATE PROCEDURE GetClientIDAndUPIDForPatientForObservation(IN entryType VARCHAR
(30))
BEGIN
  SELECT
    DISTINCT e.client_id,
    e.upid,
    e.encount_id,
    e.date,
    e.time
  FROM encounters e
  WHERE e.rhie_status = 1
    AND e.type = entryType;
  END


-- =========== End upid - client id============",
    "-- 2) =========== Vital Sign============
DROP PROCEDURE IF EXISTS GetItemDetailsServiceVitalWithEncounters",
    "CREATE PROCEDURE GetItemDetailsServiceVitalWithEncounters(IN input_client_id INT, IN input_date DATE)
BEGIN
    -- Fetch valid service vital records directly
    SELECT
        'V-0000' AS item_code,
        po.indicators AS item_description,
        eo.client_id,
        eo.indicator_id AS service_item_id,
        eo.value AS service_item_value,
        eo.comment AS service_item_comment,
        eo.date AS item_date,
        e.time AS item_time,
        e.encount_id AS service_encount_id,
        e.upid
    FROM evaluations_old eo
    INNER JOIN pcm_old po 
        ON eo.indicator_id = po.id
    INNER JOIN encounters e 
        ON e.client_id = eo.client_id 
        AND e.item_id = eo.indicator_id
        AND e.date = eo.date
        AND e.rhie_status = 2
        AND e.type = 'observationvital'
    WHERE eo.client_id = input_client_id
    AND eo.date = input_date  -- ✅ Select by client_id and date
    AND eo.indicator_id IN (7, 8, 37, 45, 38)  
    AND NOT EXISTS (  -- ✅ Skip encounters where rhie_status = 1
        SELECT 1 
        FROM encounters e2 
        WHERE e2.encount_id = e.encount_id 
        AND e2.rhie_status = 1
    )
    ORDER BY eo.date DESC, e.time DESC;
END
-- =========== End Vital Sign========",
    "-- 3) =========== Request plaint ==== 
DROP PROCEDURE IF EXISTS GetItemDetailsServicePlaintWithEncounters ",
    "CREATE PROCEDURE GetItemDetailsServicePlaintWithEncounters(IN input_client_id INT, IN input_date DATE) 
BEGIN 
  -- If the client has a observationpaint encounter with rhie_status = 1 on or before input_date, exit procedure
  IF EXISTS (
      SELECT 1 FROM encounters 
      WHERE client_id = input_client_id 
        AND type = 'observationpaint' 
        AND rhie_status = 1
        AND date <= input_date
  )THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Client has disqualifying encounters';
  END IF;
  
  --  THEN
  --   RETURN; -- Exit procedure immediately
  -- END IF;

  -- Fetch item details while excluding 'observationpaint' encounters with rhie_status = 1
  SELECT 
    'V-0000' AS item_code, 
    eo.comment AS item_description, 
    eo.client_id, 
    eo.indicator_id AS service_item_id, 
    eo.date AS item_date, 
    enc.time AS item_time, 
    enc.service_encount_id, 
    COALESCE(enc.upid, '') AS upid 
  FROM evaluations_old eo 
  LEFT JOIN ( 
    SELECT 
      client_id, 
      encount_id AS service_encount_id, 
      upid, 
      date, 
      time 
    FROM encounters 
    WHERE type = 'observationpaint' 
      AND item_id = 9 
      AND rhie_status = 2 
      AND client_id = input_client_id  -- Use parameter instead of binding in PHP
      AND date <= input_date  -- Ensure encounters are on or before input_date
      AND client_id NOT IN ( 
          SELECT client_id FROM encounters 
          WHERE type = 'observationpaint' 
            AND rhie_status = 1 
            AND date <= input_date
      ) -- Exclude clients with observationpaint rhie_status = 1 before input_date
    ORDER BY date DESC, time DESC 
    LIMIT 1 
  ) AS enc 
  ON enc.client_id = eo.client_id 
  WHERE eo.client_id = input_client_id  
    AND eo.date <= input_date  -- Ensure evaluations are on or before input_date
    AND LENGTH(eo.comment) > 5  -- Ensure at least 5 characters 
  ORDER BY LENGTH(eo.comment) DESC  -- Prefer longer comments 
  LIMIT 1;  -- Pick only the longest one

END  
-- =========== End plaint ========",
    "-- 4) ===========Request Diagnostics============
DROP PROCEDURE IF EXISTS GetItemDetailsDiagnosticWithEncounters",
    "CREATE PROCEDURE GetItemDetailsDiagnosticWithEncounters(IN input_client_id INT, IN input_date DATE)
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
      AND e.rhie_status = 2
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
  
END
-- =========== End Diagnostics========",
    "-- 5) =========== Laboratoire============
DROP PROCEDURE IF EXISTS GetItemDetailsServiceLaboWithEncounters",
    "CREATE PROCEDURE GetItemDetailsServiceLaboWithEncounters(IN input_client_id INT)
BEGIN
  -- Temporary table to hold results
  CREATE TEMPORARY TABLE
  IF NOT EXISTS temp_results
  (
        item_code VARCHAR
  (50),
        item_description TEXT,
        client_id INT,
        service_item_id INT,
        item_date DATE,
        item_time TIMESTAMP,
        service_encount_id VARCHAR
  (250),
        upid VARCHAR
  (30)
    );

-- Insert data into the temporary table
INSERT INTO temp_results
  (
  item_code,
  item_description,
  client_id,
  service_item_id,
  item_date ,
  item_time ,
  service_encount_id,
  upid
  )
SELECT
  p.code AS item_code,
  p.act AS item_description,
  o.client_id AS client_id,
  o.item AS service_item_id,
  o.date AS item_date,
  e.time AS item_time,
  MAX(CASE WHEN e.type = 'observationlabo' THEN e.encount_id END) AS service_encount_id,
  MAX(e.upid) AS upid
FROM orders o
  INNER JOIN acts p ON o.item = p.act_id
  LEFT JOIN encounters e ON e.client_id = o.client_id AND e.item_id = o.item
WHERE o.type = 'laboratoire' AND o.client_id = input_client_id AND e.rhie_status = 2 AND o.date = e.date
GROUP BY 
        p.code,
        p.act,
        o.client_id,
        o.item,
        o.date,
        e.time;

-- Select from the temporary table
SELECT *
FROM temp_results;

-- Drop the temporary table
DROP TEMPORARY TABLE temp_results;
END
-- =========== End Laboratoire========",
    "-- 6) =========== Lab_result============
DROP PROCEDURE IF EXISTS GetItemDetailsObservationWithEncounters",
    "CREATE PROCEDURE GetItemDetailsObservationWithEncounters(IN input_client_id INT)
BEGIN
  -- Temporary table to hold results
  CREATE TEMPORARY TABLE
  IF NOT EXISTS temp_results
  (
      item_code VARCHAR
  (50),
      item_description TEXT,
      client_id INT,
      item_date DATE,
      item_time TIMESTAMP,
      item_id INT,
      result_id VARCHAR
  (25),
      observ_result VARCHAR
  (250),
      observation_encount_id VARCHAR
  (250),
      service_encount_id VARCHAR
  (250),
      upid VARCHAR
  (30)
    );

-- Insert data into the temporary table
INSERT INTO temp_results
  (
  item_code,
  item_description,
  client_id,
  item_date,
  item_time ,
  item_id,
  result_id,
  observ_result,
  observation_encount_id,
  service_encount_id,
  upid
  )
SELECT
  p.code AS item_code,
  p.act AS item_description,
  o.client_id AS client_id,
  o.date AS item_date,
  o.exam_id AS item_id,
  o.pos_neg_result AS result_id,
  o.comment AS observ_result,
  e_observation.encount_id AS observation_encount_id,
  e_service.encount_id AS service_encount_id,
  e_service.upid AS upid
FROM lab_results o
  INNER JOIN acts p
  ON o.exam_id = p.act_id
  LEFT JOIN encounters e_observation
  ON  e_observation.item_id = o.exam_id AND e_observation.type = 'observationlabo'
  LEFT JOIN encounters e_service
  ON e_service.item_id = o.exam_id AND e_service.type = 'servicerequestlabo'
WHERE o.client_id = input_client_id AND o.date = e_service.date
GROUP BY 
      p.code,
      p.act,
      o.client_id,
      o.date,
      o.exam_id,
      o.pos_neg_result,
      o.comment,
      e_observation.encount_id,
      e_service.encount_id,
      e_service.upid;


SELECT *
FROM temp_results;
DROP TEMPORARY TABLE temp_results;
END
-- =========== End Lab_result=========",
    "-- 7) =========== Medication============
DROP PROCEDURE IF EXISTS GetItemDetailsMedicationWithEncounters",
    "CREATE PROCEDURE GetItemDetailsMedicationWithEncounters(IN input_client_id INT)
BEGIN
  -- Temporary table to hold results
  CREATE TEMPORARY TABLE
  IF NOT EXISTS temp_results
  (
        item_code VARCHAR
  (50),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        item_status VARCHAR
  (10),
        item_quantity INT,
        item_posologie VARCHAR
  (30),
        item_duration VARCHAR
  (30),
        item_id INT,
        item_time TIMESTAMP,
        medication_encount_id VARCHAR
  (250),
        upid VARCHAR
  (30),
        Practitioner VARCHAR
  (40)
    );

-- Insert data into the temporary table
INSERT INTO temp_results
  (
  item_code,
  item_description,
  client_id,
  item_date,
  item_status,
  item_quantity,
  item_posologie,
  item_duration,
  item_id ,
  item_time ,
  medication_encount_id,
  upid,
  Practitioner
  )
SELECT
  p.code AS item_code,
  p.full_desc AS item_description,
  o.client_id AS client_id,
  o.date AS item_date,
  o.status AS item_status,
  o.quantity AS item_quantity,
  po.posologie AS item_posologie,
  po.duration AS item_duration,
  e.item_id AS item_id,
  e.time AS item_time,
  MAX(CASE WHEN e.type = 'medication' THEN e.encount_id END) AS medication_encount_id,
  MAX(e.upid) AS upid,
  u.fullname AS Practitioner
FROM
  orders o
  INNER JOIN products p ON o.item = p.prod_id
  LEFT JOIN encounters e ON e.client_id = o.client_id
  LEFT JOIN users u ON o.user = u.id
  LEFT JOIN posologie po ON po.client_id = o.client_id
WHERE 
        o.type = 'med' AND e.rhie_status = 2 AND o.date = e.date AND o.item = e.item_id AND po.prod_id = e.item_id AND po.date = e.date
GROUP BY 
        p.code ,
        p.full_desc,
        o.client_id ,
        o.date,
        o.status,
        e.item_id,
        o.quantity,
        po.posologie,
        po.duration,
        e.time,u.fullname;

-- Select from the temporary table
SELECT *
FROM temp_results;

-- Drop the temporary table
DROP TEMPORARY TABLE temp_results;
END 
-- =========== End Medication========",
    "-- 8) =========== Consultation============
DROP PROCEDURE IF EXISTS GetItemDetailsConsultationWithEncounters",
    "CREATE PROCEDURE GetItemDetailsConsultationWithEncounters(IN input_client_id INT)
BEGIN
  -- Temporary table to hold results
  CREATE TEMPORARY TABLE
  IF NOT EXISTS temp_results
  (
      item_code VARCHAR
  (50),
      item_description TEXT,
      client_id INT,
      item_id VARCHAR
  (50),
      item_date DATE,
      item_time TIMESTAMP,
      consultation_encount_id VARCHAR
  (250),
      upid VARCHAR
  (30),
      Practitioner VARCHAR
  (40)
    );

-- Insert data into the temporary table
INSERT INTO temp_results
  (
  item_code,
  item_description,
  client_id,
  item_id,
  item_date,
  item_time ,
  consultation_encount_id,
  upid,
  Practitioner
  )
SELECT
  a.code AS item_code,
  a.act AS item_description,
  o.client_id AS client_id,
  o.item AS item_id,
  o.date AS item_date,
  e.time AS item_time,
  MAX(CASE WHEN e.type = 'consultation' THEN e.encount_id END) AS consultation_encount_id,
  MAX(e.upid) AS upid,
  u.fullname AS Practitioner
FROM
  orders o
  INNER JOIN acts a ON o.item = a.act_id
  LEFT JOIN encounters e ON e.client_id = o.client_id
  LEFT JOIN users u ON o.user = u.id
WHERE 
      o.type = 'consultation' AND e.rhie_status = 2 AND o.date = e.date
GROUP BY 
      a.code,
      a.act,
      o.client_id,
      o.item,
      o.date,
      e.time,
      u.fullname,
      e.rhie_status;

SELECT *
FROM temp_results;

DROP TEMPORARY TABLE temp_results;
END 
-- =========== End Consultation========"

  ];
  foreach ($procedures as $sql) {
    $dbh->exec($sql);
  }

  echo "All stored procedures created successfully!";
} catch (PDOException $e) {
  echo "Error: " . $e->getMessage();
}
