-- =========== upid - client id============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetClientIDAndUPIDForPatient$$

CREATE PROCEDURE GetClientIDAndUPIDForPatient(IN entryType VARCHAR(30))
BEGIN
    SELECT 
        DISTINCT e.client_id,
        e.upid,
        e.encount_id,
        c.beneficiary AS beneficiary
    FROM 
        encounters e
    LEFT JOIN 
        clients c ON e.client_id = c.client_id
    WHERE 
        e.rhie_status = 2 
        AND e.type = entryType;
END$$

DELIMITER ;

-- =========== End upid - client id============

-- =========== encounter============

DELIMITER $$
DROP PROCEDURE IF EXISTS GetClientUpidDataByUpid$$

CREATE PROCEDURE GetClientUpidDataByUpid(IN input_upid VARCHAR(50))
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
END$$

DELIMITER ;

-- =========== End Encounter============
-- =========== encounter============
DELIMITER $$ 
DROP PROCEDURE IF EXISTS GetEncounterDetailsID$$

CREATE PROCEDURE `GetEncounterDetailsID` (IN input_client_id INT) BEGIN 
-- Retrieve encounters where type = 'encounter' and rhie_status = 2
SELECT e1.encount_id AS encounter_encount_id,
  e1.date AS encounter_date,
  e1.upid AS encounter_upid,
  e1.client_id AS encounter_client_id
FROM encounters e1
  LEFT JOIN upids u ON e1.client_id = u.client_id
    WHERE e1.type = 'encounter'
  AND e1.rhie_status = 2 AND u.status = 2 AND e1.client_id = input_client_id;
END $$ 
DELIMITER ;
-- =========== END encounter=========

-- =========== Vital Sign============

DELIMITER $$

DROP PROCEDURE IF EXISTS GetItemDetailsServiceVitalWithEncounters$$

CREATE PROCEDURE GetItemDetailsServiceVitalWithEncounters(IN input_client_id INT)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        service_item_id INT,
        item_date DATE,
        service_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (
        item_code, 
        item_description, 
        client_id, 
        service_item_id, 
        item_date ,
        service_encount_id, 
        upid
    )
    SELECT 
        'V-0000' AS item_code,
        po.indicators AS item_description,
        eo.client_id AS client_id,
        eo.indicator_id AS service_item_id,
        eo.date AS item_date,
        MAX(CASE WHEN e.type = 'requestvital' THEN e.encount_id END) AS service_encount_id,
        MAX(e.upid) AS upid
    FROM 
        evaluations_old eo
    INNER JOIN 
        pcm_old po
    ON 
        eo.indicator_id = po.id
    LEFT JOIN 
        encounters e
    ON 
        e.client_id = eo.client_id  AND e.item_id = eo.indicator_id
    WHERE 
        eo.client_id = input_client_id  AND e.rhie_status = 2
    GROUP BY  
        po.id;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;

-- =========== End Vital Sign========
-- =========== Medication============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetItemDetailsMedicationWithEncounters$$

CREATE PROCEDURE GetItemDetailsMedicationWithEncounters(IN input_client_id INT)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        medication_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30),
        Practitioner VARCHAR(40)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (
        item_code,
        item_description,
        client_id,
        item_date,
        medication_encount_id,
        encounter_encount_id,
        upid,
        Practitioner
    )
    SELECT 
        p.code AS item_code,
        p.full_desc AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(
            CASE
                WHEN e.type = 'medication' THEN e.encount_id
            END
        ) AS medication_encount_id,
        MAX(
            CASE
                WHEN e.type = 'encounter' THEN e.encount_id
            END
        ) AS encounter_encount_id,
        MAX(e.upid) AS upid,
        u.fullname AS Practitioner
    FROM 
        orders o
        INNER JOIN products p ON o.item = p.prod_id
        LEFT JOIN encounters e ON e.client_id = o.client_id
        LEFT JOIN users u ON o.user = u.id
    WHERE 
        o.type = 'med'
        AND e.rhie_status = 2
    GROUP BY 
        p.code,
        p.full_desc,
        o.client_id,
        o.date,
        o.rhie_status,
        u.fullname;

    -- Select from the temporary table
    SELECT *
    FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END $$

DELIMITER ;


-- =========== End Medication========
-- =========== Laboratoire============

DELIMITER $$

