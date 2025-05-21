
<?php
"SELECT u.upid AS UPID, c.age AS birthdate, TIMESTAMPDIFF(YEAR, c.age, CURDATE()) AS age, c.sex AS gender, c.tel AS phone, 'Rwanda' AS country, p.province AS state, p.province_id AS state_id, d.district AS district, s.sector AS sector, ce.cell AS cell, CONCAT(d.district, ', ', s.sector, ', ', ce.cell) AS line, u.document_number AS nida, c.beneficiary AS full_names 
FROM upid_patients u 
INNER JOIN patients c ON u.client_id = c.client_id 
INNER JOIN districts_client d ON c.district = d.district_id 
INNER JOIN provinces p ON d.province_id = p.province_id 
INNER JOIN sectors_client s ON c.sector = s.sector_id AND d.district_id = s.district_id 
INNER JOIN cells_client ce ON s.sector_id = ce.sector_id AND c.cellule = ce.cell_id 
WHERE u.upid = '250419-0440-3303' LIMIT 1";