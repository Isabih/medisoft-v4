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
$action = $input['action'] ?? 'save'; // default to 'save' for backward compatibility
$patient_id = intval($input['patient_id'] ?? 0);
$section = trim($input['section'] ?? '');
$complaint = trim($input['complaint'] ?? '');
$data = $input['data'] ?? [];

if (!$patient_id || !$section || !$complaint) {
    echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    exit;
}

try {
    $db = (new Database())->connect();

    // 🔹 LOAD existing data
    if ($action === 'load') {
        $stmt = $db->prepare("
            SELECT cpon1, cpon2, cpon3, cpon4, comments, next_consultation
            FROM maternity_cpon
            WHERE patient_id=? AND section=? AND complaint=?
            LIMIT 1
        ");
        $stmt->execute([$patient_id, $section, $complaint]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($record) {
            echo json_encode(['status' => 'success', 'data' => $record]);
        } else {
            echo json_encode(['status' => 'empty', 'message' => 'No data found']);
        }
        exit;
    }

    // 🔹 SAVE / UPDATE logic
    $check = $db->prepare("SELECT id FROM maternity_cpon WHERE patient_id=? AND section=? AND complaint=? LIMIT 1");
    $check->execute([$patient_id, $section, $complaint]);
    $exists = $check->fetchColumn();

    if ($exists) {
        // 🔸 UPDATE existing record
        $stmt = $db->prepare("
            UPDATE maternity_cpon
            SET 
                cpon1 = :cpon1,
                cpon2 = :cpon2,
                cpon3 = :cpon3,
                cpon4 = :cpon4,
                comments = :comments,
                next_consultation = :next_consultation,
                user_id = :user_id
            WHERE id = :id
        ");
        $stmt->execute([
            ':cpon1' => $data['cpon1'] ?? '',
            ':cpon2' => $data['cpon2'] ?? '',
            ':cpon3' => $data['cpon3'] ?? '',
            ':cpon4' => $data['cpon4'] ?? '',
            ':comments' => $data['comments'] ?? '',
            ':next_consultation' => $data['next_consultation'] ?? null,
            ':user_id' => $user_id,
            ':id' => $exists
        ]);

        echo json_encode(['status' => 'success', 'message' => "Record updated successfully"]);
    } else {
        // 🔸 INSERT new record
        $stmt = $db->prepare("
            INSERT INTO maternity_cpon 
            (patient_id, section, complaint, cpon1, cpon2, cpon3, cpon4, comments, next_consultation, user_id)
            VALUES 
            (:patient_id, :section, :complaint, :cpon1, :cpon2, :cpon3, :cpon4, :comments, :next_consultation, :user_id)
        ");
        $stmt->execute([
            ':patient_id' => $patient_id,
            ':section' => $section,
            ':complaint' => $complaint,
            ':cpon1' => $data['cpon1'] ?? '',
            ':cpon2' => $data['cpon2'] ?? '',
            ':cpon3' => $data['cpon3'] ?? '',
            ':cpon4' => $data['cpon4'] ?? '',
            ':comments' => $data['comments'] ?? '',
            ':next_consultation' => $data['next_consultation'] ?? null,
            ':user_id' => $user_id
        ]);

        echo json_encode(['status' => 'success', 'message' => "Record inserted successfully"]);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
