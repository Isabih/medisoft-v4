<?php
try {
    $start = microtime(true);
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=openmrs_backup;charset=utf8", "root", "raymond1");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql = "
            SELECT 
                p.patient_id as id, 
                (SELECT identifier FROM patient_identifier WHERE patient_id = p.patient_id AND identifier_type = 4 AND voided = 0 LIMIT 1) as tracnet_id,
                (SELECT identifier FROM patient_identifier WHERE patient_id = p.patient_id AND identifier_type = 5 AND voided = 0 LIMIT 1) as nid_number,
                pn.given_name, 
                pn.middle_name, 
                pn.family_name, 
                pr.gender, 
                pr.birthdate, 
                pr.dead, 
                pr.death_date,
                (SELECT date_enrolled FROM patient_program pp2 WHERE pp2.patient_id = p.patient_id AND pp2.program_id = 2 AND pp2.voided = 0 AND pp2.date_enrolled <= '2026-06-16 23:59:59' ORDER BY pp2.date_enrolled DESC LIMIT 1) as enroll_date,
                (SELECT date_completed FROM patient_program pp2 WHERE pp2.patient_id = p.patient_id AND pp2.program_id = 2 AND pp2.voided = 0 AND pp2.date_enrolled <= '2026-06-16 23:59:59' ORDER BY pp2.date_enrolled DESC LIMIT 1) as exit_date
            FROM patient p
            JOIN person pr ON p.patient_id = pr.person_id
            LEFT JOIN person_name pn ON pr.person_id = pn.person_id AND pn.preferred = 1
            WHERE p.voided = 0 AND pr.voided = 0
              AND p.patient_id IN (SELECT DISTINCT patient_id FROM patient_program WHERE program_id = 2 AND voided = 0 AND date_enrolled <= '2026-06-16 23:59:59')
            LIMIT 10
    ";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $end = microtime(true);
    echo "Time taken: " . ($end - $start) . " seconds\n";
    echo "Rows: " . count($rows) . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
