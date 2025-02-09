DELIMITER $$

DROP PROCEDURE IF EXISTS SearchClients$$

CREATE PROCEDURE SearchClients(
    IN search_input VARCHAR(255),
    IN page INT,
    IN results_per_page INT
)
BEGIN
    DECLARE offset_value INT;
    SET offset_value = (page - 1) * results_per_page;

    SELECT 
        u.upid, u.status,
        c.client_id, c.nida, c.insurance, 
        c.categorie, c.chef, c.beneficiary, c.age, c.sex, c.tel, c.user
    FROM upids u
    LEFT JOIN clients c ON u.client_id = c.client_id
    WHERE 
        (c.beneficiary LIKE CONCAT('%', search_input, '%') 
        OR u.upid LIKE CONCAT('%', search_input, '%') 
        OR c.client_id LIKE CONCAT('%', search_input, '%') 
        OR c.nida LIKE CONCAT('%', search_input, '%'))
        AND u.client_id IS NOT NULL 
        AND u.document_number IS NOT NULL
    LIMIT results_per_page OFFSET offset_value;
END$$

DELIMITER ;




-- calling ---

CALL SearchClients('nkubito');
CALL SearchClients('250106-00212');
CALL SearchClients('1');
CALL SearchClients('1198780170919056');
