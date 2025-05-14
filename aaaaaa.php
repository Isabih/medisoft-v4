
-- with these tables i want a MVC with API and batch to check clients who are not in patients table 
-- but in clients table and then insert them into patients table but first check insurance in clients table compare with insurance in insurances table and check if its id is equal to insu_id in insurance_patients table and check categorie from clients table if insurance is MUSA check categorie else check percentage if they are equal then instead of inserting insurance from clients table, insert the id from insurance_patients table 

-- and i want to test from postman if the api is working and also test the batch to check if the clients are inserted into patients table and also check if the insurance is inserted into insurance_patients table

CREATE TABLE `clients` (
  `client_id` int NOT NULL,
  `district` varchar(50) DEFAULT NULL,
  `section` varchar(50) DEFAULT NULL,
  `sector` int DEFAULT '0',
  `cellule` varchar(30) DEFAULT NULL,
  `nida` varchar(30) NOT NULL DEFAULT '0',
  `insurance` varchar(20) NOT NULL,
  `insurance_code` varchar(30) NOT NULL,
  `num_affiliation` varchar(30) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '0',
  `categorie` varchar(30) NOT NULL,
  `famille` varchar(30) NOT NULL,
  `chef` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `beneficiary` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `serie` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `adherent` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `department_aff` varchar(30) DEFAULT NULL,
  `age` date DEFAULT NULL,
  `sex` varchar(2) DEFAULT NULL,
  `tel` varchar(20) NOT NULL,
  `police` varchar(20) DEFAULT NULL,
  `date` date NOT NULL,
  `mois` varchar(30) NOT NULL,
  `time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user` varchar(300) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `village` varchar(5000) NOT NULL,
  `cache` int NOT NULL DEFAULT '0',
  `prisoner` varchar(500) NOT NULL,
  `disability` varchar(500) NOT NULL,
  `online` int DEFAULT '0',
  `rhie_status` int NOT NULL DEFAULT '2' COMMENT '0: old data, 1: uploaded, 2: not uploaded, 3: error'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `upids` (
  `upid_id` int NOT NULL,
  `upid` varchar(50) NOT NULL,
  `document_type` varchar(50) NOT NULL,
  `document_number` varchar(100) NOT NULL,
  `client_id` int NOT NULL,
  `status` int DEFAULT '0' COMMENT '0.''Pending'',1.''Generated'',2.''Uploaded'',3.''Error''',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `patients` (
  `patient_id` int NOT NULL,
  `district` int NOT NULL,
  `section` int NOT NULL,
  `sector` int NOT NULL,
  `cellule` int NOT NULL,
  `village` int NOT NULL,
  `nida` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `famille` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `insurance_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `insurance_id` int NOT NULL,
  `department_aff` varchar(80) DEFAULT NULL,
  `beneficiary` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `chef` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `age` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `sex` int NOT NULL COMMENT '1: M, 2:F',
  `tel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `num_affiliation` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `serie` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `adherent` varchar(200) DEFAULT NULL,
  `disability` int NOT NULL DEFAULT '0',
  `prisoner` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `client_id` int NOT NULL DEFAULT '0',
  `rhie_status` int NOT NULL DEFAULT '0' COMMENT '0: old data, 1: generated, 2: uploaded, 3: error'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `upid_patients` (
  `upid_id` int NOT NULL,
  `upid` varchar(50) NOT NULL,
  `document_type` varchar(50) NOT NULL,
  `document_number` varchar(100) NOT NULL,
  `patient_id` int NOT NULL,
  `client_id` int NOT NULL,
  `status` int DEFAULT '0' COMMENT '0.''Pending'',1.''Generated'',2.''Uploaded'',3.''Error''',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `insurances` (`id`, `insurance`) VALUES
(1, 'MUSA'),
(2, 'RSSB'),
(3, 'PRIVE'),
(4, 'MMI'),
(5, 'INDIGENT'),
(6, 'PRIME'),
(7, 'UBF'),
(8, 'EDEN CARE'),
(9, 'UR'),
(16, 'SANLAM'),
(17, 'RADIANT'),
(18, 'PRISONER'),
(19, 'SAVE THE CHILDREN');


CREATE TABLE `insurance_patients` (
  `id` int NOT NULL,
  `categorie` int NOT NULL,
  `percentage` int NOT NULL DEFAULT '100',
  `insu_id` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

<!-- i want to generate upid from these table but first check if patient_id from patient table may have the upid into upid_patients table, we have an MVC with API and Batch but only with patients that have nida, so now we need to make upid with patients that their nida starts with TP as TEMPID and the document type will be TEMPID, i will attache those files i use -->
CREATE TABLE `patients` (
  `patient_id` int NOT NULL,
  `district` int NOT NULL,
  `section` int NOT NULL,
  `sector` int NOT NULL,
  `cellule` int NOT NULL,
  `village` int NOT NULL,
  `nida` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `famille` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `insurance_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `insurance_id` int NOT NULL,
  `department_aff` varchar(80) DEFAULT NULL,
  `beneficiary` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `chef` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `age` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `sex` int NOT NULL COMMENT '1: M, 2:F',
  `tel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `num_affiliation` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `serie` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `adherent` varchar(200) DEFAULT NULL,
  `disability` int NOT NULL DEFAULT '0',
  `prisoner` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `client_id` int NOT NULL DEFAULT '0',
  `rhie_status` int NOT NULL DEFAULT '0' COMMENT '0: old data, 1: generated, 2: uploaded, 3: error'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `upid_patients` (
  `upid_id` int NOT NULL,
  `upid` varchar(50) NOT NULL,
  `document_type` varchar(50) NOT NULL,
  `document_number` varchar(100) NOT NULL,
  `patient_id` int NOT NULL,
  `client_id` int NOT NULL,
  `status` int DEFAULT '0' COMMENT '0.''Pending'',1.''Generated'',2.''Uploaded'',3.''Error''',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;