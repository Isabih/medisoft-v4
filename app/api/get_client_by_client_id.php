<?php

require_once __DIR__ . '/../../link2.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request method"
    ]);
    exit;
}

if (
    !isset($_GET['code']) ||
    trim($_GET['code']) === ''
) {
    echo json_encode([
        "status" => "error",
        "message" => "CODE is required"
    ]);
    exit;
}

$code = trim($_GET['code']);

$searchTerm = $code . "%";

$page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

$limit = isset($_GET['limit'])
    ? (int) $_GET['limit']
    : 10;

$limit = max(1, min($limit, 100));

$offset = ($page - 1) * $limit;

try {
    $db = new Database();
    $conn = $db->connect();

    $sql = "
        SELECT
            p.patient_id,
            p.nida,
            p.beneficiary,
            p.chef,
            CAST(TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS CHAR) AS age,   -- 12 Dec 2026: text, so age 0 is not empty (HIV Care > Existing crashed on it)
            p.age AS birth_date,
            NULLIF(DATE_FORMAT(p.age, '%Y-%m-%d'), '0000-00-00') AS dob,   -- 12 Dec 2026: the DOB column of HIV Care > Existing reads `dob`
            CASE
                WHEN p.sex = 1 THEN 'M'
                ELSE 'F'
            END AS sex,
            p.tel,
            i.insurance,
            u.upid
        FROM patients p
        LEFT JOIN insurance_patients ip
            ON p.insurance_id = ip.id
        LEFT JOIN insurances i
            ON ip.insu_id = i.id
        JOIN upid_patients u
            ON p.patient_id = u.patient_id
        WHERE
            CAST(p.patient_id AS CHAR)
                LIKE :code
        ORDER BY p.patient_id ASC
        LIMIT :limit
        OFFSET :offset
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bindValue(
        ':code',
        $searchTerm,
        PDO::PARAM_STR
    );

    $stmt->bindValue(
        ':limit',
        $limit,
        PDO::PARAM_INT
    );

    $stmt->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );

    $stmt->execute();

    $client_data = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    $countSql = "
        SELECT
            COUNT(DISTINCT p.patient_id)
            AS total
        FROM patients p
        JOIN upid_patients u
            ON p.patient_id = u.patient_id
        WHERE
            CAST(p.patient_id AS CHAR)
                LIKE :count_code
    ";

    $countStmt = $conn->prepare(
        $countSql
    );

    $countStmt->bindValue(
        ':count_code',
        $searchTerm,
        PDO::PARAM_STR
    );

    $countStmt->execute();

    $totalCount = (int) $countStmt
        ->fetch(PDO::FETCH_ASSOC)['total'];

    if (!empty($client_data)) {
        echo json_encode([
            "status" => "success",
            "data" => $client_data,
            "pagination" => [
                "current_page" => $page,
                "limit" => $limit,
                "total_records" => $totalCount,
                "total_pages" => (int) ceil(
                    $totalCount / $limit
                )
            ]
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" =>
                "No clients found: use Patient ID"
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        "status" => "error",
        "message" =>
            "Database error: " .
            $e->getMessage()
    ]);
}
