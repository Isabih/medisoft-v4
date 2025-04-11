
-- count those with 16 char on famille column 
SELECT COUNT(*) AS total FROM patients WHERE CHAR_LENGTH(famille) = 16;