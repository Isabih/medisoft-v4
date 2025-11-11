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
$action = $input['action'] ?? 'save';
$patient_id = intval($input['patient_id'] ?? 0);
$section = trim($input['section'] ?? '');
$complaint = trim($input['complaint'] ?? '');
$data = $input['data'] ?? [];
$cpon_field = $input['cpon_field'] ?? null;
$value = $input['value'] ?? null;
$comment = $input['comment'] ?? null;

if (!$patient_id || !$section || !$complaint) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

try {
    $db = (new Database())->connect();

    // 🔸 Get existing row for this complaint
    $check = $db->prepare("SELECT id FROM maternity_cpon WHERE patient_id=? AND section=? AND complaint=? LIMIT 1");
    $check->execute([$patient_id, $section, $complaint]);
    $existingId = $check->fetchColumn();

    // 🔹 LOAD action
    if ($action === 'load') {
        $stmt = $db->prepare("
            SELECT cpon1, cpon2, cpon3, cpon4, comment1, comment2, comment3, comment4, next_consultation
            FROM maternity_cpon
            WHERE patient_id=? AND section=? AND complaint=?
            LIMIT 1
        ");
        $stmt->execute([$patient_id, $section, $complaint]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($record ? ['status' => 'success', 'data' => $record] : ['status' => 'empty']);
        exit;
    }

    // 🔹 AUTO-SAVE single field (CPoN or comment)
    if ($cpon_field || $comment) {
        if ($cpon_field) {
            $comment_field = 'comment' . str_replace('cpon', '', $cpon_field);
        }

        if ($existingId) {
            // Update only the relevant field(s)
            $updates = [];
            $params = [':id' => $existingId, ':user_id' => $user_id];

            if ($cpon_field) {
                $updates[] = "$cpon_field = :value";
                $updates[] = "$comment_field = :comment";
                $params[':value'] = $value ?? '';
                $params[':comment'] = $comment ?? '';
            }

            if (!empty($updates)) {
                $sql = "UPDATE maternity_cpon SET " . implode(', ', $updates) . ", user_id = :user_id WHERE id = :id";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
            }
        } else {
            // Insert row with only provided field(s)
            $fields = ['patient_id', 'section', 'complaint', 'user_id'];
            $placeholders = [':patient_id', ':section', ':complaint', ':user_id'];
            $params = [
                ':patient_id' => $patient_id,
                ':section' => $section,
                ':complaint' => $complaint,
                ':user_id' => $user_id
            ];

            if ($cpon_field) {
                $fields[] = $cpon_field;
                $fields[] = $comment_field;
                $placeholders[] = ':value';
                $placeholders[] = ':comment';
                $params[':value'] = $value ?? '';
                $params[':comment'] = $comment ?? '';
            }

            $sql = "INSERT INTO maternity_cpon (" . implode(',', $fields) . ") VALUES (" . implode(',', $placeholders) . ")";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
        }

        echo json_encode(['status' => 'success', 'message' => 'Auto-saved']);
        exit;
    }

    // 🔹 FULL SAVE (all fields)
    if ($existingId) {
        $stmt = $db->prepare("
            UPDATE maternity_cpon SET
                cpon1 = :cpon1, cpon2 = :cpon2, cpon3 = :cpon3, cpon4 = :cpon4,
                comment1 = :comment1, comment2 = :comment2, comment3 = :comment3, comment4 = :comment4,
                next_consultation = :next_consultation, user_id = :user_id
            WHERE id = :id
        ");
        $stmt->execute([
            ':cpon1' => $data['cpon1'] ?? '',
            ':cpon2' => $data['cpon2'] ?? '',
            ':cpon3' => $data['cpon3'] ?? '',
            ':cpon4' => $data['cpon4'] ?? '',
            ':comment1' => $data['comment1'] ?? '',
            ':comment2' => $data['comment2'] ?? '',
            ':comment3' => $data['comment3'] ?? '',
            ':comment4' => $data['comment4'] ?? '',
            ':next_consultation' => $data['next_consultation'] ?? null,
            ':user_id' => $user_id,
            ':id' => $existingId
        ]);
        echo json_encode(['status' => 'success', 'message' => 'Updated']);
    } else {
        $stmt = $db->prepare("
            INSERT INTO maternity_cpon
            (patient_id, section, complaint, cpon1, cpon2, cpon3, cpon4,
             comment1, comment2, comment3, comment4, next_consultation, user_id)
            VALUES
            (:patient_id, :section, :complaint,
             :cpon1, :cpon2, :cpon3, :cpon4,
             :comment1, :comment2, :comment3, :comment4,
             :next_consultation, :user_id)
        ");
        $stmt->execute([
            ':patient_id' => $patient_id,
            ':section' => $section,
            ':complaint' => $complaint,
            ':cpon1' => $data['cpon1'] ?? '',
            ':cpon2' => $data['cpon2'] ?? '',
            ':cpon3' => $data['cpon3'] ?? '',
            ':cpon4' => $data['cpon4'] ?? '',
            ':comment1' => $data['comment1'] ?? '',
            ':comment2' => $data['comment2'] ?? '',
            ':comment3' => $data['comment3'] ?? '',
            ':comment4' => $data['comment4'] ?? '',
            ':next_consultation' => $data['next_consultation'] ?? null,
            ':user_id' => $user_id
        ]);
        echo json_encode(['status' => 'success', 'message' => 'Inserted']);
    }

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
