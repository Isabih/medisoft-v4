--======Script to add RHIE Status and default to ald data
ALTER TABLE `lab_results` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

--======Script to add RHIE Status and default to ald data
ALTER TABLE `evaluations` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

--======Script to add RHIE Status and default to ald data
ALTER TABLE `evaluations_red` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

--======Script to add RHIE Status and default to ald data
ALTER TABLE `evaluations_yellow` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

--======Script to add RHIE Status and default to ald data
ALTER TABLE `evaluations_old` CHANGE `online` `rhie_status` INT NULL DEFAULT '0';

-- Add rhie_status column to orders table
ALTER TABLE orders
ADD COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Add rhie_status column to users table
ALTER TABLE users
ADD COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Add rhie_status column to lab_results table
ALTER TABLE lab_results
MODIFY COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Add rhie_status column to diag_client table
ALTER TABLE diag_client
MODIFY COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';

-- Add rhie_status column to encounters table
ALTER TABLE encounters
ADD COLUMN rhie_status INT NOT NULL DEFAULT 0 COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error';


-- Update rhie_status to 0 for all rows in orders table
UPDATE orders SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in users table
UPDATE users SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in lab_results table
UPDATE lab_results SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in diag_client table
UPDATE diag_client SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE encounters SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations_red SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations_yellow SET rhie_status = 2;

-- Update rhie_status to 0 for all rows in encounters table
UPDATE evaluations_old SET rhie_status = 2;



-- Add nida column to clients table
ALTER TABLE clients
ADD COLUMN nida VARCHAR(30) NOT NULL DEFAULT '0';

-- Add num_affiliation column to clients table
ALTER TABLE clients
ADD COLUMN num_affiliation VARCHAR(30) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0';


----=========updated procedures 
DELIMITER $$

DROP PROCEDURE IF EXISTS GetLabResults$$

CREATE PROCEDURE GetLabResults(IN input_client_id INT, IN input_date DATE)
BEGIN
    SELECT 
        test_id,
        exam AS exam_name,
        comment AS result_comment,
        pos_neg_result AS result_status,
        date AS result_date,
        time AS result_time,
        lab_tech AS lab_technician
    FROM 
        lab_results
    WHERE 
        client_id = input_client_id 
        AND date = input_date 
        AND rhie_status IN (2, 3);
END$$

DELIMITER ;

DELIMITER $$

DROP PROCEDURE IF EXISTS GetDiagnostics$$

CREATE PROCEDURE GetDiagnostics(IN input_client_id INT, IN input_date DATE)
BEGIN
    SELECT 
        d.id AS diagnostic_id,
        d.type AS diagnostic_type,
        d.diagnostic AS diagnostic_desc,
        d.icd AS icd_code
    FROM 
        diag_client dc
    INNER JOIN 
        diagnostic d ON dc.diag_id = d.id
    WHERE 
        dc.client_id = input_client_id 
        AND dc.date = input_date 
        AND dc.rhie_status IN (2, 3);
END$$

DELIMITER ;



DELIMITER $$

DROP PROCEDURE IF EXISTS GetOrders$$

CREATE PROCEDURE GetOrders(IN input_client_id INT, IN input_date DATE)
BEGIN
    SELECT 
        order_id,
        item AS item_name,
        type AS item_type,
        quantity,
        unityp AS unit_price,
        total AS total_price,
        status,
        date AS order_date,
        time AS order_time,
        service AS service_type
    FROM 
        orders
    WHERE 
        client_id = input_client_id 
        AND date = input_date 
        AND rhie_status IN (2, 3);
END$$

DELIMITER ;


DELIMITER $$

DROP PROCEDURE IF EXISTS GetEvaluations$$

CREATE PROCEDURE GetEvaluations(IN input_client_id INT, IN input_date DATE)
BEGIN
    SELECT 
        e.id AS evaluation_id,
        e.page AS evaluation_page,
        e.value AS evaluation_value,
        e.comment AS evaluation_comment,
        e.date AS evaluation_date,
        e.user_id AS user_id,
        'evaluations' AS source
    FROM 
        evaluations e
    WHERE 
        e.client_id = input_client_id 
        AND e.date = input_date 
        AND e.rhie_status IN (2, 3)
    UNION
    SELECT 
        er.id AS evaluation_id,
        er.page AS evaluation_page,
        er.value AS evaluation_value,
        er.comment AS evaluation_comment,
        er.date AS evaluation_date,
        er.user_id AS user_id,
        'evaluations_red' AS source
    FROM 
        evaluations_red er
    WHERE 
        er.client_id = input_client_id 
        AND er.date = input_date 
        AND er.rhie_status IN (2, 3)
    UNION
    SELECT 
        ey.id AS evaluation_id,
        ey.page AS evaluation_page,
        ey.value AS evaluation_value,
        ey.comment AS evaluation_comment,
        ey.date AS evaluation_date,
        ey.user_id AS user_id,
        'evaluations_yellow' AS source
    FROM 
        evaluations_yellow ey
    WHERE 
        ey.client_id = input_client_id 
        AND ey.date = input_date 
        AND ey.rhie_status IN (2, 3)
    UNION
    SELECT 
        eo.id AS evaluation_id,
        eo.page AS evaluation_page,
        eo.value AS evaluation_value,
        eo.comment AS evaluation_comment,
        eo.date AS evaluation_date,
        eo.user_id AS user_id,
        'evaluations_old' AS source
    FROM 
        evaluations_old eo
    WHERE 
        eo.client_id = input_client_id 
        AND eo.date = input_date 
        AND eo.rhie_status IN (2, 3);
END$$

DELIMITER ;



-- 7777777777777777777777777777Moustafa77777777777777777777777777777777777777777777777777777

-- ===========encounter============
DELIMITER $$

