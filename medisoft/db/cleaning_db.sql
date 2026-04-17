
-- count those with 16 char on famille column 
SELECT COUNT(*) AS total
FROM patients
WHERE CHAR_LENGTH(famille) = 16;

SELECT COUNT(*) AS total
FROM clients
WHERE CHAR_LENGTH(famille) = 16;

-- all nnida must look like famille on this step
UPDATE patients SET nida = famille WHERE CHAR_LENGTH(famille) = 16;
UPDATE clients SET nida = famille WHERE CHAR_LENGTH(famille) = 16;

-- select those with 16 char on famille column
SELECT * FROM patients WHERE CHAR_LENGTH(famille) = 16;

DELETE p1
FROM patients p1
  JOIN patients p2
  ON p1.famille = p2.famille
    AND p1.patient_id > p2.patient_id;

DELETE e1
FROM encounters e1
  JOIN encounters e2
  ON e1.encount_id > e2.encount_id 
    AND e1.client_id = e2.client_id
    AND e1.upid = e2.upid
    AND e1.type = e2.type
    AND e1.date = e2.date;

-- generate new encounter_id
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)


SELECT o.order_id,o.date,NOW(),2,NOW(),o.type,o.item,o.client_id
FROM orders o
JOIN upid_patients u ON o.client_id = u.client_id
WHERE o.type = 'med' AND o.rhie_status = 0 AND o.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY o.time;

-- lab results
SELECT l.test_id, l.date, l.time, l.client_id, u.upid
FROM lab_results l
JOIN upid_patients u ON l.client_id = u.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN ? AND CURRENT_DATE()
ORDER BY l.date, l.client_id, l.time;

-- diagnostics
WITH ranked_diags AS ( 
  SELECT u.upid, dc.client_id, dc.id AS source_id, dc.date AS source_date,d.english, LENGTH(d.english) AS diag_length, ROW_NUMBER() 
  OVER (PARTITION BY dc.client_id ORDER BY LENGTH(d.english) DESC) AS rn 
  FROM diag_client dc 
  JOIN upid_patients u ON dc.client_id = u.client_id 
  INNER JOIN diags d ON dc.diag_id = d.id 
  WHERE dc.rhie_status = 0 AND dc.date BETWEEN '2025-01-01' AND CURRENT_DATE() 
) 
SELECT upid, client_id, source_id, source_date FROM ranked_diags WHERE rn = 1;

-- plaints from evaluations
SELECT u.upid, evo.client_id, evo.id AS source_id, evo.date AS source_date
FROM evaluations_old evo 
JOIN upid_patients u ON evo.client_id = u.client_id 
WHERE evo.indicator_id = 9 AND evo.rhie_status = 0 AND evo.date BETWEEN '2025-01-01' AND CURRENT_DATE()

-- plaints from evaluations_old
SELECT u.upid, evo.client_id, evo.id AS source_id, evo.date AS source_date
FROM evaluations_old evo 
JOIN upid_patients u ON evo.client_id = u.client_id 
WHERE evo.indicator_id IN (3,7,8,38,39,45) AND evo.rhie_status = 0 AND evo.date BETWEEN '2025-01-01' AND CURRENT_DATE() 


-- plaints from evaluations_red
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- plaints from evaluations_yellow
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations_old
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations_red
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations_yellow
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;


UPDATE orders
SET rhie_status = 1
WHERE order_id IN (
  SELECT order_id
  FROM encounter_patients
  WHERE date BETWEEN '2025-02-01' AND CURRENT_DATE()
);

-- select all orders with rhie_status = 0
SELECT e.encount_id,e.type,e.upid,o.order_id,o.date
FROM orders o
JOIN encounters e ON e.client_id = o.client_id
WHERE o.type = 'med'
  AND o.rhie_status = 0
  AND o.date BETWEEN '2025-01-01' AND CURRENT_DATE()

CREATE TABLE encounter_patient_logs (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT,
  message TEXT,
  status ENUM('success','failure'),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Step 1: Create the new table for main encounters
CREATE TABLE IF NOT EXISTS `encounter_main` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `encount_id` VARCHAR(250) NOT NULL,
  `type` VARCHAR(30) NOT NULL DEFAULT 'encountermedicine',
  `upid` VARCHAR(30) NOT NULL,
  `client_id` INT NOT NULL,
  `date` DATE NOT NULL,
  `time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rhie_status` INT NOT NULL DEFAULT '2' COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error',
  `rhie_uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `encount_id` (`encount_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Step 2: Create encounter_patients for medicine encounters
CREATE TABLE `encounter_patients` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `encount_id` VARCHAR(250) NOT NULL,
  `type` VARCHAR(30) NOT NULL DEFAULT 'encounter',
  `upid` VARCHAR(30) NOT NULL,
  `client_id` INT NOT NULL,
  `source_id` INT NOT NULL,
  `source_table` VARCHAR(50) NOT NULL,
  `date` DATE NOT NULL,
  `time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rhie_status` INT NOT NULL DEFAULT '2',
  `rhie_uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `encount_id` (`encount_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


ALTER TABLE `encounter_patients`
  DROP FOREIGN KEY `fk_encounter_patients_orders`,
  MODIFY `order_id` INT DEFAULT NULL;

ALTER TABLE diag_client ADD COLUMN time DATETIME;
UPDATE diag_client
SET time = CONCAT(DATE(date), ' ', DATE_FORMAT(NOW(), '%H:%i:%s'));

ALTER TABLE diag_client ADD COLUMN time DATETIME;
UPDATE diag_client
SET time = CONCAT(DATE(date), ' ', DATE_FORMAT(NOW(), '%H:%i:%s'));

ALTER TABLE evaluations_old ADD COLUMN time DATETIME;
UPDATE evaluations_old
SET time = CONCAT(DATE(date), ' ', DATE_FORMAT(NOW(), '%H:%i:%s'));

SELECT famille, COUNT(*) AS count
FROM patients
GROUP BY famille
HAVING COUNT(*) > 1;

-- orders deleted and deleted_at
ALTER TABLE `orders` ADD `deleted` INT NOT NULL DEFAULT '0' AFTER `discharge`, ADD `deleted_at` TIMESTAMP NOT NULL DEFAULT '0000-00-00' AFTER `deleted`;