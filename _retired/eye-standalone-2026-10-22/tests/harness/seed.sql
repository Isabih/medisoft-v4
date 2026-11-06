DROP DATABASE IF EXISTS kibungo_eyetest;
CREATE DATABASE kibungo_eyetest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kibungo_eyetest;
CREATE TABLE patients (patient_id INT AUTO_INCREMENT PRIMARY KEY, given_name VARCHAR(80), family_name VARCHAR(80), beneficiary VARCHAR(120) NULL, age VARCHAR(20), sex INT, tel VARCHAR(30) NULL, insurance_id INT NULL,
  district INT NOT NULL DEFAULT 0, section INT NOT NULL DEFAULT 0, sector INT NOT NULL DEFAULT 0, cellule INT NOT NULL DEFAULT 0, village INT NOT NULL DEFAULT 0,
  nida VARCHAR(40) NULL, famille VARCHAR(50) NULL, insurance_code VARCHAR(80) NULL, department_aff VARCHAR(80) NULL, chef VARCHAR(150) NULL,
  marital_status VARCHAR(30) NULL, father_name VARCHAR(100) NULL, mother_name VARCHAR(100) NULL, spouse_name VARCHAR(100) NULL,
  num_affiliation VARCHAR(50) NULL, serie VARCHAR(50) NULL, adherent VARCHAR(50) NULL, disability VARCHAR(50) NULL, prisoner TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NULL, updated_at DATETIME NULL);
CREATE TABLE address (address_id INT AUTO_INCREMENT PRIMARY KEY, fosaid INT);
CREATE TABLE provinces (province_id INT PRIMARY KEY, province VARCHAR(60));
CREATE TABLE districts_client (district_id INT PRIMARY KEY, district VARCHAR(60), province_id INT);
CREATE TABLE sectors_client (sector_id INT PRIMARY KEY, sector VARCHAR(60), district_id INT);
CREATE TABLE cells_client (cell_id INT PRIMARY KEY, cell VARCHAR(60), sector_id INT);
CREATE TABLE villages (village_id INT PRIMARY KEY, village VARCHAR(60), cell_id INT);
CREATE TABLE services (id INT PRIMARY KEY, service VARCHAR(60));
CREATE TABLE clientts (mouvement_id INT AUTO_INCREMENT PRIMARY KEY, client_id INT, service_id INT, token INT, `date` DATE, `time` TIME NULL, visits VARCHAR(30) NULL, user_id INT, deleted TINYINT DEFAULT 0);
CREATE TABLE upid_patients (id INT AUTO_INCREMENT PRIMARY KEY, patient_id INT, upid VARCHAR(30), document_type VARCHAR(10) NULL, document_number VARCHAR(40) NULL, client_id INT NULL, status TINYINT NULL);
CREATE TABLE vital_sign (id INT AUTO_INCREMENT PRIMARY KEY, patient_id INT, vital_id INT, value VARCHAR(20), `date` DATE, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE diags (id INT PRIMARY KEY, english VARCHAR(120));
CREATE TABLE diag_client (id INT AUTO_INCREMENT PRIMARY KEY, client_id INT, diag_id INT, `date` DATE, deleted TINYINT DEFAULT 0);
CREATE TABLE insurances (id INT PRIMARY KEY, insurance VARCHAR(60));
CREATE TABLE insurance_patients (id INT PRIMARY KEY, insu_id INT, categorie VARCHAR(10), percentage INT);
INSERT INTO services VALUES (1,'CONSULTATION ADULTE'),(3,'OPHTALMOLOGY'),(9,'DENTISTRY');
INSERT INTO patients (patient_id,given_name,family_name,age,sex,tel,insurance_id) VALUES
 (19,'Aline','Uwase','40',2,'0788000001',1),(20,'Jean','Habimana','30',1,'0788000002',NULL),
 (21,'Divine','Mutoni','5',2,NULL,NULL),(22,'Eric','Nkusi','1990-03-04',1,NULL,NULL),(23,'Grace','Ingabire','67',2,NULL,NULL);
INSERT INTO patients (patient_id,given_name,family_name,age,sex,tel,insurance_id) VALUES
 (24,'Claire','Mukamana','1985-06-12',2,'0788000024',NULL),(25,'Patrick','Niyonzima','52',1,'0788000025',NULL),
 (26,'Sandrine','Uwera','8',2,NULL,NULL),(27,'Olivier','Habineza','33',1,'0788000027',NULL);
UPDATE patients SET nida='1199080012345678' WHERE patient_id=24;
UPDATE patients SET nida='1197012345678901' WHERE patient_id=20;
INSERT INTO upid_patients (patient_id,upid,document_type,document_number) VALUES (19,'UPID-0019','NID',NULL),(20,'UPID-0020','NID','1197012345678901'),
 (24,'UPID-0024','NID','1199080012345678'),(25,'UPID-0025','UPI','UPID-0025');
INSERT INTO insurances VALUES (1,'MUTUELLE'),(2,'RSSB'),(3,'MUSA'),(4,'PRIVE'),(5,'PRISONER');
INSERT INTO insurance_patients VALUES (1,1,'4',10),(2,2,NULL,15),(3,3,'1',0),(4,3,'2',0),(5,3,'3',0),(6,4,NULL,0),(7,5,NULL,100);
INSERT INTO address (fosaid) VALUES (1234);
INSERT INTO provinces VALUES (1,'Kigali'),(2,'East');
INSERT INTO districts_client VALUES (11,'Gasabo',1),(21,'Kayonza',2);
INSERT INTO sectors_client VALUES (111,'Kacyiru',11),(112,'Remera',11),(211,'Mukarange',21);
INSERT INTO cells_client VALUES (1111,'Kamatamu',111),(1112,'Kibaza',111);
INSERT INTO villages VALUES (11111,'Rugando',1111),(11112,'Rukiri',1111);
INSERT INTO diags VALUES (1,'Conjunctivitis'),(2,'Refractive error');
SET @t = CURDATE();
INSERT INTO clientts (client_id,service_id,token,`date`,`time`,visits,user_id) VALUES
 (19,3,1,@t,'08:10:00','V-0001',7),(20,3,2,@t,'08:25:00','V-0002',7),(21,3,3,@t,'09:00:00','V-0003',7),
 (22,3,4,@t,'09:30:00','V-0004',7),(23,9,1,@t,'09:40:00','V-0005',7),(19,3,1,DATE_SUB(@t,INTERVAL 2 DAY),'07:50:00','V-0000',7),
 (24,3,1,DATE_SUB(@t,INTERVAL 45 DAY),'08:00:00','V-0100',7),(24,3,1,DATE_SUB(@t,INTERVAL 20 DAY),'08:00:00','V-0101',7),
 (25,3,1,DATE_SUB(@t,INTERVAL 70 DAY),'08:00:00','V-0102',7),(26,1,1,DATE_SUB(@t,INTERVAL 3 DAY),'08:00:00','V-0103',7);
INSERT INTO vital_sign (patient_id,vital_id,value,`date`) VALUES (19,29,'36.8',@t),(19,30,'72',@t),(19,3,'61',@t);
INSERT INTO diag_client (client_id,diag_id,`date`) VALUES (19,1,@t);
