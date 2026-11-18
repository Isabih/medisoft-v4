<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json");

require_once __DIR__ . '/../../config/database.php';

try {
    if (!isset($_GET['patient_id'])) {
        echo json_encode(["error" => "Missing patient_id"]);
        exit;
    }

    $patient_id = (int) $_GET['patient_id'];
    $db = (new Database())->connect();

    $query = $db->prepare("
        SELECT 
            p.patient_id,
            p.beneficiary AS mother_name,
            p.age,
            p.age AS dob,
            d.district AS district,
            s.sector AS sector,
            c.cell AS cell,
            v.village AS village,
            dc.province_id AS province
        FROM patients p
        JOIN districts_client dc ON dc.district_id = p.district
        JOIN districts_client d ON p.district = d.district_id
        JOIN sectors_client s ON p.sector = s.sector_id
        JOIN cells_client c ON p.cellule = c.cell_id
        JOIN villages v ON p.village = v.village_id
        WHERE p.patient_id = :pid
    ");

    $query->execute([':pid' => $patient_id]);
    $patient = $query->fetch(PDO::FETCH_ASSOC);

    if (!$patient) {
        echo json_encode(["error" => "Patient not found"]);
        exit;
    }

    echo json_encode(["success" => true, "data" => $patient]);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}