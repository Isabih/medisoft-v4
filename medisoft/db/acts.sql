-- phpMyAdmin SQL Dump
-- version 5.2.1-dev+20220619.e708520a97
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 29, 2025 at 06:59 PM
-- Server version: 8.0.20
-- PHP Version: 8.1.5

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `remera`
--

-- --------------------------------------------------------

--
-- Table structure for table `acts`
--

CREATE TABLE `acts` (
  `act_id` int NOT NULL,
  `rhic` varchar(50) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `less_unit` float DEFAULT NULL,
  `great_unit` float DEFAULT NULL,
  `unit_label` varchar(100) DEFAULT NULL,
  `speciality` varchar(100) DEFAULT NULL,
  `ichi_code` varchar(50) DEFAULT NULL,
  `act_old` text,
  `act` text,
  `ta` decimal(10,2) DEFAULT NULL,
  `tb` decimal(10,2) DEFAULT NULL,
  `tc` decimal(10,2) DEFAULT NULL,
  `td` decimal(10,2) DEFAULT NULL,
  `te` decimal(10,2) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `insured` tinyint(1) DEFAULT NULL,
  `verified` varchar(10) DEFAULT NULL,
  `code` varchar(30) NOT NULL DEFAULT 'LAB-00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `acts`
--

INSERT INTO `acts` (`act_id`, `rhic`, `type`, `less_unit`, `great_unit`, `unit_label`, `speciality`, `ichi_code`, `act_old`, `act`, `ta`, `tb`, `tc`, `td`, `te`, `date`, `insured`, `verified`, `code`) VALUES
(1, 'RHIC-ANES-016', 'soins', 0, 0, '0.0-0.0 unit', 'Anaesthesia', 'ACA.DC.AE', 'Peripheral nerve block (single short) / Bloc nerveux p', 'Peripheral nerve block (single short )', '22282.81', '22906.39', '22906.39', '43938.54', '43938.54', '2023-01-03', 1, ' -   ', '0'),
(2, 'RHIC-ANES-019', 'soins', 0, 0, '0.0-0.0 unit', 'Anaesthesia', 'PZA.DC.AC', 'Sedation and analgesia / S', 'Sedation and analgesia', '15491.10', '16114.68', '16114.68', '22643.78', '22643.78', '2023-01-04', 1, ' -   ', '0'),
(3, 'RHIC-DENT-015', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAE.DB.AC', 'External bleaching - full tray per arch / Blanchiment externe - plateau complet par arcade', 'External bleaching - full tray per arch', '78507.41', '78829.40', '78829.40', '91179.34', '91179.34', '2023-01-05', 1, ' -   ', '0'),
(4, 'RHIC-DENT-016', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAE.DB.AC', 'External bleaching - chairside per arch / Blanchiment externe - au fauteuil par arcade', 'External bleaching - chairside per arch', '70227.41', '70549.40', '70549.40', '82179.34', '82179.34', '2023-01-06', 1, ' -   ', '0'),
(5, 'RHIC-DENT-017', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAE.JE.AC', 'Extraction adult / Extraction adulte', 'Extraction adult', '4789.17', '5111.17', '5111.17', '11080.55', '11080.55', '2023-01-07', 1, ' -   ', '0'),
(6, 'RHIC-DENT-020', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAE.JE.AC', 'Extraction of deciduous tooth / Extraction de dent d', 'Extraction of decidous tooth', '4297.86', '4619.85', '4619.85', '9815.26', '9815.26', '2023-01-08', 1, ' -   ', '0'),
(7, 'RHIC-DENT-022', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAE.JJ.AC', 'Extraction of retained root/s / Extraction de racine retenue', 'Extraction of retained root/s', '7149.97', '7471.96', '7471.96', '22258.76', '22258.76', '2023-01-09', 1, ' -   ', '0'),
(8, 'RHIC-DENT-025', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAB.JJ.AC', 'Frenectomy / Fr', 'Frenectomy', '3887.58', '4209.57', '4209.57', '7210.02', '7210.02', '2023-01-10', 1, ' -   ', '0'),
(9, 'RHIC-DENT-028', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAE.JG.AC', 'Gross scaling and polishing per quadrant / D', 'Gross scaling and polishing per quadrant', '8174.66', '8496.65', '8496.65', '12618.35', '12618.35', '2023-01-11', 1, ' -   ', '0'),
(10, 'RHIC-DENT-048', 'soins', 0, 0, '0.0-0.0 unit', 'Dentistry', 'KAE.MK.AC', 'Temporary filling with zoe / Obturation temporaire avec zo', 'Temporary filling with zoe', '4730.34', '5052.33', '5052.33', '8874.53', '8874.53', '2023-01-12', 1, ' -   ', '0'),
(11, 'RHIC-DERM-001', 'soins', 0, 0, '0.0-0.0 unit', 'Dermatology', 'LBF.JK.AA', 'Ablation of ingrowing nail / Ablation d\'ongle incarn', 'Ablation of ingrowing nail', '10131.84', '11839.27', '11839.27', '35409.11', '35409.11', '2023-01-13', 1, ' -   ', '0'),
(12, 'RHIC-DERM-045', 'soins', 0, 0, '0.0-0.0 unit', 'Dermatology', 'LZZ.JD.AA', 'Extraction of foreign body of skin and subcutaneous tissue / Extraction de corps ', 'Extraction of foreign body of skin and subcutaneous tissue', '6834.11', '8541.54', '8541.54', '26321.73', '26321.73', '2023-01-14', 1, ' -   ', '0'),
(13, 'RHIC-DERM-046', 'soins', 0, 0, '0.0-0.0 unit', 'Dermatology', 'LBD.JK.AA', 'Nail avulsion / Avulsion de l?ongle', 'Nail avulsion', '8759.22', '10466.65', '10466.65', '28414.24', '28414.24', '2023-01-15', 1, ' -   ', '0'),
(14, 'RHIC-OTHR-035', 'soins', 0, 0, '0.0-0.0 unit', 'ENT', 'CAE.DK.AC', 'Ear packing / Tamponnement auriculaire', 'Ear packing', '12008.73', '12703.92', '12703.92', '24683.14', '24683.14', '2023-01-16', 1, ' -   ', '0'),
(15, 'RHIC-OTHR-077', 'soins', 0, 0, '0.0-0.0 unit', 'ENT', 'CAA.JD.AA', 'Removal of foreign body from external ear / Retrait de corps ', 'Removal', '7657.10', '8352.28', '8352.28', '17848.42', '17848.42', '2023-01-17', 1, ' -   ', '0'),
(16, 'RHIC-OTHR-080', 'soins', 0, 0, '0.0-0.0 unit', 'ENT', 'JAA.JD.AA', 'Foreign body removal, nose / Retrait de corps ', 'Foreign body removal, nose', '8985.88', '9681.07', '9681.07', '18221.72', '18221.72', '2023-01-18', 1, ' -   ', '0'),
(17, 'RHIC-OTHR-081', 'soins', 0, 0, '0.0-0.0 unit', 'ENT', 'KAR.JD.AC', 'Foreign body removal, throat / Retrait de corps ', 'Foreign body removal, throat', '14039.58', '14734.77', '14734.77', '29055.19', '29055.19', '2023-01-19', 1, ' -   ', '0'),
(18, 'RHIC-EMCC-001', 'soins', 0, 0, '0.0-0.0 unit', 'Emergency/Critical Care', 'LBD.JD.AA', 'Trapped external device removal / Retrait de dispositif externe coinc', 'Trapped external device removal', '3837.84', '4461.60', '4461.60', '13552.84', '13552.84', '2023-01-20', 1, ' -   ', '0'),
(19, 'RHIC-EMCC-002', 'soins', 0, 0, '0.0-0.0 unit', 'Emergency/Critical Care', 'HT2.MC.AH', 'Basic life support (BLS) resuscitation / Support vital de base (BLS) r', 'Basic life support (BLS) resuscitation', '8762.75', '9386.51', '9386.51', '25302.49', '25302.49', '2023-01-21', 1, ' -   ', '0'),
(20, 'RHIC-EMCC-004', 'soins', 0, 0, '0.0-0.0 unit', 'Emergency/Critical Care', 'JTB.DE.AC', 'Bag-valve mask (BMV) ventilation / Ventilation au masque-valve (BMV)', 'Bag-valve mask (BMV) ventilation', '4709.85', '5333.61', '5333.61', '8000.88', '8000.88', '2023-01-22', 1, ' -   ', '0'),
(21, 'RHIC-EMCC-009', 'soins', 0, 0, '0.0-0.0 unit', 'Emergency/Critical Care', 'MRS.JG.AA', 'Initial burn debridement and dressing / D', 'Initial burn debridment and dressing', '20685.85', '21309.60', '21309.60', '31865.89', '31865.89', '2023-01-23', 1, ' -   ', '0'),
(22, 'RHIC-EMCC-010', 'soins', 0, 0, '0.0-0.0 unit', 'Emergency/Critical Care', 'JTB.ZY.ZY', 'Heimlich maneuver / Man?uvre de Heimlich', 'Haeimlich maneuver', '3213.68', '3837.43', '3837.43', '10707.80', '10707.80', '2023-01-24', 1, ' -   ', '0'),
(23, 'RHIC-EMCC-015', 'soins', 0, 0, '0.0-0.0 unit', 'Emergency/Critical Care', 'LZZ.DK.AH', 'Compression bandage / Bandage compressif', 'Compression bandage', '4235.62', '4859.37', '4859.37', '12988.30', '12988.30', '2023-01-25', 1, ' -   ', '0'),
(24, 'RHIC-CONS-002', 'consultation', 0, 0, '0.0-0.0 unit', 'Consultation', 'PZB.AA.ZZ', 'Ward visit by GP / Visite ', 'Ward visit by GP', '657.60', '674.00', '674.00', '1807.33', '1807.33', '2023-01-26', 1, ' -   ', '0'),
(25, 'RHIC-CONS-004', 'consultation', 0, 0, '0.0-0.0 unit', 'Consultation', 'PZB.AA.ZZ', 'Follow up consultations by GP / Consultations de suivi par m', 'Follow up consultations by GP', '744.77', '761.17', '761.17', '2246.57', '2246.57', '2023-01-27', 1, ' -   ', '0'),
(26, 'RHIC-CONS-006', 'consultation', 0, 0, '0.0-0.0 unit', 'Consultation', 'PZB.AA.ZZ', 'Consultation paramedical A1 / Consultation param', 'Consultation paramedical A1', '574.82', '591.22', '591.22', '1349.88', '1349.88', '2023-01-28', 1, ' -   ', '0'),
(27, 'RHIC-CONS-008', 'consultation', 0, 0, '0.0-0.0 unit', 'Consultation', 'PZB.AA.ZZ', 'Consultation by nurse A2 / Consultation par infirmi', 'Consultation by nurse A2', '430.64', '447.04', '447.04', '976.72', '976.72', '2023-01-29', 1, ' -   ', '0'),
(28, 'RHIC-CONS-009', 'consultation', 0, 0, '0.0-0.0 unit', 'Consultation', 'PZB.AA.ZZ', 'Consultation by nurse A1 / Consultation par infirmi', 'Consultation by nurse A1', '574.82', '591.22', '591.22', '1349.88', '1349.88', '2023-01-30', 1, ' -   ', '0'),
(29, 'RHIC-CONS-010', 'consultation', 0, 0, '0.0-0.0 unit', 'Consultation', 'PZB.AA.ZZ', 'Consultation by nurse A0 / Consultation par infirmi', 'Consultation by nurse A0', '574.82', '591.22', '591.22', '1349.88', '1349.88', '2023-01-31', 1, ' -   ', '0'),
(30, 'RHIC-CONS-013', 'consultation', 0, 0, '0.0-0.0 unit', 'Consultation', 'PZB.AA.ZZ', 'Consultation by a general practitioner / Consultation par m', 'Consultation by a general practioner', '1159.57', '1175.96', '1175.96', '4099.83', '4099.83', '2023-02-01', 1, ' -   ', '0'),
(31, 'RHIC-GENS-070', 'soins', 0, 0, '0.0-0.0 unit', 'General Surgery', 'LZZ.JI.AA', 'Excision of epidermoid/sebaceous cyst / Excision de kyste ', 'Excision of epidermoid/sebaceous cyst', '12531.81', '13226.00', '13226.00', '26578.09', '26578.09', '2023-02-02', 1, ' -   ', '0'),
(32, 'RHIC-HOSP-002', 'hospitalisation', 0, 0, '0.0-0.0 unit', 'Hospitalization', '', 'Hospitalization - room with one bed / Hospitalisation - chambre avec un lit', 'Hospitalization - room with one bed', '3315.99', '3414.65', '3414.65', '4576.63', '4576.63', '2023-02-03', 1, ' -   ', '0'),
(33, 'RHIC-HOSP-003', 'hospitalisation', 0, 0, '0.0-0.0 unit', 'Hospitalization', '', 'Hospitalization - room with 4 beds / Hospitalisation - chambre avec 4 lits', 'Hospitalization - room with 4 beds', '2048.79', '2147.45', '2147.45', '2992.63', '2992.63', '2023-02-04', 1, ' -   ', '0'),
(34, 'RHIC-HOSP-004', 'hospitalisation', 0, 0, '0.0-0.0 unit', 'Hospitalization', '', 'Hospitalization - room with 3 beds / Hospitalisation - chambre avec 3 lits', 'Hospitalization - room with 3 beds', '2259.99', '2358.65', '2358.65', '3256.63', '3256.63', '2023-02-05', 1, ' -   ', '0'),
(35, 'RHIC-HOSP-005', 'hospitalisation', 0, 0, '0.0-0.0 unit', 'Hospitalization', '', 'Hospitalization - room with 2 beds / Hospitalisation - chambre avec 2 lits', 'Hospitalization - room with 2 beds', '2523.99', '2622.65', '2622.65', '3586.63', '3586.63', '2023-02-06', 1, ' -   ', '0'),
(36, 'RHIC-HOSP-007', 'hospitalisation', 0, 0, '0.0-0.0 unit', 'Hospitalization', '', 'Hospital ward (more than 4 beds) / Salle commune d?hospitalisation (plus de 4 lits)', 'Hospital ward (more than 4 beds)', '500.00', '1197.05', '1197.05', '1804.63', '1804.63', '2023-02-07', 1, ' -   ', '0'),
(37, 'RHIC-SONO-014', 'soins', 0, 0, '0.0-0.0 unit', 'Imaging - Ultrasound', 'NMR.BA.BJ', 'Obstetric ultrasound by midwife / ', 'Obstetric ultrasound by midwife', '891.02', '1252.03', '1252.03', '3384.69', '3384.69', '2023-02-08', 1, ' -   ', '0'),
(38, 'RHIC-SONO-015', 'soins', 0, 0, '0.0-0.0 unit', 'Imaging - Ultrasound', 'NMR.BA.BJ', 'Obstetric ultrasound by GP / ', 'Obstetric ultrasound by GP', '1837.17', '2198.19', '2198.19', '6914.55', '6914.55', '2023-02-09', 1, ' -   ', '0'),
(39, 'RHIC-MXFS-026', 'soins', 0, 0, '0.0-0.0 unit', 'Maxillofacial Surgery', 'MRJ.LD.AH', 'Reduction of TMJ dislocation / R', 'Reduction of TMJ dislocation', '15046.76', '15741.54', '15741.54', '34334.93', '34334.93', '2023-02-10', 1, ' -   ', '0'),
(40, 'RHIC-PROC-022', 'soins', 0, 0, '0.0-0.0 unit', 'Medical Procedures', 'NTC.AB.ZZ', 'Urine dipstick / Bandelette urinaire (dipstick)', 'Urine dipstick', '1402.32', '1455.68', '1455.68', '7013.76', '7013.76', '2023-02-11', 1, ' -   ', '0'),
(41, 'RHIC-MENT-007', 'soins', 0, 0, '0.0-0.0 unit', 'Mental Health', 'PZB.AA.ZZ', 'Psychologist evaluation and testing / ', 'Psychologist evaluation and testing', '1400.51', '1416.90', '1416.90', '4132.28', '4132.28', '2023-02-12', 1, ' -   ', '0'),
(42, 'RHIC-MENT-008', 'soins', 0, 0, '0.0-0.0 unit', 'Mental Health', 'PZB.AA.ZZ', 'Individual counseling/therapy session / Conseil individuel/th', 'Individual counseling/therapy session', '1400.51', '1416.90', '1416.90', '4132.28', '4132.28', '2023-02-13', 1, ' -   ', '0'),
(43, 'RHIC-MENT-009', 'soins', 0, 0, '0.0-0.0 unit', 'Mental Health', 'PZB.AA.ZZ', 'Pediatric counseling/therapy session / Conseil/th', 'Pediatric counseling/therapy session', '1625.48', '1641.88', '1641.88', '5010.38', '5010.38', '2023-02-14', 1, ' -   ', '0'),
(44, 'RHIC-MENT-010', 'soins', 0, 0, '0.0-0.0 unit', 'Mental Health', 'PZB.AA.ZZ', 'Group therapy session / Th', 'Group therapy session', '1175.53', '1191.93', '1191.93', '3254.18', '3254.18', '2023-02-15', 1, ' -   ', '0'),
(45, 'RHIC-MENT-011', 'soins', 0, 0, '0.0-0.0 unit', 'Mental Health', 'PZB.AA.ZZ', 'Family therapy session / Th', 'Family therapy session', '1850.46', '1866.85', '1866.85', '5888.48', '5888.48', '2023-02-16', 1, ' -   ', '0'),
(46, 'RHIC-MENT-012', 'soins', 0, 0, '0.0-0.0 unit', 'Mental Health', 'PZB.AA.ZZ', 'Couples therapy session / Th', 'Couples therapy session', '1760.47', '1776.86', '1776.86', '5537.24', '5537.24', '2023-02-17', 1, ' -   ', '0'),
(47, 'RHIC-MINS-001', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'NGM.JJ.AA', 'Pediatric circumcision / Circoncision p', 'Pediatric circumcision', '14065.38', '14289.76', '14289.76', '35267.13', '35267.13', '2023-02-18', 1, ' -   ', '0'),
(48, 'RHIC-MINS-002', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'NGM.JJ.AA', 'Adult circumcision / Circoncision adulte', 'Adult circumcision', '12535.65', '12760.04', '12760.04', '27290.34', '27290.34', '2023-02-19', 1, ' -   ', '0'),
(49, 'RHIC-MINS-003', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'LZZ.JA.AH', 'Wound cleaning without dressing / Nettoyage de plaie sans pansement', 'Wound cleaning without dressing', '1460.41', '1684.80', '1684.80', '3372.42', '3372.42', '2023-02-20', 1, ' -   ', '0'),
(50, 'RHIC-MINS-004', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'LZZ.DK.AH', 'Simple wound dressing / Pansement simple', 'Simple wound dressing', '2586.77', '2811.15', '2811.15', '4596.72', '4596.72', '2023-02-21', 1, ' -   ', '0'),
(51, 'RHIC-MINS-005', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'LZZ.MK.AA', 'Simple suture / Suture simple', 'Simple suture', '3920.17', '4144.56', '4144.56', '7168.76', '7168.76', '2023-02-22', 1, ' -   ', '0'),
(52, 'RHIC-MINS-006', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'LZZ.JB.AA', 'Incision and drainage of superficial abscess / Incision et drainage d?abc', 'Incision and drainage of superficial abscess', '5244.35', '5468.73', '5468.73', '13236.73', '13236.73', '2023-02-23', 1, ' -   ', '0'),
(53, 'RHIC-MINS-008', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'LZZ.DK.AH', 'Complex dressing / Pansement complexe', 'Complex dressing', '3427.78', '3652.16', '3652.16', '5885.09', '5885.09', '2023-02-24', 1, ' -   ', '0'),
(54, 'RHIC-MINS-009', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'AAE.JD.AA', 'Drain removal / Retrait de drain', 'Drain removal ', '3919.14', '4143.53', '4143.53', '6419.19', '6419.19', '2023-02-25', 1, ' -   ', '0'),
(55, 'RHIC-MINS-010', 'soins', 0, 0, '0.0-0.0 unit', 'Minor Surgery', 'LZZ.JD.AH', 'Suture/staples removal + dressing / Retrait de points/agrafes + pansement', 'Suture/staples removal + dressing', '2344.70', '2569.09', '2569.09', '5830.52', '5830.52', '2023-02-26', 1, ' -   ', '0'),
(56, 'RHIC-NURS-001', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'JAA.LA.AC', 'Anterior nasal packing / Tamponnement nasal ant', 'Anterior nasal packing', '1991.20', '2044.56', '2044.56', '3585.18', '3585.18', '2023-02-27', 1, ' -   ', '0'),
(57, 'RHIC-NURS-002', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'SMB.RA.ZZ', 'Bed bathing care / Soins de bain au lit', 'Bed bathing care ', '4055.90', '4109.26', '4109.26', '13429.98', '13429.98', '2023-02-28', 1, ' -   ', '0'),
(58, 'RHIC-NURS-003', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'NAI.JA.AC', 'Bladder irrigation / Irrigation v', 'Bladder irrigation', '4569.22', '4622.58', '4622.58', '7458.41', '7458.41', '2023-03-01', 1, ' -   ', '0'),
(59, 'RHIC-NURS-004', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'DIA.DG.AF', 'Blood transfusion / Transfusion sanguine', 'Blood transfusion', '2769.80', '2823.16', '2823.16', '10470.96', '10470.96', '2023-03-02', 1, ' -   ', '0'),
(60, 'RHIC-NURS-005', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'DIA.AH.XA', 'Capillary blood sugar / Mesure glyc', 'Capillary blood sugar', '1071.69', '1125.05', '1125.05', '2159.83', '2159.83', '2023-03-03', 1, ' -   ', '0'),
(61, 'RHIC-NURS-006', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'UEP.RG.ZZ', 'Change of perfusion / Changement de perfusion', 'Change of perfusion', '448.65', '502.01', '502.01', '1108.39', '1108.39', '2023-03-04', 1, ' -   ', '0'),
(62, 'RHIC-NURS-007', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PTB.SN.AC', 'Colostomy care /ileostomy change / Soins de stomie / changement d?il', 'Colostomy care /ileostomy change', '6744.32', '6797.68', '6797.68', '9822.65', '9822.65', '2023-03-05', 1, ' -   ', '0'),
(63, 'RHIC-NURS-008', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PTB.SN.AC', 'Colostomy care /ileostomy care / Soins de stomie / entretien d?il', 'Colostomy care /ileostomy care ', '2703.91', '2757.27', '2757.27', '5430.90', '5430.90', '2023-03-06', 1, ' -   ', '0'),
(64, 'RHIC-NURS-009', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.DA.AC', 'Continuous enteral feeding / Nutrition ent', 'Continuous enteral feeding', '1691.86', '1745.22', '1745.22', '4330.85', '4330.85', '2023-03-07', 1, ' -   ', '0'),
(65, 'RHIC-NURS-010', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'CAE.JA.AC', 'Ear irrigation / Irrigation auriculaire', 'Ear irrigation ', '4437.69', '4491.05', '4491.05', '15556.07', '15556.07', '2023-03-08', 1, ' -   ', '0'),
(66, 'RHIC-NURS-011', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'KBW.JA.AC', 'Enema / Lavement', 'Enema', '8350.30', '8403.66', '8403.66', '11568.28', '11568.28', '2023-03-09', 1, ' -   ', '0'),
(67, 'RHIC-NURS-012', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.DA.AC', 'Enteral feeding / Nutrition ent', 'Enteral feeding', '1072.72', '1126.08', '1126.08', '2535.18', '2535.18', '2023-03-10', 1, ' -   ', '0'),
(68, 'RHIC-NURS-013', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'KBF.JA.AC', 'Gastric irrigation / Irrigation gastrique', 'Gastric irrigation', '1637.51', '1690.87', '1690.87', '4271.78', '4271.78', '2023-03-11', 1, ' -   ', '0'),
(69, 'RHIC-NURS-014', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'UA1.RB.ZZ', 'Non occupied bed making / Refaire le lit non occup', 'Non occupied bed making ', '2136.06', '2189.42', '2189.42', '3690.99', '3690.99', '2023-03-12', 1, ' -   ', '0'),
(70, 'RHIC-NURS-015', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'UA1.RB.ZZ', 'Occupied bed making / Refaire le lit occup', 'Occupied bed making ', '3502.51', '3555.87', '3555.87', '8441.01', '8441.01', '2023-03-13', 1, ' -   ', '0'),
(71, 'RHIC-NURS-016', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.DB.AE', 'Administration of Medication (IV, IM, SC, IR, ID) - Pediatric / Administration de m', 'Admnistration of Medication (IV, IM, SC, IR, ID)  - Pediatric', '855.69', '909.04', '909.04', '1925.04', '1925.04', '2023-03-14', 1, ' -   ', '0'),
(72, 'RHIC-NURS-017', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.DB.AE', 'Administration of Medication (IV, IM, SC, IR, ID) - Adult / Administration de m', 'Admnistration of Medication (IV, IM, SC, IR, ID)  - Adult', '750.84', '804.20', '804.20', '1586.54', '1586.54', '2023-03-15', 1, ' -   ', '0'),
(73, 'RHIC-NURS-018', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'JAA.JA.AC', 'Nasal douching / Irrigation nasale', 'Nasal douching ', '2639.71', '2693.07', '2693.07', '3489.98', '3489.98', '2023-03-16', 1, ' -   ', '0'),
(74, 'RHIC-NURS-019', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'KBF.DL.AC', 'Naso/orogastric tube insertion / Insertion de sonde naso- ou orogastrique', 'Naso/orogastric tube insertion', '2112.37', '2165.73', '2165.73', '4039.46', '4039.46', '2023-03-17', 1, ' -   ', '0'),
(75, 'RHIC-NURS-020', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'JZZ.DB.AC', 'Nebulization / N', 'Nebulization', '5744.68', '5798.04', '5798.04', '16172.82', '16172.82', '2023-03-18', 1, ' -   ', '0'),
(76, 'RHIC-NURS-021', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.DA.AF', 'Parenteral feeding / Alimentation parent', 'Parenteral feeding', '1669.34', '1722.70', '1722.70', '3183.68', '3183.68', '2023-03-19', 1, ' -   ', '0'),
(77, 'RHIC-NURS-022', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZX.SE.ZZ', 'Patient external warming/cooling / R', 'Patient external warming/cooling', '891.96', '945.32', '945.32', '2338.71', '2338.71', '2023-03-20', 1, ' -   ', '0'),
(78, 'RHIC-NURS-023', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'IZD.DL.AF', 'Peripheral line insertion - adult / Pose de voie p', 'Peripheral line insertion - adult', '1443.63', '1496.99', '1496.99', '2938.34', '2938.34', '2023-03-21', 1, ' -   ', '0'),
(79, 'RHIC-NURS-024', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'IZD.DL.AF', 'Peripheral line insertion - ped/neo / Pose de voie p', 'Peripheral line insertion - ped/neo', '1815.60', '1868.96', '1868.96', '3716.89', '3716.89', '2023-03-22', 1, ' -   ', '0'),
(80, 'RHIC-NURS-025', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.TH.ZZ', 'Post mortem care / Soins post-mortem', 'Post mortem care', '8571.04', '8624.40', '8624.40', '13950.29', '13950.29', '2023-03-23', 1, ' -   ', '0'),
(81, 'RHIC-NURS-026', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.TH.ZZ', 'Post mortem care and dead body formolization / Soins post-mortem et formolisation du corps', 'Post mortem care and dead body formolization', '10497.35', '10550.71', '10550.71', '17506.59', '17506.59', '2023-03-24', 1, ' -   ', '0'),
(82, 'RHIC-NURS-027', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.AE.AH', 'Post partum care to the mother / Soins post-partum ', 'Post partum care to the mother  ', '2378.46', '2431.81', '2431.81', '3206.00', '3206.00', '2023-03-25', 1, ' -   ', '0'),
(83, 'RHIC-NURS-028', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.AE.AH', 'Post partum care to the newborn / Soins post-partum au nouveau-n', 'Post partum care to the newborn ', '1297.94', '1351.30', '1351.30', '2031.52', '2031.52', '2023-03-26', 1, ' -   ', '0'),
(84, 'RHIC-NURS-029', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'RWA.RDA.JB.AC', 'Suctioning / Aspiration', 'Suctioning', '3438.49', '3491.85', '3491.85', '4507.91', '4507.91', '2023-03-27', 1, ' -   ', '0'),
(85, 'RHIC-NURS-030', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'DIA.AH.XA', 'Adult blood sampling / Pr', 'Adult blood sampling', '861.98', '915.34', '915.34', '1707.35', '1707.35', '2023-03-28', 1, ' -   ', '0'),
(86, 'RHIC-NURS-031', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'DIA.AH.XA', 'Pediatric blood sampling / Pr', 'Pediatric blood sampling', '1413.32', '1466.68', '1466.68', '2905.40', '2905.40', '2023-03-29', 1, ' -   ', '0'),
(87, 'RHIC-NURS-032', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZX.AH.ZZ', 'Swab taking / Pr', 'Swab taking', '646.10', '699.46', '699.46', '1697.24', '1697.24', '2023-03-30', 1, ' -   ', '0'),
(88, 'RHIC-NURS-033', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PTC.SN.AC', 'Tracheostomy care / Soins de trach', 'Tracheostomy care ', '1367.10', '1420.46', '1420.46', '2855.16', '2855.16', '2023-03-31', 1, ' -   ', '0'),
(89, 'RHIC-NURS-034', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'PZA.DD.AC', 'Oxygen administration / Administration d?oxyg', 'Oxygen admnistration', '1994.83', '2048.19', '2048.19', '2414.79', '2414.79', '2023-04-01', 1, ' -   ', '0'),
(90, 'RHIC-NURS-036', 'soins', 0, 0, '0.0-0.0 unit', 'Nursing', 'NAI.JB.AC', 'Urinary catheter insertion / Pose de sonde urinaire', 'Urinary catheter insertion', '4114.17', '4167.52', '4167.52', '6215.33', '6215.33', '2023-04-02', 1, ' -   ', '0'),
(91, 'RHIC-OBGY-001', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'HT2.MC.AH', 'Neonatal resuscitation / R', 'Neonatal ressuscitation', '7247.51', '7871.27', '7871.27', '21764.99', '21764.99', '2023-04-03', 1, ' -   ', '0'),
(92, 'RHIC-OBGY-003', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.LD.AA', 'Acute inversion of the uterus, vaginal correction / Inversion aigu', 'Acute inversion of the uterus, vaginal correction', '15033.87', '15423.45', '15423.45', '23902.09', '23902.09', '2023-04-04', 1, ' -   ', '0'),
(93, 'RHIC-OBGY-004', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.JF.AC', 'Assisted vaginal delivery / Accouchement vaginal assist', 'Assisted vaginal delivery', '11329.75', '11719.33', '11719.33', '27165.87', '27165.87', '2023-04-05', 1, ' -   ', '0'),
(94, 'RHIC-OBGY-005', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NMH.JB.AA', 'Bartholin abscess incision / Incision d?abc', 'Bartholin abscess incision', '10733.89', '11123.47', '11123.47', '17886.24', '17886.24', '2023-04-06', 1, ' -   ', '0'),
(95, 'RHIC-OBGY-016', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'RWA.PZA.AA.ZZ', 'Care of newborn (delivered elsewhere) / Soins du nouveau-n', 'Care of newborn (delivered elsewhere)', '3746.67', '4136.25', '4136.25', '6994.84', '6994.84', '2023-04-07', 1, ' -   ', '0'),
(96, 'RHIC-OBGY-017', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NMF.MK.AC', 'Cervical tear repair / Suture de d', 'Cervical tear repair', '18230.74', '18620.32', '18620.32', '37830.35', '37830.35', '2023-04-08', 1, ' -   ', '0'),
(97, 'RHIC-OBGY-035', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.JE.AC', 'Dilatation & curettage / Dilatation et curetage', 'Dilatation & curetage', '9777.04', '10166.62', '10166.62', '25106.64', '25106.64', '2023-04-09', 1, ' -   ', '0'),
(98, 'RHIC-OBGY-038', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'PAW.FA.AA', 'Episiotomy suture without perineal tear / Suture d?', 'Episiotomy suture without perineal tear', '11015.27', '11404.85', '11404.85', '18186.08', '18186.08', '2023-04-10', 1, ' -   ', '0'),
(99, 'RHIC-OBGY-043', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'PAW.MK.AA', 'First /second degree perineal tear suturing / Suture de d', 'First /second degree perineal tear suturing', '11015.27', '11404.85', '11404.85', '18186.08', '18186.08', '2023-04-11', 1, ' -   ', '0'),
(100, 'RHIC-OBGY-052', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.DL.AC', 'Insertion of intrauterine contraceptive device / Insertion de dispositif contraceptif intra-ut', 'Insertion of intrauterine contraceptive device', '5968.23', '6357.81', '6357.81', '14786.69', '14786.69', '2023-04-12', 1, ' -   ', '0'),
(101, 'RHIC-OBGY-053', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.JD.AA', 'Removal of intrauterine contraceptive device / Retrait de dispositif contraceptif intra-ut', 'Removal of intrauterine contraceptive device', '3314.16', '3703.74', '3703.74', '8651.93', '8651.93', '2023-04-13', 1, ' -   ', '0'),
(102, 'RHIC-OBGY-055', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.AI.AH', 'Labor monitoring / Surveillance du travail', 'Labor monitoring', '17500.33', '17889.91', '17889.91', '39640.35', '39640.35', '2023-04-14', 1, ' -   ', '0'),
(103, 'RHIC-OBGY-067', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NMM.JE.AC', 'Manual removal of retaining placenta / Ablation manuelle du placenta retenu', 'Manual removal of retaining placenta', '9966.04', '10355.62', '10355.62', '17015.89', '17015.89', '2023-04-15', 1, ' -   ', '0'),
(104, 'RHIC-OBGY-068', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.JB.AC', 'Manual vacuum aspiration / Aspiration manuelle sous vide', 'Manual vacuum aspiration', '8155.10', '8544.68', '8544.68', '15761.50', '15761.50', '2023-04-16', 1, ' -   ', '0'),
(105, 'RHIC-OBGY-070', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'LAE.JD.AE', 'Insertion of subdermal contraceptive implant / Insertion d?implant contraceptif sous-cutan', 'Insertion of subdermal contraceptive implant', '4150.80', '4540.38', '4540.38', '8505.15', '8505.15', '2023-04-17', 1, ' -   ', '0'),
(106, 'RHIC-OBGY-071', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'LAE.JD.AE', 'Removal of subdermal contraceptive implant / Retrait d?implant contraceptif sous-cutan', 'Removal of subdermal contraceptive implant', '4150.80', '4540.38', '4540.38', '8505.15', '8505.15', '2023-04-18', 1, ' -   ', '0'),
(107, 'RHIC-OBGY-105', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'RWA.PZA.MC.AH', 'Resuscitation of newborn / R', 'Resuscitation of newborn', '8017.98', '8407.56', '8407.56', '17014.68', '17014.68', '2023-04-19', 1, ' -   ', '0'),
(108, 'RHIC-OBGY-108', 'soins', 0, 0, '0.0-0.0 unit', 'Ob/Gyn', 'NME.JF.AC', 'Spontaneous vaginal delivery / Accouchement vaginal spontan', 'Spontaneous vaginal delivery', '11735.82', '12125.40', '12125.40', '34717.64', '34717.64', '2023-04-20', 1, ' -   ', '0'),
(109, 'RHIC-ONCO-008', 'soins', 0, 0, '0.0-0.0 unit', 'Oncology', 'NMF.GA.AC', 'Loop electrosurgical excision procedure / Proc', 'Loop electrosurgical excision procedure', '5489.88', '5714.26', '5714.26', '16753.50', '16753.50', '2023-04-21', 1, ' -   ', '0'),
(110, 'RHIC-ONCO-009', 'soins', 0, 0, '0.0-0.0 unit', 'Oncology', 'LZZ.GA.AH', 'Thermal ablation therapy / Th', 'Thermal ablation therapy', '3605.06', '3829.44', '3829.44', '11454.90', '11454.90', '2023-04-22', 1, ' -   ', '0'),
(111, 'RHIC-ONCO-010', 'soins', 0, 0, '0.0-0.0 unit', 'Oncology', 'RWA.NMF.AE.AH', 'Visual inspection with acetic acid / Inspection visuelle avec acide ac', 'Visual inspection with acetic acid', '2366.85', '2591.24', '2591.24', '7942.42', '7942.42', '2023-04-23', 1, ' -   ', '0'),
(112, 'RHIC-OPTH-009', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BTB.AB.ZZ', 'Automatic perimetry / P', 'Automatic perimetry', '5208.50', '6525.15', '6525.15', '24371.86', '24371.86', '2023-04-24', 1, ' -   ', '0'),
(113, 'RHIC-OPTH-013', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BAA.JI.AA', 'Chalazion drainage / Drainage de chalazion', 'Chalazion drainage', '4475.57', '5742.43', '5742.43', '17707.75', '17707.75', '2023-04-25', 1, ' -   ', '0'),
(114, 'RHIC-OPTH-016', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BTB.AC.ZZ', 'Colour vision testing / Test de vision des couleurs', 'Colour vision testing', '3008.45', '4325.10', '4325.10', '12205.57', '12205.57', '2023-04-26', 1, ' -   ', '0'),
(115, 'RHIC-OPTH-028', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BAA.GA.AH', 'Epilation / ', 'Epilation', '8234.17', '10767.88', '10767.88', '20804.53', '20804.53', '2023-04-27', 1, ' -   ', '0'),
(116, 'RHIC-OPTH-034', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BZZ.JD.AH', 'Removal of superficial foreign body from the eye / Retrait de corps ', 'Removal of superficial foreign body from the eye', '5660.04', '6976.69', '6976.69', '12983.05', '12983.05', '2023-04-28', 1, ' -   ', '0'),
(117, 'RHIC-OPTH-039', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BTB.AB.ZZ', 'Goldman visual field exam / Examen du champ visuel Goldman', 'Goldman visual field exam', '3678.77', '4995.43', '4995.43', '16395.08', '16395.08', '2023-04-29', 1, ' -   ', '0'),
(118, 'RHIC-OPTH-058', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BTB.AA.ZZ', 'Low vision assessment / ', 'Low vision assesment', '5208.50', '6525.15', '6525.15', '24371.86', '24371.86', '2023-04-30', 1, ' -   ', '0'),
(119, 'RHIC-OPTH-076', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BCD.JK.AA', 'Probing and syringing / Sondage et irrigation des conduits lacrymaux', 'Probing and syringing', '11562.53', '14096.25', '14096.25', '33439.81', '33439.81', '2023-05-01', 1, ' -   ', '0'),
(120, 'RHIC-OPTH-078', 'soins', 0, 0, '0.0-0.0 unit', 'Ophthalmology', 'BZZ.AA.AH', 'Refraction / R', 'Refraction', '3317.51', '4634.16', '4634.16', '14453.98', '14453.98', '2023-05-02', 1, ' -   ', '0'),
(121, 'RHIC-PHYS-001', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'HTM.PG.ZZ', 'Aerobic exercises / Exercices a', 'Aerobic exercises', '4274.01', '4650.79', '4650.79', '12088.29', '12088.29', '2023-05-03', 1, ' -   ', '0'),
(122, 'RHIC-PHYS-008', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'AXA.SE.AH', 'Cryotherapy / Cryoth', 'Cryotherapy', '2934.38', '3311.16', '3311.16', '7464.36', '7464.36', '2023-05-04', 1, ' -   ', '0'),
(123, 'RHIC-PHYS-018', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'MU2.SC.BP', 'Electrotherapy: electrical stimulation / ', 'Electrotherapy: electrical stimulation', '4059.26', '4436.04', '4436.04', '11854.86', '11854.86', '2023-05-05', 1, ' -   ', '0'),
(124, 'RHIC-PHYS-022', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'MRM.SD.BQ', 'Electrotherapy: infrared (ir) / ', 'Electrotherapy: infrared (ir)', '2092.94', '2469.72', '2469.72', '6549.75', '6549.75', '2023-05-06', 1, ' -   ', '0'),
(125, 'RHIC-PHYS-023', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'LZZ.SC.BP', 'Electrotherapy: ionisation / ', 'Electrotherapy: ionisation', '3384.33', '3761.11', '3761.11', '9220.56', '9220.56', '2023-05-07', 1, ' -   ', '0'),
(126, 'RHIC-PHYS-026', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'AXA.SC.BP', 'Electrotherapy: tens/ pain relief / ', 'Electrotherapy: tens/ pain relief', '2542.89', '2919.67', '2919.67', '8305.95', '8305.95', '2023-05-08', 1, ' -   ', '0'),
(127, 'RHIC-PHYS-057', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'JTB.JB.ZZ', 'Chest physiotherapy / Physioth', 'Chest physiotherapy', '5177.22', '5554.01', '5554.01', '14970.72', '14970.72', '2023-05-09', 1, ' -   ', '0'),
(128, 'RHIC-PHYS-070', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'MIS.PC.ZZ', 'Soft tissue manipulation of 1 upper limb / Manipulation des tissus mous d?un membre sup', 'Soft tissue manipulation of 1 upper limb', '4174.08', '4550.86', '4550.86', '10078.99', '10078.99', '2023-05-10', 1, ' -   ', '0'),
(129, 'RHIC-PHYS-072', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'MIS.PC.ZZ', 'Soft tissue manipulation of 1 lower limb / Manipulation des tissus mous d?un membre inf', 'Soft tissue manipulation of 1 lower limb', '4624.03', '5000.82', '5000.82', '11835.19', '11835.19', '2023-05-11', 1, ' -   ', '0'),
(130, 'RHIC-PHYS-078', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'MAS.PC.ZZ', 'Neck soft tissue manipulation / Manipulation des tissus mous du cou', 'Neck soft tissue manipulation', '2657.89', '3034.67', '3034.67', '8430.95', '8430.95', '2023-05-12', 1, ' -   ', '0'),
(131, 'RHIC-PHYS-106', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'MRJ.PB.AH', 'Translatory mobilization (traction): one joint / Mobilisation translationnelle (traction) : une articulation', 'Translatory mobilization (traction): one joint', '2542.89', '2919.67', '2919.67', '8305.95', '8305.95', '2023-05-13', 1, ' -   ', '0'),
(132, 'RHIC-PHYS-107', 'soins', 0, 0, '0.0-0.0 unit', 'Physiotherapy', 'MRJ.PB.AH', 'Translatory mobilization (traction): three or more joints / Mobilisation translationnelle (traction) : trois articulations ou plus', 'Translatory mobilization (traction): three or more joints ', '5432.40', '5809.18', '5809.18', '19049.45', '19049.45', '2023-05-14', 1, ' -   ', '0'),
(133, 'RHIC-PLAS-147', 'soins', 0, 0, '0.0-0.0 unit', 'Plastic Surgery', 'MGB.JN.AA', 'Ray amputation one finger / Amputation d?un doigt', 'Ray amputation one finger', '42526.39', '43220.78', '43220.78', '74794.60', '74794.60', '2023-05-15', 1, ' -   ', '0'),
(134, 'RLTC-BACT-008', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Bacteriology', '664-3', 'Gram stain / Frottis Gram', 'Gram stain', '169.00', '425.00', '425.00', '485.00', '485.00', '2023-05-16', 1, ' -   ', '0'),
(135, 'RLTC-BACT-010', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Bacteriology', '', 'Cervical/vaginal/urethral swab / Frottis cervico-vaginal/ur', 'Cervical/vaginal/urethral swab', '203.00', '505.00', '505.00', '580.00', '580.00', '2023-05-17', 1, ' -   ', '0'),
(136, 'RLTC-BACT-014', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Bacteriology', '', 'Cervical/vaginal/urethral swab with staining / Frottis cervico-vaginal/ur', 'Cervical/vaginal/urethral swab with staining', '304.00', '760.00', '760.00', '875.00', '875.00', '2023-05-18', 1, ' -   ', '0'),
(137, 'RLTC-BACT-018', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Bacteriology', '98406-2', 'Sputum for AFB (Ziehl-Neelsen stain) / Examen des crachats pour bacilles acido-alcoolo r', 'Sputum for AFB (Ziehl-Neelsen stain)', '1000.00', '2500.00', '2500.00', '2875.00', '2875.00', '2023-05-19', 1, ' -   ', '0'),
(138, 'RLTC-BACT-022', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Bacteriology', '24356-8', 'Urinalysis microscopic panel (Urine sed) / Analyse microscopique d?urine (s', 'Urinalysis microscopic panel (Urine sed)', '236.00', '590.00', '590.00', '680.00', '680.00', '2023-05-20', 1, ' -   ', '0'),
(139, 'RLTC-CHEM-015', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '1751-7', 'Qualitative dipstick glucose / Bandelette urinaire qualitative pour glucose', 'Qualitative dipstick glucose', '236.00', '590.00', '590.00', '680.00', '680.00', '2023-05-21', 1, ' -   ', '0'),
(140, 'RLTC-CHEM-017', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '1751-7', 'Qualitative dipstick albumin/protein / Bandelette urinaire qualitative pour albumine/prot', 'Qualitative dipstick albumin/protein', '236.00', '590.00', '590.00', '680.00', '680.00', '2023-05-22', 1, ' -   ', '0'),
(141, 'RLTC-CHEM-073', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '38483-4', 'CREATININE / Cr', 'CREATININE', '675.00', '1690.00', '1690.00', '1940.00', '1940.00', '2023-05-23', 1, ' -   ', '0'),
(142, 'RLTC-CHEM-100', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '154895', 'GAMMA GT / Gamma-GT', 'GAMMA  GT', '823.00', '2055.00', '2055.00', '2365.00', '2365.00', '2023-05-24', 1, ' -   ', '0'),
(143, 'RLTC-CHEM-102', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '2339-0', 'GLUCOSE GEN 3 / Glucose (G', 'GLUCOSE GEN 3', '439.00', '1100.00', '1100.00', '1260.00', '1260.00', '2023-05-25', 1, ' -   ', '0'),
(144, 'RLTC-CHEM-180', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '27344-1', 'SGOT ? ASAT* / SGOT ? ASAT*', 'SGOT ? ASAT*', '823.00', '2055.00', '2055.00', '2365.00', '2365.00', '2023-05-26', 1, ' -   ', '0'),
(145, 'RLTC-CHEM-181', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '1742-6', 'SGPT ?ALAT* / SGPT ? ALAT*', 'SGPT ?ALAT*', '823.00', '2055.00', '2055.00', '2365.00', '2365.00', '2023-05-27', 1, ' -   ', '0'),
(146, 'RLTC-CHEM-212', 'laboratoire', 0, 0, '0.0-0.0 unit', 'BIOCHEMISTRY ', '22738-9', 'UREA / Ur', 'UREA', '675.00', '1690.00', '1690.00', '1940.00', '1940.00', '2023-05-28', 1, ' -   ', '0'),
(147, 'RLTC-HEMA-009', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '882-1', 'ABO and Rh Blood Group Test / Groupe sanguin ABO et Rh', 'ABO and Rh Blood Group Test', '169.00', '425.00', '425.00', '485.00', '485.00', '2023-05-29', 1, ' -   ', '0'),
(148, 'RLTC-HEMA-010', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '33271-8', 'BLOOD THIN SMEAR / Frottis sanguin mince', 'BLOOD THIN SMEAR ', '270.00', '675.00', '675.00', '775.00', '775.00', '2023-05-30', 1, ' -   ', '0'),
(149, 'RLTC-HEMA-015', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '30341-2', 'ERYTHROCYTE SEDIMENTATION RATE / Vitesse de s', 'ERYTHROCYTE SEDIMENTATION RATE ', '439.00', '1100.00', '1100.00', '1260.00', '1260.00', '2023-05-31', 1, ' -   ', '0'),
(150, 'RLTC-HEMA-089', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '58410-2', 'HEMATOCRIT / H', 'HEMATOCRIT', '169.00', '425.00', '425.00', '485.00', '485.00', '2023-06-01', 1, ' -   ', '0'),
(151, 'RLTC-HEMA-090', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '58410-2', 'Hemoglobin / H', 'Hemoglobin', '236.00', '590.00', '590.00', '680.00', '680.00', '2023-06-02', 1, ' -   ', '0'),
(152, 'RLTC-HEMA-091', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '58410-2', 'PLATELETS / Plaquettes', 'PLATELETS', '169.00', '425.00', '425.00', '485.00', '485.00', '2023-06-03', 1, ' -   ', '0'),
(153, 'RLTC-HEMA-092', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '58410-2', 'WHITE BLOOD CELL COUNT / Num', 'WHITE BLOOD CELL COUNT', '169.00', '425.00', '425.00', '485.00', '485.00', '2023-06-04', 1, ' -   ', '0'),
(154, 'RLTC-HEMA-093', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '58410-2', 'RETICULOCYTE / R', 'RETICULOCYTE', '169.00', '425.00', '425.00', '485.00', '485.00', '2023-06-05', 1, ' -   ', '0'),
(155, 'RLTC-HEMA-094', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '58410-2', 'Red Blood Cell / Globules rouges', 'Red Blood Cell', '169.00', '425.00', '425.00', '485.00', '485.00', '2023-06-06', 1, ' -   ', '0'),
(156, 'RLTC-HEMA-095', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '58410-2', 'FULL BLOOD COUNT / Num', 'FULL BLOOD COUNT ', '1500.00', '3750.00', '3750.00', '5465.00', '5465.00', '2023-06-07', 1, ' -   ', '0'),
(157, 'RLTC-HEMA-108', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Hematology ', '75301', 'PREGNANCY TEST / Test de grossesse', 'PREGNANCY TEST', '1013.00', '2530.00', '2530.00', '2590.00', '2590.00', '2023-06-08', 1, ' -   ', '0'),
(158, 'RLTC-SERO-065', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Immuno-Serology', '21030-2', 'SYPHILIS (VDRL/RPR) / Syphilis (VDRL/RPR)', 'SYPHILIS (VDRL/RPR)', '203.00', '450.00', '450.00', '580.00', '580.00', '2023-06-09', 1, ' -   ', '0'),
(159, 'RLTC-PARA-008', 'laboratoire', 0, 0, '0.0-0.0 unit', 'Parasitology', '47531-9', 'STOOL DIRECT EXAM / Examen direct des selles', 'STOOL  DIRECT EXAM', '203.00', '505.00', '505.00', '580.00', '580.00', '2023-06-10', 1, ' -   ', '0'),
(160, 'RHIC-ADMN-002', 'ambulance', 0, 0, '0.0-0.0 unit', 'ADMINISTRATION', '', 'Ambulance per 1km / Ambulance par km', 'Ambulance per 1km', '500.00', '800.00', '800.00', '1200.00', '1200.00', '2023-06-11', 1, ' -   ', '0'),
(161, 'RHIC-ADMN-003', 'soins', 0, 0, '0.0-0.0 unit', 'ADMINISTRATION', '', 'Oxygen per hour / Oxyg', 'Oxygen per hour', '600.00', '800.00', '800.00', '1200.00', '1200.00', '2023-06-12', 1, ' -   ', '0'),
(162, 'RHIC-ADMN-004', 'soins', 0, 0, '0.0-0.0 unit', 'ADMINISTRATION', '', 'MEDICAL EXPERTISE / Expertise m', 'MEDICAL EXPERTISE', '3500.00', '5000.00', '5000.00', '7500.00', '7500.00', '2023-06-13', 1, ' -   ', '0'),
(163, 'RHIC-ADMN-005', 'soins', 0, 0, '0.0-0.0 unit', 'ADMINISTRATION', '', 'MEDICAL REPORT / Rapport m', 'MEDICAL REPORT', '3500.00', '5000.00', '5000.00', '7500.00', '7500.00', '2023-06-14', 1, ' -   ', '0'),
(164, 'RHIC-ADMN-006', 'soins', 0, 0, '0.0-0.0 unit', 'ADMINISTRATION', '', 'MORGUE PER DAY / Morgue par jour', 'MORGUE PER DAY', '18000.00', '18000.00', '18000.00', '18000.00', '18000.00', '2023-06-15', 1, ' -   ', '0'),
(165, 'RHIC-ADMN-007', 'soins', 0, 0, '0.0-0.0 unit', 'ADMINISTRATION', '', 'COMPLETE AUTOPSY ACT / Autopsie compl', 'COMPLETE AUTOPSY ACT', '22320.00', '32320.00', '32320.00', '42320.00', '42320.00', '2023-06-16', 1, ' -   ', '0'),
(166, '', '', 0, 0, '', '', '', '', '', '0.00', '0.00', '0.00', '0.00', '0.00', '0000-00-00', 0, '', '');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `acts`
--
ALTER TABLE `acts`
  ADD PRIMARY KEY (`act_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `acts`
--
ALTER TABLE `acts`
  MODIFY `act_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=167;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
