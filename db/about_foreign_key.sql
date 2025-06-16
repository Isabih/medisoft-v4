-- Step 1: Find the foreign key constraint name
SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME 
FROM information_schema.KEY_COLUMN_USAGE 
WHERE TABLE_SCHEMA = 'gihogwenew' 
AND COLUMN_NAME = 'patient_id';

-- Step 2: Drop the foreign key constraint
ALTER TABLE insurance_patients DROP FOREIGN KEY fk_insurance_patients_patient;

ALTER TABLE patients DROP FOREIGN KEY fk_patient_insurance;

-- Step 3: Drop the column
ALTER TABLE clientts DROP COLUMN insurance_id;


ALTER TABLE patients 
ADD CONSTRAINT fk_insurance_patients_patient 
FOREIGN KEY (insurance_id) 
REFERENCES insurance_patients(id) 
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `upid_patients` ADD `patient_id` INT NOT NULL AFTER `document_number`;

ALTER TABLE encounter_patients 
ADD CONSTRAINT fk_encounter_patients_orders
FOREIGN KEY (order_id)
REFERENCES orders(order_id) 
ON DELETE CASCADE ON UPDATE CASCADE;


ALTER TABLE hospital 
ADD CONSTRAINT fk_hospital_orders
FOREIGN KEY (order_id)
REFERENCES orders(order_id) 
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE posologie 
ADD CONSTRAINT fk_posologie_orders
FOREIGN KEY (order_id)
REFERENCES orders(order_id) 
ON DELETE CASCADE ON UPDATE CASCADE;



-- 1. Disable Foreign Key Checks (Temporary)
DELETE FROM patients;

ALTER TABLE patients AUTO_INCREMENT = 1;

DELETE FROM upid_patients;

ALTER TABLE upid_patients AUTO_INCREMENT = 1;


DELETE FROM clientts;

ALTER TABLE clientts AUTO_INCREMENT = 1;

 
DELETE FROM orders;

ALTER TABLE orders AUTO_INCREMENT = 1;

 
DELETE FROM receipts;

ALTER TABLE receipts AUTO_INCREMENT = 1;

 
DELETE FROM posologies;

ALTER TABLE posologies AUTO_INCREMENT = 1;





DELETE FROM upid_patients;

ALTER TABLE upid_patients AUTO_INCREMENT = 1;


DELETE FROM insurances;

ALTER TABLE insurances AUTO_INCREMENT = 1;


DELETE FROM eligible_families;

ALTER TABLE eligible_families AUTO_INCREMENT = 1;