CREATE PROCEDURE `GetEncounterDetailsID`()
BEGIN
    -- Retrieve encounters where type = 'encounter' and rhie_status = 2
    SELECT 
        e1.encount_id AS encounter_encount_id,
        e1.date AS encounter_date,
        e1.upid AS encounter_upid,
        e1.client_id AS encounter_client_id,
        e2.encount_id AS patient_encount_id
    FROM 
        encounters e1
    LEFT JOIN 
        encounters e2
    ON 
        e1.client_id = e2.client_id
        AND e2.type = 'patient'
    WHERE 
        e1.type = 'encounter'
        AND e1.rhie_status = 2;
END$$

DELIMITER ;

CALL GetEncounterDetailsID();

-- ================= END encounter=============

DELIMITER $$

CREATE PROCEDURE GetItemDetails(IN order_date DATE)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (item_code, item_description)
    SELECT 
        p.code AS item_code,
        p.full_desc AS item_description
    FROM 
        orders o
    INNER JOIN 
        products p
    ON 
        o.item = p.code
    WHERE 
        o.type = 'med' AND o.date = order_date;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;


-- =======================================
DELIMITER $$

CREATE PROCEDURE GetItemDetailsWithUpids(IN order_date DATE)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        rhie_status INT,
        upid_status INT
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (item_code, item_description, rhie_status, upid_status)
    SELECT 
        p.code AS item_code,
        p.full_desc AS item_description,
        o.rhie_status AS rhie_status,
        u.status AS upid_status
    FROM 
        orders o
    INNER JOIN 
        products p
    ON 
        o.item = p.prod_id
    LEFT JOIN 
        upids u
    ON 
        o.client_id = u.client_id
    WHERE 
        o.type = 'med' AND o.date = order_date;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;

CALL GetItemDetailsWithUpids('2024-12-03');

-- ================

DELIMITER $$

CREATE PROCEDURE GetItemDetailsMedicationWithEncounters(IN order_date DATE)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        medication_encount_id VARCHAR(250),
        patient_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (
        item_code, 
        item_description, 
        client_id, 
        item_date ,
        medication_encount_id, 
        patient_encount_id, 
        encounter_encount_id,
        upid
    )
    SELECT 
        p.code AS item_code,
        p.full_desc AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(CASE WHEN e.type = 'medication' THEN e.encount_id END) AS medication_encount_id,
        MAX(CASE WHEN e.type = 'patient' THEN e.encount_id END) AS patient_encount_id,
        MAX(CASE WHEN e.type = 'encounter' THEN e.encount_id END) AS encounter_encount_id,
        MAX(e.upid) AS upid
    FROM 
        orders o
    INNER JOIN 
        products p
    ON 
        o.item = p.prod_id
    LEFT JOIN 
        encounters e
    ON 
        e.client_id = o.client_id
    WHERE 
        o.type = 'med' AND o.date = order_date
    GROUP BY 
        p.code, p.full_desc, o.rhie_status;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;

CALL GetItemDetailsMedicationWithEncounters('2024-12-03');

-- ================

DELIMITER $$

CREATE PROCEDURE GetItemDetailsServiceWithEncounters(IN order_date DATE)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        service_encount_id VARCHAR(250),
        patient_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (
        item_code, 
        item_description, 
        client_id, 
        item_date ,
        service_encount_id, 
        patient_encount_id, 
        encounter_encount_id,
        upid
    )
    SELECT 
        p.code AS item_code,
        p.act AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        MAX(CASE WHEN e.type = 'servicerequestlabo' THEN e.encount_id END) AS service_encount_id,
        MAX(CASE WHEN e.type = 'patient' THEN e.encount_id END) AS patient_encount_id,
        MAX(CASE WHEN e.type = 'encounter' THEN e.encount_id END) AS encounter_encount_id,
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
        e.client_id = o.client_id
    WHERE 
        o.type = 'laboratoire' AND o.date = order_date
    GROUP BY  
        p.act, o.rhie_status;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;

CALL GetItemDetailsServiceWithEncounters('2024-12-03');
-- ================
DELIMITER $$

CREATE PROCEDURE GetItemDetailsObservationWithEncounters(IN order_date DATE)
BEGIN
    -- Temporary table to hold results
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_results (
        item_code VARCHAR(50),
        item_description TEXT,
        client_id INT,
        item_date DATE,
        observation_encount_id VARCHAR(250),
        service_encount_id VARCHAR(250),
        patient_encount_id VARCHAR(250),
        encounter_encount_id VARCHAR(250),
        upid VARCHAR(30)
    );

    -- Insert data into the temporary table
    INSERT INTO temp_results (
        item_code, 
        item_description, 
        client_id, 
        item_date,
        observation_encount_id,
        service_encount_id,
        patient_encount_id,
        encounter_encount_id,
        upid
    )
    SELECT 
        p.code AS item_code,
        p.act AS item_description,
        o.client_id AS client_id,
        o.date AS item_date,
        e_observation.encount_id AS observation_encount_id,
        e_service.encount_id AS service_encount_id,
        e_patient.encount_id AS patient_encount_id,
        e_encounter.encount_id AS encounter_encount_id,
        e_encounter.upid AS upid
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
    LEFT JOIN 
        encounters e_patient
    ON 
       e_patient.type = 'patient'
    LEFT JOIN 
        encounters e_encounter
    ON 
        e_encounter.type = 'encounter'
    WHERE 
        o.date = order_date;

    -- Select from the temporary table
    SELECT * FROM temp_results;

    -- Drop the temporary table
    DROP TEMPORARY TABLE temp_results;
END$$

DELIMITER ;

CALL GetItemDetailsObservationWithEncounters('2024-12-04');
-- 777777777777777777777777777777777777777777777777777777