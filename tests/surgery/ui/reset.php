<?php
/** UI-test reset on the scratch DB only: clears today's surgical records, history and vitals of the fixture
 *  patients, and seeds one earlier procedure (for Surgical history). Prints the fixture as JSON. */
require __DIR__ . '/../_bootstrap.php';
$db = test_pdo();
$D = date('Y-m-d');
$P = (int) $db->query("SELECT client_id FROM clientts WHERE service_id = 8 AND `date` = '$D' AND deleted = 0 ORDER BY mouvement_id LIMIT 1")->fetchColumn();
$Q = (int) $db->query("SELECT client_id FROM clientts WHERE service_id = 1 AND `date` = '$D' AND deleted = 0 AND client_id <> $P LIMIT 1")->fetchColumn();
if (!$P || !$Q) { fwrite(STDERR, "fixture missing: run tests/surgery/make_scratch_db.php\n"); exit(2); }
$db->exec('DELETE FROM sg_checklist'); $db->exec('DELETE FROM sg_procedure');
$db->prepare('DELETE FROM care_visit_history WHERE patient_id IN (?, ?)')->execute([$P, $Q]);
$db->prepare("DELETE FROM vital_sign WHERE patient_id IN (?, ?) AND (`date` = ? OR DATE(created_at) = ?)")->execute([$P, $Q, $D, $D]);
$old = date('Y-m-d', strtotime("$D -30 days"));
$db->prepare("INSERT INTO sg_procedure (patient_id, visit_date, procedure_name, status, anaesthesia_type, complication, follow_up) VALUES (?, ?, 'Simple suture', 2, 2, 2, 2)")->execute([$P, $old]);
echo json_encode(['date' => $D, 'patient' => $P, 'other' => $Q, 'old' => $old]);
