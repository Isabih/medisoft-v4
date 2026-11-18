<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$patient_id = intval($input['patient_id'] ?? 0);
if (!$patient_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing patient ID']);
    exit;
}

$practitioner = trim($input['practitioner'] ?? '');
$consultation = trim($input['consultation'] ?? '');
$date_time = $input['date_time'] ?? null;
$subjective = trim($input['subjective'] ?? '');
$objective = trim($input['objective'] ?? '');
$assessment = trim($input['assessment'] ?? '');
$plan = trim($input['plan'] ?? '');

try {
    $db = (new Database())->connect();

    // Check if a note already exists for this patient today
    $check = $db->prepare("SELECT id FROM progress_note WHERE patient_id = ? AND DATE(created_at) = CURDATE() LIMIT 1");
    $check->execute([$patient_id]);
    $existing_id = $check->fetchColumn();

    if ($existing_id) {
        // Update existing record
        $stmt = $db->prepare("
            UPDATE progress_note
            SET practitioner = :practitioner,
                consultation = :consultation,
                date_time = :date_time,
                subjective = :subjective,
                objective = :objective,
                assessment = :assessment,
                plan = :plan,
                user_id = :user_id
            WHERE id = :id
        ");
        $stmt->execute([
            ':practitioner' => $practitioner,
            ':consultation' => $consultation,
            ':date_time' => $date_time,
            ':subjective' => $subjective,
            ':objective' => $objective,
            ':assessment' => $assessment,
            ':plan' => $plan,
            ':user_id' => $user_id,
            ':id' => $existing_id
        ]);

        echo json_encode(['status' => 'success', 'message' => 'Progress note updated.']);
    } else {
        // Insert new record
        $stmt = $db->prepare("
            INSERT INTO progress_note (patient_id, practitioner, consultation, date_time, subjective, objective, assessment, plan, user_id)
            VALUES (:patient_id, :practitioner, :consultation, :date_time, :subjective, :objective, :assessment, :plan, :user_id)
        ");
        $stmt->execute([
            ':patient_id' => $patient_id,
            ':practitioner' => $practitioner,
            ':consultation' => $consultation,
            ':date_time' => $date_time,
            ':subjective' => $subjective,
            ':objective' => $objective,
            ':assessment' => $assessment,
            ':plan' => $plan,
            ':user_id' => $user_id
        ]);

        echo json_encode(['status' => 'success', 'message' => 'Progress note inserted.']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
