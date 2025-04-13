
-- count those with 16 char on famille column 
SELECT COUNT(*) AS total
FROM patients
WHERE CHAR_LENGTH(famille) = 16;

-- all nnida must look like famille on this step
UPDATE patients SET nida = famille

DELETE p1
FROM patients p1
  JOIN patients p2
  ON p1.nida = p2.nida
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
SELECT l.test_id,l.date,NOW(),2,NOW(),l.exam_id,l.client_id
FROM lab_results l
JOIN upid_patients u ON l.client_id = u.client_id
WHERE l.type = 'med' AND l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- diagnostics
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- plaints from evaluations
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- plaints from evaluations_old
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- plaints from evaluations_red
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- plaints from evaluations_yellow
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations_old
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations_red
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
SELECT e.encount_id,e.type,e.upid,l.test_id,l.date,NOW(),2,NOW()
FROM encounters e
JOIN upid_patients u ON e.upid = u.upid AND e.client_id = u.client_id
JOIN lab_results l ON e.client_id = l.client_id
WHERE l.rhie_status = 0 AND l.date BETWEEN '2025-01-01' AND CURRENT_DATE()
ORDER BY l.time;

-- vital sign from evaluations_yellow
INSERT INTO encounter_patients (encount_id,type,upid,order_id,date,time,rhie_status,rhie_uploaded_at)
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
