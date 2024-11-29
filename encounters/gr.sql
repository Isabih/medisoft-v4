
DELIMITER $$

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
        d.district AS district, 
        s.sector AS sector, 
        ce.cell AS cell, 
        CONCAT(d.district, ', ', s.sector, ', ', ce.cell) AS line, 
        u.document_number AS nid, 
        CONCAT(c.beneficiary, ' ', c.chef) AS full_names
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

DELIMITER $$

CREATE PROCEDURE GetActs()
BEGIN
    SELECT 
        act_id AS test_id,
        act AS test_name,
        category AS category,
        type AS type,
        unit_label AS unit_label,
        less_unit AS min_unit,
        great_unit AS max_unit
    FROM 
        acts
    WHERE 
        online = 1;
END$$

DELIMITER ;


DELIMITER $$

CREATE PROCEDURE GetLabResults(IN input_client_id INT)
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
        client_id = input_client_id AND online = 1;
END$$

DELIMITER ;

DELIMITER $$

CREATE PROCEDURE GetDiagnostics(IN input_client_id INT)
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
        dc.client_id = input_client_id AND dc.online = 1;
END$$

DELIMITER ;

DELIMITER $$

CREATE PROCEDURE GetOrders(IN input_client_id INT)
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
        client_id = input_client_id AND online = 1;
END$$

DELIMITER ;


DELIMITER $$

CREATE PROCEDURE GetEvaluations(IN input_client_id INT)
BEGIN
    SELECT 
        e.id AS evaluation_id,
        e.page AS evaluation_page,
        e.value AS evaluation_value,
        e.comment AS evaluation_comment,
        e.date AS evaluation_date,
        e.user_id AS user_id,
        'evaluations' AS source
    FROM evaluations e
    WHERE e.client_id = input_client_id AND e.online = 1
    UNION
    SELECT 
        er.id AS evaluation_id,
        er.page AS evaluation_page,
        er.value AS evaluation_value,
        er.comment AS evaluation_comment,
        er.date AS evaluation_date,
        er.user_id AS user_id,
        'evaluations_red' AS source
    FROM evaluations_red er
    WHERE er.client_id = input_client_id AND er.online = 1
    UNION
    SELECT 
        ey.id AS evaluation_id,
        ey.page AS evaluation_page,
        ey.value AS evaluation_value,
        ey.comment AS evaluation_comment,
        ey.date AS evaluation_date,
        ey.user_id AS user_id,
        'evaluations_yellow' AS source
    FROM evaluations_yellow ey
    WHERE ey.client_id = input_client_id AND ey.online = 1
    UNION
    SELECT 
        eo.id AS evaluation_id,
        eo.page AS evaluation_page,
        eo.value AS evaluation_value,
        eo.comment AS evaluation_comment,
        eo.date AS evaluation_date,
        eo.user_id AS user_id,
        'evaluations_old' AS source
    FROM evaluations_old eo
    WHERE eo.client_id = input_client_id AND eo.online = 1;
END$$

DELIMITER ;