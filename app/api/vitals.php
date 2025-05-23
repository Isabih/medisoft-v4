<?php
require_once '../config/database.php';
require_once '../controllers/VitalSignsController.php';

// Create DB connection
$database = new Database();
$dbh = $database->connect(); // returns PDO object

// ✅ Pass correct PDO instance
$controller = new VitalSignsController($dbh);
$controller->getVitalSigns();
// INSERT INTO `ncds` (`id`, `client_id`, `date_admission`, `mode_admission`, `date_erollement`, `type`, `comorbidity`, `vitael_id`, `value`, `comment`, `exam_id`, `date_debut`, `raison`, `date_raison`, `ttt`) VALUES ('2', '308', '2025-05-23', 'NCDS', '2025-05-23', 'DM2', 'HTN', '2', '10', '', '23', '2025-05-23', 'non', '2025-05-23', 'tt');