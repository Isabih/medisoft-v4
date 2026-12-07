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
$indicator = isset($_GET['indicator']) ? (int)$_GET['indicator'] : 0;

try {
    $sql = "";
    $params = [':f' => $from, ':t' => $to];

    switch ($indicator) {
        case 1:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f WHERE f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 2:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN patients p2 ON f.patient_id = p2.patient_id WHERE f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t AND p2.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' AND TIMESTAMPDIFF(YEAR, STR_TO_DATE(p2.age,'%Y-%m-%d'), f.followup_date) < 14 GROUP BY f.patient_id";
            break;
        case 3:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN patients p2 ON f.patient_id = p2.patient_id WHERE f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t AND p2.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' AND TIMESTAMPDIFF(YEAR, STR_TO_DATE(p2.age,'%Y-%m-%d'), f.followup_date) BETWEEN 14 AND 17 GROUP BY f.patient_id";
            break;
        case 4:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN patients p2 ON f.patient_id = p2.patient_id WHERE f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t AND p2.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' AND TIMESTAMPDIFF(YEAR, STR_TO_DATE(p2.age,'%Y-%m-%d'), f.followup_date) BETWEEN 18 AND 19 GROUP BY f.patient_id";
            break;
        case 5:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN anc_ultrasound u ON u.consultation_id = f.consultation_id WHERE f.visit_label = 'First Visit' AND f.visit_type = 'Routine ANC Checkup (Standard)' AND CAST(SUBSTRING_INDEX(u.pregnancy_weeks,'.',1) AS UNSIGNED) <= 12 AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 6:
            $sql = "SELECT patient_id, MAX(followup_date) as visit_date FROM anc_followup WHERE followup_date BETWEEN :f AND :t AND visit_type = 'Routine ANC Checkup (Standard)' GROUP BY patient_id HAVING COUNT(*) >= 4";
            break;
        case 7:
            $sql = "SELECT patient_id, MAX(followup_date) as visit_date FROM anc_followup WHERE followup_date BETWEEN :f AND :t GROUP BY patient_id HAVING COUNT(*) >= 8";
            break;
        case 8:
            $sql = "SELECT patient_id, MAX(followup_date) as visit_date FROM anc_followup WHERE is_risky = 'Yes' AND followup_date BETWEEN :f AND :t GROUP BY patient_id";
            break;
        case 9:
            $sql = "SELECT g.patient_id, MAX(c.visit_date) as visit_date FROM anc_general_info g JOIN anc_consultation c ON g.consultation_id = c.anc_consultation_id WHERE g.surgical_cervical_trauma = 'Yes' AND c.visit_date BETWEEN :f AND :t GROUP BY g.patient_id";
            break;
        case 10:
            $sql = "SELECT patient_id, MAX(taken_on) as visit_date FROM anc_vaccinations WHERE dosage = 'TD1' AND taken_on BETWEEN :f AND :t GROUP BY patient_id";
            break;
        case 11:
            $sql = "SELECT patient_id, MAX(taken_on) as visit_date FROM anc_vaccinations WHERE dosage IN ('TD2','TD3','TD4','TD5') AND taken_on BETWEEN :f AND :t GROUP BY patient_id";
            break;
        case 12:
            $sql = "SELECT patient_id, MAX(taken_on) as visit_date FROM anc_vaccinations WHERE dosage = 'Full completed' AND taken_on BETWEEN :f AND :t GROUP BY patient_id";
            break;
        case 13:
            $sql = "SELECT pe.patient_id, MAX(f.followup_date) as visit_date FROM anc_prevention_education pe JOIN anc_followup f ON pe.consultation_id = f.consultation_id WHERE pe.iron_folic = 'Yes' AND f.followup_date BETWEEN :f AND :t GROUP BY pe.patient_id";
            break;
        case 14:
            $sql = "SELECT pe.patient_id, MAX(f.followup_date) as visit_date FROM anc_prevention_education pe JOIN anc_followup f ON pe.consultation_id = f.consultation_id WHERE pe.mosquito_net = 'Yes' AND f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t GROUP BY pe.patient_id";
            break;
        case 15:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f WHERE f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t AND f.consultation_id IN (SELECT DISTINCT consultation_id FROM anc_vitals WHERE muac_cm IS NOT NULL) GROUP BY f.patient_id";
            break;
        case 16:
            $sql = "SELECT v.patient_id, MAX(f.followup_date) as visit_date FROM anc_vitals v JOIN anc_followup f ON v.consultation_id = f.consultation_id WHERE v.muac_cm < 21 AND f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t GROUP BY v.patient_id";
            break;
        case 17:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item WHERE o.item = 151 AND o.service = 2 AND l.comment IS NOT NULL AND l.comment != '' AND f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 18:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item WHERE o.item = 151 AND o.service = 2 AND l.comment IS NOT NULL AND l.comment != '' AND CAST(REPLACE(l.comment, ',', '.') AS DECIMAL(5,2)) < 10 AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 19:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item WHERE o.item = 158 AND o.service = 2 AND l.pos_neg_result IN (1, 2, 3) AND f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 20:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item WHERE o.item = 158 AND o.service = 2 AND l.pos_neg_result IN (1, 2) AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 21:
            $sql = "SELECT u.patient_id, MAX(f.followup_date) as visit_date FROM anc_ultrasound u JOIN anc_followup f ON u.consultation_id = f.consultation_id WHERE u.ultrasound = 'Yes' AND f.visit_label = 'First Visit' AND f.followup_date BETWEEN :f AND :t GROUP BY u.patient_id";
            break;
        case 22:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item WHERE o.item = 178 AND o.service = 2 AND l.pos_neg_result IN (1, 2, 3) AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 23:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN orders o ON o.client_id = f.patient_id AND DATE(o.date) = f.followup_date JOIN lab_results l ON l.client_id = o.client_id AND l.exam_id = o.item WHERE o.item = 178 AND o.service = 2 AND l.pos_neg_result IN (1, 2) AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        case 30:
            $sql = "SELECT d.patient_id, MAX(f.followup_date) as visit_date FROM anc_patient_details d JOIN anc_followup f ON f.patient_id = d.patient_id WHERE d.accompanied_by_partner = 1 AND f.visit_label = 'Fourth Visit' AND f.followup_date BETWEEN :f AND :t GROUP BY d.patient_id";
            break;
        case 31:
            $sql = "SELECT d.patient_id, MAX(f.followup_date) as visit_date FROM anc_patient_details d JOIN anc_followup f ON f.patient_id = d.patient_id JOIN anc_ultrasound u ON u.consultation_id = f.consultation_id WHERE d.accompanied_by_partner = 1 AND f.visit_label = 'First Visit' AND CAST(SUBSTRING_INDEX(u.pregnancy_weeks,'.',1) AS UNSIGNED) <= 12 AND f.followup_date BETWEEN :f AND :t GROUP BY d.patient_id";
            break;
        case 32:
            $sql = "SELECT pe.patient_id, MAX(f.followup_date) as visit_date FROM anc_prevention_education pe JOIN anc_followup f ON pe.consultation_id = f.consultation_id WHERE pe.mms = 'Yes' AND f.followup_date BETWEEN :f AND :t GROUP BY pe.patient_id";
            break;
        case 33:
            $sql = "SELECT f.patient_id, MAX(f.followup_date) as visit_date FROM anc_followup f JOIN patients p2 ON f.patient_id = p2.patient_id WHERE p2.disability = 1 AND f.followup_date BETWEEN :f AND :t GROUP BY f.patient_id";
            break;
        default:
            echo json_encode(['status'=>'error', 'message'=>'Invalid indicator']);
            exit;
    }

    $final_sql = "
        SELECT p.patient_id, p.beneficiary as names, p.age, p.tel as phone, temp.visit_date
        FROM ($sql) temp
        JOIN patients p ON temp.patient_id = p.patient_id
        ORDER BY temp.visit_date DESC
    ";

    $s = $pdo->prepare($final_sql);
    $s->execute($params);
    $results = $s->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status'=>'success', 'data'=>$results]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
?>
