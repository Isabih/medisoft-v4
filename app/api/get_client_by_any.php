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

        /* 8 Dec 2026 (speed): COUNT(*) over all patients read the whole table, often from disk (4-7 s on every load
           of the reception list). The total is kept with the highest patient_id it covered; each request then only
           counts the patients registered since (a few index entries), and a full recount runs every 10 minutes so a
           deleted patient is reflected too. Same number as before. */
        $total = null;
        $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_patient_total_' . md5(__DIR__) . '.json';
        $maxId = (int) $conn->query("SELECT MAX(patient_id) FROM patients")->fetchColumn();
        $cached = is_file($cacheFile) ? json_decode((string) @file_get_contents($cacheFile), true) : null;
        /* 12 Dec 2026 (speed): the full recount every 10 minutes took 14 s on this server (52 000 patients read
           from disk), so every 10 minutes someone opening HIV Care > Existing / the reception list waited on
           "Searching Medisoft registry...". Now the cached total + the patients added since is always answered
           at once; the full recount (for deletions) runs at most once an hour AFTER the answer has been sent. */
        $recountLater = false;
        if (is_array($cached) && isset($cached['max'], $cached['total'], $cached['at']) && $maxId >= (int) $cached['max']) {
            $st = $conn->prepare("SELECT COUNT(*) FROM patients WHERE patient_id > ?");
            $st->execute([(int) $cached['max']]);
            $total = (int) $cached['total'] + (int) $st->fetchColumn();
            $recountLater = (time() - (int) $cached['at']) >= 3600;
        }
        if ($total === null) {
            $total = (int) $conn->query("SELECT COUNT(*) FROM patients")->fetchColumn();
            @file_put_contents($cacheFile, json_encode(['max' => $maxId, 'total' => $total, 'at' => time()]), LOCK_EX);
        }

        $out = json_encode([
            'status' => 'success',
            'data' => $patients,
            'pagination' => [
                'current_page' => $page,
                'limit' => $limit,
                'total_records' => $total,
                'total_pages' => (int) ceil($total / $limit)
            ]
        ]);

        if (!$recountLater) {
            echo $out;
            exit;
        }
        /* send the answer and close the connection, then recount */
        @file_put_contents($cacheFile, json_encode(['max' => (int) $cached['max'], 'total' => (int) $cached['total'], 'at' => time()]), LOCK_EX); // one recount at a time
        ignore_user_abort(true);
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Connection: close');
        header('Content-Length: ' . strlen($out));
        echo $out;
        @flush();
        if (function_exists('fastcgi_finish_request')) { @fastcgi_finish_request(); }
        if (session_status() === PHP_SESSION_ACTIVE) { @session_write_close(); }
        @set_time_limit(120);
        $maxNow = (int) $conn->query("SELECT MAX(patient_id) FROM patients")->fetchColumn();
        $full = (int) $conn->query("SELECT COUNT(*) FROM patients WHERE patient_id <= " . $maxNow)->fetchColumn();
        @file_put_contents($cacheFile, json_encode(['max' => $maxNow, 'total' => $full, 'at' => time()]), LOCK_EX);
        exit;
    }


    $searchTerm = "%{$any}%";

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

    /* 12 Dec 2026 (speed): the count scanned the whole table a second time, with insurance joins that do not
       change it. A page that is not full already gives the total (no second scan); otherwise count without them. */
    $countSql = "
        SELECT
            COUNT(DISTINCT p.patient_id)
            AS total
        FROM patients p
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

    if (count($client_data) < $limit) {
        $totalCount = $offset + count($client_data);
    } else {
        $countStmt->execute();

        $totalCount = (int) $countStmt
            ->fetch(PDO::FETCH_ASSOC)['total'];
    }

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
