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

// -----------------------------
// Extract inputs
// -----------------------------
$action = $input['action'] ?? 'save';
$patient_id = intval($input['patient_id'] ?? 0);
$section = trim($input['section'] ?? '');
$complaint = trim($input['complaint'] ?? '');
$row_index = intval($input['row_index'] ?? 0);

// CPoN fields
$cpon_field = $input['cpon_field'] ?? null;
$cpon_value = $input['value'] ?? null;

// Comment fields
$comment_field = $input['comment_field'] ?? null;
$comment_value = $input['comment_value'] ?? null;

// Next consultation
$next_consultation = $input['next_consultation'] ?? null;
if ($next_consultation !== null && trim((string) $next_consultation) === '') $next_consultation = '';   // keep the 'set' branch, store NULL below
$next_consultation_param = ($next_consultation === '' ) ? null : $next_consultation;   // 6 Oct 2026: a cleared date is NULL, not '' (MySQL strict refused '')

try {
    $db = (new Database())->connect();

    // -----------------------------
    // NEXT CONSULTATION SAVE
    // -----------------------------
    if (isset($next_consultation)) {
        $section_next = 'Next Consultation';
        $complaint_next = 'Next Consultation';
        $row_index_next = 0;

        $checkNext = $db->prepare("
            SELECT id FROM maternity_cpon
            WHERE patient_id=? AND section=? AND complaint=? AND row_index=?
            LIMIT 1
        ");
        $checkNext->execute([$patient_id, $section_next, $complaint_next, $row_index_next]);
        $existingNextId = $checkNext->fetchColumn();

        if ($existingNextId) {
            $stmt = $db->prepare("
                UPDATE maternity_cpon
                SET next_consultation = :next_consultation, user_id = :user_id
                WHERE id = :id
            ");
            $stmt->execute([
                ':next_consultation' => $next_consultation_param,
                ':user_id' => $user_id,
                ':id' => $existingNextId
            ]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO maternity_cpon
                (patient_id, section, complaint, row_index, next_consultation, user_id)
                VALUES (:patient_id, :section, :complaint, :row_index, :next_consultation, :user_id)
            ");
            $stmt->execute([
                ':patient_id' => $patient_id,
                ':section' => $section_next,
                ':complaint' => $complaint_next,
                ':row_index' => $row_index_next,
                ':next_consultation' => $next_consultation_param,
                ':user_id' => $user_id
            ]);
        }

        echo json_encode(['status' => 'success', 'message' => 'Next consultation saved']);
        exit;
    }

    // -----------------------------
    // LOAD next consultation
    // -----------------------------
    if (($action ?? '') === 'load_next_consultation') {
        $stmt = $db->prepare("SELECT next_consultation FROM maternity_cpon WHERE patient_id=? AND section='Next Consultation' LIMIT 1");
        $stmt->execute([$patient_id]);
        $next = $stmt->fetchColumn() ?: null;

        echo json_encode(['status' => 'success', 'next_consultation' => $next]);
        exit;
    }

    // -----------------------------
    // LOAD rows for a complaint
    // -----------------------------
    if ($action === 'load') {
        if (!$patient_id || !$section || !$complaint) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields for load']);
            exit;
        }

        $stmt = $db->prepare("
            SELECT id, row_index, cpon1, cpon2, cpon3, cpon4,
                   overall_comment_cpon1, overall_comment_cpon2, overall_comment_cpon3, overall_comment_cpon4,
                   next_consultation
            FROM maternity_cpon
            WHERE patient_id=? AND section=? AND complaint=?
            ORDER BY row_index ASC
        ");
        $stmt->execute([$patient_id, $section, $complaint]);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $records]);
        exit;
    }

    if (!$patient_id || !$section || !$complaint) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
        exit;
    }

    $check = $db->prepare("
        SELECT id FROM maternity_cpon 
        WHERE patient_id=? AND section=? AND complaint=? AND row_index=?
        LIMIT 1
    ");
    $check->execute([$patient_id, $section, $complaint, $row_index]);
    $existingId = $check->fetchColumn();

    $validCponColumns = ['cpon1', 'cpon2', 'cpon3', 'cpon4'];

    // -----------------------------
    // SAVE CPoN
    // -----------------------------
    if ($cpon_field && in_array($cpon_field, $validCponColumns) && $cpon_value !== null) {
        if ($existingId) {
            $stmt = $db->prepare("UPDATE maternity_cpon SET $cpon_field=:value, user_id=:user_id WHERE id=:id");
            $stmt->execute([':value' => $cpon_value, ':user_id' => $user_id, ':id' => $existingId]);
        } else {
            $stmt = $db->prepare("INSERT INTO maternity_cpon (patient_id, section, complaint, row_index, $cpon_field, user_id) VALUES (:patient_id,:section,:complaint,:row_index,:value,:user_id)");
            $stmt->execute([':patient_id' => $patient_id, ':section' => $section, ':complaint' => $complaint, ':row_index' => $row_index, ':value' => $cpon_value, ':user_id' => $user_id]);
        }
        echo json_encode(['status' => 'success', 'message' => 'CPoN saved']);
        exit;
    }

    // -----------------------------
    // SAVE comment
    // -----------------------------
    if ($comment_field && in_array($comment_field, $validCponColumns) && $comment_value !== null) {
        $comment_column = "overall_comment_" . $comment_field;

        if ($existingId) {
            $stmt = $db->prepare("UPDATE maternity_cpon SET $comment_column=:value, user_id=:user_id WHERE id=:id");
            $stmt->execute([':value' => $comment_value, ':user_id' => $user_id, ':id' => $existingId]);
        } else {
            $stmt = $db->prepare("INSERT INTO maternity_cpon (patient_id, section, complaint, row_index, $comment_column, user_id) VALUES (:patient_id,:section,:complaint,:row_index,:value,:user_id)");
            $stmt->execute([':patient_id' => $patient_id, ':section' => $section, ':complaint' => $complaint, ':row_index' => $row_index, ':value' => $comment_value, ':user_id' => $user_id]);
        }

        echo json_encode(['status' => 'success', 'message' => 'Comment saved']);
        exit;
    }

    // -----------------------------
    // No operation
    // -----------------------------
    echo json_encode(['status' => 'error', 'message' => 'No valid operation']);
    exit;
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}