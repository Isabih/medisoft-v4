<?php
header('Content-Type: application/json');
include '../../link2.php';

$pdo = (new Database())->connect();
$action = $_REQUEST['action'] ?? '';

try {
    if ($action === 'scheduled') {
        $from = $_GET['from_date'] ?? date('Y-m-d');
        $to = $_GET['to_date'] ?? date('Y-m-d');
        
        $sql = "SELECT f.anc_followup_id, p.patient_id, p.beneficiary as names, p.age, p.tel as phone, 
                       COALESCE(f.rescheduled_date, DATE(f.rendezvous)) as visit_date,
                       f.rendezvous_status,
                       (SELECT COUNT(*) FROM anc_followup f2 WHERE f2.patient_id = f.patient_id AND f2.anc_followup_id > f.anc_followup_id) as auto_attended
                FROM anc_followup f
                JOIN patients p ON f.patient_id = p.patient_id
                WHERE COALESCE(f.rescheduled_date, DATE(f.rendezvous)) BETWEEN :f AND :t
                  AND (
                     COALESCE(f.rescheduled_date, DATE(f.rendezvous)) >= CURDATE()
                     OR f.rendezvous_status = 'Done'
                     OR (SELECT COUNT(*) FROM anc_followup f2 WHERE f2.patient_id = f.patient_id AND f2.anc_followup_id > f.anc_followup_id) > 0
                  )
                ORDER BY visit_date ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':f'=>$from, ':t'=>$to]);
        echo json_encode(['status'=>'success', 'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);

    } elseif ($action === 'missed') {
        $from = $_GET['from_date'] ?? date('Y-m-d', strtotime('-30 days'));
        $to = $_GET['to_date'] ?? date('Y-m-d');
        
        $sql = "SELECT f.anc_followup_id, p.patient_id, p.beneficiary as names, p.age, p.tel as phone, 
                       DATE(f.rendezvous) as original_date,
                       COALESCE(f.rescheduled_date, DATE(f.rendezvous)) as visit_date, 
                       f.call_feedback, f.chw_tracing, f.rescheduled_date 
                FROM anc_followup f
                JOIN patients p ON f.patient_id = p.patient_id
                WHERE COALESCE(f.rescheduled_date, DATE(f.rendezvous)) BETWEEN :f AND :t
                  AND COALESCE(f.rescheduled_date, DATE(f.rendezvous)) < CURDATE()
                  AND f.rendezvous_status != 'Done'
                  AND (SELECT COUNT(*) FROM anc_followup f2 WHERE f2.patient_id = f.patient_id AND f2.anc_followup_id > f.anc_followup_id) = 0
                ORDER BY visit_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':f'=>$from, ':t'=>$to]);
        echo json_encode(['status'=>'success', 'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);

    } elseif ($action === 'mark_done') {
        $id = $_POST['id'] ?? 0;
        $sql = "UPDATE anc_followup SET rendezvous_status = 'Done' WHERE anc_followup_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id'=>$id]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'save_followup') {
        $id = $_POST['id'] ?? 0;
        $feedback = $_POST['call_feedback'] ?? '';
        $tracing = $_POST['chw_tracing'] ?? '';
        $reschedule = $_POST['rescheduled_date'] ?? null;
        if ($reschedule === '') $reschedule = null;
        
        $sql = "UPDATE anc_followup SET call_feedback = :feedback, chw_tracing = :tracing, rescheduled_date = :reschedule WHERE anc_followup_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':feedback' => $feedback,
            ':tracing' => $tracing,
            ':reschedule' => $reschedule,
            ':id' => $id
        ]);
        
        echo json_encode(['status'=>'success']);
    } else {
        echo json_encode(['status'=>'error', 'message'=>'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error', 'message'=>$e->getMessage()]);
}
