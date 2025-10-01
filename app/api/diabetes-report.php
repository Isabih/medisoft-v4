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

<<<<<<< HEAD
    $sql = "SELECT p.patient_id, p.beneficiary AS full_name, n.date_erollement,u.fullname AS enrolled_by,
=======
    $sql = "SELECT
    p.patient_id,
    p.beneficiary AS full_name,
    n.date_erollement,
>>>>>>> 5acfbf7d3177d094d6468a214aa3e0f027a3440e

    -- Vital Signs
    MAX(CASE WHEN vs.id = 1 THEN n.value END) AS bmi,
    MAX(CASE WHEN vs.id = 2 THEN n.value END) AS height,
    MAX(CASE WHEN vs.id = 3 THEN n.value END) AS weight,
    MAX(CASE WHEN vs.id = 11 THEN n.value END) AS systole,
    MAX(CASE WHEN vs.id = 12 THEN n.value END) AS diastole,
    MAX(CASE WHEN vs.id = 19 THEN n.value END) AS diagnosis,

    -- HbA1C result
    MAX(CASE WHEN lr.exam_id IN (181,151) THEN lr.pos_neg_result END) AS hba1c,
    MAX(CASE WHEN lr.exam_id IN (181,151) THEN lr.comment END) AS hba1c_comment,
<<<<<<< HEAD

    -- Glycemia and method
    MAX(CASE WHEN lr.exam_id = 60 THEN lr.comment END) AS glycemia,
    MAX(CASE WHEN lr.exam_id IN (139,143) THEN lr.comment END) AS glucose_test_method

    FROM patients p
    JOIN ncds n ON p.patient_id = n.client_id
    LEFT JOIN vitael_sign vs ON n.vitael_id = vs.id
    LEFT JOIN lab_results lr ON lr.client_id = p.patient_id
    AND lr.exam_id IN (60,181,151,316,139,143)
    AND lr.date = n.date_erollement
    LEFT JOIN users u ON n.user_id = u.id
=======

    -- Glycemia and method
    MAX(CASE WHEN lr.exam_id = 60 THEN lr.comment END) AS glycemia,
    MAX(CASE WHEN lr.exam_id IN (139,143) THEN lr.comment END) AS glucose_test_method

FROM patients p
JOIN ncds n 
    ON p.patient_id = n.client_id
LEFT JOIN vitael_sign vs 
    ON n.vitael_id = vs.id
LEFT JOIN lab_results lr 
    ON lr.client_id = p.patient_id
   AND lr.exam_id IN (60,181,151,316,139,143)
   AND lr.date = n.date_erollement
>>>>>>> 5acfbf7d3177d094d6468a214aa3e0f027a3440e

    WHERE n.date_erollement BETWEEN :from AND :to

<<<<<<< HEAD
    GROUP BY p.patient_id, p.beneficiary, n.date_erollement
    ORDER BY n.date_erollement ASC";
=======
GROUP BY p.patient_id, p.beneficiary, n.date_erollement
ORDER BY n.date_erollement ASC;


    ";
>>>>>>> 5acfbf7d3177d094d6468a214aa3e0f027a3440e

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
