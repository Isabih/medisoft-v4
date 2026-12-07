<?php
header('Content-Type: application/json');
// 25 Nov 2026: logged-in users only (patient-level data), and only valid YYYY-MM-DD dates.
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo json_encode(['status' => 'error', 'message' => 'Your session has ended. Log in again.']); exit; }
session_write_close();
foreach (['from_date', 'to_date'] as $hzK) {
    if (isset($_GET[$hzK]) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET[$hzK])) { http_response_code(400); echo json_encode(['status' => 'error', 'message' => 'Invalid date']); exit; }
}
include '../../link2.php';

$pdo = (new Database())->connect();

$from = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days'));
$to   = isset($_GET['to_date'])   ? $_GET['to_date']   : date('Y-m-d');

try {

    // 1. ANC New Registrations — all first visits
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT patient_id) FROM anc_followup
        WHERE visit_label = 'First Visit'
          AND followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[1] = (int)$s->fetchColumn();

    // 2,3,4. Age groups at first visit (age calculated at service date)
    $s = $pdo->prepare("
        SELECT
          SUM(CASE WHEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(p.age,'%Y-%m-%d'), f.followup_date) < 14 THEN 1 ELSE 0 END)          AS u14,
          SUM(CASE WHEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(p.age,'%Y-%m-%d'), f.followup_date) BETWEEN 14 AND 17 THEN 1 ELSE 0 END) AS a1417,
          SUM(CASE WHEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(p.age,'%Y-%m-%d'), f.followup_date) BETWEEN 18 AND 19 THEN 1 ELSE 0 END) AS a1819
        FROM anc_followup f
        JOIN patients p ON f.patient_id = p.patient_id
        WHERE f.visit_label = 'First Visit'
          AND f.followup_date BETWEEN :f AND :t
          AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $ages = $s->fetch(PDO::FETCH_ASSOC);
    $r[2] = (int)($ages['u14']   ?? 0);
    $r[3] = (int)($ages['a1417'] ?? 0);
    $r[4] = (int)($ages['a1819'] ?? 0);

    // 5. First visit within 12 weeks
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN anc_ultrasound u ON u.consultation_id = f.consultation_id
        WHERE f.visit_label = 'First Visit' AND f.visit_type = 'Routine ANC Checkup (Standard)'
          AND CAST(SUBSTRING_INDEX(u.pregnancy_weeks,'.',1) AS UNSIGNED) <= 12
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[5] = (int)$s->fetchColumn();

    // 6. Patients with >= 4 visits
    $s = $pdo->prepare("
        SELECT COUNT(*) FROM (
            SELECT patient_id FROM anc_followup
            WHERE followup_date BETWEEN :f AND :t
              AND visit_type = 'Routine ANC Checkup (Standard)'
            GROUP BY patient_id HAVING COUNT(*) >= 4
        ) x
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[6] = (int)$s->fetchColumn();

    // 7. Patients with >= 8 visits
    $s = $pdo->prepare("
        SELECT COUNT(*) FROM (
            SELECT patient_id FROM anc_followup
            WHERE followup_date BETWEEN :f AND :t
            GROUP BY patient_id HAVING COUNT(*) >= 8
        ) x
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[7] = (int)$s->fetchColumn();

    // 8. Risk pregnancy detected
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT patient_id) FROM anc_followup
        WHERE is_risky = 'Yes' AND followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[8] = (int)$s->fetchColumn();

    // 9. Previous surgical scar (surgical_cervical_trauma = Yes)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT g.patient_id) FROM anc_general_info g
        JOIN anc_consultation c ON g.consultation_id = c.anc_consultation_id
        WHERE g.surgical_cervical_trauma = 'Yes'
          AND c.visit_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[9] = (int)$s->fetchColumn();

    // 10. TD1 given
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT patient_id) FROM anc_vaccinations
        WHERE dosage = 'TD1' AND taken_on BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[10] = (int)$s->fetchColumn();

    // 11. TD2–TD5 given
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT patient_id) FROM anc_vaccinations
        WHERE dosage IN ('TD2','TD3','TD4','TD5') AND taken_on BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[11] = (int)$s->fetchColumn();

    // 12. Fully vaccinated
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT patient_id) FROM anc_vaccinations
        WHERE dosage = 'Full completed' AND taken_on BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[12] = (int)$s->fetchColumn();

    // 13. Received Iron/Folic Acid
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT pe.patient_id) FROM anc_prevention_education pe
        JOIN anc_followup f ON pe.consultation_id = f.consultation_id
        WHERE pe.iron_folic = 'Yes' AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[13] = (int)$s->fetchColumn();

    // 14. Mosquito net distributed (first visit only)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT pe.patient_id) FROM anc_prevention_education pe
        JOIN anc_followup f ON pe.consultation_id = f.consultation_id
        WHERE pe.mosquito_net = 'Yes'
          AND f.visit_label = 'First Visit'
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[14] = (int)$s->fetchColumn();

    // 15. Screened for malnutrition (MUAC recorded, first visit)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        WHERE f.visit_label = 'First Visit'
          AND f.followup_date BETWEEN :f AND :t
          AND f.consultation_id IN (
              SELECT DISTINCT consultation_id FROM anc_vitals
              WHERE muac_cm IS NOT NULL
          )
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[15] = (int)$s->fetchColumn();

    // 16. Malnourished MUAC < 21 cm (first visit)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT v.patient_id) FROM anc_vitals v
        JOIN anc_followup f ON v.consultation_id = f.consultation_id
        WHERE v.muac_cm < 21
          AND f.visit_label = 'First Visit'
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[16] = (int)$s->fetchColumn();

    // 17. Tested for anemia (hemoglobin recorded, first visit)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date
        JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item
        WHERE o.item = 151 AND o.service = 2
          AND l.comment IS NOT NULL AND l.comment != ''
          AND f.visit_label = 'First Visit'
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[17] = $s->fetchColumn();

    // 18. Anemia (Hgb < 10 covers both 7–9.9 and <7)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date
        JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item
        WHERE o.item = 151 AND o.service = 2
          AND l.comment IS NOT NULL AND l.comment != ''
          AND CAST(REPLACE(l.comment, ',', '.') AS DECIMAL(5,2)) < 10
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[18] = $s->fetchColumn();

    // 19. Syphilis tested (RPR)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date
        JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item
        WHERE o.item = 158 AND o.service = 2
          AND l.pos_neg_result IN (1, 2, 3)
          AND f.visit_label = 'First Visit'
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[19] = $s->fetchColumn();

    // 20. Syphilis positive
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date
        JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item
        WHERE o.item = 158 AND o.service = 2
          AND l.pos_neg_result IN (1, 2)
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[20] = $s->fetchColumn();

    // 21. Received ultrasound (first visit only)
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT u.patient_id) FROM anc_ultrasound u
        JOIN anc_followup f ON u.consultation_id = f.consultation_id
        WHERE u.ultrasound = 'Yes'
          AND f.visit_label = 'First Visit'
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[21] = (int)$s->fetchColumn();

    // 22. Screened for HBV
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date
        JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item
        WHERE o.item = 178 AND o.service = 2
          AND l.pos_neg_result IN (1, 2, 3)
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[22] = $s->fetchColumn();

    // 23. HBsAg positive
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date
        JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item
        WHERE o.item = 178 AND o.service = 2
          AND l.pos_neg_result IN (1, 2)
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[23] = $s->fetchColumn();

    // 24–27: skipped
    $r[24] = 'N/A'; $r[25] = 'N/A'; $r[26] = 'N/A'; $r[27] = 'N/A';

    // 28–29: pending maternity hospitalization
    $r[28] = 0; $r[29] = 0;

    // 30. Accompanied by partner – 4th visit
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT d.patient_id) FROM anc_patient_details d
        JOIN anc_followup f ON f.patient_id = d.patient_id
        WHERE d.accompanied_by_partner = 1
          AND f.visit_label = 'Fourth Visit'
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[30] = (int)$s->fetchColumn();

    // 31. Accompanied by partner – 1st visit within 12 weeks
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT d.patient_id) FROM anc_patient_details d
        JOIN anc_followup f ON f.patient_id = d.patient_id
        JOIN anc_ultrasound u ON u.consultation_id = f.consultation_id
        WHERE d.accompanied_by_partner = 1
          AND f.visit_label = 'First Visit'
          AND CAST(SUBSTRING_INDEX(u.pregnancy_weeks,'.',1) AS UNSIGNED) <= 12
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[31] = (int)$s->fetchColumn();

    // 32. Received MMS supplement
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT pe.patient_id) FROM anc_prevention_education pe
        JOIN anc_followup f ON pe.consultation_id = f.consultation_id
        WHERE pe.mms = 'Yes' AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[32] = (int)$s->fetchColumn();

    // 33. Person with disabilities
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT f.patient_id) FROM anc_followup f
        JOIN patients p ON f.patient_id = p.patient_id
        WHERE p.disability = 1 AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f'=>$from,':t'=>$to]);
    $r[33] = (int)$s->fetchColumn();

    echo json_encode(['status'=>'success','from'=>$from,'to'=>$to,'anc'=>$r]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