DROP PROCEDURE IF EXISTS GetItemDetailsServiceLaboWithEncounters$$

CREATE PROCEDURE GetItemDetailsServiceLaboWithEncounters(IN input_client_id INT)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        service_item_id INT,
        item_date DATE,
        service_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (
        item_code, 
        item_description, 
        client_id, 
        service_item_id, 
        item_date ,
        service_encount_id, 
        upid
    )
    SELECT 
        p.code AS item_code,
        p.act AS item_description,
        o.client_id AS client_id,
        o.item AS service_item_id,
        o.date AS item_date,
        MAX(CASE WHEN e.type = 'servicerequestlabo' THEN e.encount_id END) AS service_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
    INNER JOIN 
        acts p
    ON 
        o.item = p.act_id
    LEFT JOIN 
        encounters e
    ON 
        e.client_id = o.client_id  AND e.item_id = o.item
    WHERE 
        o.type = 'laboratoire' AND o.client_id = input_client_id  AND e.rhie_status = 2
    GROUP BY  
        p.act, o.rhie_status;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;

-- =========== End Laboratoire========
-- =========== Lab_result============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetItemDetailsObservationWithEncounters$$

CREATE PROCEDURE GetItemDetailsObservationWithEncounters(IN input_client_id INT)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        item_id INT,
        observation_encount_id VARCHAR(250),
        service_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (
        item_code, 
        item_description, 
        client_id, 
        item_date,
        item_id,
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
        e_observation.encount_id AS observation_encount_id,
        e_service.encount_id AS service_encount_id,
        e_service.upid AS upid
    FROM 
        lab_results o
    INNER JOIN 
        acts p
    ON 
        o.exam_id = p.act_id
    LEFT JOIN 
        encounters e_observation
    ON 
        e_observation.item_id = o.exam_id AND e_observation.type = 'observationlabo'
    LEFT JOIN 
        encounters e_service
    ON 
        e_service.item_id = o.exam_id AND e_service.type = 'servicerequestlabo'

    WHERE 
        o.client_id = input_client_id;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;

-- =========== End Lab_result========
-- =========== Diagnostics============
DELIMITER $$ 

DROP PROCEDURE IF EXISTS GetItemDetailsDiagnosticWithEncounters$$

CREATE PROCEDURE GetItemDetailsDiagnosticWithEncounters(IN input_client_id INT) BEGIN 
-- Temporary table to hold diags
CREATE TEMPORARY TABLE IF NOT EXISTS temp_diags (
  item_code VARCHAR(50),
  item_description TEXT,
  client_id INT,
  item_date DATE,
  Diagnostics_encount_id VARCHAR(250),
  patient_encount_id VARCHAR(250),
  encounter_encount_id VARCHAR(250),
  upid VARCHAR(30)
);
-- Insert data into the temporary table
INSERT INTO temp_diags (
    item_code,
    item_description,
    client_id,
    item_date,
    Diagnostics_encount_id,
    patient_encount_id,
    encounter_encount_id,
    upid
  )
SELECT d.code AS item_code,
  d.english AS item_description,
  dc.client_id AS client_id,
  dc.date AS item_date,
  MAX(
    CASE
      WHEN e.type = 'diagnostic' THEN e.encount_id
    END
  ) AS Diagnostics_encount_id,
  MAX(
    CASE
      WHEN e.type = 'patient' THEN e.encount_id
    END
  ) AS patient_encount_id,
  MAX(
    CASE
      WHEN e.type = 'encounter' THEN e.encount_id
    END
  ) AS encounter_encount_id,
  MAX(e.upid) AS upid
FROM diag_client dc
  INNER JOIN diags d ON dc.diag_id = d.id
  LEFT JOIN encounters e ON e.client_id = dc.client_id
WHERE dc.client_id = input_client_id AND dc.rhie_status = 2
GROUP BY
  dc.date;
-- Select from the temporary table
SELECT *
FROM temp_diags;
-- Drop the temporary table
DROP TEMPORARY TABLE temp_diags;
END$$ DELIMITER ;
-- =========== End Diagnostics========

-- =========== Consumables============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetItemDetailsConsumablesWithEncounters$$

CREATE PROCEDURE GetItemDetailsConsumablesWithEncounters(IN input_client_id INT) 
BEGIN 
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_consumables (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        consumable_encount_id VARCHAR(250),
        patient_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_consumables (
        item_code,
        item_description,
        client_id,
        item_date,
        consumable_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        c.code AS item_code,
        c.name_consommable AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(
            CASE
                WHEN e.type = 'consumable' THEN e.encount_id
            END
        ) AS consumable_encount_id,
        MAX(
            CASE
                WHEN e.type = 'patient' THEN e.encount_id
            END
        ) AS patient_encount_id,
        MAX(
            CASE
                WHEN e.type = 'encounter' THEN e.encount_id
            END
        ) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
        INNER JOIN consommables c ON o.item = c.id
        LEFT JOIN encounters e ON e.client_id = o.client_id
    WHERE 
        o.type = 'consommable' 
        AND o.client_id = input_client_id  
        AND e.rhie_status = 2
            AND c.type='medical'
    GROUP BY 
        c.code, 
        c.name_consommable, 
        o.client_id, 
        o.date, 
        o.rhie_status;

    -- Select from the temporary table
    SELECT *
    FROM temp_consumables;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_consumables;
END $$

DELIMITER ;


-- =========== End Consumables========
-- =========== Transfert============
DELIMITER $$

DROP PROCEDURE IF EXISTS GetItemDetailsTransfertWithEncounters$$

CREATE PROCEDURE GetItemDetailsTransfertWithEncounters(IN input_client_id INT)
BEGIN 
  -- Drop temporary table if it exists
  DROP TEMPORARY TABLE IF EXISTS temp_ref;

  -- Create the temporary table
  CREATE TEMPORARY TABLE temp_ref (
    item_description TEXT,
    client_id INT,
    item_date DATE,
    Transferts_encount_id VARCHAR(250),
    patient_encount_id VARCHAR(250),
    encounter_encount_id VARCHAR(250),
    upid VARCHAR(30)
  );

  -- Insert data into the temporary table
  INSERT INTO temp_ref (
      item_description,
      client_id,
      item_date,
      Transferts_encount_id,
      patient_encount_id,
      encounter_encount_id,
      upid
    )
  SELECT
    dc.ref AS item_description,
    dc.client_id AS client_id,
    dc.date AS item_date,
    MAX(
      CASE
        WHEN e.type = 'transfert' THEN e.encount_id
        ELSE NULL
      END
    ) AS Transferts_encount_id,
    MAX(
      CASE
        WHEN e.type = 'patient' THEN e.encount_id
        ELSE NULL
      END
    ) AS patient_encount_id,
    MAX(
      CASE
        WHEN e.type = 'encounter' THEN e.encount_id
        ELSE NULL
      END
    ) AS encounter_encount_id,
    MAX(e.upid) AS upid
  FROM diag_client dc
    INNER JOIN encounters e ON e.client_id = dc.client_id
  WHERE dc.client_id = input_client_id AND dc.rhie_status = 2 AND dc.ref != ''
  GROUP BY
    dc.ref, dc.client_id, dc.date;

  -- Select from the temporary table
  SELECT *
  FROM temp_ref;

  -- Drop the temporary table
  DROP TEMPORARY TABLE IF EXISTS temp_ref;
END$$

DELIMITER ;



-- =========== End Transfert========
-- =========== Soins============
DELIMITER $$ 

DROP PROCEDURE IF EXISTS GetItemDetailsSoinsByClient$$

CREATE PROCEDURE GetItemDetailsSoinsByClient(IN input_client_id INT) 
BEGIN 
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_soins (
        item_code VARCHAR(100),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        soins_encount_id VARCHAR(250),
        patient_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data for orders with type 'soins'
    INSERT INTO temp_soins (
        item_code,
        item_description,
        client_id,
        item_date,
        soins_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        o.item AS item_code,
        o.type AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(e.encount_id) AS soins_encount_id,
        MAX(e.encount_id) AS patient_encount_id,
        MAX(e.encount_id) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
        LEFT JOIN encounters e ON e.client_id = o.client_id
    WHERE 
        o.type = 'soins' 
        AND o.client_id = input_client_id AND e.rhie_status = 2
    GROUP BY o.item, o.type, o.client_id, o.date;

    -- Insert data for acts with type 'soins'
    INSERT INTO temp_soins (
        item_code,
        item_description,
        client_id,
        item_date,
        soins_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        a.act_id AS item_code,
        a.act AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(e.encount_id) AS soins_encount_id,
        MAX(e.encount_id) AS patient_encount_id,
        MAX(e.encount_id) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
        INNER JOIN acts a ON o.item = a.act_id
        LEFT JOIN encounters e ON e.client_id = o.client_id
    WHERE 
        o.type = 'soins' 
        AND o.client_id = input_client_id AND e.rhie_status = 2
    GROUP BY a.act_id, a.act, o.client_id, o.date;

    -- Select consolidated data from the temporary table
    SELECT * FROM temp_soins;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_soins;
END $$ 

DELIMITER ;
-- =========== End Soins========
-- =========== Hospitalisation============
DELIMITER $$ 

DROP PROCEDURE IF EXISTS GetItemDetailshospitalisationsByClient$$

CREATE PROCEDURE GetItemDetailshospitalisationsByClient(IN input_client_id INT) 
BEGIN 
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_hospitalisations (
        item_code VARCHAR(100),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        hospitalisations_encount_id VARCHAR(250),
        patient_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data for orders with type 'hospitalisations'
    INSERT INTO temp_hospitalisations (
        item_code,
        item_description,
        client_id,
        item_date,
        hospitalisations_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        o.item AS item_code,
        o.type AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(e.encount_id) AS hospitalisations_encount_id,
        MAX(e.encount_id) AS patient_encount_id,
        MAX(e.encount_id) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
        LEFT JOIN encounters e ON e.client_id = o.client_id
    WHERE 
        o.type = 'hospitalisation' 
        AND o.client_id = input_client_id AND e.rhie_status = 2
    GROUP BY o.item, o.type, o.client_id, o.date;

    -- Insert data for acts with type 'hospitalisations'
    INSERT INTO temp_hospitalisations (
        item_code,
        item_description,
        client_id,
        item_date,
        hospitalisations_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        a.act_id AS item_code,
        a.act AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(e.encount_id) AS hospitalisations_encount_id,
        MAX(e.encount_id) AS patient_encount_id,
        MAX(e.encount_id) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
        INNER JOIN acts a ON o.item = a.act_id
        LEFT JOIN encounters e ON e.client_id = o.client_id
    WHERE 
        o.type = 'hospitalisation' 
        AND o.client_id = input_client_id AND e.rhie_status = 2
    GROUP BY a.act_id, a.act, o.client_id, o.date;

    -- Select consolidated data from the temporary table
    SELECT * FROM temp_hospitalisations;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_hospitalisations;
END $$ 

DELIMITER ;
-- =========== End Hospitalisation========

-- =========== ambulance============
DELIMITER $$ 

DROP PROCEDURE IF EXISTS GetItemDetailsambulancesByClient$$

CREATE PROCEDURE GetItemDetailsambulancesByClient(IN input_client_id INT) 
BEGIN 
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_ambulances (
        item_code VARCHAR(100),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        ambulances_encount_id VARCHAR(250),
        patient_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data for orders with type 'ambulances'
    INSERT INTO temp_ambulances (
        item_code,
        item_description,
        client_id,
        item_date,
        ambulances_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        o.item AS item_code,
        o.type AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(e.encount_id) AS ambulances_encount_id,
        MAX(e.encount_id) AS patient_encount_id,
        MAX(e.encount_id) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
        LEFT JOIN encounters e ON e.client_id = o.client_id
    WHERE 
        o.type = 'ambulance' 
        AND o.client_id = input_client_id AND e.rhie_status = 2
    GROUP BY o.item, o.type, o.client_id, o.date;

    -- Insert data for acts with type 'ambulances'
    INSERT INTO temp_ambulances (
        item_code,
        item_description,
        client_id,
        item_date,
        ambulances_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        a.act_id AS item_code,
        a.act AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(e.encount_id) AS ambulances_encount_id,
        MAX(e.encount_id) AS patient_encount_id,
        MAX(e.encount_id) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
        INNER JOIN acts a ON o.item = a.act_id
        LEFT JOIN encounters e ON e.client_id = o.client_id
    WHERE 
        o.type = 'ambulance' 
        AND o.client_id = input_client_id  AND e.rhie_status = 2
    GROUP BY a.act_id, a.act, o.client_id, o.date;

    -- Select consolidated data from the temporary table
    SELECT * FROM temp_ambulances;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_ambulances;
END $$ 

DELIMITER ;
-- =========== End ambulance========




