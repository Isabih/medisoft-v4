<?php
require_once __DIR__ . '/../../link2.php';

header('Content-Type: application/json');

// Check if $db is a valid PDO object
$dbInstance = new Database();
$db = $dbInstance->connect();

if (!($db instanceof PDO)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

try {
    $from = $_GET['from'] ?? null;
    $to = $_GET['to'] ?? null;

    if (!$from || !$to) {
        echo json_encode(['status' => 'error', 'message' => 'Missing from or to date']);
        exit;
    }

    $sql = "SELECT
    p.patient_id,
    p.beneficiary AS full_name,
    n.date_erollement,
    n.value,

    -- Vital Signs
    MAX(CASE WHEN vs.id = 1 THEN n.value END) AS bmi,
    MAX(CASE WHEN vs.id = 2 THEN n.value END) AS height,
    MAX(CASE WHEN vs.id = 3 THEN n.value END) AS weight,
    MAX(CASE WHEN vs.id = 11 THEN n.value END) AS systole,
    MAX(CASE WHEN vs.id = 12 THEN n.value END) AS diastole,
    MAX(CASE WHEN vs.id = 19 THEN n.value END) AS diagnosis,

    -- HbA1C result from lab_results (pos_neg_result)
    lr.pos_neg_result AS hba1c,
    lr.comment AS hba1c_comment

FROM patients p
JOIN ncds n ON p.patient_id = n.client_id
LEFT JOIN vitael_sign vs ON n.vitael_id = vs.id

-- Join lab_results table to fetch hba1c result
LEFT JOIN lab_results lr ON lr.client_id = p.patient_id
    AND lr.exam_id = 316 -- or the exact exam_id for HbA1C
    AND lr.date = n.date_erollement -- match on exam date with enrollment date (adjust if needed)

WHERE n.date_erollement BETWEEN :from AND :to

GROUP BY n.client_id, lr.pos_neg_result,n.date_erollement, lr.comment,n.value, p.patient_id, p.beneficiary
ORDER BY n.date_erollement DESC;

    ";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':from' => $from,
        ':to' => $to
    ]);

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'data' => $results
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
