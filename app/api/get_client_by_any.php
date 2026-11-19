<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../models/Patient.php';

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request method"
    ]);
    exit;
}

$any = isset($_GET['any'])
    ? trim($_GET['any'])
    : '';

$page = isset($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

$limit = isset($_GET['limit'])
    ? (int) $_GET['limit']
    : 30;

$limit = max(1, min($limit, 100));

$offset = ($page - 1) * $limit;

try {
    $db = new Database();
    $conn = $db->connect();

    // FAST INITIAL PATIENT LIST
    // Pick newest patient_ids first, then join — avoids full-table ORDER BY + JOIN stalls.
    if ($any === '') {
        $stmt = $conn->prepare("
            SELECT
                p.patient_id,
                p.nida,
                p.beneficiary,
                p.chef,
                TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age,
                p.age AS birth_date,
                CASE
                    WHEN p.sex = 1 THEN 'M'
                    ELSE 'F'
                END AS sex,
                p.tel,
                i.insurance,
                u.upid
            FROM patients p
            INNER JOIN (
                SELECT patient_id
                FROM patients
                ORDER BY patient_id DESC
                LIMIT :limit OFFSET :offset
            ) ids ON p.patient_id = ids.patient_id
            LEFT JOIN insurance_patients ip
                ON p.insurance_id = ip.id
            LEFT JOIN insurances i
                ON ip.insu_id = i.id
            LEFT JOIN upid_patients u
                ON p.patient_id = u.patient_id
            ORDER BY p.patient_id DESC
        ");

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = (int) $conn->query(
            "SELECT COUNT(*) FROM patients"
        )->fetchColumn();

        echo json_encode([
            'status' => 'success',
            'data' => $patients,
            'pagination' => [
                'current_page' => $page,
                'limit' => $limit,
                'total_records' => $total,
                'total_pages' => (int) ceil($total / $limit)
            ]
        ]);

        exit;
    }


    $searchTerm = "%{$any}%";

    $sql = "
        SELECT
            p.patient_id,
            p.nida,
            p.beneficiary,
            p.chef,
            TIMESTAMPDIFF(
                YEAR,
                p.age,
                CURDATE()
            ) AS age,
            p.age AS birth_date,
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
        LEFT JOIN upid_patients u
            ON p.patient_id = u.patient_id
        WHERE
            u.upid LIKE :upid
            OR p.nida LIKE :nida
            OR p.beneficiary LIKE :beneficiary
            OR CAST(p.patient_id AS CHAR) LIKE :patient_id
        ORDER BY p.patient_id DESC
        LIMIT :limit
        OFFSET :offset
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bindValue(
        ':upid',
        $searchTerm,
        PDO::PARAM_STR
    );

    $stmt->bindValue(
        ':nida',
        $searchTerm,
        PDO::PARAM_STR
    );

    $stmt->bindValue(
        ':beneficiary',
        $searchTerm,
        PDO::PARAM_STR
    );

    $stmt->bindValue(
        ':patient_id',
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
        LEFT JOIN insurance_patients ip
            ON p.insurance_id = ip.id
        LEFT JOIN insurances i
            ON ip.insu_id = i.id
        LEFT JOIN upid_patients u
            ON p.patient_id = u.patient_id
        WHERE
            u.upid LIKE :count_upid
            OR p.nida LIKE :count_nida
            OR p.beneficiary LIKE :count_beneficiary
            OR CAST(p.patient_id AS CHAR)
                LIKE :count_patient_id
    ";

    $countStmt = $conn->prepare(
        $countSql
    );

    $countStmt->bindValue(
        ':count_upid',
        $searchTerm,
        PDO::PARAM_STR
    );

    $countStmt->bindValue(
        ':count_nida',
        $searchTerm,
        PDO::PARAM_STR
    );

    $countStmt->bindValue(
        ':count_beneficiary',
        $searchTerm,
        PDO::PARAM_STR
    );

    $countStmt->bindValue(
        ':count_patient_id',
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
                "No clients found: use NIDA / UPID / NAME / Patient ID"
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
