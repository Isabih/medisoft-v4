
-- count those with 16 char on famille column 
SELECT COUNT(*) AS total FROM patients WHERE CHAR_LENGTH(famille) = 16;

-- all nnida must look like famille on this step
UPDATE patients SET nida = famille

DELETE p1
FROM patients p1
JOIN patients p2 
  ON p1.nida = p2.nida 
  AND p1.patient_id > p2.patient_id;