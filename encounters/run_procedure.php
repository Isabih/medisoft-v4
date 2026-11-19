<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Procedures Runner</title>
</head>

<body>

  <?php

  include __DIR__ . '/../link.php';

  try {
    $procedures = [
      "DROP PROCEDURE IF EXISTS GetClientUpidDataByUpid
    -- =========== encounter============
    
    ",

      "CREATE PROCEDURE GetClientUpidDataByUpid(IN input_upid VARCHAR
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
  END
  -- =========== End Encounter============
  ",
      "-- 1) =========== upid - client id============

DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatientForEncouter",
      "CREATE PROCEDURE GetClientIDAndUPIDForPatientForEncouter(IN entryType VARCHAR
(30),IN input_client_id INT)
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
  WHERE e.rhie_status = 3
    AND e.type = entryType
    AND e.client_id = input_client_id;
  END
-- =========== End upid - client id============",
      "-- 2) =========== upid - client id============

DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatientForObservation",
      "CREATE PROCEDURE GetClientIDAndUPIDForPatientForObservation(IN entryType VARCHAR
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
  END
-- =========== End upid - client id============",
      "-- 3) =========== Vital Sign============
DROP PROCEDURE IF EXISTS GetItemDetailsServiceVitalWithEncounters",
      "CREATE PROCEDURE GetItemDetailsServiceVitalWithEncounters(IN input_client_id INT, IN input_date DATE)
BEGIN

  -- If the client has a observationpaint encounter with rhie_status = 1 on or before input_date, exit procedure
  IF EXISTS (
      SELECT 1 FROM encounters 
      WHERE client_id = input_client_id 
        AND type = 'observationvital' 
        AND rhie_status = 1
        AND date <= input_date
  )THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Client has disqualifying observation';
  END IF;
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
        AND e.rhie_status = 3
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
      "-- 4) =========== Request plaint ==== 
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
    'P-0000' AS item_code, 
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
      AND rhie_status = 3 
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
      "-- 5) ===========Request Diagnostics============
DROP PROCEDURE IF EXISTS GetItemDetailsDiagnosticWithEncounters",
      "CREATE PROCEDURE GetItemDetailsDiagnosticWithEncounters(IN input_client_id INT, IN input_date DATE)
BEGIN
  DECLARE selected_encounter_id INT;
  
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
      enc.Diagnostics_encount_id
  INTO selected_encounter_id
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
    AND dc.date = input_date
  ORDER BY LENGTH(d.english) DESC
  LIMIT 1;

  -- Delete all other encounters for the client on that date except the selected one
  DELETE FROM encounters
  WHERE client_id = input_client_id
    AND date = input_date
    AND type = 'diagnostic'
    AND (selected_encounter_id IS NULL OR encount_id <> selected_encounter_id);

END
-- =========== End Diagnostics========",
      "-- 6) =========== Laboratoire============
DROP PROCEDURE IF EXISTS GetItemDetailsServiceLaboWithEncounters",
      "CREATE PROCEDURE GetItemDetailsServiceLaboWithEncounters(IN input_client_id INT, IN input_date DATE)
BEGIN
  DECLARE disqualifying_encounter INT;

  -- Check if the client has disqualifying encounters
  SELECT COUNT(*) INTO disqualifying_encounter
  FROM encounters 
  WHERE client_id = input_client_id 
    AND rhie_status = 1 
    AND type = 'observationlabo'
    AND date <= input_date;

  -- If a disqualifying encounter exists, raise an error
  IF disqualifying_encounter > 0 THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Client has disqualifying encounters';
  END IF;

  -- Fetch the required details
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
  LEFT JOIN encounters e 
    ON e.client_id = o.client_id 
    AND e.item_id = o.item
    AND e.rhie_status = 3
    AND o.date = e.date
  WHERE o.type = 'laboratoire' 
    AND o.client_id = input_client_id
    AND o.date = input_date
  GROUP BY 
      p.code,
      p.act,
      o.client_id,
      o.item,
      o.date,
      e.time;

END
-- =========== End Laboratoire========",
      "-- 7) =========== Medication============
DROP PROCEDURE IF EXISTS GetItemDetailsMedicationWithEncounters",
      "CREATE PROCEDURE GetItemDetailsMedicationWithEncounters(IN input_client_id INT, IN input_date DATE)
BEGIN
  -- Check if the client has disqualifying encounters
  IF EXISTS (
      SELECT 1 FROM encounters 
      WHERE client_id = input_client_id 
        AND rhie_status = 1 
        AND type = 'medication'
        AND date <= input_date
  ) THEN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Client has disqualifying encounters';
  END IF;

  -- Fetch required data
  SELECT
      p.code AS item_code,
      p.full_desc AS item_description,
      o.client_id,
      o.date AS item_date,
      o.status AS item_status,
      COALESCE(o.quantity, 0) AS item_quantity,
      COALESCE(po.posologie, '') AS item_posologie,
      COALESCE(po.duration, '') AS item_duration,
      e.item_id,
      e.time AS item_time,
      MAX(CASE WHEN e.type = 'medication' THEN e.encount_id END) AS medication_encount_id,
      MAX(e.upid) AS upid,
      COALESCE(u.fullname, 'Unknown') AS Practitioner
  FROM orders o
  INNER JOIN products p ON o.item = p.prod_id
  LEFT JOIN encounters e 
    ON e.client_id = o.client_id
    AND e.item_id = o.item
    AND e.rhie_status = 3
    AND o.date = e.date
  LEFT JOIN users u ON o.user = u.id
  LEFT JOIN posologie po 
    ON po.client_id = o.client_id
    AND po.prod_id = o.item
    AND po.date = o.date
  WHERE 
      o.type = 'med' 
      AND o.client_id = input_client_id 
      AND o.date = input_date 
  GROUP BY 
      p.code,
      p.full_desc,
      o.client_id,
      o.date,
      o.status,
      e.item_id,
      e.time,
      o.quantity,
      po.posologie,
      po.duration,
      u.fullname;

END
-- =========== End Medication========"

    ];
    foreach ($procedures as $sql) {
      $dbh->exec($sql);
    }

    echo "All stored procedures created successfully!";
  } catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
  }
  ?>
</body>

</html>