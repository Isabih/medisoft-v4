DROP DATABASE IF EXISTS kibungo_eyetest;
CREATE DATABASE kibungo_eyetest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kibungo_eyetest;
CREATE TABLE patients (patient_id INT AUTO_INCREMENT PRIMARY KEY, given_name VARCHAR(80), family_name VARCHAR(80), beneficiary VARCHAR(120) NULL, age VARCHAR(20), sex INT, tel VARCHAR(30) NULL, insurance_id INT NULL);
CREATE TABLE services (id INT PRIMARY KEY, service VARCHAR(60));
CREATE TABLE clientts (mouvement_id INT AUTO_INCREMENT PRIMARY KEY, client_id INT, service_id INT, token INT, `date` DATE, `time` TIME NULL, visits VARCHAR(30) NULL, user_id INT, deleted TINYINT DEFAULT 0);
CREATE TABLE upid_patients (id INT AUTO_INCREMENT PRIMARY KEY, patient_id INT, upid VARCHAR(30));
CREATE TABLE vital_sign (id INT AUTO_INCREMENT PRIMARY KEY, patient_id INT, vital_id INT, value VARCHAR(20), `date` DATE, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE diags (id INT PRIMARY KEY, english VARCHAR(120));
CREATE TABLE diag_client (id INT AUTO_INCREMENT PRIMARY KEY, client_id INT, diag_id INT, `date` DATE, deleted TINYINT DEFAULT 0);
CREATE TABLE insurances (id INT PRIMARY KEY, insurance VARCHAR(60));
CREATE TABLE insurance_patients (id INT PRIMARY KEY, insu_id INT, categorie VARCHAR(10), percentage INT);
INSERT INTO services VALUES (1,'CONSULTATION ADULTE'),(3,'OPHTALMOLOGY'),(9,'DENTISTRY');
INSERT INTO patients (patient_id,given_name,family_name,age,sex,tel,insurance_id) VALUES
 (19,'Aline','Uwase','40',2,'0788000001',1),(20,'Jean','Habimana','30',1,'0788000002',NULL),
 (21,'Divine','Mutoni','5',2,NULL,NULL),(22,'Eric','Nkusi','1990-03-04',1,NULL,NULL),(23,'Grace','Ingabire','67',2,NULL,NULL);
INSERT INTO upid_patients (patient_id,upid) VALUES (19,'UPID-0019'),(20,'UPID-0020');
INSERT INTO insurances VALUES (1,'MUTUELLE'),(2,'RSSB');
INSERT INTO insurance_patients VALUES (1,1,'4',10);
INSERT INTO diags VALUES (1,'Conjunctivitis'),(2,'Refractive error');
SET @t = CURDATE();
INSERT INTO clientts (client_id,service_id,token,`date`,`time`,visits,user_id) VALUES
 (19,3,1,@t,'08:10:00','V-0001',7),(20,3,2,@t,'08:25:00','V-0002',7),(21,3,3,@t,'09:00:00','V-0003',7),
 (22,3,4,@t,'09:30:00','V-0004',7),(23,9,1,@t,'09:40:00','V-0005',7),(19,3,1,DATE_SUB(@t,INTERVAL 2 DAY),'07:50:00','V-0000',7);
INSERT INTO vital_sign (patient_id,vital_id,value,`date`) VALUES (19,29,'36.8',@t),(19,30,'72',@t),(19,3,'61',@t);
INSERT INTO diag_client (client_id,diag_id,`date`) VALUES (19,1,@t);
