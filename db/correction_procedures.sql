-- ===========Request Diagnostics============
DELIMITER $$ 

DROP PROCEDURE IF EXISTS GetItemDetailsDiagnosticWithEncounters$$

CREATE PROCEDURE GetItemDetailsDiagnosticWithEncounters(IN input_client_id INT) BEGIN 
-- Temporary table to hold diags
CREATE TEMPORARY TABLE IF NOT EXISTS temp_diags (
  item_code VARCHAR(50),
  item_description TEXT,
  client_id INT,
  service_item_id INT,
  Practitioner VARCHAR(50),
  item_date DATE,
  Diagnostics_encount_id VARCHAR(250),
  upid VARCHAR(30)
);
-- Insert data into the temporary table
INSERT INTO temp_diags (
    item_code,
    item_description,
    client_id,
    service_item_id,
    Practitioner,
    item_date,
    Diagnostics_encount_id,
    upid
  )
SELECT d.code AS item_code,
  d.english AS item_description,
  dc.client_id AS client_id,
  dc.diag_id AS service_item_id,
  dc.user AS Practitioner,
  dc.date AS item_date,
  MAX(
    CASE
      WHEN e.type = 'diagnostic' THEN e.encount_id
    END
  ) AS Diagnostics_encount_id,
  MAX(e.upid) AS upid
FROM diag_client dc
  INNER JOIN diags d ON dc.diag_id = d.id
  LEFT JOIN encounters e ON e.client_id = dc.client_id
WHERE dc.client_id = input_client_id AND e.rhie_status = 2 AND e.date = dc.date AND e.item_id = dc.diag_id
GROUP BY
  dc.date;
-- Select from the temporary table
SELECT *
FROM temp_diags;
-- Drop the temporary table
DROP TEMPORARY TABLE temp_diags;
END $$ 
DELIMITER ;
-- =========== End Diagnostics========