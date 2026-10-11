<?php
include '../../link2.php';
$pdo = (new Database())->connect();

$sql = "SELECT f.anc_followup_id, p.patient_id, p.beneficiary as names, DATE(f.rendezvous) as rendezvous,
        (SELECT COUNT(*) FROM anc_followup f2 WHERE f2.patient_id = f.patient_id AND f2.anc_followup_id > f.anc_followup_id) as future_visits
        FROM anc_followup f
        JOIN patients p ON f.patient_id = p.patient_id
        WHERE f.rendezvous IS NOT NULL
        LIMIT 10";
$stmt = $pdo->query($sql);
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
