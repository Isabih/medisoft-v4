INSERT INTO eligible_families (id)
SELECT DISTINCT c.insurance_code
FROM clients c
LEFT JOIN eligible_families e ON c.insurance_code = e.id
WHERE c.insurance = 'MUSA'
  AND c.online = 0
  AND c.insurance_code IS NOT NULL
  AND e.id IS NULL
  AND (LEFT(c.insurance_code, 1) = '1' OR LEFT(c.insurance_code, 1) = '2');

-- update only the online status of clients who is in eligible_families table
UPDATE clients SET online = 3 WHERE insurance = 'MUSA' AND online = 0 AND insurance_code IS NOT NULL AND insurance_code IN (SELECT id FROM eligible_families);

UPDATE clients SET online = 3 WHERE insurance = 'MUSA' AND online = 0 AND insurance_code IS NOT NULL;

  
